<?php

namespace App\Services;

use App\Models\ClientAppToken;
use App\Models\ClientAppVerification;
use App\Models\MobileAccessCode;
use App\Models\PlatformAuditLog;
use App\Models\SaasPaymentWebhook;
use App\Models\SecurityEvent;
use App\Models\TenantAuditLog;
use App\Models\UserAppToken;

class SecurityRetentionService
{
    public function prune(): array
    {
        $securityDays = max(30, (int) config('prumo.security_event_retention_days', 180));
        $tenantAuditDays = max(90, (int) config('prumo.tenant_audit_retention_days', 365));
        $platformAuditDays = max(180, (int) config('prumo.platform_audit_retention_days', 730));
        $webhookDays = max(30, (int) config('prumo.webhook_retention_days', 90));

        $result = [];
        $result['security_events'] = SecurityEvent::where('created_at','<',now()->subDays($securityDays))->delete();
        $result['tenant_audit_logs'] = TenantAuditLog::where('created_at','<',now()->subDays($tenantAuditDays))->delete();
        $result['platform_audit_logs'] = PlatformAuditLog::where('created_at','<',now()->subDays($platformAuditDays))->delete();
        $result['saas_payment_webhooks'] = SaasPaymentWebhook::whereIn('status',['processed','ignored','rejected'])
            ->where('created_at','<',now()->subDays($webhookDays))->delete();
        $result['saas_payment_webhook_errors'] = SaasPaymentWebhook::where('status','error')
            ->where('created_at','<',now()->subDays(max($webhookDays,$securityDays)))->delete();
        $result['client_tokens'] = ClientAppToken::where('expires_at','<',now()->subDays(7))->delete();
        $result['staff_tokens'] = UserAppToken::where('expires_at','<',now()->subDays(7))->delete();
        $result['access_codes'] = MobileAccessCode::where('expires_at','<',now()->subDay())->delete();
        $result['verification_codes'] = ClientAppVerification::where('expires_at','<',now()->subDay())->delete();
        return $result;
    }
}
