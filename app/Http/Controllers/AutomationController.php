<?php

namespace App\Http\Controllers;

use App\Models\AutomationSetting;
use App\Models\Client;
use App\Models\MessageOutbox;
use App\Models\Professional;
use App\Models\Service;
use App\Models\WaitlistEntry;
use App\Services\AutomationService;
use App\Services\MessageDeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function index(AutomationService $automations): View
    {
        $companyId = Auth::user()->company_id;
        $settings = $automations->settings($companyId);
        $messages = MessageOutbox::with(['client', 'appointment.service'])->where('company_id', $companyId)->latest()->paginate(30);
        $waitlist = WaitlistEntry::with(['client', 'service', 'professional'])->where('company_id', $companyId)
            ->whereIn('status', ['waiting', 'contacted'])->orderByDesc('priority')->orderBy('created_at')->get();
        $stats = [
            'pending' => MessageOutbox::where('company_id', $companyId)->where('status', 'pending')->count(),
            'sent_today' => MessageOutbox::where('company_id', $companyId)->where('status', 'sent')->whereDate('sent_at', today())->count(),
            'failed' => MessageOutbox::where('company_id', $companyId)->where('status', 'failed')->count(),
            'waitlist' => WaitlistEntry::where('company_id', $companyId)->where('status', 'waiting')->count(),
        ];
        $clients = Client::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $services = Service::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $professionals = Professional::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        return view('automation.index', compact('settings', 'messages', 'waitlist', 'stats', 'clients', 'services', 'professionals'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $companyId = Auth::user()->company_id;
        $data = $request->validate([
            'delivery_mode' => ['required', Rule::in(['manual', 'webhook'])],
            'webhook_url' => ['nullable', 'url', 'max:500'],
            'webhook_token' => ['nullable', 'string', 'max:2000'],
            'client_cancel_min_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'confirmation_template' => ['nullable', 'string', 'max:3000'],
            'reminder_template' => ['nullable', 'string', 'max:3000'],
            'recovery_template' => ['nullable', 'string', 'max:3000'],
            'birthday_template' => ['nullable', 'string', 'max:3000'],
            'waitlist_template' => ['nullable', 'string', 'max:3000'],
        ]);
        if ($data['delivery_mode'] === 'webhook' && (! isset($data['webhook_url']) || ! str_starts_with(strtolower($data['webhook_url']), 'https://'))) {
            return back()->withErrors(['webhook_url' => 'Para envio automático, informe um webhook HTTPS.'])->withInput();
        }
        $settings = AutomationSetting::firstOrCreate(['company_id' => $companyId]);
        if (! $request->filled('webhook_token')) unset($data['webhook_token']);
        $settings->fill($data);
        foreach (['enabled', 'confirmation_enabled', 'reminder_24h_enabled', 'reminder_2h_enabled', 'recovery_enabled', 'birthday_enabled', 'waitlist_enabled'] as $field) {
            $settings->{$field} = $request->boolean($field);
        }
        $settings->save();
        return back()->with('success', 'Automação atualizada.');
    }

    public function runNow(AutomationService $automations, MessageDeliveryService $delivery): RedirectResponse
    {
        $companyId = Auth::user()->company_id;
        $generated = $automations->runScheduled($companyId);
        $sent = $delivery->dispatchPending($companyId);
        return back()->with('success', "Rotina executada: {$generated['created']} mensagem(ns) criada(s), {$sent['sent']} enviada(s), {$sent['failed']} falha(s).");
    }

    public function openWhatsapp(MessageOutbox $message, MessageDeliveryService $delivery): RedirectResponse
    {
        $this->ownMessage($message);
        return redirect()->away($delivery->whatsappUrl($message));
    }

    public function markSent(MessageOutbox $message, MessageDeliveryService $delivery): RedirectResponse
    {
        $this->ownMessage($message);
        $delivery->markManualSent($message);
        return back()->with('success', 'Mensagem registrada como enviada.');
    }

    public function retry(MessageOutbox $message, MessageDeliveryService $delivery): RedirectResponse
    {
        $this->ownMessage($message);
        $delivery->retry($message);
        return back()->with('success', 'Mensagem voltou para a fila.');
    }

    public function cancel(MessageOutbox $message): RedirectResponse
    {
        $this->ownMessage($message);
        if (in_array($message->status, ['pending', 'failed'], true)) $message->update(['status' => 'cancelled']);
        return back()->with('success', 'Mensagem cancelada.');
    }

    public function storeWaitlist(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validate([
            'client_id' => ['required', 'integer'], 'service_id' => ['required', 'integer'], 'professional_id' => ['nullable', 'integer'],
            'desired_from' => ['required', 'date', 'after_or_equal:today'], 'desired_until' => ['required', 'date', 'after_or_equal:desired_from'],
            'day_period' => ['required', Rule::in(['any', 'morning', 'afternoon', 'evening'])], 'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $client = Client::where('company_id', $user->company_id)->findOrFail($data['client_id']);
        $service = Service::where('company_id', $user->company_id)->findOrFail($data['service_id']);
        $professional = ! empty($data['professional_id']) ? Professional::where('company_id', $user->company_id)->findOrFail($data['professional_id']) : null;
        WaitlistEntry::create([
            'company_id' => $user->company_id, 'branch_id' => $professional?->branch_id ?? $user->branch_id, 'client_id' => $client->id,
            'service_id' => $service->id, 'professional_id' => $professional?->id, 'desired_from' => $data['desired_from'],
            'desired_until' => $data['desired_until'], 'day_period' => $data['day_period'], 'notes' => $data['notes'] ?? null,
        ]);
        return back()->with('success', 'Cliente incluído na lista de espera.');
    }

    public function updateWaitlist(Request $request, WaitlistEntry $entry): RedirectResponse
    {
        abort_unless($entry->company_id === Auth::user()->company_id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['waiting', 'contacted', 'booked', 'cancelled'])]]);
        $entry->update(['status' => $data['status']]);
        return back()->with('success', 'Lista de espera atualizada.');
    }

    private function ownMessage(MessageOutbox $message): void
    {
        abort_unless($message->company_id === Auth::user()->company_id, 404);
    }
}
