<?php

namespace App\Http\Controllers;

use App\Services\HealthService;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function ready(HealthService $health): JsonResponse
    {
        $result=$health->check();
        $payload = app()->environment('production')
            ? ['ok'=>$result['ok'],'version'=>$result['version'],'checked_at'=>$result['checked_at']]
            : $result;
        return response()->json($payload,$result['ok']?200:503,['Cache-Control'=>'no-store']);
    }
}
