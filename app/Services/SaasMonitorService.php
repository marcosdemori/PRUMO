<?php

namespace App\Services;

use App\Models\CompanySubscription;
use App\Models\SaasOperationAlert;

class SaasMonitorService
{
    public function run(): array
    {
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
                $message = 'A assinatura desta empresa está próxima do vencimento.';
            }

            if ($subscription->status === 'past_due') {
                $type = 'payment_pending';
                $message = 'Existe pagamento pendente nesta assinatura.';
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
                    'severity' => 'warning',
                    'message' => $message,
                    'metadata' => ['subscription_id' => $subscription->id],
                ]);
                $created++;
            }
        });

        return ['created' => $created];
    }
}
