<?php
namespace App\Http\Controllers;

use Illuminate\View\View;

class SaasFinanceController extends Controller
{
    public function index(): View
    {
        return view('platform.saas-finance', [
            'title' => 'Financeiro SaaS PRUMO',
            'summary' => [
                'pending' => 0,
                'paid' => 0,
                'overdue' => 0,
            ],
        ]);
    }
}
