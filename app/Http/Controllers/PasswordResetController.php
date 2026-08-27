<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SecurityAuditService;
use App\Services\SessionSecurityService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request, SecurityAuditService $audit): RedirectResponse
    {
        $data = $request->validate(['email' => ['required','email','max:190']]);
        $email = mb_strtolower(trim($data['email']));
        try {
            Password::sendResetLink(['email' => $email]);
        } catch (Throwable $e) {
            // Não diferencie conta existente de inexistente por falha de SMTP.
            report($e);
        }
        $audit->security($request, 'password_reset_requested', User::where('email',$email)->first(), $email);

        // Resposta deliberadamente genérica para não enumerar usuários.
        return back()->with('status', 'Se este e-mail estiver cadastrado, enviaremos um link para criar uma nova senha.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request, SecurityAuditService $audit, SessionSecurityService $sessions): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required','string'],
            'email' => ['required','email','max:190'],
            'password' => ['required', PasswordRule::min(12)->mixedCase()->numbers()->symbols(), 'confirmed', 'max:100'],
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));

        $status = Password::reset($data, function (User $user, string $password) use ($request, $audit, $sessions) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            $sessions->revokeUser($user, false);
            event(new PasswordReset($user));
            $audit->security($request, 'password_reset_completed', $user);
        });

        if ($status !== Password::PasswordReset) {
            return back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('status', 'Senha alterada. Entre novamente com a nova senha.');
    }
}
