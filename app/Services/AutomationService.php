<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AutomationSetting;
use App\Models\Client;
use App\Models\Company;
use App\Models\MessageOutbox;
use App\Models\WaitlistEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

class AutomationService
{
    public function __construct(private ClientInsightService $insights, private SaasService $saas) {}

    public function settings(int $companyId): AutomationSetting
    {
        return AutomationSetting::firstOrCreate(['company_id' => $companyId], ['enabled' => true]);
    }

    public function queueAppointmentConfirmation(Appointment $appointment): ?MessageOutbox
    {
        if (! $this->saas->canAccess($appointment->company_id)) return null;
        $appointment->loadMissing(['client', 'service', 'professional']);
        $settings = $this->settings($appointment->company_id);
        if (! $settings->enabled || ! $settings->confirmation_enabled || ! $appointment->client?->phone) return null;

        return $this->queueAppointmentMessage($appointment, 'confirmation', $settings->confirmation_template, [
            'confirm_link' => $this->signedActionLink('booking.appointment.confirm', $appointment),
            'cancel_link' => $this->signedActionLink('booking.appointment.cancel', $appointment),
        ], now(), $settings);
    }

    public function runScheduled(?int $companyId = null): array
    {
        $stats = ['created' => 0, 'waitlist_expired' => 0];
        $settingsQuery = AutomationSetting::query()->where('enabled', true);
        if ($companyId) $settingsQuery->where('company_id', $companyId);
        $settingsRows = $settingsQuery->get();

        foreach ($settingsRows as $settings) {
            if (! $this->saas->canAccess($settings->company_id)) continue;
            $appointments = Appointment::with(['client', 'service', 'professional'])
                ->where('company_id', $settings->company_id)
                ->whereIn('status', ['scheduled', 'confirmed'])
                ->where('scheduled_at', '>', now())
                ->where('scheduled_at', '<=', now()->copy()->addHours(26))
                ->get();

            foreach ($appointments as $appointment) {
                if ($settings->confirmation_enabled && $appointment->status === 'scheduled') {
                    $stats['created'] += $this->queueAppointmentMessage($appointment, 'confirmation', $settings->confirmation_template, [], now(), $settings) ? 1 : 0;
                }
                $hours = now()->diffInMinutes($appointment->scheduled_at, false) / 60;
                if ($settings->reminder_24h_enabled && $hours > 2 && $hours <= 24) {
                    $stats['created'] += $this->queueAppointmentMessage($appointment, 'reminder_24h', $settings->reminder_template, [], now(), $settings) ? 1 : 0;
                }
                if ($settings->reminder_2h_enabled && $hours > 0 && $hours <= 2) {
                    $stats['created'] += $this->queueAppointmentMessage($appointment, 'reminder_2h', $settings->reminder_template, [], now(), $settings) ? 1 : 0;
                }
            }

            $stats['created'] += $this->queueMarketing($settings);
            $stats['waitlist_expired'] += WaitlistEntry::where('company_id', $settings->company_id)
                ->whereIn('status', ['waiting', 'contacted'])->whereDate('desired_until', '<', today())->update(['status' => 'expired']);
        }

        return $stats;
    }


    public function cancelAppointmentMessages(Appointment $appointment, array $types = ['confirmation', 'reminder_24h', 'reminder_2h']): int
    {
        return MessageOutbox::where('company_id', $appointment->company_id)
            ->where('appointment_id', $appointment->id)
            ->whereIn('type', $types)
            ->whereIn('status', ['pending', 'failed'])
            ->update(['status' => 'cancelled']);
    }

