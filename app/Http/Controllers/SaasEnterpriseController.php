<?php

namespace App\Http\Controllers;

use App\Models\SaasBillingEvent;
use App\Models\Company;
use Illuminate\View\View;

class SaasEnterpriseController extends Controller
{
    public function index(): View
    {
        return view('platform.enterprise', [
            'companies' => Company::query()->count(),
            'revenue' => SaasBillingEvent::query()->sum('amount'),
        ]);
    }
}
