<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\CashRegister;
use App\Models\FinancialEntry;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Order;
use App\Models\Product;
use App\Models\Professional;
use App\Models\RecurrenceSale;
use App\Models\ClientMembership;
use App\Models\MessageOutbox;
use App\Models\WaitlistEntry;
use App\Services\BusinessInsightService;
use App\Services\ClientInsightService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ClientInsightService $insights, BusinessInsightService $businessInsights): View
    {
        $user = Auth::user();
        $companyId = $user->company_id;
        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();

        $today = Appointment::with(['client', 'professional', 'service', 'order'])
            ->where('company_id', $companyId)
            ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
            ->orderBy('scheduled_at')
            ->get();

        $revenue = (float) Order::where('company_id', $companyId)
            ->where('status', 'closed')
            ->whereBetween('closed_at', [$todayStart, $todayEnd])
            ->sum('total') + (float) RecurrenceSale::where('company_id',$companyId)->whereBetween('paid_at',[$todayStart,$todayEnd])->sum('amount');
        $activeClients = Client::where('company_id', $companyId)->where('active', true)->count();
        $professionals = Professional::where('company_id', $companyId)->where('active', true)->count();
        $openOrders = Order::where('company_id', $companyId)->where('status', 'open')->count();
        $pendingCommission = (float) Commission::where('company_id', $companyId)->where('status', 'pending')->sum('amount');
        $lowStock = Product::where('company_id', $companyId)->where('active', true)->whereColumn('stock_quantity', '<=', 'minimum_stock')->count();
        $cashRegisterOpen = CashRegister::where('company_id', $companyId)->where('branch_id', $user->branch_id)->where('status', 'open')->exists();
        $overdueFinancial = FinancialEntry::where('company_id', $companyId)->where('status', 'pending')->whereDate('due_date', '<', today())->count();
        $crmClients = Client::with('preference')->where('company_id', $companyId)->where('active', true)->get();
        $crmInsights = $insights->forClients($crmClients);
        $returnDueClients = $crmClients->filter(fn ($client) => in_array($crmInsights[$client->id]['segment'] ?? null, ['return_due', 'inactive'], true))->count();
        $birthdayClients = $crmClients->filter(fn ($client) => $client->birth_date && $client->birth_date->month === now()->month)->count();
        $activeMemberships = ClientMembership::where('company_id',$companyId)->where('status','active')->whereDate('current_period_end','>=',today())->count();
        $pendingMessages = MessageOutbox::where('company_id',$companyId)->where('status','pending')->where('scheduled_for','<=',now())->count();
        $waitlistCount = WaitlistEntry::where('company_id',$companyId)->where('status','waiting')->count();
        $business = $businessInsights->dashboard($companyId);

        return view('dashboard', compact('today', 'revenue', 'activeClients', 'professionals', 'openOrders', 'pendingCommission', 'lowStock', 'cashRegisterOpen', 'overdueFinancial', 'returnDueClients', 'birthdayClients', 'activeMemberships', 'pendingMessages', 'waitlistCount', 'business'));
    }
}
