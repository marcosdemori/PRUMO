<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\ClientAppAuthService;
use App\Services\GoogleOAuthService;
use App\Services\SaasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class BookingGoogleAuthController extends Controller
{
    public function redirect(Request $request, Company $company, GoogleOAuthService $google, SaasService $saas): RedirectResponse
    {
        if (! $google->enabled()) {
            return redirect()->route('booking.show', ['company' => $company->slug])
                ->withErrors(['google' => $google->unavailableMessage()]);
        }
        abort_unless($company->active && $saas->canAccess($company) && ($company->profile?->booking_enabled ?? true), 404);

        $url = $google->authorizationUrl($request, $google->bookingRedirectUri(), ['company_slug' => $company->slug]);

        return redirect()->away($url);
    }

    public function callback(Request $request, GoogleOAuthService $google, ClientAppAuthService $auth, SaasService $saas): RedirectResponse
    {
        if (! $google->enabled()) {
            $slug = trim((string) $request->session()->get('google_oauth.context.company_slug', ''));
            if ($slug !== '') {
                return redirect()->route('booking.show', ['company' => $slug])
                    ->withErrors(['google' => $google->unavailableMessage()]);
            }
            return redirect()->route('landing');
        }

        $slug = trim((string) $request->session()->get('google_oauth.context.company_slug', ''));
        try {
            $googleUser = $google->userFromCallback($request, $google->bookingRedirectUri());
            $slug = (string) ($googleUser['context']['company_slug'] ?? '');
            $company = Company::with('profile')->where('slug', $slug)->where('active', true)->firstOrFail();
            abort_unless($saas->canAccess($company) && ($company->profile?->booking_enabled ?? true), 404);

            $account = $auth->loginOrRegisterWithGoogle($company, $googleUser, $request->ip());
        } catch (Throwable $e) {
            if (! $slug) {
                abort(404);
            }
            return redirect()->route('booking.show', ['company' => $slug])
                ->withErrors(['google' => $e->getMessage() ?: 'Não foi possível concluir o acesso com Google.']);
        }

        // Guarda a identidade do cliente na sessão só para pré-preencher o
        // formulário público de agendamento desta barbearia (não é um login
        // de sistema: a página de agendamento continua pública/sem senha).
        $request->session()->put('booking_google_client_'.$account->company_id, [
            'client_id' => $account->client_id,
            'name' => $account->client->name,
            'email' => $account->email,
        ]);

        return redirect()->route('booking.show', ['company' => $company->slug])
            ->with('success', 'Conta Google conectada. Seus dados foram preenchidos automaticamente.');
    }

}
