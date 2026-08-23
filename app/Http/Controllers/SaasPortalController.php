<?php
namespace App\Http\Controllers;

use App\Models\SaasBillingEvent;
use App\Models\SaasInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SaasPortalController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id, 403);
        return view('account.saas-portal', [
            'subscription' => $user->company?->subscription?->load('plan'),
            'invoices' => SaasInvoice::where('company_id', $user->company_id)->latest('due_date')->limit(24)->get(),
            'events' => SaasBillingEvent::where('company_id', $user->company_id)->latest('occurred_at')->limit(24)->get(),
        ]);
    }
}
