<?php

namespace App\Http\Middleware;

use App\Models\ClientAppToken;
use App\Services\SaasService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateClientApp
{
    public function __construct(private readonly SaasService $saas) {}

    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        if (! is_string($plain) || strlen($plain) < 40) {
            return response()->json(['message' => 'Sessão inválida. Entre novamente.'], 401);
        }

        $token = ClientAppToken::with(['account.company.profile', 'account.company.subscription.plan', 'account.client'])
            ->where('token_hash', hash('sha256', $plain))
            ->first();
        $account = $token?->account;

        if (! $token || ! $account || $token->expires_at->isPast() || ! $account->active || ! $account->client?->active || ! $account->company?->active) {
            $token?->delete();
            return response()->json(['message' => 'Sessão expirada. Entre novamente.'], 401);
        }

        $access = $this->saas->accessState($account->company);
        if (! ($access['allowed'] ?? false)) {
            return response()->json([
                'message' => $access['message'] ?? 'O acesso desta barbearia está temporariamente indisponível.',
                'code' => 'subscription_blocked',
            ], 403);
        }

        $request->attributes->set('mobileToken', $token);
        $request->attributes->set('mobileAccount', $account);
        $request->attributes->set('mobileClient', $account->client);
        $request->attributes->set('mobileCompany', $account->company);

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        return $next($request);
    }
}
