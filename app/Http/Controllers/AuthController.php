<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View { return view('auth.login'); }

    public function login(Request $request, SecurityAuditService $audit): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = mb_strtolower(trim($credentials['email']));
        $credentials['email'] = $email;
        $credentials['active'] = true;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $audit->security($request, 'login_failed', User::where('email',$email)->first(), $email);
            return back()->withErrors(['email' => 'E-mail ou senha inválidos.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();
        $user?->forceFill(['last_login_at'=>now(),'last_login_ip'=>$request->ip()])->save();
        $audit->security($request, 'login_success', $user);
        if ($user?->isPlatformAdmin()) return redirect()->intended(route('platform.dashboard'));
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request, SecurityAuditService $audit): RedirectResponse
    {
        $audit->security($request, 'logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
