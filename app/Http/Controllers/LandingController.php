<?php

namespace App\Http\Controllers;

use App\Models\SaasPlan;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $plans = SaasPlan::where('active', true)->where('slug', '!=', 'legacy')->orderBy('sort_order')->orderBy('monthly_price')->get();
        return view('landing.index', compact('plans'));
    }
}
