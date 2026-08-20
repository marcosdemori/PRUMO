<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\ClientPackage;
use App\Models\Coupon;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyMovement;
use App\Models\MembershipPlan;
use App\Models\RecurrenceSale;
use App\Models\Referral;
use App\Models\Service;
use App\Models\ServicePackage;
use App\Services\CashRegisterService;
use App\Services\RecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurrenceController extends Controller
{
    public function index(RecurrenceService $recurrence, CashRegisterService $cashRegisters): View
    {
        $user = Auth::user();
        $this->authorizeAccess($user->role);
        $companyId = $user->company_id;

        ClientPackage::where('company_id',$companyId)->where('status','active')->whereDate('expires_at','<',today())->update(['status'=>'expired']);
        ClientMembership::where('company_id',$companyId)->where('status','active')->whereDate('current_period_end','<',today())->update(['status'=>'expired']);

        $settings = $recurrence->settings($companyId);
        $services = Service::where('company_id',$companyId)->where('active',true)->orderBy('name')->get();
        $clients = Client::where('company_id',$companyId)->where('active',true)->orderBy('name')->limit(300)->get();
        $packages = ServicePackage::with('items.service')->where('company_id',$companyId)->orderByDesc('active')->orderBy('name')->get();
        $plans = MembershipPlan::with('items.service')->where('company_id',$companyId)->orderByDesc('active')->orderBy('name')->get();
        $coupons = Coupon::where('company_id',$companyId)->latest()->limit(30)->get();
        $activePackageCount = ClientPackage::where('company_id',$companyId)->where('status','active')->count();
        $activeMembershipCount = ClientMembership::where('company_id',$companyId)->where('status','active')->count();
        $activePackages = ClientPackage::with(['package','client'])->where('company_id',$companyId)->where('status','active')->latest('purchased_at')->limit(30)->get();
        $activeMemberships = ClientMembership::with(['plan','client'])->where('company_id',$companyId)->where('status','active')->latest()->limit(30)->get();
        $sales = RecurrenceSale::where('company_id',$companyId)->whereMonth('paid_at',now()->month)->whereYear('paid_at',now()->year)->sum('amount');
        $loyaltyPoints = LoyaltyAccount::where('company_id',$companyId)->sum('points_balance');
        $recentMovements = LoyaltyMovement::with('client')->where('company_id',$companyId)->latest()->limit(20)->get();
        $referrals = Referral::with(['referrer','referred'])->where('company_id',$companyId)->latest()->limit(20)->get();
        $cashRegister = $cashRegisters->current($user);

        return view('recurrence.index', compact('settings','services','clients','packages','plans','coupons','activePackages','activeMemberships','activePackageCount','activeMembershipCount','sales','loyaltyPoints','recentMovements','referrals','cashRegister'));
    }

    public function updateSettings(Request $request, RecurrenceService $recurrence): RedirectResponse
    {
        $user=Auth::user(); $this->authorizeManage($user->role);
        $data=$request->validate([
            'enabled'=>['nullable','boolean'],'points_per_currency'=>['required','numeric','min:0','max:100'],
            'currency_per_point'=>['required','numeric','min:0.001','max:100'],'minimum_redeem_points'=>['required','integer','min:1','max:100000'],
            'referrer_reward_points'=>['required','integer','min:0','max:100000'],'referred_reward_points'=>['required','integer','min:0','max:100000'],
        ]);
        $recurrence->settings($user->company_id)->update(array_merge($data,['enabled'=>$request->boolean('enabled')]));
        return back()->with('success','Programa de fidelidade atualizado.');
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $user=Auth::user(); $this->authorizeManage($user->role);
        $data=$request->validate(['name'=>['required','string','max:120'],'description'=>['nullable','string','max:1000'],'price'=>['required','numeric','min:0.01'],'validity_days'=>['required','integer','min:1','max:730'],'services'=>['required','array'],'services.*'=>['nullable','integer','min:0','max:100']]);
        $validServices=Service::where('company_id',$user->company_id)->whereIn('id',array_keys($data['services']))->pluck('id')->all();
        $items=collect($data['services'])->filter(fn($qty,$id)=>(int)$qty>0 && in_array((int)$id,$validServices,true));
        if($items->isEmpty()) return back()->withErrors(['services'=>'Informe pelo menos um serviço com quantidade maior que zero.'])->withInput();
        DB::transaction(function()use($data,$items,$user){$package=ServicePackage::create(['company_id'=>$user->company_id,'name'=>$data['name'],'description'=>$data['description']??null,'price'=>$data['price'],'validity_days'=>$data['validity_days'],'active'=>true]);foreach($items as $serviceId=>$qty)$package->items()->create(['service_id'=>(int)$serviceId,'quantity'=>(int)$qty]);});
        return back()->with('success','Pacote criado.');
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $user=Auth::user(); $this->authorizeManage($user->role);
        $data=$request->validate(['name'=>['required','string','max:120'],'description'=>['nullable','string','max:1000'],'price'=>['required','numeric','min:0.01'],'cycle_days'=>['required','integer','min:7','max:365'],'services'=>['required','array'],'services.*'=>['nullable','integer','min:0','max:100']]);
        $validServices=Service::where('company_id',$user->company_id)->whereIn('id',array_keys($data['services']))->pluck('id')->all();
        $items=collect($data['services'])->filter(fn($qty,$id)=>(int)$qty>0 && in_array((int)$id,$validServices,true));
        if($items->isEmpty()) return back()->withErrors(['services'=>'Informe pelo menos um serviço incluído no clube.'])->withInput();
        DB::transaction(function()use($data,$items,$user){$plan=MembershipPlan::create(['company_id'=>$user->company_id,'name'=>$data['name'],'description'=>$data['description']??null,'price'=>$data['price'],'cycle_days'=>$data['cycle_days'],'active'=>true]);foreach($items as $serviceId=>$qty)$plan->items()->create(['service_id'=>(int)$serviceId,'quantity_per_cycle'=>(int)$qty]);});
        return back()->with('success','Plano do clube criado.');
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $user=Auth::user(); $this->authorizeManage($user->role);
        $request->merge(['code'=>Str::upper(trim((string)$request->input('code')))]);
        $data=$request->validate([
            'code'=>['required','string','max:40',Rule::unique('coupons','code')->where('company_id',$user->company_id)],'name'=>['required','string','max:120'],
            'discount_type'=>['required','in:percentage,fixed'],'discount_value'=>['required','numeric','min:0.01','max:100000'],
            'minimum_order_value'=>['required','numeric','min:0'],'maximum_discount'=>['nullable','numeric','min:0.01'],
            'starts_at'=>['nullable','date'],'ends_at'=>['nullable','date','after_or_equal:starts_at'],'max_redemptions'=>['nullable','integer','min:1'],'max_per_client'=>['required','integer','min:1','max:100'],
        ]);
        $data['code']=Str::upper(trim($data['code'])); $data['company_id']=$user->company_id;$data['active']=true;Coupon::create($data);
        return back()->with('success','Cupom criado.');
    }

    public function sellPackage(Request $request, RecurrenceService $recurrence): RedirectResponse
    {
        $user=Auth::user();$this->authorizeAccess($user->role);$data=$request->validate(['client_id'=>['required','integer'],'package_id'=>['required','integer'],'payment_method'=>['required','in:cash,pix,debit_card,credit_card,bank_transfer,other']]);
        $client=Client::where('company_id',$user->company_id)->findOrFail($data['client_id']);$package=ServicePackage::where('company_id',$user->company_id)->where('active',true)->findOrFail($data['package_id']);$recurrence->sellPackage($package,$client,$user,$data['payment_method']);
        return back()->with('success','Pacote vendido e liberado para o cliente.');
    }

    public function sellMembership(Request $request, RecurrenceService $recurrence): RedirectResponse
    {
        $user=Auth::user();$this->authorizeAccess($user->role);$data=$request->validate(['client_id'=>['required','integer'],'membership_plan_id'=>['required','integer'],'payment_method'=>['required','in:cash,pix,debit_card,credit_card,bank_transfer,other']]);
        $client=Client::where('company_id',$user->company_id)->findOrFail($data['client_id']);$plan=MembershipPlan::where('company_id',$user->company_id)->where('active',true)->findOrFail($data['membership_plan_id']);$recurrence->sellMembership($plan,$client,$user,$data['payment_method']);
        return back()->with('success','Clube ativado para o cliente.');
    }

    public function storeReferral(Request $request, RecurrenceService $recurrence): RedirectResponse
    {
        $user=Auth::user();$this->authorizeAccess($user->role);$data=$request->validate(['referrer_client_id'=>['required','integer'],'referred_client_id'=>['required','integer','different:referrer_client_id']]);
        $referrer=Client::where('company_id',$user->company_id)->findOrFail($data['referrer_client_id']);$referred=Client::where('company_id',$user->company_id)->findOrFail($data['referred_client_id']);$recurrence->createReferral($referrer,$referred,$user);
        return back()->with('success','Indicação registrada. O bônus será liberado na primeira comanda concluída do indicado.');
    }

    private function authorizeAccess(string $role):void { abort_unless(in_array($role,['owner','admin','reception'],true),403); }
    private function authorizeManage(string $role):void { abort_unless(in_array($role,['owner','admin'],true),403); }
}
