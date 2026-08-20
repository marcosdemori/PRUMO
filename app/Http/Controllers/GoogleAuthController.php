<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\SaasPlan;
use App\Models\User;
use App\Services\GoogleOAuthService;
use App\Services\SecurityAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request, GoogleOAuthService $google): RedirectResponse
    {
        abort_unless($this->enabled(), 404);

        return redirect()->away($google->authorizationUrl($request));
    }

    public function callback(Request $request, SecurityAuditService $audit, GoogleOAuthService $google): RedirectResponse
    {
        abort_unless($this->enabled(), 404);

        try {
            $googleUser = $google->userFromCallback($request);
        } catch (Throwable $e) {
            report($e);
            return redirect()->route('login')->withErrors(['email' => 'Não foi possível concluir o acesso com Google. Tente novamente.']);
        }

        $googleId = trim($googleUser['id']);
        $email = mb_strtolower(trim($googleUser['email']));
        $name = trim($googleUser['name'] ?: 'Usuário PRUMO');
        $avatar = $googleUser['avatar'];

        $user = User::where('google_id', $googleId)->first();
        if (! $user) {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        }

        if ($user) {
            if (! $user->active) {
                $audit->security($request, 'google_login_blocked', $user, $email);
                return redirect()->route('login')->withErrors(['email' => 'Este acesso está desativado. Procure o administrador da sua barbearia.']);
            }
            if ($user->google_id && $user->google_id !== $googleId) {
                $audit->security($request, 'google_link_conflict', $user, $email);
                return redirect()->route('login')->withErrors(['email' => 'Este e-mail já está vinculado a outra conta Google.']);
            }

            $user->forceFill([
                'google_id' => $googleId,
                'google_avatar_url' => $avatar ?: $user->google_avatar_url,
                'google_linked_at' => $user->google_linked_at ?? now(),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ])->save();

            Auth::login($user, true);
            $request->session()->regenerate();
            $audit->security($request, 'google_login_success', $user);

            return redirect()->intended($user->isPlatformAdmin() ? route('platform.dashboard') : route('dashboard'));
        }

        if (! config('prumo.google_self_registration', false)) {
            $audit->security($request, 'google_registration_blocked', null, $email);
            return redirect()->route('login')->withErrors(['email' => 'Seu e-mail Google ainda não possui acesso ao PRUMO.']);
        }

        $request->session()->put('google_registration', [
            'google_id' => $googleId,
            'name' => $name,
            'email' => $email,
            'avatar' => $avatar,
            'started_at' => now()->timestamp,
        ]);

        return redirect()->route('google.register');
    }

    public function showRegistration(Request $request): View|RedirectResponse
    {
        abort_unless(config('prumo.google_self_registration', false), 404);
        $profile = $this->pendingProfile($request);
        if (! $profile) return redirect()->route('login')->withErrors(['email' => 'O cadastro com Google expirou. Inicie novamente.']);

        return view('auth.google-register', compact('profile'));
    }

    public function register(Request $request, SecurityAuditService $audit): RedirectResponse
    {
        abort_unless(config('prumo.google_self_registration', false), 404);
        $profile = $this->pendingProfile($request);
        if (! $profile) return redirect()->route('login')->withErrors(['email' => 'O cadastro com Google expirou. Inicie novamente.']);

        $data = $request->validate([
            'company_name' => ['required', 'string', 'min:2', 'max:140'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'terms' => ['accepted'],
        ], [
            'company_name.required' => 'Informe o nome da sua barbearia.',
            'terms.accepted' => 'Confirme que você concorda em criar a conta PRUMO.',
        ]);

        if (User::whereRaw('LOWER(email) = ?', [$profile['email']])->exists()) {
            $request->session()->forget('google_registration');
            return redirect()->route('login')->withErrors(['email' => 'Esse e-mail já possui acesso. Use “Continuar com Google” novamente.']);
        }

        $plan = SaasPlan::where('slug', 'starter')->where('active', true)->first();
        if (! $plan) {
            throw ValidationException::withMessages(['company_name' => 'O plano Starter não está disponível para novos cadastros.']);
        }

        $user = DB::transaction(function () use ($data, $profile, $plan) {
            $company = Company::create([
                'name' => trim($data['company_name']),
                'slug' => $this->uniqueCompanySlug($data['company_name']),
                'active' => true,
            ]);
            CompanyProfile::create(['company_id' => $company->id, 'booking_enabled' => false]);
            $branch = Branch::create(['company_id' => $company->id, 'name' => 'Unidade principal', 'active' => true]);
            $user = User::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'name' => trim($data['name']),
                'email' => $profile['email'],
                'email_verified_at' => now(),
                'google_id' => $profile['google_id'],
                'google_avatar_url' => $profile['avatar'],
                'google_linked_at' => now(),
                'password' => Hash::make(Str::random(64)),
                'role' => 'owner',
                'active' => true,
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ]);
            CompanySubscription::create([
                'company_id' => $company->id,
                'saas_plan_id' => $plan->id,
                'status' => $plan->trial_days > 0 ? 'trial' : 'active',
                'started_at' => now(),
                'trial_ends_at' => $plan->trial_days > 0 ? now()->addDays((int) $plan->trial_days) : null,
                'current_period_start' => $plan->trial_days > 0 ? null : now(),
                'current_period_end' => $plan->trial_days > 0 ? null : now()->addMonth(),
                'manual_notes' => 'Cadastro iniciado via Google.',
            ]);

            return $user;
        });

        $request->session()->forget('google_registration');
        Auth::login($user, true);
        $request->session()->regenerate();
        $audit->security($request, 'google_registration_success', $user);

        return redirect()->route('onboarding.index')->with('success', 'Conta criada com Google. Agora vamos configurar sua barbearia.');
    }

    private function pendingProfile(Request $request): ?array
    {
        $profile = $request->session()->get('google_registration');
        if (! is_array($profile) || empty($profile['google_id']) || empty($profile['email']) || empty($profile['started_at'])) return null;
        if ((int) $profile['started_at'] < now()->subMinutes(20)->timestamp) {
            $request->session()->forget('google_registration');
            return null;
        }
        return $profile;
    }

    private function uniqueCompanySlug(string $name): string
    {
        $base = Str::slug($name) ?: 'barbearia';
        $slug = $base;
        $suffix = 2;
        while (Company::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }
        return $slug;
    }

    private function enabled(): bool
    {
        return (bool) config('prumo.google_login_enabled', false)
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
