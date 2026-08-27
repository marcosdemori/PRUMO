<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientAppAccount;
use App\Models\MobileAccessCode;
use App\Models\MobileDevice;
use App\Models\User;
use App\Services\OneTimeCodeService;
use App\Services\SessionSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class MobileAccessController extends Controller
{
    public function __construct(private readonly OneTimeCodeService $codes, private readonly SessionSecurityService $sessions) {}
    public function requestClientReset(Request $request): JsonResponse
    {
        $data=$request->validate(['company_slug'=>['required','string'],'email'=>['required','email']]);
        $account=ClientAppAccount::whereHas('company',fn($q)=>$q->where('slug',$data['company_slug']))->where('email',mb_strtolower(trim($data['email'])))->where('active',true)->first();
        if ($account) {
            try { $this->sendCode('client',$account->id,$account->email); } catch (Throwable $e) { report($e); }
        }
        return response()->json(['message'=>'Se a conta existir, o código será enviado ao e-mail informado.']);
    }

    public function requestStaffReset(Request $request): JsonResponse
    {
        $data=$request->validate(['email'=>['required','email']]);
        $user=User::whereRaw('LOWER(email) = ?',[mb_strtolower(trim($data['email']))])
            ->whereNotNull('company_id')
            ->where('active',true)
            ->whereIn('role',['owner','admin','reception','barber'])
            ->first();
        if ($user) {
            try { $this->sendCode('staff',$user->id,$user->email); } catch (Throwable $e) { report($e); }
        }
        return response()->json(['message'=>'Se a conta existir, o código será enviado ao e-mail informado.']);
    }

    public function resetClient(Request $request): JsonResponse
    {
        $data=$request->validate(['company_slug'=>['required','string'],'email'=>['required','email'],'code'=>['required','digits:6'],'password'=>['required',Password::min(12)->mixedCase()->numbers()->symbols(),'confirmed','max:100']]);
        $account=ClientAppAccount::whereHas('company',fn($q)=>$q->where('slug',$data['company_slug']))->where('email',mb_strtolower(trim($data['email'])))->where('active',true)->first();
        if (! $account) throw ValidationException::withMessages(['code'=>'Código inválido ou expirado.']);
        $this->consumeCode('client',$account->id,$data['code'],function () use ($account,$data) { $account->update(['password'=>$data['password']]); $account->tokens()->delete(); });
        return response()->json(['message'=>'Senha alterada. Entre novamente.']);
    }

    public function resetStaff(Request $request): JsonResponse
    {
        $data=$request->validate(['email'=>['required','email'],'code'=>['required','digits:6'],'password'=>['required',Password::min(12)->mixedCase()->numbers()->symbols(),'confirmed','max:100']]);
        $user=User::whereRaw('LOWER(email) = ?',[mb_strtolower(trim($data['email']))])
            ->whereNotNull('company_id')
            ->where('active',true)
            ->whereIn('role',['owner','admin','reception','barber'])
            ->first();
        if (! $user) throw ValidationException::withMessages(['code'=>'Código inválido ou expirado.']);
        $this->consumeCode('staff',$user->id,$data['code'],function () use ($user,$data) { $user->update(['password'=>Hash::make($data['password'])]); $this->sessions->revokeUser($user); });
        return response()->json(['message'=>'Senha alterada. Entre novamente.']);
    }

    public function registerClientDevice(Request $request): JsonResponse
    {
        $data=$request->validate(['push_token'=>['required','string','max:255'],'platform'=>['nullable','in:android,ios']]);
        $account=$request->attributes->get('mobileAccount');
        MobileDevice::updateOrCreate(['push_token'=>$data['push_token']],['company_id'=>$account->company_id,'client_app_account_id'=>$account->id,'user_id'=>null,'platform'=>$data['platform']??null,'active'=>true,'last_seen_at'=>now()]);
        return response()->json(['message'=>'Notificações ativadas.']);
    }

    public function registerStaffDevice(Request $request): JsonResponse
    {
        $data=$request->validate(['push_token'=>['required','string','max:255'],'platform'=>['nullable','in:android,ios']]);
        $user=$request->attributes->get('staffUser');
        MobileDevice::updateOrCreate(['push_token'=>$data['push_token']],['company_id'=>$user->company_id,'client_app_account_id'=>null,'user_id'=>$user->id,'platform'=>$data['platform']??null,'active'=>true,'last_seen_at'=>now()]);
        return response()->json(['message'=>'Notificações ativadas.']);
    }

    private function sendCode(string $type, int $id, string $email): void
    {
        $existing=MobileAccessCode::where(['subject_type'=>$type,'subject_id'=>$id,'purpose'=>'password_reset'])->first();
        if ($existing && $existing->updated_at && $existing->updated_at->gt(now()->subSeconds(60))) return;
        $code=(string)random_int(100000,999999);
        MobileAccessCode::updateOrCreate(['subject_type'=>$type,'subject_id'=>$id,'purpose'=>'password_reset'],['code_hash'=>$this->codes->hash($code),'attempts'=>0,'expires_at'=>now()->addMinutes(15)]);
        Mail::raw("Seu código para criar uma nova senha no PRUMO é {$code}. Ele expira em 15 minutos.",fn($message)=>$message->to($email)->subject('Nova senha do PRUMO'));
    }

    private function consumeCode(string $type, int $id, string $code, callable $action): void
    {
        $record=MobileAccessCode::where(['subject_type'=>$type,'subject_id'=>$id,'purpose'=>'password_reset'])->first();
        if (! $record || $record->expires_at->isPast() || $record->attempts>=5) throw ValidationException::withMessages(['code'=>'Código expirado. Solicite outro.']);
        if (! $this->codes->verify($code, (string)$record->code_hash)) { $record->increment('attempts'); throw ValidationException::withMessages(['code'=>'Código inválido.']); }
        DB::transaction(function () use ($action,$record) { $action(); $record->delete(); });
    }
}
