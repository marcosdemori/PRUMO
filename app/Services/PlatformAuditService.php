<?php

namespace App\Services;

use App\Models\PlatformAuditLog;
use Illuminate\Http\Request;

class PlatformAuditService
{
    public function log(Request $request, string $action, ?int $companyId = null, ?string $entityType = null, ?int $entityId = null, array $metadata = []): void
    {
        $admin = $request->user()?->platformAdmin;
        PlatformAuditLog::create([
            'platform_admin_id' => $admin?->id,
            'company_id' => $companyId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
