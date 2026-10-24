<?php

namespace App\Services;

use App\Models\CompanySubscription;
use App\Models\SaasBillingEvent;
use App\Models\SaasCheckout;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\SaasPlanChangeRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaasBillingService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly SaasNotificationService $notifications,
        private readonly SaasBillingSettingsService $settings,
    ) {}

    public function runCycle(): array
    {
        $result = ['invoices_created'=>0, 'past_due'=>0, 'suspended'=>0];

        CompanySubscription::query()->with('plan')->orderBy('id')->chunkById(100, function ($subscriptions) use (&$result) {
            foreach ($subscriptions as $subscription) {
                $cycle = $this->syncLifecycle($subscription);
                foreach ($result as $key => $value) $result[$key] += $cycle[$key] ?? 0;
            }
        });

        return $result;
    }

    public function recurringCheckout(CompanySubscription $subscription): ?SaasCheckout
    {
        if (! $subscription->gateway_subscription_id) return null;

        return SaasCheckout::with('plan')
            ->where('company_id', $subscription->company_id)
            ->where('gateway', 'mercadopago_subscription')
            ->where('external_id', $subscription->gateway_subscription_id)
            ->latest('id')
            ->first();
    }

    public function pendingRecurringCheckout(int $companyId): ?SaasCheckout
    {
        return SaasCheckout::with('plan')
            ->where('company_id', $companyId)
            ->where('gateway', 'mercadopago_subscription')
            ->whereIn('status', ['creating','pending','authorized'])
            ->whereNull('paid_at')
            ->latest('id')
            ->first();
    }

    public function startRecurringSubscription(int $companyId, SaasPlan $plan, User $user): SaasCheckout
    {
        if (! $this->settings->mercadoPagoEnabled()) {
            throw ValidationException::withMessages(['checkout'=>'A cobrança online do SaaS está desativada no Financeiro SaaS.']);
        }
        if (! $this->settings->recurringEnabled()) {
            throw ValidationException::withMessages(['checkout'=>'Novas renovações automáticas estão desativadas no Financeiro SaaS.']);
        }
        if (! $this->settings->credentialsConfigured()) {
            throw ValidationException::withMessages(['checkout'=>'Configure e teste a chave de acesso do Mercado Pago no Financeiro SaaS antes de ativar renovação automática.']);
        }

        [$current, $checkout] = DB::transaction(function () use ($companyId, $plan) {
            $current = CompanySubscription::where('company_id', $companyId)->lockForUpdate()->first();
            if ($current?->billing_mode === 'recurring'
                && $current->gateway_subscription_status === 'authorized'
                && (int) $current->saas_plan_id === (int) $plan->id) {
                throw ValidationException::withMessages(['checkout'=>'A renovação automática já está ativa neste plano.']);
            }

            $pending = SaasCheckout::where('company_id', $companyId)
                ->where('gateway', 'mercadopago_subscription')
                ->whereIn('status', ['creating','pending','authorized'])
                ->whereNull('paid_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();
            if ($pending) {
                if ((int) $pending->saas_plan_id === (int) $plan->id && filled(data_get($pending->metadata, 'checkout_url'))) {
                    return [$current, $pending];
                }
                throw ValidationException::withMessages([
                    'checkout'=>'Já existe uma autorização de renovação automática em andamento. Conclua ou cancele a tentativa atual antes de iniciar outra.',
                ]);
            }

            $checkout = SaasCheckout::create([
                'company_id'=>$companyId,
                'saas_plan_id'=>$plan->id,
                'status'=>'creating',
                'gateway'=>'mercadopago_subscription',
                'amount'=>$plan->monthly_price,
                'metadata'=>array_filter([
                    'billing_mode'=>'recurring',
                    'replace_subscription_id'=>$current?->billing_mode === 'recurring' ? $current->gateway_subscription_id : null,
                ]),
            ]);
            SaasPlanChangeRequest::where('company_id',$companyId)->where('status','pending')
                ->update(['status'=>'superseded','reviewed_at'=>now()]);

            return [$current, $checkout];
        });

        // Uma tentativa pendente do mesmo plano pode ser reutilizada sem criar
        // uma segunda preapproval no Mercado Pago.
        if ($checkout->status !== 'creating') return $checkout;

        try {
            $data = $this->gateway->createSubscription([
                'company_id'=>$companyId,
                'plan_id'=>$plan->id,
                'plan_name'=>$plan->name,
                'amount'=>$plan->monthly_price,
                'external_reference'=>$checkout->id,
                'payer_email'=>$user->email,
                'start_date'=>$current?->current_period_end?->isFuture()
                    ? $current->current_period_end->toIso8601String()
                    : ($current?->trial_ends_at?->isFuture() ? $current->trial_ends_at->toIso8601String() : null),
            ]);
            $checkout->update([
                'status'=>$data['status'] ?? 'pending',
                'external_id'=>$data['id'] ?? null,
                'metadata'=>array_merge($checkout->metadata ?? [], [
                    'checkout_url'=>$data['url'] ?? null,
                    'next_payment_date'=>$data['next_payment_date'] ?? null,
                ]),
            ]);
        } catch (Throwable $e) {
            $checkout->update(['status'=>'failed','metadata'=>array_merge($checkout->metadata ?? [],['error'=>$e->getMessage()])]);
            throw $e;
        }

        return $checkout->fresh();
    }

    public function createInvoiceCheckout(SaasInvoice $invoice, User $user): SaasCheckout
    {
        abort_unless($invoice->company_id === $user->company_id, 404);
        if (! $this->settings->mercadoPagoEnabled()) {
            throw ValidationException::withMessages(['invoice'=>'O pagamento online do SaaS está temporariamente desativado.']);
        }
        if (! $this->settings->credentialsConfigured()) {
            throw ValidationException::withMessages(['invoice'=>'O Mercado Pago SaaS ainda não está configurado pela administração da plataforma.']);
        }
        if ($invoice->status === 'paid') {
            throw ValidationException::withMessages(['invoice'=>'Esta fatura já está paga.']);
        }

        $plan = $invoice->plan ?: CompanySubscription::with('plan')->where('company_id',$invoice->company_id)->first()?->plan;
        if (! $plan) throw ValidationException::withMessages(['invoice'=>'Não foi possível identificar o plano desta fatura.']);

        $recent = SaasCheckout::where('saas_invoice_id',$invoice->id)
            ->whereIn('status',['creating','pending'])->latest('id')->first();
        if ($recent && filled(data_get($recent->metadata,'checkout_url'))) return $recent;

        $checkout = SaasCheckout::create([
            'company_id'=>$invoice->company_id,
            'saas_plan_id'=>$plan->id,
            'saas_invoice_id'=>$invoice->id,
            'status'=>'creating',
            'gateway'=>$this->settings->mercadoPagoEnabled() ? 'mercadopago' : 'manual',
            'amount'=>$invoice->amount,
            'metadata'=>['billing_mode'=>'invoice'],
        ]);

        try {
            $data = $this->gateway->createCheckout([
                'company_id'=>$invoice->company_id,
                'plan_id'=>$plan->id,
                'plan_name'=>$plan->name,
                'amount'=>$invoice->amount,
                'invoice_id'=>$invoice->id,
                'external_reference'=>$checkout->id,
                'payer_email'=>$user->email,
            ]);
            $checkout->update([
                'status'=>$data['status'] ?? 'pending',
                'external_id'=>$data['id'] ?? null,
                'metadata'=>array_merge($checkout->metadata ?? [],[
                    'checkout_url'=>$data['url'] ?? null,
                    'sandbox_url'=>$data['sandbox_url'] ?? null,
                ]),
            ]);
        } catch (Throwable $e) {
            $checkout->update(['status'=>'failed','metadata'=>array_merge($checkout->metadata ?? [],['error'=>$e->getMessage()])]);
            throw $e;
        }

        return $checkout->fresh();
    }

    public function cancelRecurringSubscription(CompanySubscription $subscription, bool $pendingOnly = false): void
    {
        $pending = $this->pendingRecurringCheckout($subscription->company_id);
        $pendingRemoteId = $pending?->external_id ? (string) $pending->external_id : null;
        $activeRemoteId = $subscription->billing_mode === 'recurring' && $subscription->gateway_subscription_id
            ? (string) $subscription->gateway_subscription_id
            : null;

        $remoteIds = $pendingOnly
            ? collect([$pendingRemoteId])->filter()->unique()->values()
            : collect([$pendingRemoteId, $activeRemoteId])->filter()->unique()->values();

        if ($pendingOnly && ! $pending) {
            throw ValidationException::withMessages(['subscription'=>'Não existe autorização pendente para cancelar.']);
        }
        if (! $pendingOnly && $remoteIds->isEmpty() && ! $pending) {
            throw ValidationException::withMessages(['subscription'=>'Não existe renovação automática ou autorização pendente para cancelar.']);
        }

        // Primeiro confirma o cancelamento remoto. Só depois altera o estado local,
        // evitando declarar renovação cancelada quando o provedor recusou a operação.
        foreach ($remoteIds as $remoteId) {
            $this->gateway->updateSubscription($remoteId, ['status'=>'canceled']);
        }

        DB::transaction(function () use ($subscription, $pending, $remoteIds, $pendingOnly, $pendingRemoteId) {
            if ($pending && $pending->status !== 'paid') {
                $lockedPending = SaasCheckout::lockForUpdate()->find($pending->id);
                if ($lockedPending && $lockedPending->status !== 'paid') {
                    $lockedPending->forceFill([
                        'status'=>'failed',
                        'metadata'=>array_merge($lockedPending->metadata ?? [], [
                            'subscription_status'=>'canceled',
                            'cancelled_at'=>now()->toIso8601String(),
                        ]),
                    ])->save();
                }
            }

            $locked = CompanySubscription::lockForUpdate()->findOrFail($subscription->id);
            $pendingIsBoundSubscription = $pendingRemoteId && $locked->gateway_subscription_id === $pendingRemoteId;
            if ($locked->billing_mode === 'recurring' && (! $pendingOnly || $pendingIsBoundSubscription)) {
                $locked->forceFill([
                    'billing_mode'=>'manual',
                    'billing_gateway'=>null,
                    'gateway_subscription_id'=>null,
                    'gateway_subscription_status'=>'canceled',
                    'next_billing_at'=>null,
                    'last_billing_sync_at'=>now(),
                ])->save();
            }

            $referenceId = $remoteIds->implode(',') ?: 'checkout-'.$pending?->id;
            SaasBillingEvent::firstOrCreate(
                ['company_id'=>$locked->company_id,'reference'=>'subscription:'.$locked->id.':recurring-cancelled:'.$referenceId],
                ['type'=>'subscription_recurring_cancelled','status'=>'processed','metadata'=>['gateway_subscription_ids'=>$remoteIds->all(),'checkout_id'=>$pending?->id,'pending_only'=>$pendingOnly],'occurred_at'=>now()]
            );
        });
    }

    public function processSubscriptionUpdate(array $remote): ?CompanySubscription
    {
        $remoteId = (string) ($remote['id'] ?? '');
        if ($remoteId === '') return null;
        $externalReference = (string) ($remote['external_reference'] ?? '');
        $checkout = ctype_digit($externalReference)
            ? SaasCheckout::whereKey((int)$externalReference)->first()
            : SaasCheckout::where('gateway','mercadopago_subscription')->where('external_id',$remoteId)->latest('id')->first();

        if (! $checkout || $checkout->gateway !== 'mercadopago_subscription') return null;

        $status = strtolower((string) ($remote['status'] ?? 'pending'));
        if ($status === 'cancelled') $status = 'canceled';
        $nextPayment = $this->parseDateTime($remote['next_payment_date'] ?? null);
        $replaceSubscriptionId = data_get($checkout->metadata, 'replace_subscription_id');

        // Em troca de plano, nunca mantenha duas assinaturas recorrentes ativas.
        // Cancela a anterior antes de vincular a nova localmente; o plano só
        // muda após pagamento aprovado. A marca evita repetir o cancelamento.
        if ($status === 'authorized' && $replaceSubscriptionId && $replaceSubscriptionId !== $remoteId
            && ! data_get($checkout->metadata, 'replacement_completed_at')) {
            try {
                $this->gateway->updateSubscription((string) $replaceSubscriptionId, ['status'=>'canceled']);
                $checkout->forceFill([
                    'metadata'=>array_merge($checkout->metadata ?? [], [
                        'replacement_cancelled_subscription_id'=>(string) $replaceSubscriptionId,
                        'replacement_completed_at'=>now()->toIso8601String(),
                    ]),
                ])->save();
            } catch (Throwable $e) {
                try { $this->gateway->updateSubscription($remoteId, ['status'=>'canceled']); } catch (Throwable $rollbackError) { report($rollbackError); }
                $checkout->forceFill([
                    'status'=>'failed',
                    'metadata'=>array_merge($checkout->metadata ?? [], [
                        'subscription_status'=>'replacement_failed',
                        'replacement_error'=>$e->getMessage(),
                    ]),
                ])->save();
                throw $e;
            }
        }

        $subscription = DB::transaction(function () use ($checkout, $status, $remoteId, $nextPayment) {
            $lockedCheckout = SaasCheckout::lockForUpdate()->findOrFail($checkout->id);
            $subscription = CompanySubscription::lockForUpdate()->firstOrNew(['company_id'=>$lockedCheckout->company_id]);

            $lockedCheckout->forceFill([
                'status'=>$lockedCheckout->paid_at
                    ? 'paid'
                    : match($status){'authorized'=>'authorized','canceled','paused'=>'failed',default=>'pending'},
                'paid_at'=>$lockedCheckout->paid_at,
                'external_id'=>$remoteId ?: $lockedCheckout->external_id,
                'metadata'=>array_merge($lockedCheckout->metadata ?? [],['subscription_status'=>$status]),
            ])->save();

            if ($status === 'authorized') {
                // A autorização do débito recorrente não equivale a pagamento.
                // Mantemos o plano/período vigente até o authorized_payment aprovado,
                // evitando liberar upgrade ou reativar conta antes da confirmação financeira.
                $subscription->fill([
                    'billing_mode'=>'recurring',
                    'billing_gateway'=>'mercadopago',
                    'gateway_subscription_id'=>$remoteId,
                    'gateway_subscription_status'=>'authorized',
                    'next_billing_at'=>$nextPayment,
                    'last_billing_sync_at'=>now(),
                    'started_at'=>$subscription->started_at ?? now(),
                ])->save();
            } elseif ($subscription->gateway_subscription_id === $remoteId) {
                $subscription->forceFill([
                    'billing_mode'=>$status === 'canceled' ? 'manual' : $subscription->billing_mode,
                    'gateway_subscription_status'=>$status,
                    'last_billing_sync_at'=>now(),
                    'next_billing_at'=>$status === 'canceled' ? null : $nextPayment,
                ])->save();
            }

            return $subscription->fresh('plan');
        });

        return $subscription;
    }

    public function processAuthorizedPayment(array $remote): ?SaasInvoice
    {
        $remoteId = (string) ($remote['id'] ?? '');
        $gatewaySubscriptionId = (string) ($remote['preapproval_id'] ?? '');
        if ($remoteId === '' || $gatewaySubscriptionId === '') return null;

        $subscription = CompanySubscription::with('plan')->where('gateway_subscription_id',$gatewaySubscriptionId)->first();
        if (! $subscription) return null;
        $recurringCheckout = $this->recurringCheckout($subscription);
        $billingPlan = $recurringCheckout?->plan ?: $subscription->plan;
        if (! $billingPlan) return null;

        $amount = (float) ($remote['transaction_amount'] ?? -1);
        $currency = strtoupper((string) ($remote['currency_id'] ?? ''));
        // O valor contratado fica congelado no checkout que originou a preapproval.
        // Alterar o preço do catálogo não deve invalidar cobranças recorrentes já autorizadas.
        $expectedAmount = $recurringCheckout ? (float) $recurringCheckout->amount : (float) $billingPlan->monthly_price;
        $expectedCents = (int) round($expectedAmount * 100);
        $receivedCents = (int) round($amount * 100);
        if ($currency !== 'BRL' || $expectedCents !== $receivedCents) {
            SaasBillingEvent::firstOrCreate(
                ['company_id'=>$subscription->company_id,'reference'=>'mercadopago-authorized:'.$remoteId.':rejected'],
                ['type'=>'subscription_payment','amount'=>$amount,'status'=>'rejected','metadata'=>['reason'=>'amount_or_currency_mismatch','remote'=>$remote],'occurred_at'=>now()]
            );
            return null;
        }

        $debitAt = $this->parseDateTime($remote['debit_date'] ?? null) ?: now();
        $paymentStatus = (string) data_get($remote,'payment.status', $remote['summarized'] ?? $remote['status'] ?? 'pending');
        $localStatus = match($paymentStatus){'approved'=>'paid','refunded','charged_back'=>'refunded','rejected','cancelled'=>'failed',default=>'pending'};

        return DB::transaction(function () use ($subscription, $remote, $remoteId, $gatewaySubscriptionId, $debitAt, $amount, $localStatus, $paymentStatus, $billingPlan) {
            $locked = CompanySubscription::with('plan')->lockForUpdate()->findOrFail($subscription->id);
            $invoice = SaasInvoice::where('gateway','mercadopago_subscription')->where('external_id',$remoteId)->lockForUpdate()->first();
            if (! $invoice) {
                $invoice = SaasInvoice::where('company_id',$locked->company_id)
                    ->where('status','pending')
                    ->whereDate('due_date',$debitAt->toDateString())
                    ->lockForUpdate()->first();
            }
            if (! $invoice) $invoice = new SaasInvoice(['company_id'=>$locked->company_id]);

            $wasPaid = $invoice->exists && $invoice->status === 'paid';
            $invoice->fill([
                'saas_plan_id'=>$billingPlan->id,
                'status'=>$localStatus,
                'amount'=>$amount,
                'period_start'=>$debitAt->toDateString(),
                'period_end'=>$debitAt->copy()->addMonth()->toDateString(),
                'due_date'=>$debitAt->toDateString(),
                'paid_at'=>$localStatus === 'paid' ? ($invoice->paid_at ?? now()) : $invoice->paid_at,
                'gateway'=>'mercadopago_subscription',
                'external_id'=>$remoteId,
                'metadata'=>array_merge($invoice->metadata ?? [],[
                    'preapproval_id'=>$gatewaySubscriptionId,
                    'payment_id'=>data_get($remote,'payment.id'),
                    'payment_status'=>$paymentStatus,
                    'retry_attempt'=>$remote['retry_attempt'] ?? null,
                ]),
            ])->save();

            if ($localStatus === 'paid' && ! $wasPaid) {
                $periodEnd = $debitAt->copy()->addMonth();
                $recurringCheckout = SaasCheckout::where('gateway','mercadopago_subscription')
                    ->where('external_id',$gatewaySubscriptionId)->lockForUpdate()->latest('id')->first();
                $locked->forceFill([
                    'saas_plan_id'=>$recurringCheckout?->saas_plan_id ?? $billingPlan->id,
                    'status'=>'active',
                    'billing_mode'=>'recurring',
                    'billing_gateway'=>'mercadopago',
                    'gateway_subscription_status'=>'authorized',
                    'current_period_start'=>$debitAt,
                    'current_period_end'=>$periodEnd,
                    'next_billing_at'=>$periodEnd,
                    'grace_until'=>null,
                    'suspended_at'=>null,
                    'cancelled_at'=>null,
                    'last_billing_sync_at'=>now(),
                ])->save();
                if ($recurringCheckout) {
                    $recurringCheckout->forceFill(['status'=>'paid','paid_at'=>$recurringCheckout->paid_at ?? now()])->save();
                }
                SaasPlanChangeRequest::where('company_id',$locked->company_id)->where('status','pending')->get()->each(function ($change) use ($locked) {
                    $change->update([
                        'status'=>(int)$change->requested_plan_id === (int)$locked->saas_plan_id ? 'approved' : 'superseded',
                        'reviewed_at'=>now(),
                    ]);
                });
                $this->recordAndNotifyPaymentApproved($invoice);
            } elseif ($localStatus !== 'paid' && $debitAt->lte(now())) {
                $grace = $debitAt->copy()->addDays($this->graceDays());
                $locked->forceFill(['status'=>'past_due','grace_until'=>$grace,'last_billing_sync_at'=>now()])->save();
                $this->recordAndNotifyPastDue($invoice, $grace);
            }

            return $invoice->fresh();
        });
    }

    public function applyCheckoutPayment(SaasCheckout $checkout, array $payment): void
    {
        if ($checkout->gateway === 'mercadopago_subscription') return;

        DB::transaction(function () use ($checkout, $payment) {
            $lockedCheckout = SaasCheckout::lockForUpdate()->findOrFail($checkout->id);
            $lockedCheckout->forceFill([
                'status'=>'paid',
                'paid_at'=>$lockedCheckout->paid_at ?? now(),
            ])->save();
            $subscription = CompanySubscription::lockForUpdate()->firstOrNew(['company_id'=>$lockedCheckout->company_id]);
            $invoice = $lockedCheckout->saas_invoice_id ? SaasInvoice::lockForUpdate()->find($lockedCheckout->saas_invoice_id) : null;

            $periodStart = $invoice?->period_start?->copy()->startOfDay()
                ?: ($subscription->current_period_end && $subscription->current_period_end->isFuture() ? $subscription->current_period_end->copy() : now());
            $periodEnd = $invoice?->period_end?->copy()->endOfDay() ?: $periodStart->copy()->addMonth();

            if ($invoice) {
                $invoice->forceFill([
                    'status'=>'paid', 'paid_at'=>$invoice->paid_at ?? now(), 'gateway'=>'mercadopago',
                    'metadata'=>array_merge($invoice->metadata ?? [],['payment_id'=>$payment['id'] ?? null]),
                ])->save();
            }

            $subscription->fill([
                'saas_plan_id'=>$lockedCheckout->saas_plan_id,
                'status'=>'active',
                'started_at'=>$subscription->started_at ?? now(),
                'trial_ends_at'=>null,
                'current_period_start'=>$periodStart,
                'current_period_end'=>$periodEnd,
                'grace_until'=>null,
                'suspended_at'=>null,
                'cancelled_at'=>null,
            ])->save();

            SaasPlanChangeRequest::where('company_id',$lockedCheckout->company_id)->where('status','pending')->get()->each(function ($change) use ($lockedCheckout) {
                $change->update([
                    'status'=>(int)$change->requested_plan_id === (int)$lockedCheckout->saas_plan_id ? 'approved' : 'superseded',
                    'reviewed_at'=>now(),
                ]);
            });

            if ($invoice) $this->recordAndNotifyPaymentApproved($invoice);
        });
    }

    private function syncLifecycle(CompanySubscription $subscription): array
    {
        $result = ['invoices_created'=>0,'past_due'=>0,'suspended'=>0];
        $now = now();
        $dueAt = $subscription->status === 'trial' ? $subscription->trial_ends_at : $subscription->current_period_end;

        if ($dueAt && $subscription->plan && $dueAt->copy()->subDays($this->invoiceLeadDays())->lte($now)) {
            $invoice = $this->ensureInvoice($subscription, $dueAt);
            if ($invoice->wasRecentlyCreated) $result['invoices_created']++;
        }

        if ($subscription->status === 'trial' && $subscription->trial_ends_at && $subscription->trial_ends_at->lt($now)) {
            $invoice = $this->ensureInvoice($subscription, $subscription->trial_ends_at);
            if ($invoice->status !== 'paid') {
                $grace = $subscription->trial_ends_at->copy()->addDays($this->graceDays());
                $subscription->forceFill(['status'=>'past_due','grace_until'=>$grace])->save();
                $this->recordAndNotifyPastDue($invoice, $grace);
                $result['past_due']++;
            }
        } elseif ($subscription->status === 'active' && $subscription->current_period_end && $subscription->current_period_end->lt($now)) {
            $invoice = $this->ensureInvoice($subscription, $subscription->current_period_end);
            if ($invoice->status !== 'paid') {
                $grace = $subscription->grace_until ?: $subscription->current_period_end->copy()->addDays($this->graceDays());
                $subscription->forceFill(['status'=>'past_due','grace_until'=>$grace])->save();
                $this->recordAndNotifyPastDue($invoice, $grace);
                $result['past_due']++;
            }
        }

        $subscription->refresh();
        if ($subscription->status === 'past_due' && $subscription->grace_until && $subscription->grace_until->lt($now)) {
            $subscription->forceFill(['status'=>'suspended','suspended_at'=>now()])->save();
            $event = SaasBillingEvent::firstOrCreate(
                ['company_id'=>$subscription->company_id,'reference'=>'subscription:'.$subscription->id.':suspended:'.$subscription->grace_until->toDateString()],
                ['type'=>'subscription_suspended','status'=>'processed','metadata'=>['grace_until'=>$subscription->grace_until->toIso8601String()],'occurred_at'=>now()]
            );
            if ($event->wasRecentlyCreated) {
                $notification=$this->notifications->subscriptionSuspended($subscription->company_id,'O período de tolerância terminou. Regularize a assinatura para restabelecer o acesso ao PRUMO.');
                $this->notifications->queueSend($notification);
            }
            $result['suspended']++;
        }

        return $result;
    }

    private function ensureInvoice(CompanySubscription $subscription, Carbon $dueAt): SaasInvoice
    {
        $periodStart = $dueAt->copy()->startOfDay();
        $billingPlan = $subscription->plan;
        if ($subscription->billing_mode === 'recurring' && $subscription->gateway_subscription_id) {
            $scheduledCheckout = $this->recurringCheckout($subscription);
            if ($scheduledCheckout && in_array($scheduledCheckout->status, ['pending','authorized','paid'], true)) {
                $billingPlan = $scheduledCheckout->plan ?: $billingPlan;
            } else {
                $scheduledCheckout = null;
            }
        } else {
            $scheduledCheckout = null;
        }
        $invoiceAmount = $scheduledCheckout ? (float) $scheduledCheckout->amount : (float) ($billingPlan?->monthly_price ?? 0);
        $invoice = SaasInvoice::where('company_id', $subscription->company_id)
            ->whereDate('period_start', $periodStart)
            ->first();

        if (! $invoice) {
            $invoice = SaasInvoice::create([
                'company_id' => $subscription->company_id,
                'period_start' => $periodStart->toDateString(),
                'saas_plan_id' => $billingPlan?->id ?? $subscription->saas_plan_id,
                'status' => 'pending',
                'amount' => $invoiceAmount,
                'period_end' => $periodStart->copy()->addMonth()->toDateString(),
                'due_date' => $periodStart->toDateString(),
                'gateway' => $subscription->billing_mode === 'recurring' ? 'mercadopago_subscription' : null,
                'metadata' => ['source' => 'billing_cycle'],
            ]);
        }

        if ($invoice->wasRecentlyCreated) {
            $event=SaasBillingEvent::firstOrCreate(
                ['company_id'=>$subscription->company_id,'reference'=>'invoice:'.$invoice->id.':created'],
                ['type'=>'invoice_created','amount'=>$invoice->amount,'status'=>'pending','metadata'=>['invoice_id'=>$invoice->id],'occurred_at'=>now()]
            );
            if ($event->wasRecentlyCreated) {
                $notification=$this->notifications->invoiceCreated(
                    $subscription->company_id,
                    'Sua cobrança PRUMO de R$ '.number_format((float)$invoice->amount,2,',','.').' vence em '.$invoice->due_date->format('d/m/Y').'.',
                    $invoice->id
                );
                $this->notifications->queueSend($notification);
            }
        }

        return $invoice;
    }

    private function recordAndNotifyPastDue(SaasInvoice $invoice, Carbon $grace): void
    {
        $event=SaasBillingEvent::firstOrCreate(
            ['company_id'=>$invoice->company_id,'reference'=>'invoice:'.$invoice->id.':past-due'],
            ['type'=>'payment_pending','amount'=>$invoice->amount,'status'=>'pending','metadata'=>['invoice_id'=>$invoice->id,'grace_until'=>$grace->toIso8601String()],'occurred_at'=>now()]
        );
        if ($event->wasRecentlyCreated) {
            $notification=$this->notifications->paymentPending(
                $invoice->company_id,
                'O pagamento da assinatura PRUMO está pendente. O acesso permanecerá disponível até '.$grace->format('d/m/Y H:i').'.',
                $invoice->id
            );
            $this->notifications->queueSend($notification);
        }
    }

    private function recordAndNotifyPaymentApproved(SaasInvoice $invoice): void
    {
        $event=SaasBillingEvent::firstOrCreate(
            ['company_id'=>$invoice->company_id,'reference'=>'invoice:'.$invoice->id.':paid'],
            ['type'=>'subscription_payment','amount'=>$invoice->amount,'status'=>'paid','metadata'=>['invoice_id'=>$invoice->id,'gateway'=>$invoice->gateway],'occurred_at'=>now()]
        );
        if ($event->wasRecentlyCreated) {
            $notification=$this->notifications->paymentApproved(
                $invoice->company_id,
                'Recebemos o pagamento de R$ '.number_format((float)$invoice->amount,2,',','.').' da sua assinatura PRUMO.',
                $invoice->id
            );
            $this->notifications->queueSend($notification);
        }
    }

    private function parseDateTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value)==='') return null;
        try { return Carbon::parse($value); } catch (Throwable) { return null; }
    }

    private function graceDays(): int { return $this->settings->graceDays(); }
    private function invoiceLeadDays(): int { return $this->settings->invoiceLeadDays(); }
}
