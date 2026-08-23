<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\ClientAppAuthService;
use App\Services\GoogleOAuthService;
use App\Services\MobileGoogleCodeService;
use App\Services\SaasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class MobileGoogleAuthController extends Controller
{
    public function redirect(Request $request, GoogleOAuthService $google, SaasService $saas): RedirectResponse
    {
        abort_unless($this->enabled(), 404);

        $data = $request->validate([
            'mode' => ['required', Rule::in(['client', 'staff'])],
            'company_slug' => ['nullable', 'string', 'max:160'],
        ]);

        $context = ['mode' => $data['mode']];
        if ($data['mode'] === 'client') {
            $slug = trim((string) ($data['company_slug'] ?? ''));
            if ($slug === '') {
                return $this->backToApp(['error' => 'Informe o código da barbearia antes de continuar com Google.']);
            }

            $company = Company::with('profile')->where('slug', $slug)->where('active', true)->first();
            if (! $company || ! $saas->canAccess($company)) {
                return $this->backToApp(['error' => 'Barbearia não encontrada ou temporariamente indisponível.']);
            }
            $context['company_slug'] = $company->slug;
        }

        return redirect()->away($google->authorizationUrl($request, $google->mobileRedirectUri(), $context));
    }

    public function callback(
        Request $request,
        GoogleOAuthService $google,
        ClientAppAuthService $clientAuth,
        MobileGoogleCodeService $codes,
        SaasService $saas
    ): RedirectResponse {
        abort_unless($this->enabled(), 404);

        try {
            $googleUser = $google->userFromCallback($request, $google->mobileRedirectUri());
            $context = (array) ($googleUser['context'] ?? []);
            $mode = (string) ($context['mode'] ?? '');

            if ($mode === 'client') {
                $slug = trim((string) ($context['company_slug'] ?? ''));
                $company = Company::with('profile')->where('slug', $slug)->where('active', true)->first();
                if (! $company || ! $saas->canAccess($company)) {
                    throw new RuntimeException('Barbearia não encontrada ou temporariamente indisponível.');
                }

                $account = $clientAuth->loginOrRegisterWithGoogle(
                    $company,
                    $googleUser,
                    $request->ip(),
                    (bool) ($company->profile?->booking_enabled ?? true)
                );
                $code = $codes->issue('client', $account->id);

                return $this->backToApp(['code' => $code, 'mode' => 'client']);
            }

            if ($mode === 'staff') {
                $user = $this->findAndLinkStaff($googleUser, $request);
                $access = $saas->accessState($user->company);
                if (! ($access['allowed'] ?? false)) {
                    throw new RuntimeException($access['message'] ?? 'O acesso desta barbearia está temporariamente indisponível.');
                }
                $code = $codes->issue('staff', $user->id);

                return $this->backToApp(['code' => $code, 'mode' => 'staff']);
            }

            throw new RuntimeException('Tipo de acesso inválido.');
        } catch (Throwable $e) {
            report($e);
            return $this->backToApp(['error' => $this->safeError($e)]);
        }
    }

    /** @param array{id:string,email:string,name:string,avatar:?string} $googleUser */
    private function findAndLinkStaff(array $googleUser, Request $request): User
    {
        $user = User::with(['company', 'professional'])->where('google_id', $googleUser['id'])->first();
        if (! $user) {
            $user = User::with(['company', 'professional'])
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($googleUser['email'])])
                ->first();
        }

        if (! $user || ! $user->active || ! $user->company?->active) {
            throw new RuntimeException('Este e-mail Google ainda não possui acesso ao PRUMO.');
        }
        if ($user->google_id && $user->google_id !== $googleUser['id']) {
            throw new RuntimeException('Este e-mail já está vinculado a outra conta Google.');
        }
        if (! in_array($user->role, ['owner', 'admin', 'reception', 'barber'], true)) {
            throw new RuntimeException('Este perfil não possui acesso ao aplicativo.');
        }
        if ($user->role === 'barber' && ! $user->professional?->active) {
            throw new RuntimeException('Vincule este usuário a um profissional ativo antes de acessar o aplicativo.');
        }

        $user->forceFill([
            'google_id' => $googleUser['id'],
            'google_avatar_url' => $googleUser['avatar'] ?? $user->google_avatar_url,
            'google_linked_at' => $user->google_linked_at ?? now(),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return $user;
    }

    private function backToApp(array $params): RedirectResponse
    {
        $base = trim((string) config('prumo.mobile_google_deep_link', 'prumo://google'));
        if (! Str::startsWith($base, 'prumo://')) {
            $base = 'prumo://google';
        }
        $separator = str_contains($base, '?') ? '&' : '?';

        return redirect()->away($base.$separator.http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    }

    private function safeError(Throwable $e): string
    {
        $message = trim($e->getMessage());
        if ($message === '' || str_contains(mb_strtolower($message), 'sql')) {
            return 'Não foi possível concluir o acesso com Google. Tente novamente.';
        }

        return mb_substr($message, 0, 180);
    }

    private function enabled(): bool
    {
        return (bool) config('prumo.google_login_enabled', false)
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
