<?php
namespace App\Http\Controllers;

use App\Models\SupportTicket;
use Illuminate\View\View;

class SaasSupportController extends Controller
{
    public function index(): View
    {
        return view('platform.saas-support', [
            'tickets' => SupportTicket::with(['company', 'user'])->latest()->limit(100)->get(),
            'openCount' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
        ]);
    }
}
