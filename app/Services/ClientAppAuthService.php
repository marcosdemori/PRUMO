<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientAppAccount;
use App\Models\ClientAppToken;
use App\Models\ClientAppVerification;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class ClientAppAuthService
{
    public function __construct(private readonly OneTimeCodeService $codes) {}
    /**
     * Encontra ou cria a conta do cliente (para a barbearia informada) a
     * partir de um perfil Google já validado. Usado pelo app Mobile e pelo
     * "Continuar com Google" da página pública de agendamento.
     *
     * @param array{id:string,email:string,name:string,avatar:?string} $googleUser
     */
    public function loginOrRegisterWithGoogle(Company $company, array $googleUser, ?string $ip = null, bool $allowRegistration = true): ClientAppAccount
    {
        $googleId = $googleUser['id'];
        $email = $googleUser['email'];

        $account = ClientAppAccount::where('company_id', $company->id)->where('google_id', $googleId)->first();
        if (! $account) {
            $account = ClientAppAccount::where('company_id', $company->id)->where('email', $email)->first();
        }

        if ($account) {
            abort_if(! $account->active || ! $account->client?->active, 403, 'Este acesso está desativado. Procure a barbearia.');
            abort_if($account->google_id && $account->google_id !== $googleId, 422, 'Este e-mail já está vinculado a outra conta Google.');

            $account->forceFill([
                'google_id' => $googleId,
                'google_avatar_url' => $googleUser['avatar'] ?? $account->google_avatar_url,
                'google_linked_at' => $account->google_linked_at ?? now(),
                'email_verified_at' => $account->email_verified_at ?? now(),
                'last_login_at' => now(),
                'last_login_ip' => $ip,
            ])->save();

            return $account;
        }

        if (! $allowRegistration) {
            throw new RuntimeException('Novos cadastros estão temporariamente indisponíveis nesta barbearia.');
        }

        return DB::transaction(function () use ($company, $googleUser, $googleId, $email, $ip) {
            $client = Client::where('company_id', $company->id)->where('email', $email)->first();
            if (! $client) {
                $client = Client::create([
                    'company_id' => $company->id,
                    'name' => $googleUser['name'],
                    'phone' => '',
                    'email' => $email,
                    'active' => true,
                    'marketing_opt_in' => false,
                ]);
            }

            return ClientAppAccount::create([
                'company_id' => $company->id,
                'client_id' => $client->id,
                'email' => $email,
                'password' => Str::random(64),
                'active' => true,
                'email_verified_at' => now(),
                'google_id' => $googleId,
                'google_avatar_url' => $googleUser['avatar'] ?? null,
                'google_linked_at' => now(),
                'last_login_at' => now(),
                'last_login_ip' => $ip,
            ]);
        });
    }

    public function sendVerification(ClientAppAccount $account): void
    {
        $existing = ClientAppVerification::where('client_app_account_id',$account->id)->first();
        if ($existing && $existing->updated_at && $existing->updated_at->gt(now()->subSeconds(60))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'Aguarde 60 segundos antes de solicitar outro código.']);
        }
        $code = (string) random_int(100000, 999999);
        ClientAppVerification::updateOrCreate(
            ['client_app_account_id'=>$account->id],
            ['code_hash'=>$this->codes->hash($code),'attempts'=>0,'expires_at'=>now()->addMinutes(15)]
        );
        Mail::raw("Seu código de confirmação do PRUMO é {$code}. Ele expira em 15 minutos.", function ($message) use ($account) {
            $message->to($account->email)->subject('Confirme seu acesso ao PRUMO');
        });
    }

    public function issueToken(ClientAppAccount $account, string $deviceName, ?string $ip): array
    {
        $plain = Str::random(80);
        $token = $account->tokens()->create([
            'name'=>mb_substr($deviceName ?: 'mobile', 0, 100),
            'token_hash'=>hash('sha256', $plain),
            'last_used_at'=>now(),
            'expires_at'=>now()->addDays((int) config('prumo.mobile_token_days', 30)),
        ]);
        $account->forceFill(['last_login_at'=>now(),'last_login_ip'=>$ip])->save();
        $staleIds=$account->tokens()->whereKeyNot($token->id)->orderByDesc('last_used_at')->skip(4)->take(100)->pluck('id');
        if ($staleIds->isNotEmpty()) ClientAppToken::whereIn('id',$staleIds)->delete();
        return ['token'=>$plain,'expires_at'=>$token->expires_at->toIso8601String()];
    }
}
