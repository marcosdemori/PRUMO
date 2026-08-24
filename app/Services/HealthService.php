<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthService
{
    public function check(): array
    {
        $checks = [];

        try {
            DB::select('SELECT 1');
            $checks['database'] = true;
        } catch (\Throwable) {
            $checks['database'] = false;
        }

        $checks['bootstrap_cache'] = $this->writableDirectory(base_path('bootstrap/cache'));
        $checks['storage'] = $this->writableDirectory(storage_path());
        $checks['storage_framework'] = $this->writableDirectory(storage_path('framework/cache/data'))
            && $this->writableDirectory(storage_path('framework/sessions'))
            && $this->writableDirectory(storage_path('framework/views'));
        $checks['storage_logs'] = $this->writableDirectory(storage_path('logs'));
        $checks['storage_private'] = $this->writableDirectory(storage_path('app/private'));

        try {
            Cache::put('prumo_health_check', 'ok', 30);
            $checks['cache'] = Cache::get('prumo_health_check') === 'ok';
            Cache::forget('prumo_health_check');
        } catch (\Throwable) {
            $checks['cache'] = false;
        }

        $ok = ! in_array(false, $checks, true);

        return [
            'ok' => $ok,
            'checks' => $checks,
            'version' => config('prumo.version'),
            'checked_at' => now()->toIso8601String(),
        ];
    }

    private function writableDirectory(string $path): bool
    {
        try {
            if (! is_dir($path) && ! @mkdir($path, 0750, true) && ! is_dir($path)) {
                return false;
            }

            if (! is_writable($path)) {
                return false;
            }

            $probe = rtrim($path, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'.prumo-write-'.bin2hex(random_bytes(4));
            $written = @file_put_contents($probe, 'ok');
            if ($written === false) {
                return false;
            }
            @unlink($probe);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
