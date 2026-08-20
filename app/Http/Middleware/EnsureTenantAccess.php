<?php

namespace App\Http\Middleware;

use App\Services\SaasService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantAccess
{
    public function __construct(private readonly SaasService $saas) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->platformAdmin?->active) return redirect()->route('platform.dashboard');
        abort_unless($user && $user->company_id, 403);
        if (! $this->saas->canAccess($user->company_id)) return redirect()->route('account.status');
        return $next($request);
    }
}
