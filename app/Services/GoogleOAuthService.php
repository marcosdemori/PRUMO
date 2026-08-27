<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleOAuthService
{
    private const SESSION_KEY = 'google_oauth';

    public function enabled(): bool
    {
        return (bool) config('prumo.google_login_enabled', false)
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    /** @return array{enabled:bool,message:?string} */
    public function publicStatus(): array
    {
        return [
            'enabled' => $this->enabled(),
            'message' => $this->enabled() ? null : $this->unavailableMessage(),
        ];
    }

    public function unavailableMessage(): string
    {
        return 'O acesso com Google está temporariamente indisponível. Entre com e-mail e senha ou tente novamente mais tarde.';
    }

    /** @return list<string> */
    public function configurationIssues(): array
    {
        $issues = [];
        if (! (bool) config('prumo.google_login_enabled', false)) $issues[] = 'GOOGLE_LOGIN_ENABLED não está ativo.';
        if (! filled(config('services.google.client_id'))) $issues[] = 'GOOGLE_CLIENT_ID não está configurado.';
        if (! filled(config('services.google.client_secret'))) $issues[] = 'GOOGLE_CLIENT_SECRET não está configurado.';

        return $issues;
    }

    public function authorizationUrl(Request $request, ?string $redirectUri = null, array $context = []): string
    {
        $state = bin2hex(random_bytes(32));
        $request->session()->put(self::SESSION_KEY, [
            'state' => $state,
            'started_at' => now()->timestamp,
            'context' => $context,
        ]);

        return rtrim((string) config('services.google.authorize_url'), '?').'?'.http_build_query([
            'client_id' => (string) config('services.google.client_id'),
            'redirect_uri' => $redirectUri ?? $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'include_granted_scopes' => 'true',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array{id:string,email:string,name:string,avatar:?string,context:array}
     */
    public function userFromCallback(Request $request, ?string $redirectUri = null): array
    {
        if ($request->filled('error')) {
            throw new RuntimeException('O Google recusou ou cancelou a autorização.');
        }

        $oauth = $request->session()->pull(self::SESSION_KEY);
        $receivedState = trim((string) $request->query('state'));
        $expectedState = is_array($oauth) ? trim((string) ($oauth['state'] ?? '')) : '';
        $startedAt = is_array($oauth) ? (int) ($oauth['started_at'] ?? 0) : 0;
        $context = is_array($oauth) ? (array) ($oauth['context'] ?? []) : [];

        if ($receivedState === '' || $expectedState === '' || ! hash_equals($expectedState, $receivedState)) {
            throw new RuntimeException('Estado OAuth inválido ou expirado.');
        }
        if ($startedAt < now()->subMinutes(10)->timestamp) {
            throw new RuntimeException('A tentativa de acesso com Google expirou.');
        }

        $code = trim((string) $request->query('code'));
        if ($code === '') {
            throw new RuntimeException('Código de autorização Google ausente.');
        }

        $tokenResponse = Http::asForm()
            ->acceptJson()
            ->timeout(15)
            ->post((string) config('services.google.token_url'), [
                'code' => $code,
                'client_id' => (string) config('services.google.client_id'),
                'client_secret' => (string) config('services.google.client_secret'),
                'redirect_uri' => $redirectUri ?? $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Falha ao trocar o código Google por token de acesso.');
        }

        $accessToken = trim((string) $tokenResponse->json('access_token'));
        if ($accessToken === '') {
            throw new RuntimeException('O Google não retornou token de acesso.');
        }

        $profileResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->get((string) config('services.google.userinfo_url'));

        if (! $profileResponse->successful()) {
            throw new RuntimeException('Não foi possível consultar o perfil Google.');
        }

        $id = trim((string) $profileResponse->json('sub'));
        $email = mb_strtolower(trim((string) $profileResponse->json('email')));
        $name = trim((string) ($profileResponse->json('name') ?: $profileResponse->json('given_name') ?: 'Usuário PRUMO'));
        $avatar = trim((string) $profileResponse->json('picture'));
        $emailVerified = $profileResponse->json('email_verified');

        if ($id === '' || $email === '') {
            throw new RuntimeException('A conta Google não forneceu um identificador e e-mail válidos.');
        }
        if (in_array($emailVerified, [false, 0, '0', 'false'], true)) {
            throw new RuntimeException('O e-mail informado pelo Google ainda não foi verificado.');
        }

        return [
            'id' => $id,
            'email' => $email,
            'name' => $name,
            'avatar' => $avatar !== '' ? $avatar : null,
            'context' => $context,
        ];
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect'));
        if ($configured === '') {
            return route('google.callback');
        }
        if (Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        return url('/'.ltrim($configured, '/'));
    }

    public function bookingRedirectUri(): string
    {
        $configured = trim((string) config('services.google.booking_redirect'));
        if ($configured === '') {
            return route('booking.google.callback');
        }
        if (Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        return url('/'.ltrim($configured, '/'));
    }

    public function mobileRedirectUri(): string
    {
        $configured = trim((string) config('services.google.mobile_redirect'));
        if ($configured === '') {
            return route('mobile.google.callback');
        }
        if (Str::startsWith($configured, ['http://', 'https://'])) {
            return $configured;
        }

        return url('/'.ltrim($configured, '/'));
    }
}
