<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Order;
use App\Models\Professional;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClientInsightService
{
    public function forClient(Client $client): array
    {
        return $this->forClients(collect([$client]))[$client->id] ?? $this->emptyInsight();
    }

    public function forClients(Collection $clients): array
    {
        if ($clients->isEmpty()) return [];

        $companyId = $clients->first()->company_id;
        $clientIds = $clients->pluck('id')->values();

        // Totais históricos são agregados no banco, sem carregar todas as comandas em memória.
        $aggregates = Order::query()
            ->where('company_id', $companyId)
            ->whereIn('client_id', $clientIds)
            ->where('status', 'closed')
            ->whereNotNull('closed_at')
            ->select('client_id')
            ->selectRaw('COUNT(*) AS visit_count, COALESCE(SUM(total), 0) AS total_spent, MAX(closed_at) AS last_visit')
            ->groupBy('client_id')
            ->get()->keyBy('client_id');

        // Apenas as 24 visitas mais recentes por cliente entram no cálculo de frequência.
        $ranked = Order::query()
            ->where('company_id', $companyId)
            ->whereIn('client_id', $clientIds)
            ->where('status', 'closed')
            ->whereNotNull('closed_at')
            ->select(['client_id', 'professional_id', 'closed_at'])
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY client_id ORDER BY closed_at DESC) AS visit_rank');

        $recentByClient = DB::query()->fromSub($ranked, 'ranked_client_orders')
            ->where('visit_rank', '<=', 24)
            ->orderBy('client_id')->orderByDesc('closed_at')
            ->get()->groupBy('client_id');

        // O barbeiro preferido é calculado por contagem histórica, não apenas pelas últimas visitas.
        $professionalCounts = Order::query()
            ->where('company_id', $companyId)
            ->whereIn('client_id', $clientIds)
            ->where('status', 'closed')
            ->whereNotNull('professional_id')
            ->select(['client_id', 'professional_id'])
            ->selectRaw('COUNT(*) AS visit_count')
            ->groupBy('client_id', 'professional_id')
            ->get()->groupBy('client_id');

        $preferredIds = [];
        foreach ($clients as $client) {
            $preference = $client->relationLoaded('preference') ? $client->preference : $client->preference()->first();
            $preferredIds[$client->id] = $preference?->preferred_professional_id
                ?: $professionalCounts->get($client->id, collect())->sortByDesc('visit_count')->first()?->professional_id;
        }

        $professionals = Professional::query()
            ->where('company_id', $companyId)
            ->whereIn('id', collect($preferredIds)->filter()->unique()->values())
            ->get()->keyBy('id');

        $result = [];
        foreach ($clients as $client) {
            $aggregate = $aggregates->get($client->id);
            $recent = $recentByClient->get($client->id, collect());
            $preference = $client->relationLoaded('preference') ? $client->preference : $client->preference()->first();

            $dates = $recent->pluck('closed_at')->filter()->map(fn ($value) => Carbon::parse($value))->sort()->values();
            $intervals = collect();
            for ($i = 1; $i < $dates->count(); $i++) {
                $days = $dates[$i - 1]->diffInDays($dates[$i]);
                if ($days > 0 && $days <= 180) $intervals->push($days);
            }

            $visitCount = (int) ($aggregate->visit_count ?? 0);
            $totalSpent = round((float) ($aggregate->total_spent ?? 0), 2);
            $lastVisit = $aggregate?->last_visit ? Carbon::parse($aggregate->last_visit) : null;
            $averageTicket = $visitCount > 0 ? round($totalSpent / $visitCount, 2) : 0.0;
            $calculatedCycle = $intervals->isNotEmpty() ? (int) round($intervals->avg()) : null;
            $returnCycle = $preference?->return_cycle_days_override ?: $calculatedCycle;
            $nextReturn = ($lastVisit && $returnCycle) ? $lastVisit->copy()->startOfDay()->addDays($returnCycle) : null;
            $daysOverdue = $nextReturn && $nextReturn->lt(today()) ? $nextReturn->diffInDays(today()) : 0;

            $segment = 'new';
            if ($visitCount > 0) {
                if ($daysOverdue >= 30) $segment = 'inactive';
                elseif ($daysOverdue > 0) $segment = 'return_due';
                elseif ($visitCount >= 6) $segment = 'loyal';
                else $segment = 'active';
            }

            $result[$client->id] = [
                'visit_count' => $visitCount,
                'last_visit' => $lastVisit,
                'total_spent' => $totalSpent,
                'average_ticket' => $averageTicket,
                'calculated_return_cycle_days' => $calculatedCycle,
                'return_cycle_days' => $returnCycle,
                'next_return' => $nextReturn,
                'days_overdue' => $daysOverdue,
                'preferred_professional' => $preferredIds[$client->id] ? $professionals->get($preferredIds[$client->id]) : null,
                'segment' => $segment,
            ];
        }

        return $result;
    }

    private function emptyInsight(): array
    {
        return [
            'visit_count' => 0, 'last_visit' => null, 'total_spent' => 0.0, 'average_ticket' => 0.0,
            'calculated_return_cycle_days' => null, 'return_cycle_days' => null, 'next_return' => null,
            'days_overdue' => 0, 'preferred_professional' => null, 'segment' => 'new',
        ];
    }
}
