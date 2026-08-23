<?php

namespace App\Services;

use App\Models\CompanyPaymentSetting;
use App\Models\MerchantPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MerchantPixService
{
    public function __construct(
        private readonly MercadoPagoPaymentGateway $mercadoPago,
        private readonly OrderService $orders,
        private readonly CashRegisterService $cashRegisters,
    ) {}

    public function create(Order $order, User $user): MerchantPaymentRequest
    {
        $this->assertOrder($order, $user, true);
        if (! $this->cashRegisters->current($user)) {
            throw ValidationException::withMessages(['cash_register' => 'Abra o caixa antes de gerar uma cobrança PIX.']);
        }
        $setting = CompanyPaymentSetting::where('company_id', $order->company_id)->first();
        if (! $setting?->mercadopago_pix_enabled || blank($setting->mercadopago_access_token)) {
            throw ValidationException::withMessages(['pix' => 'Ative o PIX Mercado Pago nas configurações da barbearia.']);
        }
        $order->loadMissing('client');
        if (blank($order->client?->email)) {
            throw ValidationException::withMessages(['pix' => 'Informe o e-mail do cliente antes de gerar a cobrança PIX.']);
        }
        if ((float) $order->total <= 0) {
            throw ValidationException::withMessages(['pix' => 'A comanda precisa ter valor maior que zero.']);
        }

        $request = MerchantPaymentRequest::where('company_id', $order->company_id)->where('order_id', $order->id)
            ->where('status', 'pending')->where('amount', $order->total)->where('created_at', '>=', now()->subMinutes(30))
            ->latest('id')->first();

        if (! $request) {
            $uuid = (string) Str::uuid();
            $request = MerchantPaymentRequest::create([
                'company_id' => $order->company_id,
                'order_id' => $order->id,
                'provider' => 'mercadopago',
                'idempotency_key' => $uuid,
                'external_reference' => 'prumo-order-'.$order->company_id.'-'.$order->id.'-'.$uuid,
                'amount' => $order->total,
                'status' => 'pending',
            ]);
        }

        if (! $request->provider_payment_id || blank($request->qr_code)) {
            $payment = $this->mercadoPago->createMerchantPix([
                'amount' => (float) $request->amount,
                'description' => 'PRUMO - Comanda #'.$order->id,
                'external_reference' => $request->external_reference,
                'payer_email' => $order->client->email,
            ], (string) $setting->mercadopago_access_token, $request->idempotency_key);
            $transaction = data_get($payment, 'point_of_interaction.transaction_data', []);
            $qrBase64 = $transaction['qr_code_base64'] ?? null;
            if (is_string($qrBase64) && str_contains($qrBase64, ',')) $qrBase64 = substr($qrBase64, strpos($qrBase64, ',') + 1);
            $request->forceFill([
                'provider_payment_id' => (string) ($payment['id'] ?? ''),
                'provider_status' => (string) ($payment['status'] ?? 'pending'),
                'status' => $this->localStatus((string) ($payment['status'] ?? 'pending')),
                'qr_code' => $transaction['qr_code'] ?? null,
                'qr_code_base64' => $qrBase64,
                'ticket_url' => $transaction['ticket_url'] ?? null,
                'expires_at' => ! empty($payment['date_of_expiration']) ? $payment['date_of_expiration'] : now()->addMinutes(30),
                'last_checked_at' => now(),
            ])->save();
        }

        return $request->fresh();
    }

    public function confirm(Order $order, MerchantPaymentRequest $request, User $user): array
    {
        $this->assertOrder($order, $user, false);
        abort_unless($request->company_id === $order->company_id && $request->order_id === $order->id, 404);
        $setting = CompanyPaymentSetting::where('company_id', $order->company_id)->first();
        if (! $setting?->mercadopago_pix_enabled || blank($setting->mercadopago_access_token)) {
            throw ValidationException::withMessages(['pix' => 'A integração PIX desta barbearia está desativada.']);
        }
        if (blank($request->provider_payment_id)) {
            throw ValidationException::withMessages(['pix' => 'A cobrança ainda não foi criada no Mercado Pago. Gere novamente.']);
        }

        $payment = $this->mercadoPago->getPaymentWithToken($request->provider_payment_id, (string) $setting->mercadopago_access_token);
        $providerStatus = (string) ($payment['status'] ?? 'pending');
        $amount = round((float) ($payment['transaction_amount'] ?? 0), 2);
        $currency = strtoupper((string) ($payment['currency_id'] ?? 'BRL'));
        $reference = (string) ($payment['external_reference'] ?? '');
        if ($reference !== $request->external_reference || abs($amount - (float) $request->amount) > 0.009 || $currency !== 'BRL') {
            $request->update(['status' => 'error', 'provider_status' => $providerStatus, 'last_checked_at' => now()]);
            throw ValidationException::withMessages(['pix' => 'A cobrança retornada pelo Mercado Pago não corresponde a esta comanda.']);
        }

        $request->update(['status' => $this->localStatus($providerStatus), 'provider_status' => $providerStatus, 'last_checked_at' => now()]);
        if ($providerStatus !== 'approved') {
            return ['approved' => false, 'status' => $providerStatus, 'request' => $request->fresh()];
        }

        $order->refresh();
        if ($order->status === 'closed') {
            $registered = Payment::where('order_id', $order->id)->where('reference', 'MP '.$request->provider_payment_id)->exists();
            return ['approved' => $registered, 'status' => 'approved', 'request' => $request->fresh()];
        }
        if (abs((float) $order->total - (float) $request->amount) > 0.009) {
            throw ValidationException::withMessages(['pix' => 'A comanda mudou depois da geração do PIX. Cancele esta cobrança e gere outra com o valor atualizado.']);
        }

        $this->orders->finalize($order, [[
            'method' => 'pix',
            'amount' => (float) $request->amount,
            'reference' => 'MP '.$request->provider_payment_id,
        ]], $user);
        $request->update(['status' => 'approved']);
        return ['approved' => true, 'status' => 'approved', 'request' => $request->fresh()];
    }

    private function assertOrder(Order $order, User $user, bool $requireOpen): void
    {
        abort_unless($order->company_id === $user->company_id, 404);
        if ($requireOpen && $order->status !== 'open') throw ValidationException::withMessages(['pix' => 'A comanda não está aberta para cobrança.']);
    }

    private function localStatus(string $status): string
    {
        return match ($status) {
            'approved' => 'approved',
            'rejected' => 'rejected',
            'cancelled' => 'cancelled',
            'refunded', 'charged_back' => 'cancelled',
            default => 'pending',
        };
    }
}
