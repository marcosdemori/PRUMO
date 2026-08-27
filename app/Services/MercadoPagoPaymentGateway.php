<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPagoPaymentGateway implements PaymentGateway
{
    public function __construct(private readonly SaasBillingSettingsService $settings) {}
    public function createCheckout(array $data): array
    {
        $response = $this->client()->post('https://api.mercadopago.com/checkout/preferences', [
            'items' => [[
                'id' => (string) $data['plan_id'],
                'title' => 'PRUMO - '.$data['plan_name'],
                'quantity' => 1,
                'currency_id' => 'BRL',
                'unit_price' => (float) $data['amount'],
            ]],
            'payer' => array_filter(['email' => $data['payer_email'] ?? null]),
            'external_reference' => (string) $data['external_reference'],
            'notification_url' => route('payments.mercadopago.webhook'),
            'back_urls' => [
                'success' => route('account.plan', ['payment' => 'success']),
                'pending' => route('account.plan', ['payment' => 'pending']),
                'failure' => route('account.plan', ['payment' => 'failure']),
            ],
            'auto_return' => 'approved',
            'metadata' => [
                'checkout_id' => (string) $data['external_reference'],
                'company_id' => (string) $data['company_id'],
                'plan_id' => (string) $data['plan_id'],
                'invoice_id' => isset($data['invoice_id']) ? (string) $data['invoice_id'] : null,
            ],
        ]);

        $body = $this->successful($response, 'Mercado Pago recusou a criação do pagamento online');
        return [
            'id' => (string) ($body['id'] ?? ''),
            'status' => 'pending',
            'url' => $this->trustedCheckoutUrl($body['init_point'] ?? null),
            'sandbox_url' => $this->trustedCheckoutUrl($body['sandbox_init_point'] ?? null),
            'raw' => $body,
        ];
    }

    public function createSubscription(array $data): array
    {
        $response = $this->client()->post('https://api.mercadopago.com/preapproval', [
            'reason' => 'PRUMO - '.$data['plan_name'],
            'external_reference' => (string) $data['external_reference'],
            'payer_email' => (string) $data['payer_email'],
            'auto_recurring' => array_filter([
                'frequency' => 1,
                'frequency_type' => 'months',
                'transaction_amount' => round((float) $data['amount'], 2),
                'currency_id' => 'BRL',
                'start_date' => $data['start_date'] ?? null,
            ]),
            'back_url' => route('account.plan', ['subscription' => 'return']),
            'status' => 'pending',
        ]);

        $body = $this->successful($response, 'Mercado Pago recusou a criação da assinatura recorrente');
        return [
            'id' => (string) ($body['id'] ?? ''),
            'status' => (string) ($body['status'] ?? 'pending'),
            'url' => $this->trustedCheckoutUrl($body['init_point'] ?? null),
            'next_payment_date' => $body['next_payment_date'] ?? null,
            'raw' => $body,
        ];
    }

    public function getSubscription(string $subscriptionId): array
    {
        $response = $this->client()->get('https://api.mercadopago.com/preapproval/'.rawurlencode($subscriptionId));
        return $this->successful($response, 'Não foi possível consultar a assinatura recorrente do Mercado Pago');
    }

    public function updateSubscription(string $subscriptionId, array $data): array
    {
        $response = $this->client()->put('https://api.mercadopago.com/preapproval/'.rawurlencode($subscriptionId), $data);
        return $this->successful($response, 'Não foi possível atualizar a assinatura recorrente do Mercado Pago');
    }

    public function getAuthorizedPayment(string $authorizedPaymentId): array
    {
        $response = $this->client()->get('https://api.mercadopago.com/authorized_payments/'.rawurlencode($authorizedPaymentId));
        return $this->successful($response, 'Não foi possível consultar a fatura recorrente do Mercado Pago');
    }

    public function getPayment(string $paymentId): array
    {
        return $this->getPaymentWithToken($paymentId, $this->settings->accessToken());
    }

    public function testConnection(): array
    {
        $response = $this->client()->get('https://api.mercadopago.com/users/me');
        $body = $this->successful($response, 'Não foi possível autenticar no Mercado Pago');
        return [
            'id' => $body['id'] ?? null,
            'nickname' => $body['nickname'] ?? null,
            'email' => $body['email'] ?? null,
        ];
    }

    public function createMerchantPix(array $data, string $accessToken, string $idempotencyKey): array
    {
        $token = trim($accessToken);
        if ($token === '') throw new RuntimeException('Chave de acesso do Mercado Pago da barbearia não configurada.');

        $response = Http::acceptJson()->asJson()->withToken($token)
            ->withHeaders(['X-Idempotency-Key' => $idempotencyKey])
            ->timeout(20)->retry(2, 300, throw: false)
            ->post('https://api.mercadopago.com/v1/payments', [
                'transaction_amount' => round((float) $data['amount'], 2),
                'description' => (string) $data['description'],
                'payment_method_id' => 'pix',
                'external_reference' => (string) $data['external_reference'],
                'payer' => ['email' => (string) $data['payer_email']],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Mercado Pago recusou a cobrança PIX (HTTP '.$response->status().').');
        }
        return (array) $response->json();
    }

    public function getPaymentWithToken(string $paymentId, string $accessToken): array
    {
        $token = trim($accessToken);
        if ($token === '') throw new RuntimeException('Chave de acesso do Mercado Pago não configurada.');
        $response = Http::acceptJson()->withToken($token)->timeout(20)->retry(2, 300, throw: false)
            ->get('https://api.mercadopago.com/v1/payments/'.rawurlencode($paymentId));
        if (! $response->successful()) {
            throw new RuntimeException('Não foi possível consultar o pagamento Mercado Pago (HTTP '.$response->status().').');
        }
        return (array) $response->json();
    }

    private function client()
    {
        $token = $this->settings->accessToken();
        if ($token === '') throw new RuntimeException('Chave de acesso do Mercado Pago das assinaturas não configurada.');
        return Http::acceptJson()->asJson()->withToken($token)->timeout(20)->retry(2, 300, throw: false);
    }

    private function trustedCheckoutUrl(mixed $value): ?string
    {
        $url = trim((string) $value);
        if ($url === '') return null;
        $parts = parse_url($url);
        $scheme = mb_strtolower((string) ($parts['scheme'] ?? ''));
        $host = mb_strtolower((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '') return null;
        $trusted = $host === 'mercadopago.com' || $host === 'mercadopago.com.br'
            || str_ends_with($host, '.mercadopago.com') || str_ends_with($host, '.mercadopago.com.br');
        return $trusted ? $url : null;
    }

    private function successful($response, string $message): array
    {
        if (! $response->successful()) {
            throw new RuntimeException($message.' (HTTP '.$response->status().').');
        }
        return (array) $response->json();
    }
}
