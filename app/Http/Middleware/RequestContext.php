<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $requestId = $this->requestId($request);

        $request->attributes->set('request_id', $requestId);
        Log::withContext([
            'request_id' => $requestId,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
        ]);

        try {
            $response = $next($request);
        } finally {
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
            $thresholdMs = max(250, (int) config('prumo.slow_request_ms', 1200));

            if ($elapsedMs >= $thresholdMs) {
                Log::warning('Requisição lenta detectada.', [
                    'duration_ms' => $elapsedMs,
                    'threshold_ms' => $thresholdMs,
                    'route' => $request->route()?->getName(),
                    'company_id' => $request->user()?->company_id,
                    'user_id' => $request->user()?->id,
                ]);
            }
        }

        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }

    private function requestId(Request $request): string
    {
        $incoming = trim((string) $request->headers->get('X-Request-ID', ''));
        if ($incoming !== '' && strlen($incoming) <= 80 && preg_match('/^[A-Za-z0-9._:-]+$/', $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }
}
