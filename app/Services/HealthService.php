<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthService
{
    public function check(): array
    {
        $checks = [];
        try { DB::select('SELECT 1'); $checks['database']=true; } catch (\Throwable $e) { $checks['database']=false; }
        $test = storage_path('app/private/.prumo-health');
        try { if (! is_dir(dirname($test))) @mkdir(dirname($test),0750,true); file_put_contents($test,'ok'); $checks['storage']=is_file($test); @unlink($test); } catch (\Throwable $e) { $checks['storage']=false; }
        try { Cache::put('prumo_health_check','ok',30); $checks['cache']=Cache::get('prumo_health_check')==='ok'; Cache::forget('prumo_health_check'); } catch (\Throwable $e) { $checks['cache']=false; }
        $ok = ! in_array(false,$checks,true);
        return ['ok'=>$ok,'checks'=>$checks,'version'=>config('prumo.version'),'checked_at'=>now()->toIso8601String()];
    }
}
