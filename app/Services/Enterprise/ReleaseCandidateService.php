<?php

namespace App\Services\Enterprise;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReleaseCandidateService
{
    public function status(): array
    {
        return [
            'database' => $this->checkDatabase(),
            'storage' => Storage::disk('local')->exists('.') ? 'ok' : 'warning',
            'version' => trim((string) @file_get_contents(base_path('VERSION'))),
            'checked_at' => now()->toDateTimeString(),
        ];
    }

    private function checkDatabase(): string
    {
        try {
            DB::select('select 1');
            return 'ok';
        } catch (\Throwable $e) {
            return 'error';
        }
    }
}
