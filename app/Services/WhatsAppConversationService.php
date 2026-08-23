<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Company;
use App\Models\Professional;
use App\Models\Service;
use App\Models\WhatsAppConversation;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class WhatsAppConversationService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly AppointmentBookingService $booking,
        private readonly MessageDeliveryService $delivery,
    ) {}

    public function receive(Company $company, string $messageId, string $phone, string $text): array
    {
        $phone = $this->delivery->normalizePhone($phone);
        if (strlen($phone) < 10) throw ValidationException::withMessages(['phone' => 'Telefone inválido.']);

        $existing = DB::table('whatsapp_inbound_events')
            ->where('company_id', $company->id)->where('message_id', $messageId)->first();
        if ($existing) return ['duplicate' => true, 'reply' => (string) ($existing->response ?: 'Mensagem já processada.'), 'client' => null];

        try {
            DB::table('whatsapp_inbound_events')->insert([
                'company_id' => $company->id,
                'message_id' => $messageId,
                'phone' => $phone,
                'received_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $e) {
            $duplicate = DB::table('whatsapp_inbound_events')->where('company_id', $company->id)->where('message_id', $messageId)->first();
            if ($duplicate) return ['duplicate' => true, 'reply' => (string) ($duplicate->response ?: 'Mensagem já processada.'), 'client' => null];
            throw $e;
        }

        try {
            $result = DB::transaction(function () use ($company, $phone, $text, $messageId) {
                $conversation = WhatsAppConversation::firstOrCreate(
                    ['company_id' => $company->id, 'phone' => $phone],
                    ['state' => 'idle', 'context' => [], 'expires_at' => now()->addMinutes(30)]
                );
                $conversation = WhatsAppConversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
                if ($conversation->expires_at?->isPast()) {
                    $conversation->forceFill(['state' => 'idle', 'context' => []])->save();
                }

                $client = $conversation->client_id ? Client::where('company_id', $company->id)->find($conversation->client_id) : $this->findClient($company->id, $phone);
                if ($client && ! $conversation->client_id) $conversation->client_id = $client->id;

                [$reply, $client] = $this->handleState($company, $conversation, $client, $phone, trim($text));
                $conversation->forceFill([
                    'client_id' => $client?->id,
                    'last_inbound_id' => $messageId,
                    'last_inbound_at' => now(),
                    'last_response' => $reply,
                    'expires_at' => now()->addMinutes(30),
                ])->save();

                return ['duplicate' => false, 'reply' => $reply, 'client' => $client];
            });
        } catch (Throwable $e) {
            // Se o processamento falhar, libere o message_id para o provedor tentar novamente.
            DB::table('whatsapp_inbound_events')->where('company_id', $company->id)->where('message_id', $messageId)->delete();
            throw $e;
        }

        DB::table('whatsapp_inbound_events')->where('company_id', $company->id)->where('message_id', $messageId)->update([
            'response' => $result['reply'], 'updated_at' => now(),
        ]);
        return $result;
    }

    private function handleState(Company $company, WhatsAppConversation $conversation, ?Client $client, string $phone, string $text): array
    {
        $normalized = $this->normalize($text);
        if ($normalized === '' || in_array($normalized, ['menu', 'inicio', 'reiniciar', 'cancelar', 'sair'], true)) {
            $this->reset($conversation);
            return [$this->menu($company, $client), $client];
        }

        if ($conversation->state === 'idle') {
            if ($client && $this->containsAny($normalized, ['meus horarios', 'meu horario', 'proximos horarios', 'agenda'])) {
                $upcoming = $client->appointments()->with(['service:id,name', 'professional:id,name'])
                    ->whereIn('status', ['scheduled', 'confirmed'])->where('scheduled_at', '>', now())->orderBy('scheduled_at')->limit(3)->get();
                if ($upcoming->isNotEmpty()) {
                    $lines = $upcoming->map(fn ($appointment) => '• '.$appointment->scheduled_at->format('d/m H:i').' · '.$appointment->service?->name.' com '.$appointment->professional?->name)->implode("\n");
                    return ["Seus próximos horários:\n{$lines}\n\nDigite *agendar* para marcar outro horário ou *menu* para voltar.", $client];
                }
            }
            if ($this->containsAny($normalized, ['agendar', 'horario', 'marcar', 'corte', 'barba', 'servico'])) {
                return [$this->startBooking($company, $conversation), $client];
            }
            return [$this->menu($company, $client), $client];
        }

        return match ($conversation->state) {
            'await_service' => $this->chooseService($company, $conversation, $client, $text),
            'await_professional' => $this->chooseProfessional($company, $conversation, $client, $text),
            'await_date' => $this->chooseDate($company, $conversation, $client, $text),
            'await_slot' => $this->chooseSlot($company, $conversation, $client, $phone, $text),
            'await_name' => $this->captureNameAndBook($company, $conversation, $phone, $text),
            default => [$this->startBooking($company, $conversation), $client],
        };
    }

    private function startBooking(Company $company, WhatsAppConversation $conversation): string
    {
        if (! ($company->profile?->booking_enabled ?? true)) {
            $this->reset($conversation);
            return 'Os agendamentos online estão temporariamente indisponíveis. Entre em contato diretamente com a barbearia.';
        }
        $services = Service::where('company_id', $company->id)->where('active', true)->orderBy('name')->limit(9)->get(['id', 'name', 'price']);
        if ($services->isEmpty()) {
            $this->reset($conversation);
            return 'Ainda não há serviços disponíveis para agendamento.';
        }
        $conversation->forceFill(['state' => 'await_service', 'context' => ['service_ids' => $services->pluck('id')->values()->all()]])->save();
        $lines = $services->values()->map(fn ($service, $index) => ($index + 1).'. '.$service->name.' · R$ '.number_format((float) $service->price, 2, ',', '.'))->implode("\n");
        return "Vamos agendar. Qual serviço você quer?\n\n{$lines}\n\nResponda com o número ou nome do serviço. Digite *menu* para sair.";
    }

    private function chooseService(Company $company, WhatsAppConversation $conversation, ?Client $client, string $text): array
    {
        $ids = collect($conversation->context['service_ids'] ?? []);
        $services = Service::where('company_id', $company->id)->where('active', true)->whereIn('id', $ids)->orderBy('name')->get();
        $service = $this->pick($text, $services, 'name');
        if (! $service) return ['Não consegui identificar o serviço. Responda com um dos números da lista ou digite *menu* para recomeçar.', $client];

        $professionals = Professional::where('company_id', $company->id)->where('active', true)->orderBy('name')->limit(9)->get(['id', 'name']);
        if ($professionals->isEmpty()) {
            $this->reset($conversation);
            return ['Não há profissionais disponíveis para agendamento no momento.', $client];
        }
        $context = $conversation->context ?: [];
        $context['service_id'] = $service->id;
        $context['professional_ids'] = $professionals->pluck('id')->values()->all();
        $conversation->forceFill(['state' => 'await_professional', 'context' => $context])->save();
        $lines = $professionals->values()->map(fn ($professional, $index) => ($index + 1).'. '.$professional->name)->implode("\n");
        return ["Perfeito: *{$service->name}*. Tem preferência de profissional?\n\n0. Qualquer disponível\n{$lines}\n\nResponda com o número ou nome.", $client];
    }

    private function chooseProfessional(Company $company, WhatsAppConversation $conversation, ?Client $client, string $text): array
    {
        $normalized = $this->normalize($text);
        $context = $conversation->context ?: [];
        $professionalId = null;
        if (! in_array($normalized, ['0', 'qualquer', 'qualquer disponivel', 'sem preferencia'], true)) {
            $ids = collect($context['professional_ids'] ?? []);
            $professionals = Professional::where('company_id', $company->id)->where('active', true)->whereIn('id', $ids)->orderBy('name')->get();
            $professional = $this->pick($text, $professionals, 'name');
            if (! $professional) return ['Não consegui identificar o profissional. Responda com 0 para qualquer disponível ou escolha um número da lista.', $client];
            $professionalId = $professional->id;
        }
        $context['professional_id'] = $professionalId;
        $conversation->forceFill(['state' => 'await_date', 'context' => $context])->save();
        return ['Para qual dia? Você pode responder *hoje*, *amanhã*, um dia da semana como *sábado* ou uma data como *25/08*.', $client];
    }

    private function chooseDate(Company $company, WhatsAppConversation $conversation, ?Client $client, string $text): array
    {
        $date = $this->parseDate($text);
        if (! $date || $date->lt(today()) || $date->gt(today()->addDays(60))) {
            return ['Não entendi a data. Tente *hoje*, *amanhã*, *sábado* ou uma data como *25/08*.', $client];
        }
        $context = $conversation->context ?: [];
        $service = Service::where('company_id', $company->id)->where('active', true)->find($context['service_id'] ?? 0);
        if (! $service) return [$this->startBooking($company, $conversation), $client];
        $professionalId = $context['professional_id'] ?? null;
        $professionals = Professional::where('company_id', $company->id)->where('active', true)
            ->when($professionalId, fn ($query) => $query->whereKey($professionalId))->orderBy('name')->get();
        $slots = $professionals->flatMap(fn ($professional) => $this->availability->slots($professional, $service, $date)->map(fn ($slot) => [
            'starts_at' => $slot->toIso8601String(), 'professional_id' => $professional->id, 'professional_name' => $professional->name,
        ]))->sortBy('starts_at')->take(5)->values();
        if ($slots->isEmpty()) return ['Não encontrei horários livres nesse dia. Tente outra data.', $client];

        $context['date'] = $date->toDateString();
        $context['slots'] = $slots->all();
        $conversation->forceFill(['state' => 'await_slot', 'context' => $context])->save();
        $lines = $slots->map(fn ($slot, $index) => ($index + 1).'. '.Carbon::parse($slot['starts_at'])->format('H:i').' · '.$slot['professional_name'])->implode("\n");
        return ["Encontrei estes horários para {$date->format('d/m')}:\n\n{$lines}\n\nQual você prefere? Responda com o número.", $client];
    }

    private function chooseSlot(Company $company, WhatsAppConversation $conversation, ?Client $client, string $phone, string $text): array
    {
        $context = $conversation->context ?: [];
        $slots = collect($context['slots'] ?? []);
        $index = filter_var(trim($text), FILTER_VALIDATE_INT);
        if ($index === false || $index < 1 || $index > $slots->count()) return ['Escolha um dos números de horário exibidos acima.', $client];
        $context['selected_slot'] = $slots->values()->get($index - 1);
        $conversation->context = $context;
        if (! $client) {
            $conversation->state = 'await_name';
            $conversation->save();
            return ['Antes de confirmar, qual é o seu nome?', null];
        }
        return $this->finishBooking($company, $conversation, $client);
    }

    private function captureNameAndBook(Company $company, WhatsAppConversation $conversation, string $phone, string $text): array
    {
        $name = trim($text);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) return ['Informe seu nome para eu concluir o agendamento.', null];
        $client = Client::create(['company_id' => $company->id, 'name' => $name, 'phone' => $phone, 'active' => true]);
        return $this->finishBooking($company, $conversation, $client);
    }

    private function finishBooking(Company $company, WhatsAppConversation $conversation, Client $client): array
    {
        $context = $conversation->context ?: [];
        $selected = $context['selected_slot'] ?? null;
        $service = Service::where('company_id', $company->id)->where('active', true)->find($context['service_id'] ?? 0);
        $professional = Professional::where('company_id', $company->id)->where('active', true)->find($selected['professional_id'] ?? 0);
        if (! $selected || ! $service || ! $professional) return [$this->startBooking($company, $conversation), $client];

        try {
            $appointment = $this->booking->book($company, $client, $professional, $service, Carbon::parse($selected['starts_at']), 'whatsapp', null, null, false, true, false);
        } catch (ValidationException) {
            $conversation->forceFill(['state' => 'await_date', 'context' => array_diff_key($context, array_flip(['slots', 'selected_slot', 'date']))])->save();
            return ['Esse horário acabou de ser reservado. Me diga outra data e eu procuro novos horários para você.', $client];
        }

        $this->reset($conversation);
        return ["Pronto, {$client->name}! ✅\nSeu horário de *{$service->name}* com *{$professional->name}* ficou marcado para *{$appointment->scheduled_at->format('d/m')} às {$appointment->scheduled_at->format('H:i')}*.\n\nDigite *menu* quando precisar de mais alguma coisa.", $client];
    }

    private function findClient(int $companyId, string $phone): ?Client
    {
        $suffix = substr($phone, -8);
        return Client::where('company_id', $companyId)->where('active', true)->where('phone', 'like', '%'.$suffix.'%')->limit(20)->get()
            ->first(fn ($client) => $this->delivery->normalizePhone((string) $client->phone) === $phone);
    }

    private function pick(string $text, $items, string $field)
    {
        $value = trim($text);
        if (ctype_digit($value)) {
            $index = (int) $value;
            if ($index >= 1 && $index <= $items->count()) return $items->values()->get($index - 1);
        }
        $needle = $this->normalize($text);
        return $items->first(function ($item) use ($needle, $field) {
            $candidate = $this->normalize((string) $item->{$field});
            return $candidate !== '' && (str_contains($candidate, $needle) || str_contains($needle, $candidate));
        });
    }

    private function parseDate(string $text): ?Carbon
    {
        $value = $this->normalize($text);
        if (str_contains($value, 'hoje')) return today();
        if (str_contains($value, 'amanha')) return today()->addDay();
        if (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{2,4}))?\b/', $value, $matches)) {
            $year = isset($matches[3]) ? (int) $matches[3] : today()->year;
            if ($year < 100) $year += 2000;
            try {
                $date = Carbon::create($year, (int) $matches[2], (int) $matches[1])->startOfDay();
                if (! isset($matches[3]) && $date->lt(today())) $date->addYear();
                return $date;
            } catch (\Throwable) { return null; }
        }
        $weekdays = ['domingo'=>0,'segunda'=>1,'terca'=>2,'quarta'=>3,'quinta'=>4,'sexta'=>5,'sabado'=>6];
        foreach ($weekdays as $name => $day) {
            if (! str_contains($value, $name)) continue;
            $date = today();
            if ($date->dayOfWeek === $day) return $date;
            while ($date->dayOfWeek !== $day) $date->addDay();
            return $date;
        }
        return null;
    }

    private function menu(Company $company, ?Client $client): string
    {
        $hello = $client ? 'Olá, '.$client->name.'!' : 'Olá!';
        return "{$hello} Eu sou o atendimento automático da {$company->name}.\n\nDigite *agendar* para marcar um horário".($client ? "\nDigite *meus horários* para ver os próximos" : '')."\nDigite *menu* a qualquer momento para recomeçar.";
    }

    private function reset(WhatsAppConversation $conversation): void
    {
        $conversation->forceFill(['state' => 'idle', 'context' => []])->save();
    }

    private function containsAny(string $text, array $needles): bool
    {
        foreach ($needles as $needle) if (str_contains($text, $needle)) return true;
        return false;
    }

    private function normalize(string $value): string
    {
        return Str::of(Str::ascii($value))->lower()->squish()->toString();
    }
}
