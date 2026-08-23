<?php

namespace App\Http\Controllers;

use App\Models\CompanySubscription;
use App\Models\SaasBillingEvent;
use App\Models\SaasCheckout;
use App\Models\SaasPaymentWebhook;
use App\Models\SaasPlanChangeRequest;
use App\Services\MercadoPagoPaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, MercadoPagoPaymentGateway $gateway): Response
    {
        $dataId = (string) ($request->query('data.id') ?: data_get($request->all(), 'data.id', ''));
        if (! $this->validSignature($request, $dataId)) {
            return response('invalid signature', 401);
        }

        $eventId = (string) ($request->input('id') ?: $request->header('x-request-id') ?: hash('sha256', $request->getContent()));
        $event = SaasPaymentWebhook::firstOrCreate(
            ['gateway'=>'mercadopago','event_id'=>$eventId],
            ['event_type'=>(string)$request->input('type'),'resource_id'=>$dataId,'payload'=>$request->all(),'status'=>'received']
        );
        if (! $event->wasRecentlyCreated && $event->status === 'processed') {
            return response('ok', 200);
        }
        if ($request->input('type') !== 'payment' || $dataId === '') {
            $event->update(['status'=>'ignored','processed_at'=>now()]);
            return response('ok', 200);
        }

        try {
            $payment = $gateway->getPayment($dataId);
            DB::transaction(function () use ($payment, $dataId, $event) {
                $externalReference = (string) ($payment['external_reference'] ?? data_get($payment, 'metadata.checkout_id', ''));
                $checkout = ctype_digit($externalReference)
                    ? SaasCheckout::lockForUpdate()->find((int)$externalReference)
                    : null;
                if (! $checkout) {
                    $event->update(['status'=>'ignored','error'=>'Pagamento local não encontrado.','processed_at'=>now()]);
                    return;
                }

                $paidAmount = (float) ($payment['transaction_amount'] ?? -1);
                $currency = strtoupper((string) ($payment['currency_id'] ?? ''));
                if ($currency !== 'BRL' || (int) round($paidAmount * 100) !== (int) round((float) $checkout->amount * 100)) {
                    $event->update([
                        'status'=>'rejected',
                        'error'=>'Pagamento divergente da transação local (valor ou moeda).',
                        'processed_at'=>now(),
                    ]);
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

                if ($status === 'approved') {
                    $subscription = CompanySubscription::firstOrNew(['company_id'=>$checkout->company_id]);
                    $subscription->fill([
                        'saas_plan_id'=>$checkout->saas_plan_id,
                        'status'=>'active',
                        'started_at'=>$subscription->started_at ?? now(),
                        'trial_ends_at'=>null,
                        'current_period_start'=>now(),
                        'current_period_end'=>now()->addMonth(),
                        'grace_until'=>null,
                        'suspended_at'=>null,
                        'cancelled_at'=>null,
                    ])->save();
                    SaasPlanChangeRequest::where('company_id',$checkout->company_id)->where('status','pending')->get()->each(function ($change) use ($checkout) {
                        $change->update([
                            'status'=>(int)$change->requested_plan_id === (int)$checkout->saas_plan_id ? 'approved' : 'superseded',
                            'reviewed_at'=>now(),
                        ]);
                    });
                }
                $event->update(['status'=>'processed','processed_at'=>now()]);
            });
        } catch (Throwable $e) {
            Log::error('Mercado Pago webhook falhou', ['event_id'=>$eventId,'resource_id'=>$dataId,'exception'=>$e]);
            $event->update(['status'=>'error','error'=>mb_substr($e->getMessage(),0,2000)]);
            return response('temporary error', 500);
        }
        return response('ok', 200);
    }

    private function validSignature(Request $request, string $dataId): bool
    {
        $secret = (string) config('services.mercadopago.webhook_secret');
        if ($secret === '') return false;
        $parts = [];
        foreach (explode(',', (string)$request->header('x-signature')) as $part) {
            [$key,$value] = array_pad(explode('=', trim($part), 2),2,null);
            if ($key && $value) $parts[$key] = $value;
        }
        $ts = $parts['ts'] ?? null; $v1 = $parts['v1'] ?? null;
        if (! $ts || ! $v1) return false;
        if (! ctype_digit((string) $ts)) return false;
        $timestamp = (int) $ts;
        if ($timestamp > 9999999999) $timestamp = (int) floor($timestamp / 1000);
        $tolerance = max(30, (int) config('services.mercadopago.webhook_tolerance_seconds', 300));
        if (abs(time() - $timestamp) > $tolerance) return false;
        $manifest = '';
        if ($dataId !== '') $manifest .= 'id:'.strtolower($dataId).';';
        if ($requestId = $request->header('x-request-id')) $manifest .= 'request-id:'.$requestId.';';
        $manifest .= 'ts:'.$ts.';';
        return hash_equals($v1, hash_hmac('sha256', $manifest, $secret));
    }
}
