<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use App\Services\SaasService;
use Illuminate\Support\Facades\Auth;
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
}
