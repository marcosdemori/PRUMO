<?php

namespace App\Http\Controllers;

use App\Models\Professional;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommissionPaymentController extends Controller
{
    public function store(Request $request, Professional $professional, FinanceService $service): RedirectResponse
    {
        $user = Auth::user();
        abort_unless(in_array($user->role,['owner','admin'],true),403);
        abort_unless($professional->company_id === $user->company_id,404);
        $data = $request->validate([
            'payment_method'=>['required','in:cash,pix,bank_transfer,other'],
            'reference'=>['nullable','string','max:120'],
            'notes'=>['nullable','string','max:1000'],
        ]);
        $payment = $service->payCommissions($professional,$user,$data['payment_method'],$data['reference'] ?? null,$data['notes'] ?? null);
        return back()->with('success','Repasse de R$ '.number_format((float)$payment->amount,2,',','.').' registrado para '.$professional->name.'.');
    }
}
