<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Commission;
use App\Models\CommissionPayment;
use App\Models\Professional;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\UserAppToken;
use App\Models\MobileDevice;
use App\Services\OrderService;
use App\Services\PermissionService;
use App\Services\AutomationService;
use App\Services\BusinessInsightService;
use App\Services\MobileGoogleCodeService;
use App\Services\MobilePushService;
use App\Services\GoogleOAuthService;
use App\Services\SaasService;
use App\Services\SecurityAuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffMobileController extends Controller
{
    public function login(Request $request, SaasService $saas, SecurityAuditService $audit): JsonResponse
    {
        $data=$request->validate(['email'=>['required','email'],'password'=>['required','string'],'device_name'=>['nullable','string','max:100']]);
        $user=User::with(['company.subscription.plan','company.profile','branch','professional'])->whereRaw('LOWER(email) = ?',[mb_strtolower(trim($data['email']))])->first();
        if (! $user || ! $user->active || ! $user->company?->active || ! Hash::check($data['password'],$user->password)) {
            $audit->security($request, 'mobile_staff_login_failed', $user, mb_strtolower(trim($data['email'])));
            return response()->json(['message'=>'E-mail ou senha inválidos.'],422);
        }
        if (! in_array($user->role,['owner','admin','reception','barber'],true)) return response()->json(['message'=>'Este perfil não possui acesso ao aplicativo operacional.'],403);
        if ($user->role==='barber' && ! $user->professional?->active) return response()->json(['message'=>'Vincule este usuário a um profissional ativo antes de acessar o aplicativo.'],403);
        $access=$saas->accessState($user->company);
        if (! ($access['allowed']??false)) return response()->json(['message'=>$access['message']??'O acesso desta barbearia está temporariamente indisponível.','code'=>'subscription_blocked'],403);

        $payload = $this->sessionPayload($user, $this->issueToken($user, $data['device_name']??'mobile', $request->ip()));
        $audit->security($request, 'mobile_staff_login_success', $user);
        return response()->json($payload);
    }

    public function googleExchange(Request $request, MobileGoogleCodeService $codes, SaasService $saas, GoogleOAuthService $google): JsonResponse
    {
        if (! $google->enabled()) return response()->json(['message'=>$google->unavailableMessage()],503);
        $data = $request->validate([
            'code'=>['required','string','min:40','max:200'],
            'device_name'=>['nullable','string','max:100'],
        ]);

        $userId = $codes->consume('staff', $data['code']);
        $user = User::with(['company.subscription.plan','company.profile','branch','professional'])->find($userId);
        if (! $user || ! $user->active || ! $user->company?->active) return response()->json(['message'=>'Este acesso não está mais disponível.'],403);
        if (! in_array($user->role,['owner','admin','reception','barber'],true)) return response()->json(['message'=>'Este perfil não possui acesso ao aplicativo operacional.'],403);
        if ($user->role==='barber' && ! $user->professional?->active) return response()->json(['message'=>'Vincule este usuário a um profissional ativo antes de acessar o aplicativo.'],403);
        $access=$saas->accessState($user->company);
        if (! ($access['allowed']??false)) return response()->json(['message'=>$access['message']??'O acesso desta barbearia está temporariamente indisponível.','code'=>'subscription_blocked'],403);

        return response()->json($this->sessionPayload($user, $this->issueToken($user, $data['device_name']??'mobile', $request->ip())));
    }

    public function logout(Request $request): JsonResponse
    {
        $data=$request->validate(['push_token'=>['nullable','string','max:255']]);
        $user=$request->attributes->get('staffUser');
        if (! empty($data['push_token'])) {
            MobileDevice::where('user_id',$user->id)->where('push_token',$data['push_token'])->update(['active'=>false,'last_seen_at'=>now()]);
        }
        $request->attributes->get('staffToken')?->delete();
        return response()->json(['message'=>'Sessão encerrada.']);
    }

    private function issueToken(User $user, string $deviceName, ?string $ip): array
    {
        $plain=Str::random(80);
        $token=$user->appTokens()->create(['name'=>mb_substr($deviceName,0,100),'token_hash'=>hash('sha256',$plain),'last_used_at'=>now(),'expires_at'=>now()->addDays((int)config('prumo.mobile_token_days',30))]);
        $user->forceFill(['last_login_at'=>now(),'last_login_ip'=>$ip])->save();
        $staleIds=$user->appTokens()->whereKeyNot($token->id)->orderByDesc('last_used_at')->skip(4)->take(100)->pluck('id');
        if ($staleIds->isNotEmpty()) UserAppToken::whereIn('id',$staleIds)->delete();
        return ['token'=>$plain,'expires_at'=>$token->expires_at->toIso8601String()];
    }

    private function sessionPayload(User $user, array $token): array
    {
        return $token+['kind'=>'staff','user'=>$this->userPayload($user),'company'=>['id'=>$user->company_id,'name'=>$user->company->name,'slug'=>$user->company->slug]];
    }

    public function bootstrap(Request $request, PermissionService $permissions, BusinessInsightService $insights): JsonResponse
    {
        $user=$request->attributes->get('staffUser'); $professional=$request->attributes->get('staffProfessional');
        $today=$this->appointments($request)->whereBetween('scheduled_at',[today(),today()->endOfDay()])->get();
        $next=$today->first(fn($item)=>$item->scheduled_at->gte(now()) && ! in_array($item->status,['cancelled','no_show','completed'],true));
        $commission=$professional ? Commission::where('company_id',$user->company_id)->where('professional_id',$professional->id)->whereBetween('generated_at',[now()->startOfMonth(),now()->endOfMonth()])->sum('amount') : 0;
        $business = in_array($user->role, ['owner','admin'], true) ? $insights->dashboard($user->company_id) : null;
        return response()->json([
            'version'=>config('prumo.version'),'user'=>$this->userPayload($user),'company'=>['id'=>$user->company_id,'name'=>$user->company->name,'profile'=>$user->company->profile],
            'summary'=>['today_total'=>$today->whereNotIn('status',['cancelled','no_show'])->count(),'waiting'=>$today->whereIn('status',['scheduled','confirmed'])->count(),'completed'=>$today->where('status','completed')->count(),'month_commission'=>(float)$commission],
            'business'=>$business,
            'next_appointment'=>$next,'capabilities'=>['all_agendas'=>$professional===null,'serve'=>$permissions->allows($user,'appointments.service'),'manage'=>$permissions->allows($user,'appointments.manage')],
        ]);
    }

    public function agenda(Request $request): JsonResponse
    {
        $date=$request->validate(['date'=>['nullable','date']])['date']??now()->toDateString();
        $start=Carbon::parse($date)->startOfDay();
        return response()->json(['date'=>$start->toDateString(),'appointments'=>$this->appointments($request)->whereBetween('scheduled_at',[$start,$start->copy()->endOfDay()])->get()]);
    }

    public function commissions(Request $request): JsonResponse
    {
        $professional=$request->attributes->get('staffProfessional');
        if (! $professional) return response()->json(['professional'=>null,'month_total'=>0,'pending_total'=>0,'commissions'=>[],'payments'=>[]]);
        $items=Commission::with('order.client')->where('company_id',$professional->company_id)->where('professional_id',$professional->id)->whereBetween('generated_at',[now()->startOfMonth(),now()->endOfMonth()])->latest('generated_at')->limit(100)->get();
        $payments=CommissionPayment::with(['items.commission.order.client'])
            ->where('company_id',$professional->company_id)->where('professional_id',$professional->id)
            ->latest('paid_at')->limit(24)->get();
        return response()->json([
            'professional'=>$professional,
            'month_total'=>(float)$items->sum('amount'),
            'pending_total'=>(float)Commission::where('company_id',$professional->company_id)->where('professional_id',$professional->id)->where('status','pending')->sum('amount'),
            'commissions'=>$items,
            'payments'=>$payments,
        ]);
    }

    public function action(Request $request, Appointment $appointment, PermissionService $permissions, OrderService $orders, AutomationService $automations, MobilePushService $push): JsonResponse
    {
        $user=$request->attributes->get('staffUser'); $professional=$request->attributes->get('staffProfessional');
        abort_unless($appointment->company_id===$user->company_id && (! $professional || $appointment->professional_id===$professional->id),404);
        $permissions->assert($user,'appointments.service');
        $data=$request->validate(['action'=>['required','in:check_in,start,no_show']]);
        if (in_array($appointment->status,['cancelled','completed'],true)) throw ValidationException::withMessages(['appointment'=>'Este atendimento não aceita mais alterações.']);
        if ($data['action']==='check_in' && ! in_array($appointment->status,['scheduled','confirmed'],true)) throw ValidationException::withMessages(['appointment'=>'O registro de chegada não está disponível nesta situação.']);
        if ($data['action']==='start' && ! in_array($appointment->status,['scheduled','confirmed','in_service'],true)) throw ValidationException::withMessages(['appointment'=>'Este atendimento não pode ser iniciado.']);
        if ($data['action']==='no_show' && ! in_array($appointment->status,['scheduled','confirmed'],true)) throw ValidationException::withMessages(['appointment'=>'A falta não pode ser registrada nesta situação.']);

        $order=null;
        DB::transaction(function () use ($appointment,$data,$user) {
            $locked=Appointment::lockForUpdate()->findOrFail($appointment->id); $previous=$locked->status;
            if ($data['action']==='check_in') $locked->forceFill(['status'=>$locked->status==='scheduled'?'confirmed':$locked->status,'checked_in_at'=>$locked->checked_in_at??now()])->save();
            if ($data['action']==='start') $locked->forceFill(['status'=>'in_service','checked_in_at'=>$locked->checked_in_at??now(),'service_started_at'=>$locked->service_started_at??now()])->save();
            if ($data['action']==='no_show') $locked->forceFill(['status'=>'no_show'])->save();
            if ($previous!==$locked->status || $data['action']==='check_in') AppointmentStatusHistory::create(['company_id'=>$locked->company_id,'appointment_id'=>$locked->id,'changed_by_user_id'=>$user->id,'from_status'=>$previous,'to_status'=>$locked->status,'source'=>'staff_mobile']);
        });
        if ($data['action']==='start') $order=$orders->openFromAppointment($appointment->fresh());
        if ($data['action']==='no_show') {
            $fresh=$appointment->fresh();
            $automations->cancelAppointmentMessages($fresh);
            $automations->queueWaitlistForOpening($fresh);
        }
        $account=$appointment->client?->appAccount;
        if ($account && in_array($data['action'],['check_in','start','no_show'],true)) $push->toClient($account->id,'Atualização do atendimento',match($data['action']){'check_in'=>'Sua chegada foi confirmada.','start'=>'Seu atendimento começou.','no_show'=>'O horário foi marcado como não comparecimento.'},['screen'=>'appointments','appointment_id'=>$appointment->id]);
        return response()->json(['message'=>match($data['action']){'check_in'=>'Cliente recebido.','start'=>'Atendimento iniciado.','no_show'=>'Falta registrada.'},'appointment'=>$appointment->fresh(['client','service','professional','order']),'order_id'=>$order?->id]);
    }

    public function order(Request $request, Appointment $appointment, OrderService $orders, PermissionService $permissions): JsonResponse
    {
        $this->assertAppointmentAccess($request,$appointment);
        $permissions->assert($request->attributes->get('staffUser'),'appointments.service');
        if (! in_array($appointment->status,['in_service'],true)) throw ValidationException::withMessages(['appointment'=>'Inicie o atendimento antes de abrir a comanda.']);
        $order=$orders->openFromAppointment($appointment)->load('items');
        return response()->json($this->orderPayload($appointment,$order));
    }

    public function addOrderItem(Request $request, Appointment $appointment, OrderService $orders, PermissionService $permissions): JsonResponse
    {
        $this->assertAppointmentAccess($request,$appointment);
        $user=$request->attributes->get('staffUser'); $permissions->assert($user,'appointments.service');
        $data=$request->validate(['item_type'=>['required','in:service,product'],'item_id'=>['required','integer'],'quantity'=>['required','numeric','min:0.001','max:999']]);
        $order=$orders->openFromAppointment($appointment);
        if ($order->status!=='open') throw ValidationException::withMessages(['order'=>'Esta comanda não está aberta.']);
        $item=$data['item_type']==='service'
            ? Service::where('company_id',$user->company_id)->where('active',true)->findOrFail($data['item_id'])
            : Product::where('company_id',$user->company_id)->where('active',true)->findOrFail($data['item_id']);
        $price=(float)($data['item_type']==='service'?$item->price:$item->sale_price); $quantity=(float)$data['quantity'];
        $order->items()->create(['company_id'=>$user->company_id,'item_type'=>$data['item_type'],'service_id'=>$data['item_type']==='service'?$item->id:null,'product_id'=>$data['item_type']==='product'?$item->id:null,'description'=>$item->name,'quantity'=>$quantity,'unit_price'=>$price,'total_price'=>round($price*$quantity,2)]);
        $orders->recalculate($order);
        return response()->json($this->orderPayload($appointment,$order->fresh('items')),201);
    }

    public function removeOrderItem(Request $request, Appointment $appointment, OrderItem $item, OrderService $orders, PermissionService $permissions): JsonResponse
    {
        $this->assertAppointmentAccess($request,$appointment);
        $user=$request->attributes->get('staffUser'); $permissions->assert($user,'appointments.service');
        $order=$orders->openFromAppointment($appointment);
        abort_unless($item->company_id===$user->company_id && $item->order_id===$order->id,404);
        if ($order->status!=='open') throw ValidationException::withMessages(['order'=>'Esta comanda não está aberta.']);
        $item->delete(); $orders->recalculate($order);
        return response()->json($this->orderPayload($appointment,$order->fresh('items')));
    }

    public function finalizeOrder(Request $request, Appointment $appointment, OrderService $orders, PermissionService $permissions, MobilePushService $push): JsonResponse
    {
        $this->assertAppointmentAccess($request,$appointment);
        $user=$request->attributes->get('staffUser'); $permissions->assert($user,'orders.manage');
        $data=$request->validate(['payments'=>['required','array','min:1','max:5'],'payments.*.method'=>['required','in:cash,pix,credit_card,debit_card,other'],'payments.*.amount'=>['required','numeric','min:0.01'],'payments.*.reference'=>['nullable','string','max:100']]);
        $order=$orders->openFromAppointment($appointment);
        $closed=$orders->finalize($order,$data['payments'],$user);
        $account=$appointment->client?->appAccount;
        if ($account) $push->toClient($account->id,'Atendimento concluído','Obrigado pela visita! Seu atendimento foi finalizado.',['screen'=>'appointments','appointment_id'=>$appointment->id]);
        return response()->json(['message'=>'Atendimento finalizado com sucesso.','order'=>$closed]);
    }

    private function assertAppointmentAccess(Request $request, Appointment $appointment): void
    {
        $user=$request->attributes->get('staffUser'); $professional=$request->attributes->get('staffProfessional');
        abort_unless($appointment->company_id===$user->company_id && (! $professional || $appointment->professional_id===$professional->id),404);
    }

    private function orderPayload(Appointment $appointment, $order): array
    {
        return ['appointment'=>$appointment->loadMissing(['client:id,name,phone','service:id,name','professional:id,name']),'order'=>$order,'catalog'=>[
            'services'=>Service::where('company_id',$appointment->company_id)->where('active',true)->orderBy('name')->get(['id','name','price']),
            'products'=>Product::where('company_id',$appointment->company_id)->where('active',true)->where('stock_quantity','>',0)->orderBy('name')->get(['id','name','sale_price','stock_quantity']),
        ]];
    }

    private function appointments(Request $request): Builder
    {
        $user=$request->attributes->get('staffUser'); $professional=$request->attributes->get('staffProfessional');
        return Appointment::with(['client:id,name,phone','service:id,name,duration_minutes','professional:id,name,color','order:id,appointment_id,status,total'])->where('company_id',$user->company_id)->when($professional,fn($q)=>$q->where('professional_id',$professional->id))->orderBy('scheduled_at');
    }

    private function userPayload(User $user): array
    {
        return ['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'role'=>$user->role,'professional'=>$user->professional?->only(['id','name','color'])];
    }
}
