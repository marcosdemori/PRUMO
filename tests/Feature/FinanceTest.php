<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\Commission;
use App\Models\FinancialEntry;
use App\Models\Professional;
use App\Models\User;
use App\Services\CashRegisterService;
use App\Services\FinanceService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_expense_changes_physical_cash_and_creates_paid_payable(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $service = app(CashRegisterService::class);
        $register = $service->current($user);
        $before = $service->expectedCash($register);

        $service->manualMovement($user, 'expense', 25, 'Material de limpeza');

        $this->assertSame($before - 25, $service->expectedCash($register->fresh()));
        $this->assertDatabaseHas('financial_entries', ['description'=>'Material de limpeza','status'=>'paid','payment_method'=>'cash']);
        $this->assertDatabaseHas('cash_movements', ['cash_register_id'=>$register->id,'type'=>'expense','direction'=>'out']);
    }

    public function test_cash_settlement_requires_and_uses_open_register(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $entry = FinancialEntry::where('company_id',$user->company_id)->where('type','receivable')->where('status','pending')->firstOrFail();

        app(FinanceService::class)->settleEntry($entry,$user,'cash');

        $this->assertSame('paid',$entry->fresh()->status);
        $this->assertTrue(CashMovement::where('financial_entry_id',$entry->id)->where('direction','in')->exists());
    }

    public function test_commission_payout_marks_pending_commissions_as_paid(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $commission = Commission::where('company_id',$user->company_id)->where('status','pending')->firstOrFail();
        $professional = Professional::findOrFail($commission->professional_id);

        $payment = app(FinanceService::class)->payCommissions($professional,$user,'pix','teste');

        $this->assertGreaterThan(0,(float)$payment->amount);
        $this->assertSame(0,Commission::where('professional_id',$professional->id)->where('status','pending')->count());
        $this->assertDatabaseHas('commission_payment_items',['commission_payment_id'=>$payment->id,'commission_id'=>$commission->id]);
    }

    public function test_commission_payout_can_pay_only_selected_items(): void
    {
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'admin@prumo.local')->firstOrFail();
        $first = Commission::where('company_id',$user->company_id)->where('status','pending')->firstOrFail();
        $professional = Professional::findOrFail($first->professional_id);
        $second = Commission::create([
            'company_id'=>$first->company_id,
            'order_id'=>$first->order_id,
            'order_item_id'=>$first->order_item_id,
            'professional_id'=>$first->professional_id,
            'calculation_type'=>$first->calculation_type,
            'calculation_value'=>$first->calculation_value,
            'base_amount'=>10,
            'amount'=>5,
            'status'=>'pending',
            'generated_at'=>now(),
        ]);

        $payment = app(FinanceService::class)->payCommissions(
            $professional,
            $user,
            'pix',
            'parcial',
            null,
            [$first->id],
        );

        $this->assertSame('paid', $first->fresh()->status);
        $this->assertSame('pending', $second->fresh()->status);
        $this->assertSame(1, $payment->items->count());
        $this->assertDatabaseHas('commission_payment_items', [
            'commission_payment_id'=>$payment->id,
            'commission_id'=>$first->id,
        ]);
    }

}
