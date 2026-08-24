<?php

namespace App\Services;

use App\Models\SaasNotification;
use App\Models\User;

class SaasNotificationService
{
    public function create(array $data): SaasNotification
    {
        if (empty($data['user_id']) && ! empty($data['company_id'])) {
            $data['user_id'] = User::query()
                ->where('company_id', $data['company_id'])
                ->whereIn('role', ['owner', 'admin'])
                ->where('active', true)
                ->orderByRaw("case when role='owner' then 0 else 1 end")
                ->value('id');
        }

        return SaasNotification::create($data + ['status'=>'pending']);
    }

    public function trialEnding(int $companyId, string $message): SaasNotification
    {
        return $this->create(['company_id'=>$companyId,'type'=>'trial_ending','subject'=>'Seu período de teste PRUMO está terminando','message'=>$message]);
    }

    public function invoiceCreated(int $companyId, string $message, int $invoiceId): SaasNotification
    {
        return $this->create(['company_id'=>$companyId,'type'=>'invoice_created','subject'=>'Nova cobrança PRUMO','message'=>$message,'metadata'=>['invoice_id'=>$invoiceId]]);
    }

    public function paymentPending(int $companyId, string $message, int $invoiceId): SaasNotification
    {
        return $this->create(['company_id'=>$companyId,'type'=>'payment_pending','subject'=>'Pagamento PRUMO pendente','message'=>$message,'metadata'=>['invoice_id'=>$invoiceId]]);
    }

    public function paymentApproved(int $companyId, string $message, ?int $invoiceId = null): SaasNotification
    {
        return $this->create(['company_id'=>$companyId,'type'=>'payment_approved','subject'=>'Pagamento aprovado','message'=>$message,'metadata'=>$invoiceId ? ['invoice_id'=>$invoiceId] : null]);
    }

    public function subscriptionSuspended(int $companyId, string $message): SaasNotification
    {
        return $this->create(['company_id'=>$companyId,'type'=>'subscription_suspended','subject'=>'Assinatura PRUMO suspensa','message'=>$message]);
    }

    public function queueSend(SaasNotification $notification): void
    {
        if ($notification->user_id) {
            \App\Jobs\SendSaasNotification::dispatch($notification->id);
        }
    }
}
