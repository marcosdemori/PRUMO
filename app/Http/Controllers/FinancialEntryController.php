<?php

namespace App\Http\Controllers;

use App\Models\FinancialEntry;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinancialEntryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeFinance($user->role);
        $data = $request->validate([
            'type'=>['required','in:receivable,payable'],
            'category'=>['nullable','string','max:80'],
            'description'=>['required','string','max:180'],
            'amount'=>['required','numeric','gt:0'],
            'due_date'=>['required','date'],
            'notes'=>['nullable','string','max:1000'],
        ]);
        FinancialEntry::create([
            'company_id'=>$user->company_id,'branch_id'=>$user->branch_id,'type'=>$data['type'],'category'=>$data['category'] ?: null,
            'description'=>$data['description'],'amount'=>round((float)$data['amount'],2),'due_date'=>$data['due_date'],'status'=>'pending',
            'notes'=>$data['notes'] ?? null,'created_by_user_id'=>$user->id,
        ]);
        return back()->with('success',$data['type']==='payable'?'Conta a pagar cadastrada.':'Conta a receber cadastrada.');
    }

    public function settle(Request $request, FinancialEntry $entry, FinanceService $service): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeFinance($user->role);
        abort_unless($entry->company_id === $user->company_id,404);
        $data = $request->validate(['payment_method'=>['required','in:cash,pix,debit_card,credit_card,bank_transfer,other']]);
        $service->settleEntry($entry,$user,$data['payment_method']);
        return back()->with('success','Conta baixada e registrada no financeiro.');
    }

    public function cancel(FinancialEntry $entry): RedirectResponse
    {
        $user = Auth::user();
        abort_unless(in_array($user->role,['owner','admin'],true),403);
        abort_unless($entry->company_id === $user->company_id,404);
        if ($entry->status === 'pending') {
            $entry->forceFill(['status'=>'cancelled'])->save();
        }
        return back()->with('success','Conta cancelada.');
    }

    private function authorizeFinance(string $role): void
    {
        abort_unless(in_array($role,['owner','admin','reception'],true),403);
    }
}
