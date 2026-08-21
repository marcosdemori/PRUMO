<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPagoPaymentGateway implements PaymentGateway
{
    public function createCheckout(array $data): array
    {
        $token = (string) config('services.mercadopago.access_token');
        if ($token === '') {
            throw new RuntimeException('MERCADOPAGO_ACCESS_TOKEN não configurado.');
        }

        $response = Http::acceptJson()->withToken($token)->timeout(20)->retry(2, 300)->post(
            'https://api.mercadopago.com/checkout/preferences',
            [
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
                ],
            ]
        );

        if (! $response->successful()) {
            throw new RuntimeException('Mercado Pago recusou a criação do checkout (HTTP '.$response->status().').');
        }

        $body = $response->json();
        return [
            'id' => (string) ($body['id'] ?? ''),
            'status' => 'pending',
            'url' => $body['init_point'] ?? null,
            'sandbox_url' => $body['sandbox_init_point'] ?? null,
            'raw' => $body,
        ];
    }

    public function getPayment(string $paymentId): array
    {
        $token = (string) config('services.mercadopago.access_token');
        $response = Http::acceptJson()->withToken($token)->timeout(20)->retry(2, 300)
            ->get('https://api.mercadopago.com/v1/payments/'.rawurlencode($paymentId));
        if (! $response->successful()) {
            throw new RuntimeException('Não foi possível consultar o pagamento Mercado Pago (HTTP '.$response->status().').');
        }
        return $response->json();
    }
}
