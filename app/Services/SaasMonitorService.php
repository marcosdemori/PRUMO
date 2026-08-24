<?php

namespace App\Services;

use App\Models\CompanySubscription;
use App\Models\SaasOperationAlert;
use Throwable;

class SaasMonitorService
{
    public function __construct(
        private readonly SaasBillingService $billing,
        private readonly SaasBillingSettingsService $settings,
    ) {}

    public function run(): array
    {
        try {
            $billing = $this->billing->runCycle();
            $created = 0;
            $now = now();

            CompanySubscription::query()->each(function ($subscription) use (&$created, $now) {
                $companyId = $subscription->company_id;
                $message = null;
                $type = null;

                if ($subscription->status === 'trial' && $subscription->trial_ends_at && $subscription->trial_ends_at->between($now, $now->copy()->addDays(7))) {
                    $type = 'trial_expiring';
                    $message = 'O período de avaliação desta empresa está próximo do encerramento.';
                }

                if ($subscription->status === 'active' && $subscription->current_period_end && $subscription->current_period_end->between($now, $now->copy()->addDays(7))) {
                    $type = 'subscription_expiring';
                    $message = $subscription->billing_mode === 'recurring'
                        ? 'A próxima renovação automática desta empresa está próxima.'
                        : 'A assinatura desta empresa está próxima do vencimento.';
                }

                if ($subscription->status === 'past_due') {
                    $type = 'payment_pending';
                    $message = 'Existe pagamento pendente nesta assinatura.';
                }

                if ($subscription->status === 'suspended') {
                    $type = 'subscription_suspended';
                    $message = 'A assinatura está suspensa por inadimplência ou ação administrativa.';
                }

                if (! $type) return;

                $exists = SaasOperationAlert::where('company_id', $companyId)
                    ->where('type', $type)
                    ->whereNull('resolved_at')
                    ->exists();

                if (! $exists) {
                    SaasOperationAlert::create([
                        'company_id' => $companyId,
                        'type' => $type,
                        'severity' => $subscription->status === 'suspended' ? 'critical' : 'warning',
                        'message' => $message,
                        'metadata' => ['subscription_id' => $subscription->id],
                    ]);
                    $created++;
                }
            });

            $result = ['created'=>$created] + $billing;
            $this->settings->recordMonitorRun('ok', $result);
            return $result;
        } catch (Throwable $e) {
            $this->settings->recordMonitorRun('error', ['message'=>mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        }
    }
}
