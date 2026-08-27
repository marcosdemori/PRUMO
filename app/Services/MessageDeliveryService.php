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
        if (! $settings || ! $settings->webhook_url || ! $this->isSafeHttpsUrl($settings->webhook_url)) {
            $message->update(['status' => 'failed', 'error_message' => 'Conexão HTTPS não configurada ou não permitida.']);
            return false;
        }

        try {
            $response = match ($settings->connector_type ?: 'standard_webhook') {
                'http_api' => $this->sendHttpApi($settings, $message),
                'official_api' => $this->sendOfficialApi($settings, $message),
                default => $this->sendStandardWebhook($settings, $message),
            };
            $json = $response->json();
            if (! $response->successful()) throw new \RuntimeException('HTTP '.$response->status().' na conexão WhatsApp.');
            if (is_array($json) && (($json['success'] ?? true) === false || ! empty($json['error']))) {
                throw new \RuntimeException((string) data_get($json, 'error.message', $json['message'] ?? 'O provedor recusou o envio.'));
            }
            $message->update(['status' => 'sent', 'sent_at' => now(), 'provider_response' => mb_substr($response->body(), 0, 4000)]);
            $this->logContact($message);
            return true;
        } catch (\Throwable $e) {
            $message->update(['status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 2000)]);
            return false;
        }
    }

    public function testConnection(AutomationSetting $settings): array
    {
        if (! $settings->webhook_url || ! $this->isSafeHttpsUrl($settings->webhook_url)) {
            throw ValidationException::withMessages(['webhook_url' => 'Informe um endereço HTTPS público e válido.']);
        }

        if (($settings->connector_type ?: 'standard_webhook') === 'standard_webhook') {
            return ['message' => 'Configuração válida. A conexão automática será confirmada no próximo envio.'];
        }

        $request = $settings->connector_type === 'official_api'
            ? Http::acceptJson()->asJson()->withoutRedirecting()->withToken((string) $settings->webhook_token)->timeout(10)
            : $this->authenticatedRequest($settings)->timeout(10);
        if ($settings->connector_type === 'official_api') {
            if (! $settings->official_phone_number_id) throw ValidationException::withMessages(['official_phone_number_id' => 'Informe o identificador do número.']);
            $url = rtrim($settings->webhook_url, '/').'/'.trim($settings->official_api_version ?: 'v23.0', '/').'/'.$settings->official_phone_number_id.'?fields=display_phone_number,verified_name';
        } else {
            if (! $settings->api_status_path) return ['message' => 'Configuração válida. Informe uma rota de status para testar a conexão sem enviar mensagem.'];
            $url = $this->endpoint($settings->webhook_url, $settings->api_status_path);
        }

        if (! $this->isSafeHttpsUrl($url)) throw ValidationException::withMessages(['webhook_url' => 'O endereço de teste não é permitido.']);
        $query = $settings->api_instance_id ? [($settings->api_instance_field ?: 'instance') => $settings->api_instance_id] : [];
        $response = $request->get($url, $query);
        if (! $response->successful()) throw ValidationException::withMessages(['connection' => 'A conexão respondeu HTTP '.$response->status().'.']);
        return ['message' => 'Conexão confirmada com sucesso.'];
    }

    private function sendStandardWebhook(AutomationSetting $settings, MessageOutbox $message)
    {
        $request = Http::acceptJson()->asJson()->withoutRedirecting()->timeout(12)->retry(2, 250)->withHeaders(['X-Prumo-Event' => 'message.created']);
        if ($settings->webhook_token) $request = $request->withToken($settings->webhook_token);
        return $request
            ->post($settings->webhook_url, [
                'event' => 'prumo.message', 'version' => '1.0', 'message_id' => $message->id,
                'channel' => $message->channel, 'type' => $message->type, 'recipient' => $this->normalizePhone($message->recipient),
                'body' => $message->message, 'company_id' => $message->company_id, 'client_id' => $message->client_id,
                'appointment_id' => $message->appointment_id, 'context' => $message->context ?? [],
            ]);
    }

    private function sendHttpApi(AutomationSetting $settings, MessageOutbox $message)
    {
        $url = $this->endpoint($settings->webhook_url, $settings->api_send_path);
        if (! $this->isSafeHttpsUrl($url)) throw new \RuntimeException('Endpoint de envio não permitido.');
        $payload = [
            $settings->api_phone_field ?: 'number' => $this->normalizePhone($message->recipient),
            $settings->api_message_field ?: 'body' => $message->message,
            $settings->api_reference_field ?: 'externalKey' => 'prumo-'.$message->id,
        ];
        if ($settings->api_instance_id && $settings->api_instance_field) $payload[$settings->api_instance_field] = $settings->api_instance_id;
        return $this->authenticatedRequest($settings)->post($url, $payload);
    }

    private function sendOfficialApi(AutomationSetting $settings, MessageOutbox $message)
    {
        if (! $settings->official_phone_number_id) throw new \RuntimeException('Identificador do número não configurado.');
        $url = rtrim($settings->webhook_url, '/').'/'.trim($settings->official_api_version ?: 'v23.0', '/').'/'.$settings->official_phone_number_id.'/messages';
        if (! $this->isSafeHttpsUrl($url)) throw new \RuntimeException('Endpoint oficial não permitido.');
        $template = $settings->official_templates[$message->type] ?? null;
        $payload = ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $this->normalizePhone($message->recipient)];
        if ($template) {
            $payload += ['type' => 'template', 'template' => [
                'name' => $template,
                'language' => ['code' => $settings->official_template_language ?: 'pt_BR'],
                'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $message->message]]]],
            ]];
        } else {
            $payload += ['type' => 'text', 'text' => ['preview_url' => false, 'body' => $message->message]];
        }
        return Http::acceptJson()->asJson()->withoutRedirecting()->timeout(12)->retry(2, 250)->withToken((string) $settings->webhook_token)->post($url, $payload);
    }

    private function authenticatedRequest(AutomationSetting $settings)
    {
        $request = Http::acceptJson()->asJson()->withoutRedirecting()->timeout(12)->retry(2, 250);
        if (! $settings->webhook_token || $settings->api_auth_type === 'none') return $request;
        if ($settings->api_auth_type === 'header') return $request->withHeaders([$settings->api_auth_header ?: 'X-API-Key' => $settings->webhook_token]);
        return $request->withToken($settings->webhook_token);
    }

    private function endpoint(string $base, ?string $path): string
    {
        return $path ? rtrim($base, '/').'/'.ltrim($path, '/') : $base;
    }

    private function isSafeHttpsUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return false;
        if (isset($parts['port']) && ((int)$parts['port'] < 1 || (int)$parts['port'] > 65535)) return false;
        $host = strtolower(trim((string)$parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal') || str_ends_with($host, '.home.arpa')) return false;

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            foreach ((gethostbynamel($host) ?: []) as $ip) $ips[] = $ip;
            if (function_exists('dns_get_record')) {
                foreach ((dns_get_record($host, DNS_AAAA) ?: []) as $record) {
                    if (! empty($record['ipv6'])) $ips[] = $record['ipv6'];
                }
            }
        }
        foreach (array_unique($ips) as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
        }
        return true;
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
