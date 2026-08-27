<?php

namespace App\Http\Middleware;

use App\Services\SaasService;
use Closure;
use Illuminate\Database\Eloquent\Model;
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

        // Defesa central contra IDOR multiempresa: qualquer model já resolvido pelo
        // route model binding que possua company_id precisa pertencer ao tenant atual.
        foreach (($request->route()?->parameters() ?? []) as $parameter) {
            if (! $parameter instanceof Model) continue;
            if (! array_key_exists('company_id', $parameter->getAttributes())) continue;
            abort_unless((int) $parameter->getAttribute('company_id') === (int) $user->company_id, 404);
        }

        return $next($request);
    }
}
