<?php
namespace App\Http\Controllers;

use App\Models\CompanySubscription;
use App\Models\SaasOperationAlert;
use Illuminate\View\View;

class SaasOperationsController extends Controller
{
    public function index(): View
    {
        $metrics = [
            'active' => CompanySubscription::where('status','active')->count(),
            'trial' => CompanySubscription::where('status','trial')->count(),
            'attention' => CompanySubscription::whereIn('status',['past_due','suspended'])->count(),
        ];
        $alerts = SaasOperationAlert::latest()->limit(100)->get();
        return view('platform.operations', compact('metrics','alerts'));
    }
}
