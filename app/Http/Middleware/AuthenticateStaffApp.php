<?php

namespace App\Http\Middleware;

use App\Models\UserAppToken;
use App\Services\SaasService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateStaffApp
{
    public function __construct(private readonly SaasService $saas) {}

    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        if (! is_string($plain) || strlen($plain) < 40) {
            return response()->json(['message' => 'Sessão inválida. Entre novamente.'], 401);
        }

        $token = UserAppToken::with(['user.company.profile', 'user.company.subscription.plan', 'user.branch', 'user.professional'])
            ->where('token_hash', hash('sha256', $plain))
            ->first();
        $user = $token?->user;

        if (! $token || ! $user || $token->expires_at->isPast() || ! $user->active || ! $user->company?->active) {
            $token?->delete();
            return response()->json(['message' => 'Sessão expirada. Entre novamente.'], 401);
        }

        $access = $this->saas->accessState($user->company);
        if (! ($access['allowed'] ?? false)) {
            return response()->json([
                'message' => $access['message'] ?? 'O acesso desta barbearia está temporariamente indisponível.',
                'code' => 'subscription_blocked',
            ], 403);
        }

        $request->attributes->set('staffToken', $token);
        $request->attributes->set('staffUser', $user);
        $request->attributes->set('staffCompany', $user->company);
        $request->attributes->set('staffProfessional', $user->professional);

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        return $next($request);
    }
}
