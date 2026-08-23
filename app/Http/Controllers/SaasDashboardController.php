<?php
namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\SaasPlan;
use App\Models\CompanySubscription;
use App\Models\SaasBillingEvent;
use Illuminate\View\View;

class SaasDashboardController extends Controller
{
    public function index(): View
    {
        $mrr = (float) CompanySubscription::query()
            ->where('company_subscriptions.status', 'active')
            ->join('saas_plans','company_subscriptions.saas_plan_id','=','saas_plans.id')
            ->sum('saas_plans.monthly_price');
        $metrics = [
            'companies' => Company::count(),
            'active' => CompanySubscription::where('status', 'active')->count(),
            'new' => Company::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'churn' => CompanySubscription::where('status', 'cancelled')->whereBetween('cancelled_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'plans' => SaasPlan::where('active', true)->count(),
            'mrr' => $mrr,
            'arr' => $mrr * 12,
            'revenue' => (float) SaasBillingEvent::where('status', 'paid')->sum('amount'),
        ];
        return view('platform.saas-dashboard', compact('metrics'));
    }
}
