<?php

namespace App\Http\Controllers;

use App\Services\HealthService;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function ready(HealthService $health): JsonResponse
    {
        $result=$health->check();
        return response()->json($result,$result['ok']?200:503,['Cache-Control'=>'no-store']);
    }
}