    public function queueWaitlistForOpening(Appointment $appointment): int
    {
        if (! $this->saas->canAccess($appointment->company_id)) return 0;
        $appointment->loadMissing(['service', 'professional']);
        $settings = $this->settings($appointment->company_id);
        if (! $settings->enabled || ! $settings->waitlist_enabled) return 0;

        $entries = WaitlistEntry::with('client')
            ->where('company_id', $appointment->company_id)
            ->whereIn('status', ['waiting', 'contacted'])
            ->where('service_id', $appointment->service_id)
            ->whereDate('desired_from', '<=', $appointment->scheduled_at->toDateString())
            ->whereDate('desired_until', '>=', $appointment->scheduled_at->toDateString())
            ->where(function ($query) use ($appointment) {
                $query->whereNull('professional_id')->orWhere('professional_id', $appointment->professional_id);
            })
            ->orderByDesc('priority')->orderBy('created_at')->limit(10)->get()
            ->filter(fn (WaitlistEntry $entry) => $this->matchesDayPeriod($entry->day_period, $appointment->scheduled_at));

        $created = 0;
        $companySlug = Company::whereKey($appointment->company_id)->value('slug');
        foreach ($entries as $entry) {
            $client = $entry->client;
            if (! $client?->phone) continue;
            $bookingLink = route('booking.show', [
                'company' => $companySlug,
                'service_id' => $appointment->service_id,
                'professional_id' => $appointment->professional_id,
                'date' => $appointment->scheduled_at->toDateString(),
            ]);
            $message = $this->render($settings->waitlist_template ?: $this->defaultTemplate('waitlist'), [
                'cliente' => $client->name,
                'data' => $appointment->scheduled_at->format('d/m/Y'),
                'hora' => $appointment->scheduled_at->format('H:i'),
                'servico' => $appointment->service?->name ?? 'atendimento',
                'profissional' => $appointment->professional?->name ?? 'equipe',
                'booking_link' => $bookingLink,
            ]);
            $created += $this->queueRaw($settings, $client, 'waitlist', $message, "waitlist:{$entry->id}:{$appointment->id}", now(), $appointment, $entry) ? 1 : 0;
        }
        return $created;
    }

    public function queueConversationReply(int $companyId, ?Client $client, string $phone, string $message, string $dedupeKey): ?MessageOutbox
    {
        if (! $this->saas->canAccess($companyId)) return null;
        $settings = $this->settings($companyId);
        if (! $settings->enabled || ! $settings->conversation_enabled || ! $phone) return null;
        return $this->queueRaw($settings, $client, 'conversation', $message, $dedupeKey, now(), null, null, $phone);
    }

    private function queueMarketing(AutomationSetting $settings): int
    {
        if (! $settings->recovery_enabled && ! $settings->birthday_enabled) return 0;
        $clients = Client::with('preference')->where('company_id', $settings->company_id)
            ->where('active', true)->where('marketing_opt_in', true)->get();
        if ($clients->isEmpty()) return 0;
        $insights = $this->insights->forClients($clients);
        $created = 0;

        foreach ($clients as $client) {
            if ($settings->birthday_enabled && $client->birth_date && $client->birth_date->format('m-d') === today()->format('m-d')) {
                $message = $this->render($settings->birthday_template ?: $this->defaultTemplate('birthday'), ['cliente' => $client->name]);
                $created += $this->queueRaw($settings, $client, 'birthday', $message, "birthday:{$client->id}:".today()->year, $this->businessSendTime()) ? 1 : 0;
            }

            $insight = $insights[$client->id] ?? null;
            if ($settings->recovery_enabled && $insight && ($insight['days_overdue'] ?? 0) > 0 && ! empty($insight['next_return'])) {
                $message = $this->render($settings->recovery_template ?: $this->defaultTemplate('recovery'), [
                    'cliente' => $client->name,
                    'dias_atraso' => (string) $insight['days_overdue'],
                    'profissional' => $insight['preferred_professional']?->name ?? 'nossa equipe',
                ]);
                $key = 'recovery:'.$client->id.':'.$insight['next_return']->format('Y-m-d');
                $created += $this->queueRaw($settings, $client, 'recovery', $message, $key, $this->businessSendTime()) ? 1 : 0;
            }
        }
        return $created;
    }

