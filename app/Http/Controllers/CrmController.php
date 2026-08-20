<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\ClientInsightService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmController extends Controller
{
    public function index(ClientInsightService $insights): View
    {
        $companyId = Auth::user()->company_id;
        $clients = Client::with('preference.preferredProfessional')
            ->where('company_id', $companyId)
            ->where('active', true)
            ->orderBy('name')->get();
        $clientInsights = $insights->forClients($clients);

        $allReturnDue = $clients->filter(fn ($client) => in_array($clientInsights[$client->id]['segment'] ?? null, ['return_due', 'inactive'], true));
        $allBirthdays = $clients->filter(fn ($client) => $client->birth_date && $client->birth_date->month === now()->month);
        $allLoyal = $clients->filter(fn ($client) => ($clientInsights[$client->id]['segment'] ?? null) === 'loyal');

        $returnDue = $allReturnDue->sortByDesc(fn ($client) => $clientInsights[$client->id]['days_overdue'] ?? 0)->take(20);
        $birthdays = $allBirthdays->sortBy(fn ($client) => $client->birth_date->day)->take(20);
        $loyal = $allLoyal->sortByDesc(fn ($client) => $clientInsights[$client->id]['total_spent'] ?? 0)->take(10);

        $stats = [
            'active' => $clients->count(),
            'return_due' => $allReturnDue->count(),
            'birthdays' => $allBirthdays->count(),
            'loyal' => $allLoyal->count(),
        ];

        return view('crm.index', compact('clients', 'clientInsights', 'returnDue', 'birthdays', 'loyal', 'stats'));
    }
}
