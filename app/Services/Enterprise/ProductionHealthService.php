<?php

namespace App\Services\Enterprise;

use App\Services\HealthService;

class ProductionHealthService
{
    public function __construct(private readonly HealthService $health) {}

    public function check(): array
    {
        $health = $this->health->check();

        return [
            'database' => (bool) ($health['checks']['database'] ?? false),
            'queue' => config('queue.default') !== 'sync',
            'storage' => collect($health['checks'])
                ->only(['storage', 'bootstrap_cache', 'storage_framework', 'storage_logs', 'storage_private'])
                ->every(fn ($ok) => $ok === true),
            'checked_at' => $health['checked_at'],
        ];
    }
}
