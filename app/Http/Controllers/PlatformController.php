<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\CompanyProfile;
use App\Models\PlatformAuditLog;
use App\Models\SaasPlan;
use App\Models\SaasBillingEvent;
use App\Models\SaasPlanChangeRequest;
use App\Models\User;
use App\Services\PlatformAuditService;
use App\Services\SaasBillingService;
use App\Services\SessionSecurityService;
use App\Services\SaasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Validation\Rules\Password;

class PlatformController extends Controller
{
    public function index(Request $request, SaasService $saas): View
    {
        $query = Company::query()->with(['subscription.plan'])->withCount(['branches']);
        if ($term = trim($request->string('q')->toString())) {
            $query->where(fn($q) => $q->where('name','like',"%{$term}%")->orWhere('slug','like',"%{$term}%"));
        }
        if ($status = $request->string('status')->toString()) {
            $query->whereHas('subscription', fn($q) => $q->where('status',$status));
        }
        $companies = $query->orderBy('name')->get();
        $usage = $companies->mapWithKeys(fn($company) => [$company->id => $saas->usage($company->id)]);
        $plans = SaasPlan::orderBy('sort_order')->orderBy('monthly_price')->get();
        $subscriptions = CompanySubscription::whereHas('company', fn($q) => $q->where('active', true));
        $metrics = [
            'companies' => Company::count(),
            'active' => (clone $subscriptions)->whereIn('status',['trial','active'])->count(),
            'trial' => (clone $subscriptions)->where('status','trial')->count(),
            'attention' => (clone $subscriptions)->whereIn('status',['past_due','suspended'])->count(),
            'pending_billing' => SaasBillingEvent::where('status','pending')->count(),
            'pending_plan_changes' => SaasPlanChangeRequest::where('status','pending')->count(),
            'mrr' => (float) CompanySubscription::where('company_subscriptions.status','active')->join('companies','companies.id','=','company_subscriptions.company_id')->where('companies.active',true)->join('saas_plans','saas_plans.id','=','company_subscriptions.saas_plan_id')->sum('saas_plans.monthly_price'),
        ];
        return view('platform.index', compact('companies','usage','plans','metrics'));
    }

    public function show(Company $company, SaasService $saas): View
    {
        $company->load(['subscription.plan','branches']);
        $owners = User::where('company_id',$company->id)->whereIn('role',['owner','admin'])->orderBy('name')->get();
        $plans = SaasPlan::where('active',true)->orWhere('id',$company->subscription?->saas_plan_id)->orderBy('sort_order')->get();
        $usage = $saas->usage($company->id);
        $onboarding = $saas->onboarding($company->id);
        $state = $saas->accessState($company);
        $logs = PlatformAuditLog::with('admin.user')->where('company_id',$company->id)->latest('created_at')->limit(25)->get();
        $pendingPlanChange = SaasPlanChangeRequest::with(['currentPlan','requestedPlan','requestedBy'])->where('company_id',$company->id)->where('status','pending')->latest('created_at')->first();
        return view('platform.show', compact('company','owners','plans','usage','onboarding','state','logs','pendingPlanChange'));
    }

    public function billing(Request $request): View
    {
        $query = SaasBillingEvent::with('company')->latest('occurred_at');
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($type = $request->string('type')->toString()) {
            $query->where('type', $type);
        }
        $events = $query->limit(200)->get();
        $metrics = [
            'pending' => SaasBillingEvent::where('status','pending')->count(),
            'paid' => SaasBillingEvent::where('status','paid')->count(),
            'total' => SaasBillingEvent::count(),
        ];
        $planChangeRequests = SaasPlanChangeRequest::with(['company','currentPlan','requestedPlan','requestedBy'])
            ->where('status','pending')->latest('created_at')->limit(100)->get();
        $metrics['plan_changes'] = $planChangeRequests->count();
        return view('platform.billing', compact('events','metrics','planChangeRequests'));
    }

