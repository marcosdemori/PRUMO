<?php

namespace App\Services;

use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\FinancialEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashRegisterService
{
    public function current(User $user): ?CashRegister
    {
        return CashRegister::query()
            ->where('company_id', $user->company_id)
            ->where('branch_id', $user->branch_id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
    }

    public function open(User $user, float $openingBalance, ?string $notes = null): CashRegister
    {
        return DB::transaction(function () use ($user, $openingBalance, $notes) {
            if ($user->branch_id) {
                DB::table('branches')->where('id', $user->branch_id)->lockForUpdate()->first();
            } else {
                DB::table('companies')->where('id', $user->company_id)->lockForUpdate()->first();
            }

            $existing = CashRegister::query()
                ->where('company_id', $user->company_id)
                ->where('branch_id', $user->branch_id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages(['cash_register' => 'Já existe um caixa aberto nesta unidade.']);
            }

            $register = CashRegister::create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'opened_by_user_id' => $user->id,
                'status' => 'open',
                'opening_balance' => round($openingBalance, 2),
                'opened_at' => now(),
                'notes' => $notes,
            ]);

            if ($openingBalance > 0) {
                CashMovement::create([
                    'company_id' => $user->company_id,
                    'branch_id' => $user->branch_id,
                    'cash_register_id' => $register->id,
                    'direction' => 'in',
                    'type' => 'opening',
                    'amount' => round($openingBalance, 2),
                    'description' => 'Saldo inicial do caixa',
                    'created_by_user_id' => $user->id,
                ]);
            }

            return $register;
        });
    }

    public function expectedCash(CashRegister $register): float
    {
        $incoming = (float) $register->movements()->where('direction', 'in')->sum('amount');
        $outgoing = (float) $register->movements()->where('direction', 'out')->sum('amount');
        return round($incoming - $outgoing, 2);
    }

    public function close(CashRegister $register, User $user, float $countedBalance, ?string $notes = null): CashRegister
    {
        return DB::transaction(function () use ($register, $user, $countedBalance, $notes) {
            $locked = CashRegister::query()->lockForUpdate()->findOrFail($register->id);
            abort_unless($locked->company_id === $user->company_id && $locked->branch_id === $user->branch_id, 404);

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages(['cash_register' => 'Este caixa já foi fechado.']);
            }

            $expected = $this->expectedCash($locked);
            $counted = round($countedBalance, 2);
            $locked->forceFill([
                'status' => 'closed',
                'expected_cash_balance' => $expected,
                'counted_cash_balance' => $counted,
                'difference_amount' => round($counted - $expected, 2),
                'closed_at' => now(),
                'closed_by_user_id' => $user->id,
                'notes' => trim(($locked->notes ? $locked->notes."\n" : '').($notes ?? '')) ?: null,
            ])->save();

            return $locked;
        });
    }

    public function manualMovement(User $user, string $type, float $amount, string $description): CashMovement
    {
        $register = $this->current($user);
        if (! $register) {
            throw ValidationException::withMessages(['cash_register' => 'Abra o caixa antes de registrar movimentações em dinheiro.']);
        }

        return DB::transaction(function () use ($user, $register, $type, $amount, $description) {
            $direction = in_array($type, ['supply'], true) ? 'in' : 'out';
            $entry = null;
            if ($type === 'expense') {
                $entry = FinancialEntry::create([
                    'company_id' => $user->company_id,
                    'branch_id' => $user->branch_id,
                    'type' => 'payable',
                    'category' => 'Despesa de caixa',
                    'description' => $description,
                    'amount' => round($amount, 2),
                    'due_date' => today(),
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => 'cash',
                    'created_by_user_id' => $user->id,
                    'paid_by_user_id' => $user->id,
                ]);
            }

            return CashMovement::create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'cash_register_id' => $register->id,
                'direction' => $direction,
                'type' => $type,
                'amount' => round($amount, 2),
                'description' => $description,
                'financial_entry_id' => $entry?->id,
                'created_by_user_id' => $user->id,
            ]);
        });
    }
}
