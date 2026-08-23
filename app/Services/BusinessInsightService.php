<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\RecurrenceSale;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BusinessInsightService
{
    public function dashboard(int $companyId): array
    {
        return Cache::remember(
            "prumo:business-insights:v1:{$companyId}",
            now()->addSeconds(30),
            fn () => $this->calculateDashboard($companyId),
        );
    }

    private function calculateDashboard(int $companyId): array
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $monthToDateEnd = $now->copy()->endOfDay();
        $previousStart = $monthStart->copy()->subMonthNoOverflow()->startOfMonth();
        $previousComparableEnd = $previousStart->copy()->addDays(min($now->day, $previousStart->daysInMonth) - 1)->endOfDay();
        $last90 = $now->copy()->subDays(89)->startOfDay();

        $orderRevenue = (float) Order::where('company_id', $companyId)->where('status', 'closed')
            ->whereBetween('closed_at', [$monthStart, $monthToDateEnd])->sum('total');
        $recurrenceRevenue = (float) RecurrenceSale::where('company_id', $companyId)
            ->whereBetween('paid_at', [$monthStart, $monthToDateEnd])->sum('amount');
        $monthRevenue = $orderRevenue + $recurrenceRevenue;

        $previousRevenue = (float) Order::where('company_id', $companyId)->where('status', 'closed')
            ->whereBetween('closed_at', [$previousStart, $previousComparableEnd])->sum('total')
            + (float) RecurrenceSale::where('company_id', $companyId)->whereBetween('paid_at', [$previousStart, $previousComparableEnd])->sum('amount');

        $closedOrders = Order::where('company_id', $companyId)->where('status', 'closed')
            ->whereBetween('closed_at', [$monthStart, $monthToDateEnd]);
        $closedCount = (clone $closedOrders)->count();
        $ticketAverage = $closedCount > 0 ? (float) ((clone $closedOrders)->avg('total') ?? 0) : 0.0;

        $appointmentBase = Appointment::where('company_id', $companyId)->whereBetween('scheduled_at', [$monthStart, $monthToDateEnd]);
        $appointmentTotal = (clone $appointmentBase)->count();
        $completed = (clone $appointmentBase)->where('status', 'completed')->count();
        $noShow = (clone $appointmentBase)->where('status', 'no_show')->count();
        $cancelled = (clone $appointmentBase)->where('status', 'cancelled')->count();
        $noShowBase = $completed + $noShow;

        $scheduledMinutes = (int) Appointment::where('company_id', $companyId)
            ->whereBetween('scheduled_at', [$monthStart, $monthToDateEnd])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get(['scheduled_at', 'end_at'])
            ->sum(fn (Appointment $appointment) => $appointment->end_at && $appointment->scheduled_at
                ? $appointment->scheduled_at->diffInMinutes($appointment->end_at) : 0);
        $capacityMinutes = $this->capacityMinutes($companyId, $monthStart, $monthToDateEnd);
        $occupancy = $capacityMinutes > 0 ? min(100, round(($scheduledMinutes / $capacityMinutes) * 100, 1)) : 0.0;

        $servedClientCounts = Appointment::where('company_id', $companyId)->where('status', 'completed')
            ->whereBetween('scheduled_at', [$last90, $monthToDateEnd])
            ->selectRaw('client_id, COUNT(*) AS visits')->groupBy('client_id')->pluck('visits');
        $servedClients = $servedClientCounts->count();
        $repeatClients = $servedClientCounts->filter(fn ($visits) => (int) $visits >= 2)->count();
        $retention = $servedClients > 0 ? round(($repeatClients / $servedClients) * 100, 1) : 0.0;

        $uniquePayingClients = Order::where('company_id', $companyId)->where('status', 'closed')
            ->whereBetween('closed_at', [$last90, $monthToDateEnd])->distinct()->count('client_id');
        $revenue90 = (float) Order::where('company_id', $companyId)->where('status', 'closed')
            ->whereBetween('closed_at', [$last90, $monthToDateEnd])->sum('total');
        $revenuePerClient90 = $uniquePayingClients > 0 ? $revenue90 / $uniquePayingClients : 0.0;

        $projection = $monthRevenue > 0 ? ($monthRevenue / max(1, $now->day)) * $monthEnd->day : 0.0;
        $trend = $previousRevenue > 0 ? (($monthRevenue - $previousRevenue) / $previousRevenue) * 100 : ($monthRevenue > 0 ? 100.0 : 0.0);

        $topProfessional = Order::query()->from('orders as o')
            ->join('professionals as p', 'p.id', '=', 'o.professional_id')
            ->where('o.company_id', $companyId)->where('o.status', 'closed')
            ->whereBetween('o.closed_at', [$monthStart, $monthToDateEnd])
            ->groupBy('p.id', 'p.name')->orderByDesc(DB::raw('SUM(o.total)'))
            ->selectRaw('p.id, p.name, SUM(o.total) AS revenue, COUNT(*) AS orders')->first();

        $topService = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('services as s', 's.id', '=', 'oi.service_id')
            ->where('oi.company_id', $companyId)->where('o.status', 'closed')->where('oi.item_type', 'service')
            ->whereBetween('o.closed_at', [$monthStart, $monthToDateEnd])
            ->groupBy('oi.service_id', 's.name', 'oi.description')
            ->orderByDesc(DB::raw('SUM(oi.total_price)'))
            ->selectRaw('COALESCE(s.name, oi.description) AS name, SUM(oi.total_price) AS revenue, SUM(oi.quantity) AS quantity')->first();

        $peakHour = Appointment::where('company_id', $companyId)->whereBetween('scheduled_at', [$last90, $monthToDateEnd])
            ->whereNotIn('status', ['cancelled', 'no_show'])->pluck('scheduled_at')
            ->map(fn ($scheduledAt) => Carbon::parse($scheduledAt)->hour)->countBy()->sortDesc()->keys()->first();

        return [
            'month_revenue' => round($monthRevenue, 2),
            'month_order_revenue' => round($orderRevenue, 2),
            'month_recurrence_revenue' => round($recurrenceRevenue, 2),
            'previous_comparable_revenue' => round($previousRevenue, 2),
            'revenue_trend' => round($trend, 1),
            'projection' => round($projection, 2),
            'ticket_average' => round($ticketAverage, 2),
            'occupancy' => $occupancy,
            'scheduled_hours' => round($scheduledMinutes / 60, 1),
            'capacity_hours' => round($capacityMinutes / 60, 1),
            'no_show_rate' => $noShowBase > 0 ? round(($noShow / $noShowBase) * 100, 1) : 0.0,
            'cancellation_rate' => $appointmentTotal > 0 ? round(($cancelled / $appointmentTotal) * 100, 1) : 0.0,
            'retention_90d' => $retention,
            'served_clients_90d' => $servedClients,
            'repeat_clients_90d' => $repeatClients,
            'revenue_per_client_90d' => round($revenuePerClient90, 2),
            'top_professional' => $topProfessional ? ['name' => $topProfessional->name, 'revenue' => (float) $topProfessional->revenue, 'orders' => (int) $topProfessional->orders] : null,
            'top_service' => $topService ? ['name' => $topService->name, 'revenue' => (float) $topService->revenue, 'quantity' => (float) $topService->quantity] : null,
            'peak_hour' => $peakHour !== null ? sprintf('%02d:00', (int) $peakHour) : null,
            'revenue_series' => $this->revenueSeries($companyId, 14),
        ];
    }

    private function capacityMinutes(int $companyId, Carbon $start, Carbon $end): int
    {
        $professionals = Professional::where('company_id', $companyId)->where('active', true)->pluck('id');
        if ($professionals->isEmpty()) return 0;
        $schedules = ProfessionalSchedule::where('company_id', $companyId)->whereIn('professional_id', $professionals)
            ->where('is_working', true)->whereNotNull('start_time')->whereNotNull('end_time')->get()->groupBy('weekday');
        $minutes = 0;
        for ($date = $start->copy()->startOfDay(); $date->lte($end->copy()->startOfDay()); $date->addDay()) {
            foreach ($schedules->get($date->dayOfWeek, collect()) as $schedule) {
                $dayStart = $date->copy()->setTimeFromTimeString($schedule->start_time);
                $dayEnd = $date->copy()->setTimeFromTimeString($schedule->end_time);
                if ($date->isToday()) $dayEnd = $dayEnd->min(now());
                if ($dayEnd->gt($dayStart)) $minutes += $dayStart->diffInMinutes($dayEnd);
            }
        }
        return $minutes;
    }

    private function revenueSeries(int $companyId, int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();
        $orders = Order::where('company_id', $companyId)->where('status', 'closed')->whereBetween('closed_at', [$start, $end])
            ->get(['closed_at', 'total'])->groupBy(fn (Order $order) => $order->closed_at->toDateString())
            ->map(fn ($rows) => (float) $rows->sum('total'));
        $recurrence = RecurrenceSale::where('company_id', $companyId)->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'amount'])->groupBy(fn (RecurrenceSale $sale) => $sale->paid_at->toDateString())
            ->map(fn ($rows) => (float) $rows->sum('amount'));
        $series = [];
        $max = 0.0;
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            $value = (float) ($orders[$key] ?? 0) + (float) ($recurrence[$key] ?? 0);
            $max = max($max, $value);
            $series[] = ['date' => $key, 'label' => $date->format('d/m'), 'value' => round($value, 2)];
        }
        foreach ($series as &$item) $item['percent'] = $max > 0 ? max(4, round(($item['value'] / $max) * 100, 1)) : 4;
        unset($item);
        return $series;
    }
}
