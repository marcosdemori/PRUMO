<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientAppAccount;
use App\Models\ClientAppVerification;
use App\Models\MobileDevice;
use App\Models\Company;
use App\Services\ClientAppAuthService;
use App\Services\GoogleOAuthService;
use App\Services\MobileGoogleCodeService;
use App\Services\SaasService;
use App\Services\OneTimeCodeService;
use App\Services\SecurityAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class MobileAuthController extends Controller
{
    public function register(Request $request, SaasService $saas, ClientAppAuthService $auth): JsonResponse
    {
        $data = $request->validate([
            'company_slug'=>['required','string','max:160'], 'name'=>['required','string','max:120'],
            'phone'=>['required','string','max:30'], 'email'=>['required','email','max:190'],
            'password'=>['required',Password::min(12)->mixedCase()->numbers()->symbols(),'max:100'],
            'terms'=>['accepted'],
        ]);
        $email = mb_strtolower(trim($data['email']));
        $company = Company::with(['profile','subscription.plan'])->where('slug', trim($data['company_slug']))->where('active', true)->first();
        if (! $company || ! $saas->canAccess($company) || ! ($company->profile?->booking_enabled ?? true)) {
            return response()->json(['message'=>'Barbearia não encontrada ou indisponível. Escolha outra barbearia e tente novamente.'], 404);
        }

        $account = DB::transaction(function () use ($data, $email, $company) {
            if (ClientAppAccount::where('company_id',$company->id)->where('email',$email)->exists()) {
                abort(422, 'Já existe uma conta com este e-mail nesta barbearia.');
            }
            $client = Client::where('company_id',$company->id)->where('email',$email)->first();
            if ($client && ClientAppAccount::where('client_id',$client->id)->exists()) abort(422, 'Este cliente já possui acesso ao aplicativo.');
            if (! $client) {
                $client = Client::create([
                    'company_id'=>$company->id,'name'=>$data['name'],'phone'=>$data['phone'],'email'=>$email,
                    'active'=>true,'marketing_opt_in'=>false,
                ]);
            }
            return ClientAppAccount::create([
                'company_id'=>$company->id,'client_id'=>$client->id,'email'=>$email,'password'=>$data['password'],'active'=>true,
            ]);
        });
        $auth->sendVerification($account);
        return response()->json(['message'=>'Enviamos um código de confirmação para seu e-mail.','verification_required'=>true], 201);
    }

    public function verify(Request $request, ClientAppAuthService $auth, SaasService $saas, OneTimeCodeService $codes): JsonResponse
    {
        $data = $request->validate(['company_slug'=>['required','string'],'email'=>['required','email'],'code'=>['required','digits:6'],'device_name'=>['nullable','string','max:100']]);
        $account = ClientAppAccount::with(['company.subscription.plan','client'])->whereHas('company',fn($q)=>$q->where('slug',trim($data['company_slug']))->where('active',true))
            ->where('email',mb_strtolower(trim($data['email'])))->firstOrFail();
        if (! $account->active || ! $account->client?->active) return response()->json(['message'=>'Este acesso não está mais disponível.'],403);
        $access=$saas->accessState($account->company);
        if (! ($access['allowed']??false)) return response()->json(['message'=>$access['message']??'O acesso desta barbearia está temporariamente indisponível.','code'=>'subscription_blocked'],403);
        $verification = ClientAppVerification::where('client_app_account_id',$account->id)->first();
        if (! $verification || $verification->expires_at->isPast() || $verification->attempts >= 5) return response()->json(['message'=>'Código expirado. Solicite um novo.'], 422);
        if (! $codes->verify((string)$data['code'], (string)$verification->code_hash)) {
            $verification->increment('attempts');
            return response()->json(['message'=>'Código inválido.'], 422);
        }
        DB::transaction(function () use ($account,$verification) { $account->forceFill(['email_verified_at'=>now()])->save(); $verification->delete(); });
        return response()->json($this->sessionPayload($account, $auth->issueToken($account,$data['device_name']??'mobile',$request->ip())));
    }

    public function resend(Request $request, ClientAppAuthService $auth): JsonResponse
    {
        $data=$request->validate(['company_slug'=>['required','string'],'email'=>['required','email']]);
        $account=ClientAppAccount::whereHas('company',fn($q)=>$q->where('slug',trim($data['company_slug']))->where('active',true))->where('email',mb_strtolower(trim($data['email'])))->where('active',true)->firstOrFail();
        if ($account->email_verified_at) return response()->json(['message'=>'E-mail já confirmado.']);
        $auth->sendVerification($account);
        return response()->json(['message'=>'Novo código enviado.']);
    }

    public function login(Request $request, ClientAppAuthService $auth, SaasService $saas, SecurityAuditService $audit): JsonResponse
    {
        $data=$request->validate(['company_slug'=>['required','string'],'email'=>['required','email'],'password'=>['required','string'],'device_name'=>['nullable','string','max:100']]);
        $account=ClientAppAccount::with(['company.subscription.plan','client'])->whereHas('company',fn($q)=>$q->where('slug',trim($data['company_slug']))->where('active',true))->where('email',mb_strtolower(trim($data['email'])))->first();
        if (! $account || ! $account->active || ! $account->client?->active || ! Hash::check($data['password'],$account->password)) {
            $audit->security($request, 'mobile_client_login_failed', null, mb_strtolower(trim($data['email'])), ['company_slug'=>trim($data['company_slug'])]);
            return response()->json(['message'=>'E-mail ou senha inválidos.'],422);
        }
        if (! $account->email_verified_at) return response()->json(['message'=>'Confirme seu e-mail para entrar.','verification_required'=>true],403);
        $access=$saas->accessState($account->company);
        if (! ($access['allowed']??false)) return response()->json(['message'=>$access['message']??'O acesso desta barbearia está temporariamente indisponível.','code'=>'subscription_blocked'],403);
        $payload = $this->sessionPayload($account,$auth->issueToken($account,$data['device_name']??'mobile',$request->ip()));
        $audit->security($request, 'mobile_client_login_success', null, $account->email, ['company_id'=>$account->company_id,'client_id'=>$account->client_id]);
        return response()->json($payload);
    }

    public function googleExchange(Request $request, MobileGoogleCodeService $codes, ClientAppAuthService $auth, SaasService $saas, GoogleOAuthService $google): JsonResponse
    {
        if (! $google->enabled()) return response()->json(['message'=>$google->unavailableMessage()],503);
        $data = $request->validate([
            'code'=>['required','string','min:40','max:200'],
            'device_name'=>['nullable','string','max:100'],
        ]);

        $accountId = $codes->consume('client', $data['code']);
        $account = ClientAppAccount::with(['company.subscription.plan','client'])->find($accountId);
        if (! $account || ! $account->active || ! $account->client?->active || ! $account->company?->active) {
            return response()->json(['message'=>'Este acesso não está mais disponível.'], 403);
        }
        $access=$saas->accessState($account->company);
        if (! ($access['allowed']??false)) return response()->json(['message'=>$access['message']??'O acesso desta barbearia está temporariamente indisponível.','code'=>'subscription_blocked'],403);

        return response()->json($this->sessionPayload($account, $auth->issueToken($account, $data['device_name']??'mobile', $request->ip())));
    }

    public function logout(Request $request): JsonResponse
    {
        $data=$request->validate(['push_token'=>['nullable','string','max:255']]);
        $account=$request->attributes->get('mobileAccount');
        if (! empty($data['push_token'])) {
            MobileDevice::where('client_app_account_id',$account->id)->where('push_token',$data['push_token'])->update(['active'=>false,'last_seen_at'=>now()]);
        }
        $request->attributes->get('mobileToken')?->delete();
        return response()->json(['message'=>'Sessão encerrada.']);
    }

    private function sessionPayload(ClientAppAccount $account, array $token): array
    {
        return $token+['kind'=>'client','profile_required'=>trim((string) $account->client->phone)==='', 'client'=>['id'=>$account->client_id,'name'=>$account->client->name,'email'=>$account->email],'company'=>['id'=>$account->company_id,'name'=>$account->company->name,'slug'=>$account->company->slug]];
    }
}
