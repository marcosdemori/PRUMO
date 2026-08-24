<?php

namespace App\Http\Controllers;

use App\Models\CompanySubscription;
use App\Models\SaasBillingEvent;
use App\Models\SaasInvoice;
use App\Models\SaasPlan;
use App\Models\SaasPlanChangeRequest;
use App\Services\OnboardingService;
use App\Services\SaasBillingService;
use App\Services\SaasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AccountController extends Controller
{
    public function status(SaasService $saas, OnboardingService $onboardingService): View
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id, 403);
        $state = $saas->accessState($user->company_id);
        $subscription = $saas->subscription($user->company_id);
        $usage = $saas->usage($user->company_id);
        $onboarding = $onboardingService->status($user->company_id);
        return view('account.status', compact('state', 'subscription', 'usage', 'onboarding'));
    }

    public function plan(SaasService $saas, SaasBillingService $billing): View
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id, 403);

        $subscription = $saas->subscription($user->company_id);
        $usage = $saas->usage($user->company_id);
        $plans = SaasPlan::where('active', true)->orderBy('sort_order')->orderBy('monthly_price')->get();
        $billingEvents = SaasBillingEvent::where('company_id', $user->company_id)
            ->latest('occurred_at')->latest('id')->limit(12)->get();
        $pendingRequest = SaasPlanChangeRequest::with(['currentPlan','requestedPlan'])
            ->where('company_id', $user->company_id)->where('status', 'pending')->latest('id')->first();
        $openInvoices = SaasInvoice::where('company_id',$user->company_id)
            ->whereIn('status',['pending','failed'])->orderBy('due_date')->limit(12)->get();
        $recurringCheckout = $subscription ? ($billing->pendingRecurringCheckout($user->company_id) ?: $billing->recurringCheckout($subscription)) : $billing->pendingRecurringCheckout($user->company_id);

        return view('account.plan', compact('subscription', 'usage', 'plans', 'billingEvents', 'pendingRequest', 'openInvoices', 'recurringCheckout'));
    }

    public function checkout(SaasPlan $plan, SaasBillingService $billing): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id && in_array($user->role, ['owner','admin'], true), 403);
        abort_unless($plan->active, 404);

        try {
            $checkout = $billing->startRecurringSubscription($user->company_id, $plan, $user);
        } catch (Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) throw $e;
            report($e);
            return back()->withErrors(['checkout'=>'Não foi possível iniciar a renovação automática. Verifique a configuração do Mercado Pago e tente novamente.']);
        }

        $url = data_get($checkout->metadata,'checkout_url');
        if ($url) return redirect()->away($url);
        return back()->with('success','Assinatura recorrente criada. Conclua a autorização no Mercado Pago para ativar a renovação automática.');
    }

    public function payInvoice(SaasInvoice $invoice, SaasBillingService $billing): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id && in_array($user->role,['owner','admin'],true),403);
        abort_unless($invoice->company_id === $user->company_id,404);

        try {
            $checkout = $billing->createInvoiceCheckout($invoice,$user);
        } catch (Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) throw $e;
            report($e);
            return back()->withErrors(['invoice'=>'Não foi possível iniciar o pagamento desta fatura.']);
        }

        $url=data_get($checkout->metadata,'checkout_url');
        if ($url) return redirect()->away($url);
        return back()->with('success','Cobrança preparada. Aguarde a confirmação do pagamento.');
    }

    public function cancelRecurring(Request $request, SaasBillingService $billing): RedirectResponse
    {
        $user=Auth::user();
        abort_unless($user && $user->company_id && in_array($user->role,['owner','admin'],true),403);
        $subscription=CompanySubscription::where('company_id',$user->company_id)->firstOrFail();
        $scope=$request->validate(['scope'=>['nullable',Rule::in(['pending','all'])]])['scope'] ?? 'all';
        try {
            $billing->cancelRecurringSubscription($subscription, $scope === 'pending');
        } catch (Throwable $e) {
            if ($e instanceof \Illuminate\Validation\ValidationException) throw $e;
            report($e);
            return back()->withErrors(['subscription'=>'Não foi possível cancelar a renovação automática no Mercado Pago.']);
        }
        return back()->with('success',$scope === 'pending' ? 'Autorização pendente cancelada. A renovação já existente, se houver, foi preservada.' : 'Renovação automática cancelada. O acesso permanece válido até o fim do período já pago.');
    }

    public function requestPlanChange(Request $request, SaasBillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->company_id && in_array($user->role, ['owner','admin'], true), 403);

        $data = $request->validate([
            'saas_plan_id' => ['required','integer',Rule::exists('saas_plans','id')->where('active', true)],
            'message' => ['nullable','string','max:1000'],
        ]);
        $currentPlanId = $user->company?->subscription?->saas_plan_id;
        if ($billing->pendingRecurringCheckout($user->company_id)) {
            return back()->withErrors(['saas_plan_id'=>'Já existe uma autorização ou mudança de plano online em andamento. Cancele essa tentativa antes de abrir uma solicitação manual.']);
        }
        if ((int) $currentPlanId === (int) $data['saas_plan_id']) {
            return back()->withErrors(['saas_plan_id' => 'Este já é o plano atual da sua empresa.']);
        }

        SaasPlanChangeRequest::where('company_id', $user->company_id)->where('status', 'pending')
            ->update(['status' => 'superseded', 'reviewed_at' => now()]);

        SaasPlanChangeRequest::create([
            'company_id' => $user->company_id,
            'current_plan_id' => $currentPlanId,
            'requested_plan_id' => $data['saas_plan_id'],
            'requested_by_user_id' => $user->id,
            'status' => 'pending',
            'message' => $data['message'] ?? null,
        ]);

        return back()->with('success', 'Solicitação enviada para a Administração PRUMO.');
    }
}