    public function storeCompany(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:140'],
            'slug' => ['nullable','string','max:100','regex:/^[a-z0-9-]+$/','unique:companies,slug'],
            'branch_name' => ['required','string','max:120'],
            'owner_name' => ['required','string','max:120'],
            'owner_email' => ['required','email','max:150','unique:users,email'],
            'owner_password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols(), 'max:100'],
            'saas_plan_id' => ['required','integer',Rule::exists('saas_plans','id')->where('active',true)],
            'start_as' => ['required',Rule::in(['trial','active'])],
        ]);
        $plan = SaasPlan::findOrFail($data['saas_plan_id']);
        if ($data['start_as']==='trial' && (int)$plan->trial_days < 1) return back()->withErrors(['start_as'=>'Esse plano não possui período de avaliação.'])->withInput();
        $slug = $data['slug'] ?: Str::slug($data['name']);
        if ($slug === '') return back()->withErrors(['slug'=>'Informe um nome que gere um endereço válido ou preencha o código de identificação manualmente.'])->withInput();
        if (Company::where('slug',$slug)->exists()) return back()->withErrors(['slug'=>'Esse endereço já está em uso.'])->withInput();

        $company = DB::transaction(function () use ($data,$plan,$slug) {
            $company = Company::create(['name'=>$data['name'],'slug'=>$slug,'active'=>true]);
            CompanyProfile::create(['company_id'=>$company->id,'booking_enabled'=>true]);
            $branch = Branch::create(['company_id'=>$company->id,'name'=>$data['branch_name'],'active'=>true]);
            User::create(['company_id'=>$company->id,'branch_id'=>$branch->id,'name'=>$data['owner_name'],'email'=>$data['owner_email'],'password'=>Hash::make($data['owner_password']),'role'=>'owner','active'=>true]);
            $status = $data['start_as'];
            CompanySubscription::create([
                'company_id'=>$company->id,'saas_plan_id'=>$plan->id,'status'=>$status,'started_at'=>now(),
                'trial_ends_at'=>$status==='trial' ? now()->addDays((int)$plan->trial_days) : null,
                'current_period_start'=>$status==='active' ? now() : null,
                'current_period_end'=>$status==='active' ? now()->addMonth() : null,
                'updated_by_platform_admin_id'=>request()->user()->platformAdmin->id,
            ]);
            return $company;
        });
        $audit->log($request,'company.created',$company->id,Company::class,$company->id,['plan_id'=>$plan->id,'start_as'=>$data['start_as']]);
        return redirect()->route('platform.companies.show',$company)->with('success','Barbearia criada e pronta para a implantação.');
    }

    public function updateSubscription(Request $request, Company $company, PlatformAuditService $audit, SaasBillingService $billing): RedirectResponse
    {
        $data = $request->validate([
            'saas_plan_id' => ['required','integer','exists:saas_plans,id'],
            'status' => ['required',Rule::in(['trial','active','past_due','suspended','cancelled'])],
            'trial_ends_at' => ['nullable','required_if:status,trial','date'],
            'current_period_end' => ['nullable','date'],
            'grace_until' => ['nullable','date'],
            'manual_notes' => ['nullable','string','max:2000'],
        ]);
        $subscription = CompanySubscription::firstOrNew(['company_id'=>$company->id]);
        $before = $subscription->exists ? $subscription->only([
            'saas_plan_id','status','billing_mode','gateway_subscription_id','gateway_subscription_status',
            'trial_ends_at','current_period_end','grace_until',
        ]) : [];

        $changesRecurringTerms = $subscription->exists
            && $subscription->hasRecurringBilling()
            && ((int) $subscription->saas_plan_id !== (int) $data['saas_plan_id'] || $data['status'] !== 'active');
        if ($changesRecurringTerms) {
            try {
                $billing->cancelRecurringSubscription($subscription);
                $subscription->refresh();
            } catch (\Throwable $e) {
                report($e);
                return back()->withErrors([
                    'subscription'=>'A assinatura recorrente não pôde ser cancelada no Mercado Pago. Nenhuma alteração manual foi aplicada.',
                ]);
            }
        }

        $subscription->fill($data);
        $subscription->started_at ??= now();
        $subscription->updated_by_platform_admin_id = $request->user()->platformAdmin->id;
        $subscription->suspended_at = $data['status']==='suspended' ? ($subscription->suspended_at ?? now()) : null;
        $subscription->cancelled_at = $data['status']==='cancelled' ? ($subscription->cancelled_at ?? now()) : null;
        if ($data['status']==='active' && ! $subscription->current_period_start) $subscription->current_period_start = now();
        $subscription->save();
        SaasPlanChangeRequest::where('company_id',$company->id)->where('status','pending')->get()->each(function (SaasPlanChangeRequest $change) use ($subscription, $request) {
            $change->update([
                'status' => (int) $change->requested_plan_id === (int) $subscription->saas_plan_id ? 'approved' : 'rejected',
                'reviewed_by_platform_admin_id' => $request->user()->platformAdmin->id,
                'reviewed_at' => now(),
            ]);
        });
        $audit->log($request,'subscription.updated',$company->id,CompanySubscription::class,$subscription->id,['before'=>$before,'after'=>$subscription->only(['saas_plan_id','status','billing_mode','gateway_subscription_id','gateway_subscription_status','trial_ends_at','current_period_end','grace_until'])]);
        return back()->with('success','Assinatura atualizada.');
    }

    public function toggleCompany(Request $request, Company $company, PlatformAuditService $audit, SessionSecurityService $sessions): RedirectResponse
    {
        $data = $request->validate(['active'=>['required','boolean']]);
        $company->update(['active'=>(bool)$data['active']]);
        if (! $company->active) $sessions->revokeCompany($company);
        $audit->log($request,$company->active ? 'company.activated' : 'company.deactivated',$company->id,Company::class,$company->id);
        return back()->with('success',$company->active ? 'Empresa reativada.' : 'Empresa desativada.');
    }

    public function storePlan(Request $request, PlatformAuditService $audit): RedirectResponse
    {
        $data = $this->planData($request);
        $plan = SaasPlan::create($data);
        $audit->log($request,'plan.created',null,SaasPlan::class,$plan->id,$plan->only(['name','slug','monthly_price']));
        return back()->with('success','Plano de assinatura criado.');
    }

    public function updatePlan(Request $request, SaasPlan $plan, PlatformAuditService $audit): RedirectResponse
    {
        $data = $this->planData($request,$plan->id);
        $plan->update($data);
        $audit->log($request,'plan.updated',null,SaasPlan::class,$plan->id,$plan->only(['name','slug','monthly_price','active']));
        return back()->with('success','Plano atualizado.');
    }

    private function planData(Request $request, ?int $ignoreId = null): array
    {
        $slugRule = Rule::unique('saas_plans','slug'); if ($ignoreId) $slugRule->ignore($ignoreId);
        $data = $request->validate([
            'name'=>['required','string','max:100'], 'slug'=>['required','string','max:100','regex:/^[a-z0-9-]+$/',$slugRule],
            'description'=>['nullable','string','max:1000'], 'monthly_price'=>['required','numeric','min:0','max:99999'],
            'trial_days'=>['required','integer','min:0','max:90'], 'max_branches'=>['nullable','integer','min:1','max:999'],
            'max_users'=>['nullable','integer','min:1','max:9999'], 'max_professionals'=>['nullable','integer','min:1','max:9999'],
            'max_monthly_appointments'=>['nullable','integer','min:1','max:999999'], 'sort_order'=>['required','integer','min:0','max:999'],
            'active'=>['nullable','boolean'],
        ]);
        $data['active'] = $request->boolean('active');
        return $data;
    }
}
