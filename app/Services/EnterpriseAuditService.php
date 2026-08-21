<?php

namespace App\Services;

use App\Models\EnterpriseAuditEvent;
use Illuminate\Support\Facades\Request;

class EnterpriseAuditService
{
    public function record(string $event, array $context = [], string $severity = 'info'): EnterpriseAuditEvent
    {
        return EnterpriseAuditEvent::create([
            'event'=>$event,
            'severity'=>$severity,
            'context'=>$context,
            'ip_address'=>Request::ip(),
        ]);
    }
}
