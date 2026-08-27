<?php

namespace App\Http\Controllers;

use App\Models\SaasBillingEvent;
use App\Models\SaasCheckout;
use App\Models\SaasPaymentWebhook;
use App\Services\MercadoPagoPaymentGateway;
use App\Services\SaasBillingService;
use App\Services\SaasBillingSettingsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, MercadoPagoPaymentGateway $gateway, SaasBillingService $billing, SaasBillingSettingsService $settings): Response
    {
        $dataId = (string) ($request->query('data.id') ?: data_get($request->all(), 'data.id', ''));
        if (! $this->validSignature($request, $dataId, $settings)) {
            return response('invalid signature', 401);
        }

        $eventId = (string) ($request->input('id') ?: $request->header('x-request-id') ?: hash('sha256', $request->getContent()));
        $eventType = (string) $request->input('type');
        $event = SaasPaymentWebhook::firstOrCreate(
            ['gateway'=>'mercadopago','event_id'=>$eventId],
            ['event_type'=>$eventType,'resource_id'=>$dataId,'payload'=>$this->auditPayload($request),'status'=>'received']
        );
        if (! $event->wasRecentlyCreated && $event->status === 'processed') return response('ok', 200);
        if ($dataId === '') {
            $event->update(['status'=>'ignored','error'=>'Identificador remoto ausente.','processed_at'=>now()]);
            return response('ok', 200);
        }

        try {
            match ($eventType) {
                'payment' => $this->processPayment($gateway, $billing, $dataId, $event),
                'subscription_preapproval' => $this->processSubscription($gateway, $billing, $dataId, $event),
                'subscription_authorized_payment' => $this->processAuthorizedPayment($gateway, $billing, $dataId, $event),
                default => $event->update(['status'=>'ignored','processed_at'=>now()]),
            };
        } catch (Throwable $e) {
            Log::error('Mercado Pago webhook falhou', ['event_id'=>$eventId,'event_type'=>$eventType,'resource_id'=>$dataId,'exception'=>$e]);
            $event->update(['status'=>'error','error'=>mb_substr($e->getMessage(),0,2000)]);
            return response('temporary error', 500);
        }

        return response('ok', 200);
    }

    private function processPayment(MercadoPagoPaymentGateway $gateway, SaasBillingService $billing, string $dataId, SaasPaymentWebhook $event): void
    {
        $payment = $gateway->getPayment($dataId);
        DB::transaction(function () use ($payment, $dataId, $event, $billing) {
            $externalReference = (string) ($payment['external_reference'] ?? data_get($payment, 'metadata.checkout_id', ''));
            $checkout = ctype_digit($externalReference) ? SaasCheckout::lockForUpdate()->find((int)$externalReference) : null;
            if (! $checkout) {
                $event->update(['status'=>'ignored','error'=>'Pagamento local não encontrado.','processed_at'=>now()]);
                return;
            }

            $paidAmount = (float) ($payment['transaction_amount'] ?? -1);
            $currency = strtoupper((string) ($payment['currency_id'] ?? ''));
            if ($currency !== 'BRL' || (int) round($paidAmount * 100) !== (int) round((float) $checkout->amount * 100)) {
                $event->update(['status'=>'rejected','error'=>'Pagamento divergente da transação local (valor ou moeda).','processed_at'=>now()]);
                return;
            }

            $status = (string) ($payment['status'] ?? 'pending');
            $localStatus = match ($status) {
                'approved' => 'paid',
                'rejected', 'cancelled' => 'failed',
                'refunded', 'charged_back' => 'refunded',
                default => 'pending',
            };
            $metadata = array_merge($checkout->metadata ?? [], [
                'payment_id'=>$dataId,
                'payment_status'=>$status,
                'payment_status_detail'=>$payment['status_detail'] ?? null,
                'payment_method_id'=>$payment['payment_method_id'] ?? null,
            ]);
            $checkout->update([
                'status'=>$localStatus,
                'paid_at'=>$status === 'approved' ? ($checkout->paid_at ?? now()) : $checkout->paid_at,
                'metadata'=>$metadata,
            ]);

            SaasBillingEvent::firstOrCreate(
                ['company_id'=>$checkout->company_id,'reference'=>'mercadopago:'.$dataId],
                ['type'=>'subscription_payment','amount'=>$checkout->amount,'status'=>$localStatus,'metadata'=>$metadata,'occurred_at'=>now()]
            );

            if ($status === 'approved' && $checkout->gateway !== 'mercadopago_subscription') {
                $billing->applyCheckoutPayment($checkout->fresh(), $payment);
            }
            $event->update(['status'=>'processed','processed_at'=>now()]);
        });
    }

    private function processSubscription(MercadoPagoPaymentGateway $gateway, SaasBillingService $billing, string $dataId, SaasPaymentWebhook $event): void
    {
        $subscription = $gateway->getSubscription($dataId);
        $local = $billing->processSubscriptionUpdate($subscription);
        $event->update([
            'status'=>$local ? 'processed' : 'ignored',
            'error'=>$local ? null : 'Assinatura local não encontrada.',
            'processed_at'=>now(),
        ]);
    }

    private function processAuthorizedPayment(MercadoPagoPaymentGateway $gateway, SaasBillingService $billing, string $dataId, SaasPaymentWebhook $event): void
    {
        $authorizedPayment = $gateway->getAuthorizedPayment($dataId);
        $preapprovalId = (string) ($authorizedPayment['preapproval_id'] ?? '');

        // Os webhooks do Mercado Pago não têm ordem garantida. Sincronize primeiro
        // a assinatura para que uma fatura recebida antes de subscription_preapproval
        // ainda consiga encontrar a empresa/plano locais com segurança.
        if ($preapprovalId !== '') {
            $billing->processSubscriptionUpdate($gateway->getSubscription($preapprovalId));
        }

        $invoice = $billing->processAuthorizedPayment($authorizedPayment);
        $event->update([
            'status'=>$invoice ? 'processed' : 'ignored',
            'error'=>$invoice ? null : 'Fatura recorrente local não encontrada ou divergente.',
            'processed_at'=>now(),
        ]);
    }


    private function auditPayload(Request $request): array
    {
        return array_filter([
            'id' => $request->input('id'),
            'type' => $request->input('type'),
            'action' => $request->input('action'),
            'api_version' => $request->input('api_version'),
            'date_created' => $request->input('date_created'),
            'live_mode' => $request->input('live_mode'),
            'data' => ['id' => data_get($request->all(), 'data.id')],
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function validSignature(Request $request, string $dataId, SaasBillingSettingsService $settings): bool
    {
        $secret = $settings->webhookSecret();
        if ($secret === '') return false;
        $parts = [];
        foreach (explode(',', (string)$request->header('x-signature')) as $part) {
            [$key,$value] = array_pad(explode('=', trim($part), 2),2,null);
            if ($key && $value) $parts[$key] = $value;
        }
        $ts = $parts['ts'] ?? null; $v1 = $parts['v1'] ?? null;
        if (! $ts || ! $v1 || ! ctype_digit((string)$ts)) return false;
        $timestamp = (int) $ts;
        if ($timestamp > 9999999999) $timestamp = (int) floor($timestamp / 1000);
        $tolerance = $settings->webhookToleranceSeconds();
        if (abs(time() - $timestamp) > $tolerance) return false;
        $manifest = '';
        if ($dataId !== '') $manifest .= 'id:'.strtolower($dataId).';';
        if ($requestId = $request->header('x-request-id')) $manifest .= 'request-id:'.$requestId.';';
        $manifest .= 'ts:'.$ts.';';
        return hash_equals($v1, hash_hmac('sha256', $manifest, $secret));
    }
}
