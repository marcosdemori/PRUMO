<?php

namespace App\Services;

use App\Models\SaasBillingSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SaasBillingSettingsService
{
    public function stored(): ?SaasBillingSetting
    {
        try {
            if (! Schema::hasTable('saas_billing_settings')) return null;
            return SaasBillingSetting::query()->find(1);
        } catch (Throwable) {
            return null;
        }
    }

    public function editable(): SaasBillingSetting
    {
        if (! Schema::hasTable('saas_billing_settings')) {
            throw new \RuntimeException('A atualização necessária para configurar as cobranças ainda não foi aplicada no servidor.');
        }
        $setting = SaasBillingSetting::query()->find(1);
        if ($setting) return $setting;

        $setting = new SaasBillingSetting();
        $setting->forceFill(['id'=>1]);
        $setting->save();
        return $setting;
    }

    public function mercadoPagoEnabled(): bool
    {
        $setting = $this->stored();
        return $setting?->mercadopago_enabled ?? (bool) config('services.mercadopago.enabled', false);
    }

    public function recurringEnabled(): bool
    {
        $setting = $this->stored();
        return $setting?->recurring_enabled ?? (bool) config('prumo.saas_recurring_enabled', true);
    }

    public function accessToken(): string
    {
        $stored = trim((string) ($this->stored()?->mercadopago_access_token ?? ''));
        return $stored !== '' ? $stored : trim((string) config('services.mercadopago.access_token', ''));
    }

    public function webhookSecret(): string
    {
        $stored = trim((string) ($this->stored()?->mercadopago_webhook_secret ?? ''));
        return $stored !== '' ? $stored : trim((string) config('services.mercadopago.webhook_secret', ''));
    }

    public function webhookToleranceSeconds(): int
    {
        $value = $this->stored()?->webhook_tolerance_seconds ?? (int) config('services.mercadopago.webhook_tolerance_seconds', 300);
        return min(3600, max(30, (int) $value));
    }

    public function invoiceLeadDays(): int
    {
        $value = $this->stored()?->invoice_lead_days ?? (int) config('prumo.saas_invoice_lead_days', 7);
        return min(30, max(1, (int) $value));
    }

    public function graceDays(): int
    {
        $value = $this->stored()?->grace_days ?? (int) config('prumo.saas_grace_days', 10);
        return min(60, max(1, (int) $value));
    }

    public function credentialsConfigured(): bool
    {
        return $this->accessToken() !== '';
    }

    public function webhookConfigured(): bool
    {
        return $this->webhookSecret() !== '';
    }

    public function effective(): array
    {
        $stored = $this->stored();
        $dbToken = trim((string) ($stored?->mercadopago_access_token ?? ''));
        $dbSecret = trim((string) ($stored?->mercadopago_webhook_secret ?? ''));

        return [
            'mercadopago_enabled' => $this->mercadoPagoEnabled(),
            'recurring_enabled' => $this->recurringEnabled(),
            'access_token_configured' => $this->credentialsConfigured(),
            'access_token_source' => $dbToken !== '' ? 'Painel PRUMO' : (trim((string) config('services.mercadopago.access_token', '')) !== '' ? 'Configuração do servidor' : 'Não configurado'),
            'access_token_hint' => $this->maskSecret($this->accessToken()),
            'webhook_secret_configured' => $this->webhookConfigured(),
            'webhook_secret_source' => $dbSecret !== '' ? 'Painel PRUMO' : (trim((string) config('services.mercadopago.webhook_secret', '')) !== '' ? 'Configuração do servidor' : 'Não configurado'),
            'webhook_tolerance_seconds' => $this->webhookToleranceSeconds(),
            'invoice_lead_days' => $this->invoiceLeadDays(),
            'grace_days' => $this->graceDays(),
            'stored' => $stored,
        ];
    }

    public function update(array $data): SaasBillingSetting
    {
        $setting = $this->editable();
        $setting->fill([
            'mercadopago_enabled' => (bool) $data['mercadopago_enabled'],
            'recurring_enabled' => (bool) $data['recurring_enabled'],
            'webhook_tolerance_seconds' => (int) $data['webhook_tolerance_seconds'],
            'invoice_lead_days' => (int) $data['invoice_lead_days'],
            'grace_days' => (int) $data['grace_days'],
        ]);

        if (! empty($data['clear_access_token'])) {
            $setting->mercadopago_access_token = null;
        } elseif (trim((string) ($data['mercadopago_access_token'] ?? '')) !== '') {
            $setting->mercadopago_access_token = trim((string) $data['mercadopago_access_token']);
        }

        if (! empty($data['clear_webhook_secret'])) {
            $setting->mercadopago_webhook_secret = null;
        } elseif (trim((string) ($data['mercadopago_webhook_secret'] ?? '')) !== '') {
            $setting->mercadopago_webhook_secret = trim((string) $data['mercadopago_webhook_secret']);
        }

        $setting->save();
        return $setting->fresh();
    }

    public function recordConnectionTest(bool $ok, string $message): void
    {
        try {
            $this->editable()->forceFill([
                'last_connection_test_at' => now(),
                'last_connection_test_status' => $ok ? 'ok' : 'error',
                'last_connection_test_message' => mb_substr($message, 0, 500),
            ])->save();
        } catch (Throwable) {
        }
    }

    public function recordMonitorRun(string $status, array $summary): void
    {
        try {
            $this->editable()->forceFill([
                'last_monitor_run_at' => now(),
                'last_monitor_status' => $status,
                'last_monitor_summary' => $summary,
            ])->save();
        } catch (Throwable) {
        }
    }

    private function maskSecret(string $value): string
    {
        if ($value === '') return 'Não configurada';
        $length = mb_strlen($value);
        if ($length <= 8) return '••••••••';
        return mb_substr($value, 0, 4).'••••••••'.mb_substr($value, -4);
    }
}
