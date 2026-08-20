<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user()?->platformAdmin;
        abort_unless($admin && $admin->active, 403);
        return $next($request);
    }
}