    private function queueAppointmentMessage(Appointment $appointment, string $type, ?string $customTemplate, array $extra, Carbon $scheduledFor, ?AutomationSetting $settings = null): ?MessageOutbox
    {
        $settings ??= $this->settings($appointment->company_id);
        $client = $appointment->client;
        if (! $client?->phone) return null;
        $message = $this->render($customTemplate ?: $this->defaultTemplate($type), array_merge([
            'cliente' => $client->name,
            'data' => $appointment->scheduled_at->format('d/m/Y'),
            'hora' => $appointment->scheduled_at->format('H:i'),
            'servico' => $appointment->service?->name ?? 'atendimento',
            'profissional' => $appointment->professional?->name ?? 'equipe',
            'confirm_link' => $this->signedActionLink('booking.appointment.confirm', $appointment),
            'cancel_link' => $this->signedActionLink('booking.appointment.cancel', $appointment),
        ], $extra));
        return $this->queueRaw($settings, $client, $type, $message, "{$type}:{$appointment->id}", $scheduledFor, $appointment);
    }

    private function queueRaw(AutomationSetting $settings, ?Client $client, string $type, string $message, string $dedupeKey, Carbon $scheduledFor, ?Appointment $appointment = null, ?WaitlistEntry $waitlist = null, ?string $recipient = null): ?MessageOutbox
    {
        $outbox = MessageOutbox::firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'company_id' => $settings->company_id,
                'client_id' => $client?->id,
                'appointment_id' => $appointment?->id,
                'waitlist_entry_id' => $waitlist?->id,
                'type' => $type,
                'channel' => 'whatsapp',
                'delivery_mode' => $settings->delivery_mode,
                'status' => 'pending',
                'recipient' => $recipient ?: $client?->phone,
                'message' => $message,
                'scheduled_for' => $scheduledFor,
                'context' => ['client_name' => $client?->name],
            ],
        );

        return $outbox->wasRecentlyCreated ? $outbox : null;
    }

    private function signedActionLink(string $route, Appointment $appointment): string
    {
        $expires = $appointment->scheduled_at->copy()->addDay();
        return URL::temporarySignedRoute($route, $expires, ['appointment' => $appointment->id]);
    }

    private function businessSendTime(): Carbon
    {
        $now = now();
        if ($now->hour < 8) return $now->copy()->setTime(8, 0);
        if ($now->hour >= 20) return $now->copy()->addDay()->setTime(8, 0);
        return $now;
    }

    private function matchesDayPeriod(string $period, Carbon $date): bool
    {
        if ($period === 'any') return true;
        return match ($period) {
            'morning' => $date->hour < 12,
            'afternoon' => $date->hour >= 12 && $date->hour < 18,
            'evening' => $date->hour >= 18,
            default => true,
        };
    }

    private function render(string $template, array $values): string
    {
        $replace = [];
        foreach ($values as $key => $value) $replace['{{'.$key.'}}'] = (string) $value;
        return strtr($template, $replace);
    }

    private function defaultTemplate(string $type): string
    {
        return match ($type) {
            'confirmation' => "Olá, {{cliente}}! Seu horário de {{servico}} com {{profissional}} está reservado para {{data}} às {{hora}}.\n\nConfirmar: {{confirm_link}}\nCancelar: {{cancel_link}}",
            'reminder_24h', 'reminder_2h' => "Olá, {{cliente}}! Lembrete do seu horário de {{servico}} com {{profissional}} em {{data}} às {{hora}}.\n\nConfirmar: {{confirm_link}}\nCancelar: {{cancel_link}}",
            'recovery' => "Olá, {{cliente}}! Já passou um pouco do seu ritmo habitual de retorno. Se quiser colocar o visual no prumo, fale com {{profissional}} e escolha seu próximo horário.",
            'birthday' => "Feliz aniversário, {{cliente}}! 🎉 A equipe deseja um excelente novo ciclo. Quando quiser dar um trato no visual, estamos por aqui.",
            'waitlist' => "Olá, {{cliente}}! Abriu um horário para {{servico}} com {{profissional}} em {{data}} às {{hora}}. Veja a disponibilidade: {{booking_link}}",
            default => "Olá, {{cliente}}! Temos uma atualização do seu atendimento no PRUMO.",
        };
    }
}
