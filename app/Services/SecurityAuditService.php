<?php

namespace App\Services;

use App\Models\SecurityEvent;
use App\Models\TenantAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class SecurityAuditService
{
    public function security(Request $request, string $event, ?User $user = null, ?string $email = null, array $metadata = []): void
    {
        try {
            SecurityEvent::create([
                'company_id'=>$user?->company_id,
                'user_id'=>$user?->id,
                'email'=>$email ?: $user?->email,
                'event'=>$event,
                'ip_address'=>$request->ip(),
                'user_agent'=>mb_substr((string)$request->userAgent(),0,500),
                'metadata'=>$metadata ?: null,
                'created_at'=>now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function mutation(Request $request): void
    {
        $user = $request->user();
        if (! $user?->company_id || $user->isPlatformAdmin()) return;
        if (! in_array(strtoupper($request->method()), ['POST','PUT','PATCH','DELETE'], true)) return;
        try {
            TenantAuditLog::create([
                'company_id'=>$user->company_id,
                'user_id'=>$user->id,
                'route_name'=>$request->route()?->getName(),
                'method'=>strtoupper($request->method()),
                'path'=>mb_substr('/'.$request->path(),0,500),
                'ip_address'=>$request->ip(),
                'user_agent'=>mb_substr((string)$request->userAgent(),0,500),
                'created_at'=>now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
