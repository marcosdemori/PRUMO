<?php

namespace App\Http\Controllers;

use App\Models\Professional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Services\SaasService;

class ProfessionalController extends Controller
{
    public function index(): View
    {
        $professionals = Professional::where('company_id', Auth::user()->company_id)->orderBy('name')->get();
        return view('professionals.index', compact('professionals'));
    }

    public function store(Request $request, SaasService $saas): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:30'], 'commission_value' => ['required', 'numeric', 'min:0', 'max:100'], 'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/']]);
        DB::transaction(function () use ($saas, $user, $data) {
            $saas->assertCanCreateProfessional($user->company_id);
            Professional::create(['company_id' => $user->company_id, 'branch_id' => $user->branch_id, ...$data, 'commission_type' => 'percentage', 'color' => $data['color'] ?? '#22C55E', 'active' => true]);
        });
        return back()->with('success', 'Profissional cadastrado.');
    }
}
