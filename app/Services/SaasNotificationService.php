<?php
namespace App\Services;
use App\Models\SaasNotification;
class SaasNotificationService {
 public function create(array $data): SaasNotification { return SaasNotification::create($data + ['status'=>'pending']); }
 public function trialEnding(int $companyId,string $message): SaasNotification { return $this->create(['company_id'=>$companyId,'type'=>'trial_ending','subject'=>'Seu período de teste PRUMO está terminando','message'=>$message]); }
 public function paymentApproved(int $companyId,string $message): SaasNotification { return $this->create(['company_id'=>$companyId,'type'=>'payment_approved','subject'=>'Pagamento aprovado','message'=>$message]); }
 public function queueSend(SaasNotification $notification): void { \App\Jobs\SendSaasNotification::dispatch($notification->id); }
}

