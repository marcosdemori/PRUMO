<?php

namespace App\Http\Controllers;

use App\Models\SaasBillingEvent;
use App\Models\SaasInvoice;
use App\Services\SaasBillingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SaasPortalController extends Controller
{
    public function index(SaasBillingService $billing): View
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id, 403);
        $subscription = $user->company?->subscription?->load('plan');
        return view('account.saas-portal', [
            'subscription' => $subscription,
            'recurringCheckout' => $billing->pendingRecurringCheckout($user->company_id) ?: ($subscription ? $billing->recurringCheckout($subscription) : null),
            'invoices' => SaasInvoice::with('plan')->where('company_id', $user->company_id)->latest('due_date')->limit(24)->get(),
            'events' => SaasBillingEvent::where('company_id', $user->company_id)->latest('occurred_at')->limit(24)->get(),
        ]);
    }
}
