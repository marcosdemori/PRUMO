<?php

namespace App\Http\Controllers;

use App\Models\SaasBillingEvent;
use App\Models\SaasPlan;
use App\Models\SaasPlanChangeRequest;
use App\Services\OnboardingService;
use App\Services\SaasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\SaasCheckout;
use App\Services\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    public function plan(SaasService $saas): View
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

        return view('account.plan', compact('subscription', 'usage', 'plans', 'billingEvents', 'pendingRequest'));
    }

    public function checkout(\App\Models\SaasPlan $plan, PaymentGateway $gateway): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id && in_array($user->role, ['owner','admin'], true), 403);
        abort_unless($plan->active, 404);

        $checkout = SaasCheckout::create([
            'company_id' => $user->company_id,
            'saas_plan_id' => $plan->id,
            'status' => 'creating',
            'gateway' => config('services.mercadopago.enabled') ? 'mercadopago' : 'manual',
            'amount' => $plan->monthly_price,
        ]);

        try {
            $data = $gateway->createCheckout([
                'company_id' => $user->company_id,
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'amount' => $plan->monthly_price,
                'external_reference' => $checkout->id,
                'payer_email' => $user->email,
            ]);
            $checkout->update([
                'status' => $data['status'] ?? 'pending',
                'external_id' => $data['id'] ?? null,
                'metadata' => [
                    'checkout_url' => $data['url'] ?? null,
                    'sandbox_url' => $data['sandbox_url'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            $checkout->update(['status'=>'failed','metadata'=>['error'=>$e->getMessage()]]);
            report($e);
            return back()->withErrors(['checkout' => 'Não foi possível iniciar o pagamento online. Verifique a configuração do provedor de pagamentos.']);
        }

        if (! empty($data['url'])) {
            return redirect()->away($data['url']);
        }
        return back()->with('success','Pagamento online PRUMO criado: '.$checkout->external_id);
    }

    public function requestPlanChange(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->company_id && in_array($user->role, ['owner','admin'], true), 403);

        $data = $request->validate([
            'saas_plan_id' => ['required','integer',Rule::exists('saas_plans','id')->where('active', true)],
            'message' => ['nullable','string','max:1000'],
        ]);
        $currentPlanId = $user->company?->subscription?->saas_plan_id;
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
