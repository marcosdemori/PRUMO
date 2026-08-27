<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrustedHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = mb_strtolower($request->getHost());
        $configured = mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $extras = array_values(array_filter(array_map(
            fn (string $value) => mb_strtolower(trim($value)),
            explode(',', (string) config('prumo.trusted_hosts', ''))
        )));

        $allowed = array_values(array_unique(array_filter([$configured, ...$extras])));
        if (app()->environment(['local', 'testing'])) {
            $allowed = array_values(array_unique([...$allowed, 'localhost', '127.0.0.1', '::1']));
            if (filter_var($host, FILTER_VALIDATE_IP)
                && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $next($request);
            }
        }

        abort_unless($host !== '' && in_array($host, $allowed, true), 400, 'Host inválido.');

        return $next($request);
    }
}
