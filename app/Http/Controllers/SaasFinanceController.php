<?php
namespace App\Http\Controllers;

use App\Models\SaasInvoice;
use Illuminate\View\View;

class SaasFinanceController extends Controller
{
    public function index(): View
    {
        $invoices = SaasInvoice::with('company')->latest('due_date')->limit(100)->get();
        return view('platform.saas-finance', [
            'title' => 'Financeiro SaaS PRUMO',
            'summary' => [
                'pending' => SaasInvoice::where('status', 'pending')->where(fn ($query) => $query->whereNull('due_date')->orWhereDate('due_date', '>=', today()))->count(),
                'paid' => SaasInvoice::where('status', 'paid')->count(),
                'overdue' => SaasInvoice::where('status', 'pending')->whereDate('due_date', '<', today())->count(),
            ],
            'invoices' => $invoices,
        ]);
    }
}
