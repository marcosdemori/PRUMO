<?php
namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\SaasPlan;
use App\Models\CompanySubscription;
use Illuminate\View\View;

class SaasDashboardController extends Controller
{
    public function index(): View
    {
        $metrics = [
            'companies' => Company::count(),
            'active' => Company::where('active', true)->count(),
            'plans' => SaasPlan::where('active', true)->count(),
            'mrr' => CompanySubscription::join('saas_plans','company_subscriptions.saas_plan_id','=','saas_plans.id')->sum('saas_plans.monthly_price'),
        ];
        return view('platform.saas-dashboard', compact('metrics'));
    }
}
