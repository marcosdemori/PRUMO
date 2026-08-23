<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Verifica ID tokens do Google enviados pelo app Mobile (fluxo nativo,
 * diferente do redirect usado no login Web). Usa o endpoint tokeninfo do
 * Google, que valida assinatura, expiração e emissor do lado do Google.
 */
class GoogleIdTokenService
{
    /**
     * @return array{id:string,email:string,name:string,avatar:?string}
     */
    public function verify(string $idToken): array
    {
        $idToken = trim($idToken);
        if ($idToken === '') {
            throw new RuntimeException('Token do Google ausente.');
        }

        $response = Http::acceptJson()->timeout(15)
            ->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);

        if (! $response->successful()) {
            throw new RuntimeException('Não foi possível validar o acesso com Google.');
        }

        $payload = $response->json();
        $audience = trim((string) ($payload['aud'] ?? ''));
        $allowed = array_filter([
            (string) config('services.google.client_id'),
            (string) config('services.google.mobile_client_id'),
        ]);

        if ($allowed !== [] && ! in_array($audience, $allowed, true)) {
            throw new RuntimeException('Token do Google não pertence a este aplicativo.');
        }

        $emailVerified = $payload['email_verified'] ?? null;
        if (in_array($emailVerified, [false, 0, '0', 'false'], true)) {
            throw new RuntimeException('O e-mail informado pelo Google ainda não foi verificado.');
        }

        $id = trim((string) ($payload['sub'] ?? ''));
        $email = mb_strtolower(trim((string) ($payload['email'] ?? '')));
        $name = trim((string) ($payload['name'] ?? $payload['given_name'] ?? 'Usuário PRUMO'));
        $avatar = trim((string) ($payload['picture'] ?? ''));

        if ($id === '' || $email === '') {
            throw new RuntimeException('A conta Google não forneceu um identificador e e-mail válidos.');
        }

        return ['id' => $id, 'email' => $email, 'name' => $name, 'avatar' => $avatar !== '' ? $avatar : null];
    }
}
