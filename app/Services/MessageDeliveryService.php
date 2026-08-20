<?php

namespace App\Services;

use App\Models\AutomationSetting;
use App\Models\ClientContactLog;
use App\Models\MessageOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class MessageDeliveryService
{
    public function __construct(private readonly SaasService $saas) {}
    public function dispatchPending(?int $companyId = null): array
    {
        $query = MessageOutbox::where('status', 'pending')->where('delivery_mode', 'webhook')->where('scheduled_for', '<=', now())->orderBy('id');
        if ($companyId) $query->where('company_id', $companyId);
        $messages = $query->limit(50)->get();
        $stats = ['sent' => 0, 'failed' => 0];
        foreach ($messages as $message) {
            if (! $this->saas->canAccess($message->company_id)) continue;
            $this->deliverWebhook($message) ? $stats['sent']++ : $stats['failed']++;
        }
        return $stats;
    }

    public function deliverWebhook(MessageOutbox $message): bool
    {
        if (! $this->saas->canAccess($message->company_id)) return false;
        $message = DB::transaction(function () use ($message) {
            $locked = MessageOutbox::lockForUpdate()->find($message->id);
            if (! $locked || $locked->status !== 'pending' || $locked->scheduled_for->isFuture()) return null;
            $locked->update(['status' => 'sending', 'attempted_at' => now(), 'attempts' => $locked->attempts + 1, 'error_message' => null]);
            return $locked;
        });
        if (! $message) return false;

        $settings = AutomationSetting::where('company_id', $message->company_id)->first();
        if (! $settings?->webhook_url || ! str_starts_with(strtolower($settings->webhook_url), 'https://')) {
            $message->update(['status' => 'failed', 'error_message' => 'Webhook HTTPS não configurado.']);
            return false;
        }

        try {
            $request = Http::acceptJson()->asJson()->timeout(12)->retry(2, 250)->withHeaders(['X-Prumo-Event' => 'message.created']);
            if ($settings->webhook_token) $request = $request->withToken($settings->webhook_token);
            $response = $request->post($settings->webhook_url, [
                'event' => 'prumo.message', 'version' => '1.0', 'message_id' => $message->id,
                'channel' => $message->channel, 'type' => $message->type, 'recipient' => $this->normalizePhone($message->recipient),
                'body' => $message->message, 'company_id' => $message->company_id, 'client_id' => $message->client_id,
                'appointment_id' => $message->appointment_id, 'context' => $message->context ?? [],
            ]);
            if (! $response->successful()) throw new \RuntimeException('HTTP '.$response->status().' no webhook.');
            $message->update(['status' => 'sent', 'sent_at' => now(), 'provider_response' => mb_substr($response->body(), 0, 4000)]);
            $this->logContact($message);
            return true;
        } catch (\Throwable $e) {
            $message->update(['status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 2000)]);
            return false;
        }
    }

    public function whatsappUrl(MessageOutbox $message): string
    {
        return 'https://wa.me/'.$this->normalizePhone($message->recipient).'?text='.rawurlencode($message->message);
    }

    public function markManualSent(MessageOutbox $message): void
    {
        if (! in_array($message->status, ['pending', 'failed'], true)) {
            throw ValidationException::withMessages(['message' => 'Esta mensagem não está pendente de envio.']);
        }
        $message->update(['status' => 'sent', 'sent_at' => now(), 'attempted_at' => now(), 'attempts' => $message->attempts + 1, 'error_message' => null]);
        $this->logContact($message);
    }

    public function retry(MessageOutbox $message): void
    {
        if (! in_array($message->status, ['failed', 'cancelled'], true)) return;
        $message->update(['status' => 'pending', 'scheduled_for' => now(), 'error_message' => null]);
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: '';
        if (in_array(strlen($digits), [10, 11], true)) $digits = '55'.$digits;
        return $digits;
    }

    private function logContact(MessageOutbox $message): void
    {
        if (! $message->client_id) return;
        ClientContactLog::create([
            'company_id' => $message->company_id, 'client_id' => $message->client_id, 'channel' => 'whatsapp',
            'direction' => 'outbound', 'subject' => 'Automação: '.$message->type, 'notes' => $message->message,
            'contacted_at' => $message->sent_at ?? now(), 'created_by_user_id' => null,
        ]);
        if ($message->waitlist_entry_id) {
            $message->waitlistEntry?->update(['status' => 'contacted', 'last_contacted_at' => now()]);
        }
    }
}
