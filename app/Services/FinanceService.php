<?php

namespace App\Services;

use App\Models\CashMovement;
use App\Models\Commission;
use App\Models\CommissionPayment;
use App\Models\CommissionPaymentItem;
use App\Models\FinancialEntry;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    public function __construct(private readonly CashRegisterService $cashRegisters) {}

    public function settleEntry(FinancialEntry $entry, User $user, string $method): FinancialEntry
    {
        return DB::transaction(function () use ($entry, $user, $method) {
            $locked = FinancialEntry::query()->lockForUpdate()->findOrFail($entry->id);
            abort_unless($locked->company_id === $user->company_id, 404);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['entry' => 'Somente contas pendentes podem ser baixadas.']);
            }

            $register = null;
            if ($method === 'cash') {
                $register = $this->cashRegisters->current($user);
                if (! $register) {
                    throw ValidationException::withMessages(['cash_register' => 'Abra o caixa antes de baixar uma conta em dinheiro.']);
                }
            }

            $locked->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_method' => $method,
                'paid_by_user_id' => $user->id,
            ])->save();

            if ($register) {
                CashMovement::create([
                    'company_id' => $user->company_id,
                    'branch_id' => $user->branch_id,
                    'cash_register_id' => $register->id,
                    'direction' => $locked->type === 'receivable' ? 'in' : 'out',
                    'type' => $locked->type === 'receivable' ? 'receivable' : 'expense',
                    'amount' => $locked->amount,
                    'description' => ($locked->type === 'receivable' ? 'Recebimento: ' : 'Pagamento: ').$locked->description,
                    'financial_entry_id' => $locked->id,
                    'created_by_user_id' => $user->id,
                ]);
            }

            return $locked;
        });
    }

    public function payCommissions(
        Professional $professional,
        User $user,
        string $method,
        ?string $reference = null,
        ?string $notes = null,
        ?array $commissionIds = null,
        ?string $periodStart = null,
        ?string $periodEnd = null,
    ): CommissionPayment {
        return DB::transaction(function () use ($professional, $user, $method, $reference, $notes, $commissionIds, $periodStart, $periodEnd) {
            abort_unless($professional->company_id === $user->company_id, 404);

            $query = Commission::query()
                ->where('company_id', $user->company_id)
                ->where('professional_id', $professional->id)
                ->where('status', 'pending');

            $ids = collect($commissionIds ?? [])->map(fn ($id) => (int) $id)->filter()->unique()->values();
            if ($ids->isNotEmpty()) {
                $query->whereIn('id', $ids);
            } else {
                if ($periodStart) $query->whereDate('generated_at', '>=', $periodStart);
                if ($periodEnd) $query->whereDate('generated_at', '<=', $periodEnd);
            }

            $commissions = $query->orderBy('generated_at')->orderBy('id')->lockForUpdate()->get();
            if ($commissions->isEmpty()) {
                throw ValidationException::withMessages(['commission' => 'Nenhuma comissão pendente foi encontrada para o filtro informado.']);
            }

            if ($ids->isNotEmpty() && $commissions->count() !== $ids->count()) {
                throw ValidationException::withMessages(['commission_ids' => 'Uma ou mais comissões selecionadas já foram pagas ou não pertencem a este profissional. Atualize a tela e tente novamente.']);
            }

            $register = null;
            if ($method === 'cash') {
                $register = $this->cashRegisters->current($user);
                if (! $register) {
                    throw ValidationException::withMessages(['cash_register' => 'Abra o caixa antes de pagar comissão em dinheiro.']);
                }
            }

            $amount = round((float) $commissions->sum('amount'), 2);
            $payment = CommissionPayment::create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'professional_id' => $professional->id,
                'amount' => $amount,
                'payment_method' => $method,
                'reference' => $reference,
                'paid_at' => now(),
                'notes' => $notes,
                'paid_by_user_id' => $user->id,
            ]);

            foreach ($commissions as $commission) {
                CommissionPaymentItem::create([
                    'commission_payment_id' => $payment->id,
                    'commission_id' => $commission->id,
                    'amount' => $commission->amount,
                ]);
                $commission->forceFill([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'commission_payment_id' => $payment->id,
                ])->save();
            }

            if ($register) {
                CashMovement::create([
                    'company_id' => $user->company_id,
                    'branch_id' => $user->branch_id,
                    'cash_register_id' => $register->id,
                    'direction' => 'out',
                    'type' => 'commission',
                    'amount' => $amount,
                    'description' => 'Repasse de comissão: '.$professional->name,
                    'commission_payment_id' => $payment->id,
                    'created_by_user_id' => $user->id,
                ]);
            }

            return $payment->load('items');
        });
    }
}
