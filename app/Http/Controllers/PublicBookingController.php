<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Company;
use App\Models\Professional;
use App\Models\Service;
use App\Models\WaitlistEntry;
use App\Services\AppointmentBookingService;
use App\Services\AutomationService;
use App\Services\AvailabilityService;
use App\Services\SaasService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function show(Request $request, Company $company, AvailabilityService $availability, AutomationService $automations, SaasService $saas): View
    {
        abort_unless($company->active && $saas->canAccess($company), 404);
        $profile = $company->profile;
        abort_if($profile && ! $profile->booking_enabled, 404);
        $professionals = Professional::where('company_id', $company->id)->where('active', true)->withAvg('reviews', 'rating')->withCount('reviews')->orderBy('name')->get();
        $services = Service::where('company_id', $company->id)->where('active', true)->orderBy('name')->get();
        $date = Carbon::parse($request->string('date')->toString() ?: now()->toDateString())->startOfDay();
        if ($date->lt(now()->startOfDay())) $date = now()->startOfDay();

        $selectedProfessional = $professionals->firstWhere('id', (int) $request->integer('professional_id'));
        $selectedService = $services->firstWhere('id', (int) $request->integer('service_id'));
        $slots = collect();
        if ($selectedProfessional && $selectedService) $slots = $availability->slots($selectedProfessional, $selectedService, $date);
        $automationSettings = $automations->settings($company->id);
        $googleClient = $request->session()->get('booking_google_client_'.$company->id);
        $googleEnabled = (bool) config('prumo.google_login_enabled', false)
            && filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));

        return view('booking.show', compact('company', 'profile', 'professionals', 'services', 'date', 'selectedProfessional', 'selectedService', 'slots', 'automationSettings', 'googleClient', 'googleEnabled'));
    }

    public function store(Request $request, Company $company, AppointmentBookingService $booking, SaasService $saas): RedirectResponse
    {
        abort_unless($company->active && $saas->canAccess($company), 404);
        abort_if($company->profile && ! $company->profile->booking_enabled, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'], 'professional_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'], 'scheduled_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'], 'marketing_opt_in' => ['nullable', 'boolean'],
        ]);

        $professional = Professional::where('company_id', $company->id)->where('active', true)->whereKey($data['professional_id'])->firstOrFail();
        $service = Service::where('company_id', $company->id)->where('active', true)->whereKey($data['service_id'])->firstOrFail();
        $googleClient = $request->session()->get('booking_google_client_'.$company->id);
        $preferredClientId = is_array($googleClient) ? (int) ($googleClient['client_id'] ?? 0) : 0;
        $client = $this->findOrCreateClient($company, $data, $request->boolean('marketing_opt_in'), $preferredClientId ?: null);

        $booking->book(
            $company,
            $client,
            $professional,
            $service,
            Carbon::parse($data['scheduled_at']),
            'public',
            null,
            $data['notes'] ?? null,
        );

        $request->session()->forget('booking_google_client_'.$company->id);
        return redirect()->route('booking.show', ['company' => $company->slug])->with('booking_success', 'Agendamento solicitado com sucesso. A barbearia recebeu seu horário e poderá enviar a confirmação pelo WhatsApp.');
    }

    public function storeWaitlist(Request $request, Company $company, AutomationService $automations, SaasService $saas): RedirectResponse
    {
        abort_unless($company->active && $saas->canAccess($company), 404);
        abort_if($company->profile && ! $company->profile->booking_enabled, 404);
        $settings = $automations->settings($company->id);
        abort_unless($settings->enabled && $settings->waitlist_enabled, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:150'],
            'service_id' => ['required', 'integer'], 'professional_id' => ['nullable', 'integer'],
            'desired_from' => ['required', 'date', 'after_or_equal:today'], 'desired_until' => ['required', 'date', 'after_or_equal:desired_from'],
            'day_period' => ['required', Rule::in(['any', 'morning', 'afternoon', 'evening'])], 'notes' => ['nullable', 'string', 'max:500'],
            'marketing_opt_in' => ['nullable', 'boolean'],
        ]);
        $service = Service::where('company_id', $company->id)->where('active', true)->findOrFail($data['service_id']);
        $professional = ! empty($data['professional_id']) ? Professional::where('company_id', $company->id)->where('active', true)->findOrFail($data['professional_id']) : null;
        $googleClient = $request->session()->get('booking_google_client_'.$company->id);
        $preferredClientId = is_array($googleClient) ? (int) ($googleClient['client_id'] ?? 0) : 0;
        $client = $this->findOrCreateClient($company, $data, $request->boolean('marketing_opt_in'), $preferredClientId ?: null);

        WaitlistEntry::create([
            'company_id' => $company->id, 'branch_id' => $professional?->branch_id, 'client_id' => $client->id,
            'service_id' => $service->id, 'professional_id' => $professional?->id, 'desired_from' => $data['desired_from'],
            'desired_until' => $data['desired_until'], 'day_period' => $data['day_period'], 'notes' => $data['notes'] ?? null,
        ]);
        $request->session()->forget('booking_google_client_'.$company->id);
        return redirect()->route('booking.show', ['company' => $company->slug])->with('booking_success', 'Você entrou na lista de espera. Avisaremos se surgir um horário compatível.');
    }

    private function findOrCreateClient(Company $company, array $data, bool $marketingOptIn, ?int $preferredClientId = null): Client
    {
        $client = null;
        $verifiedIdentity = false;

        if ($preferredClientId) {
            $client = Client::where('company_id', $company->id)->whereKey($preferredClientId)->first();
            $verifiedIdentity = (bool) $client;
        }

        if (! $client) {
            $client = Client::firstOrCreate(
                ['company_id' => $company->id, 'phone' => $data['phone']],
                ['name' => $data['name'], 'email' => $data['email'] ?? null, 'active' => true]
            );
        }

        // Um formulário público não comprova a identidade de quem digitou um telefone já
        // cadastrado. Evita que terceiros sobrescrevam nome/e-mail/consentimento de um
        // cliente existente apenas conhecendo o número. A atualização de PII é permitida
        // para cadastro novo ou identidade previamente validada pelo fluxo Google.
        if ($client->wasRecentlyCreated || $verifiedIdentity) {
            $updates = ['active' => true];
            if ($client->name !== $data['name']) $updates['name'] = $data['name'];
            if ($client->phone !== $data['phone']) $updates['phone'] = $data['phone'];
            if (($data['email'] ?? null) && $client->email !== $data['email']) $updates['email'] = $data['email'];
            if ($marketingOptIn && ! $client->marketing_opt_in) {
                $updates['marketing_opt_in'] = true;
                $updates['marketing_opt_in_at'] = now();
                $updates['marketing_opt_out_at'] = null;
            }
            if ($client->wasRecentlyCreated || count($updates) > 1) $client->update($updates);
        }

        return $client->fresh();
    }
}
