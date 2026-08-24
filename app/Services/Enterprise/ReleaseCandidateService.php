<?php

namespace App\Services\Enterprise;

use App\Services\HealthService;

class ReleaseCandidateService
{
    public function __construct(private readonly HealthService $health) {}

    public function status(): array
    {
        $health = $this->health->check();
        $storageChecks = collect($health['checks'])
            ->only(['storage', 'bootstrap_cache', 'storage_framework', 'storage_logs', 'storage_private']);

        return [
            'database' => ($health['checks']['database'] ?? false) ? 'ok' : 'error',
            'storage' => $storageChecks->every(fn ($ok) => $ok === true) ? 'ok' : 'warning',
            'version' => (string) $health['version'],
            'checked_at' => $health['checked_at'],
        ];
    }
}
