<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Client;
use App\Models\Company;
use App\Models\Professional;
use App\Models\Service;
use App\Models\WaitlistEntry;
use App\Services\AutomationService;
use App\Services\AvailabilityService;
use App\Services\SaasService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function show(Request $request, Company $company, AvailabilityService $availability, AutomationService $automations, SaasService $saas): View
    {
        abort_unless($company->active && $saas->canAccess($company), 404);
        $profile = $company->profile;
        abort_if($profile && ! $profile->booking_enabled, 404);
        $professionals = Professional::where('company_id', $company->id)->where('active', true)->orderBy('name')->get();
        $services = Service::where('company_id', $company->id)->where('active', true)->orderBy('name')->get();
        $date = Carbon::parse($request->string('date')->toString() ?: now()->toDateString())->startOfDay();
        if ($date->lt(now()->startOfDay())) $date = now()->startOfDay();

        $selectedProfessional = $professionals->firstWhere('id', (int) $request->integer('professional_id'));
        $selectedService = $services->firstWhere('id', (int) $request->integer('service_id'));
        $slots = collect();
        if ($selectedProfessional && $selectedService) $slots = $availability->slots($selectedProfessional, $selectedService, $date);
        $automationSettings = $automations->settings($company->id);

        return view('booking.show', compact('company', 'profile', 'professionals', 'services', 'date', 'selectedProfessional', 'selectedService', 'slots', 'automationSettings'));
    }

    public function store(Request $request, Company $company, AvailabilityService $availability, AutomationService $automations, SaasService $saas): RedirectResponse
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
        $start = Carbon::parse($data['scheduled_at'])->seconds(0);
        if (! $availability->isAvailable($professional, $service, $start)) {
            throw ValidationException::withMessages(['scheduled_at' => 'Esse horário acabou de ficar indisponível. Escolha outro.']);
        }

        $appointment = DB::transaction(function () use ($company, $data, $professional, $service, $start, $request, $saas) {
            $saas->assertCanCreateAppointment($company->id, $start);
            $end = $start->copy()->addMinutes($service->duration_minutes);
            $conflict = Appointment::where('professional_id', $professional->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])->where('scheduled_at', '<', $end)->where('end_at', '>', $start)
                ->lockForUpdate()->exists();
            if ($conflict) throw ValidationException::withMessages(['scheduled_at' => 'Esse horário acabou de ser reservado. Escolha outro.']);

            $client = $this->findOrCreateClient($company, $data, $request->boolean('marketing_opt_in'));
            $appointment = Appointment::create([
                'company_id' => $company->id, 'branch_id' => $professional->branch_id, 'client_id' => $client->id,
                'professional_id' => $professional->id, 'service_id' => $service->id, 'scheduled_at' => $start, 'end_at' => $end,
                'status' => 'scheduled', 'price' => $service->price, 'notes' => $data['notes'] ?? null, 'booking_source' => 'public',
            ]);
            AppointmentStatusHistory::create([
                'company_id' => $company->id, 'appointment_id' => $appointment->id, 'from_status' => null,
                'to_status' => 'scheduled', 'source' => 'public',
            ]);
            $waitlist = WaitlistEntry::where('company_id', $company->id)->where('client_id', $client->id)->where('service_id', $service->id)
                ->whereIn('status', ['waiting', 'contacted'])->whereDate('desired_from', '<=', $start->toDateString())
                ->whereDate('desired_until', '>=', $start->toDateString())->where(function ($query) use ($professional) {
                    $query->whereNull('professional_id')->orWhere('professional_id', $professional->id);
                })->orderByDesc('priority')->orderBy('created_at')->lockForUpdate()->first();
            $waitlist?->update(['status' => 'booked', 'appointment_id' => $appointment->id]);
            return $appointment;
        });

        $automations->queueAppointmentConfirmation($appointment->fresh(['client', 'service', 'professional']));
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
        $client = $this->findOrCreateClient($company, $data, $request->boolean('marketing_opt_in'));

        WaitlistEntry::create([
            'company_id' => $company->id, 'branch_id' => $professional?->branch_id, 'client_id' => $client->id,
            'service_id' => $service->id, 'professional_id' => $professional?->id, 'desired_from' => $data['desired_from'],
            'desired_until' => $data['desired_until'], 'day_period' => $data['day_period'], 'notes' => $data['notes'] ?? null,
        ]);
        return redirect()->route('booking.show', ['company' => $company->slug])->with('booking_success', 'Você entrou na lista de espera. Avisaremos se surgir um horário compatível.');
    }

    private function findOrCreateClient(Company $company, array $data, bool $marketingOptIn): Client
    {
        $client = Client::firstOrCreate(
            ['company_id' => $company->id, 'phone' => $data['phone']],
            ['name' => $data['name'], 'email' => $data['email'] ?? null, 'active' => true]
        );
        $updates = ['active' => true];
        if ($client->name !== $data['name']) $updates['name'] = $data['name'];
        if (($data['email'] ?? null) && $client->email !== $data['email']) $updates['email'] = $data['email'];
        if ($marketingOptIn && ! $client->marketing_opt_in) {
            $updates['marketing_opt_in'] = true; $updates['marketing_opt_in_at'] = now(); $updates['marketing_opt_out_at'] = null;
        }
        if ($client->wasRecentlyCreated || count($updates) > 1) $client->update($updates);
        return $client->fresh();
    }
}
