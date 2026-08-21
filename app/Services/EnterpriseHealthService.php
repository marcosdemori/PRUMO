<?php

namespace App\Services;

class EnterpriseHealthService
{
    public function checks(): array
    {
        return [
            'queue_configured' => config('queue.default') !== 'sync',
            'mail_configured' => !empty(config('mail.mailers.smtp.host')),
            'backup_service' => class_exists(BackupService::class),
            'audit_service' => class_exists(EnterpriseAuditService::class),
        ];
    }
}
