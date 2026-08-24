<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\Commission;
use App\Models\CommissionPayment;
use App\Models\FinancialEntry;
use App\Models\Payment;
use App\Models\Professional;
use App\Models\RecurrenceSale;
use App\Services\CashRegisterService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(CashRegisterService $cashRegisters): View
    {
        $user = Auth::user();
        $this->authorizeFinance($user->role);
        $companyId = $user->company_id;
        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();
        $monthStart = Carbon::today()->startOfMonth();

        $currentRegister = $cashRegisters->current($user);
        if ($currentRegister) {
            $currentRegister->load(['movements' => fn ($q) => $q->latest()->limit(20), 'openedBy']);
        }
        $expectedCash = $currentRegister ? $cashRegisters->expectedCash($currentRegister) : 0;

        $todayPayments = Payment::query()
            ->where('company_id', $companyId)
            ->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');
        $todayRecurring = RecurrenceSale::query()->where('company_id', $companyId)->whereBetween('paid_at', [$todayStart, $todayEnd])
            ->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method');
        foreach ($todayRecurring as $method => $amount) $todayPayments[$method] = (float)($todayPayments[$method] ?? 0) + (float)$amount;

        $pendingPayables = (float) FinancialEntry::where('company_id', $companyId)->where('type', 'payable')->where('status', 'pending')->sum('amount');
        $pendingReceivables = (float) FinancialEntry::where('company_id', $companyId)->where('type', 'receivable')->where('status', 'pending')->sum('amount');
        $overdueCount = FinancialEntry::where('company_id', $companyId)->where('status', 'pending')->whereDate('due_date', '<', today())->count();
        $pendingCommissions = (float) Commission::where('company_id', $companyId)->where('status', 'pending')->sum('amount');

        $entries = FinancialEntry::query()->where('company_id', $companyId)->orderByRaw("status='pending' desc")->orderBy('due_date')->limit(20)->get();
        $registerHistory = CashRegister::query()->with(['openedBy','closedBy'])->where('company_id', $companyId)->latest('opened_at')->limit(8)->get();

        $monthRevenue = (float) Payment::where('company_id', $companyId)->whereBetween('paid_at', [$monthStart, $todayEnd])->sum('amount')
            + (float) RecurrenceSale::where('company_id', $companyId)->whereBetween('paid_at', [$monthStart, $todayEnd])->sum('amount');
        $monthExpenses = (float) FinancialEntry::where('company_id', $companyId)->where('type', 'payable')->where('status', 'paid')->whereBetween('paid_at', [$monthStart, $todayEnd])->sum('amount');
        $monthCommissionPaid = (float) CommissionPayment::where('company_id', $companyId)->whereBetween('paid_at', [$monthStart, $todayEnd])->sum('amount');

        return view('finance.index', compact(
            'currentRegister','expectedCash','todayPayments','pendingPayables','pendingReceivables','overdueCount','pendingCommissions',
            'entries','registerHistory','monthRevenue','monthExpenses','monthCommissionPaid'
        ));
    }

    public function commissions(): View
    {
        $user = Auth::user();
        abort_unless(in_array($user->role, ['owner','admin'], true), 403);
        $companyId = $user->company_id;

        $professionals = Professional::query()
            ->where('company_id', $companyId)
            ->where('active', true)
            ->withSum(['commissions as pending_commission' => fn ($q) => $q->where('status', 'pending')], 'amount')
            ->orderBy('name')->get();
        $pendingCommissions = Commission::with(['professional:id,name','order.client:id,name'])
            ->where('company_id',$companyId)->where('status','pending')
            ->orderBy('generated_at')->orderBy('id')->limit(1000)->get()->groupBy('professional_id');
        $recentPayments = CommissionPayment::with(['professional','items.commission.order.client'])
            ->where('company_id', $companyId)->latest('paid_at')->limit(30)->get();

        return view('finance.commissions', compact('professionals','pendingCommissions','recentPayments'));
    }

    public function report(): View
    {
        $user = Auth::user();
        $this->authorizeFinance($user->role);
        $companyId = $user->company_id;
        $start = now()->startOfMonth();
        $end = now()->endOfDay();

        $orderByMethod = Payment::query()->where('company_id', $companyId)->whereBetween('paid_at', [$start,$end])
            ->selectRaw('method, SUM(amount) total')->groupBy('method')->pluck('total','method');
        $recurringByMethod = RecurrenceSale::query()->where('company_id',$companyId)->whereBetween('paid_at',[$start,$end])
            ->selectRaw('payment_method, SUM(amount) total')->groupBy('payment_method')->pluck('total','payment_method');
        $revenueByMethod = collect(array_unique(array_merge($orderByMethod->keys()->all(),$recurringByMethod->keys()->all())))
            ->map(fn($method)=>(object)['method'=>$method,'total'=>(float)($orderByMethod[$method]??0)+(float)($recurringByMethod[$method]??0)])
            ->sortByDesc('total')->values();

        $orderDaily = Payment::query()->where('company_id', $companyId)->whereBetween('paid_at', [$start,$end])
            ->selectRaw('DATE(paid_at) day, SUM(amount) total')->groupByRaw('DATE(paid_at)')->pluck('total','day');
        $recurringDaily = RecurrenceSale::query()->where('company_id',$companyId)->whereBetween('paid_at',[$start,$end])
            ->selectRaw('DATE(paid_at) day, SUM(amount) total')->groupByRaw('DATE(paid_at)')->pluck('total','day');
        $dailyRevenue = collect(array_unique(array_merge($orderDaily->keys()->all(),$recurringDaily->keys()->all())))
            ->sort()->values()->map(fn($day)=>(object)['day'=>$day,'total'=>(float)($orderDaily[$day]??0)+(float)($recurringDaily[$day]??0)]);
        $paidExpenses = FinancialEntry::query()->where('company_id', $companyId)->where('type','payable')->where('status','paid')->whereBetween('paid_at',[$start,$end])->sum('amount');
        $commissionPaid = CommissionPayment::query()->where('company_id',$companyId)->whereBetween('paid_at',[$start,$end])->sum('amount');
        $recurrenceRevenue = (float) RecurrenceSale::where('company_id',$companyId)->whereBetween('paid_at',[$start,$end])->sum('amount');
        $revenue = (float) $dailyRevenue->sum('total');
        $net = round($revenue - (float)$paidExpenses - (float)$commissionPaid, 2);

        return view('finance.report', compact('start','end','revenueByMethod','dailyRevenue','paidExpenses','commissionPaid','revenue','recurrenceRevenue','net'));
    }

    private function authorizeFinance(string $role): void
    {
        abort_unless(in_array($role, ['owner','admin','reception'], true), 403);
    }
}
