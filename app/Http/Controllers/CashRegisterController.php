<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Services\CashRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashRegisterController extends Controller
{
    public function open(Request $request, CashRegisterService $service): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeCash($user->role);
        $data = $request->validate(['opening_balance'=>['required','numeric','min:0'],'notes'=>['nullable','string','max:1000']]);
        $service->open($user, (float)$data['opening_balance'], $data['notes'] ?? null);
        return back()->with('success','Caixa aberto. Os próximos recebimentos serão vinculados a esta sessão.');
    }

    public function close(Request $request, CashRegister $cashRegister, CashRegisterService $service): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeCash($user->role);
        abort_unless($cashRegister->company_id === $user->company_id, 404);
        $data = $request->validate(['counted_cash_balance'=>['required','numeric','min:0'],'notes'=>['nullable','string','max:1000']]);
        $closed = $service->close($cashRegister, $user, (float)$data['counted_cash_balance'], $data['notes'] ?? null);
        $difference = (float)$closed->difference_amount;
        $message = 'Caixa fechado. Diferença: R$ '.number_format($difference,2,',','.').'.';
        return back()->with('success',$message);
    }

    public function movement(Request $request, CashRegisterService $service): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeCash($user->role);
        $data = $request->validate([
            'type'=>['required','in:supply,withdrawal,expense'],
            'amount'=>['required','numeric','gt:0'],
            'description'=>['required','string','max:180'],
        ]);
        $service->manualMovement($user,$data['type'],(float)$data['amount'],$data['description']);
        return back()->with('success','Movimentação de caixa registrada.');
    }

    private function authorizeCash(string $role): void
    {
        abort_unless(in_array($role,['owner','admin','reception'],true),403);
    }
}
