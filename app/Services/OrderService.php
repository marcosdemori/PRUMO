<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Commission;
use App\Models\MerchantPaymentRequest;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private readonly CashRegisterService $cashRegisters, private readonly RecurrenceService $recurrence) {}

    public function openFromAppointment(Appointment $appointment): Order
    {
        return DB::transaction(function () use ($appointment) {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            $existingOrder = Order::where('appointment_id', $locked->id)->first();
            if ($existingOrder) {
                return $existingOrder;
            }

            if (in_array($locked->status, ['cancelled', 'no_show', 'completed'], true)) {
                throw ValidationException::withMessages(['appointment' => 'Não é possível abrir uma nova comanda para este agendamento.']);
            }

            $order = Order::firstOrCreate(
                ['appointment_id' => $locked->id],
                [
                    'company_id' => $locked->company_id,
                    'branch_id' => $locked->branch_id,
                    'client_id' => $locked->client_id,
                    'professional_id' => $locked->professional_id,
                    'status' => 'open',
                    'subtotal' => 0,
                    'total' => 0,
                    'opened_at' => now(),
                ]
            );

            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['order' => 'Esta comanda foi cancelada.']);
            }

            if (! $order->items()->where('item_type', 'service')->where('service_id', $locked->service_id)->exists()) {
                $service = $locked->service()->firstOrFail();
                $order->items()->create([
                    'company_id' => $locked->company_id,
                    'item_type' => 'service',
                    'service_id' => $service->id,
                    'description' => $service->name,
                    'quantity' => 1,
                    'unit_price' => $locked->price,
                    'total_price' => $locked->price,
                ]);
            }

            $this->recalculate($order);

            return $order->fresh(['items']);
        });
    }

    public function recalculate(Order $order): Order
    {
        $livePix = MerchantPaymentRequest::where('company_id', $order->company_id)
            ->where('order_id', $order->id)
            ->where('status', 'pending')
            ->whereNotNull('provider_payment_id')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
        if ($livePix) {
            throw ValidationException::withMessages(['order' => 'Existe uma cobrança PIX ativa para esta comanda. Confirme o pagamento ou aguarde a expiração antes de alterar os itens.']);
        }

        $subtotal = round((float) $order->items()->sum('total_price'), 2);
        $order->forceFill(['subtotal' => $subtotal, 'discount_amount' => 0, 'total' => $subtotal])->save();
        return $order;
    }

    public function finalize(Order $order, array $payments, User $user, array $benefits = []): Order
    {
        return DB::transaction(function () use ($order, $payments, $user, $benefits) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->company_id === $user->company_id, 404);

            if ($lockedOrder->status !== 'open') {
                throw ValidationException::withMessages(['order' => 'A comanda já foi finalizada ou cancelada.']);
            }

            $cashRegister = $this->cashRegisters->current($user);
            if (! $cashRegister) {
                throw ValidationException::withMessages(['cash_register' => 'Abra o caixa antes de finalizar uma comanda.']);
            }

            $items = OrderItem::query()->where('order_id', $lockedOrder->id)->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['order' => 'Adicione ao menos um item antes de finalizar.']);
            }

            $pricing = $this->recurrence->applyCheckoutBenefits($lockedOrder, $items, $benefits, $user);
            $subtotal = $pricing['subtotal'];
            $discount = $pricing['discount'];
            $total = $pricing['total'];
            $paid = round(collect($payments)->sum(fn ($payment) => (float) ($payment['amount'] ?? 0)), 2);
            if (abs($paid - $total) > 0.009) {
                throw ValidationException::withMessages(['payments' => 'A soma dos pagamentos deve ser exatamente igual ao total da comanda.']);
            }

            foreach ($items->where('item_type', 'product') as $item) {
                $product = Product::query()->where('company_id', $lockedOrder->company_id)->lockForUpdate()->findOrFail($item->product_id);
                $quantity = (float) $item->quantity;
                $current = (float) $product->stock_quantity;
                if ($current + 0.0001 < $quantity) {
                    throw ValidationException::withMessages(['stock' => "Estoque insuficiente para {$product->name}. Disponível: ".number_format($current, 3, ',', '.')]);
                }

                $balance = round($current - $quantity, 3);
                $product->forceFill(['stock_quantity' => $balance])->save();
                StockMovement::create([
                    'company_id' => $lockedOrder->company_id,
                    'branch_id' => $lockedOrder->branch_id,
                    'product_id' => $product->id,
                    'order_id' => $lockedOrder->id,
                    'type' => 'sale',
                    'quantity' => -$quantity,
                    'balance_after' => $balance,
                    'reason' => 'Baixa automática da comanda #'.$lockedOrder->id,
                    'created_by_user_id' => $user->id,
                ]);
            }

            foreach ($payments as $payment) {
                $createdPayment = Payment::create([
                    'company_id' => $lockedOrder->company_id,
                    'order_id' => $lockedOrder->id,
                    'cash_register_id' => $cashRegister->id,
                    'method' => $payment['method'],
                    'amount' => round((float) $payment['amount'], 2),
                    'reference' => $payment['reference'] ?? null,
                    'paid_at' => now(),
                    'received_by_user_id' => $user->id,
                ]);

                if ($payment['method'] === 'cash') {
                    CashMovement::create([
                        'company_id' => $lockedOrder->company_id,
                        'branch_id' => $lockedOrder->branch_id,
                        'cash_register_id' => $cashRegister->id,
                        'direction' => 'in',
                        'type' => 'sale',
                        'amount' => round((float) $payment['amount'], 2),
                        'description' => 'Venda em dinheiro - comanda #'.$lockedOrder->id,
                        'payment_id' => $createdPayment->id,
                        'created_by_user_id' => $user->id,
                    ]);
                }
            }

            $professional = $lockedOrder->professional()->lockForUpdate()->firstOrFail();
            foreach ($items->where('item_type', 'service') as $item) {
                $base = round((float) $item->total_price, 2);
                $value = round((float) $professional->commission_value, 2);
                if ($value <= 0) {
                    continue;
                }
                $amount = $professional->commission_type === 'percentage'
                    ? round($base * ($value / 100), 2)
                    : round($value * (float) $item->quantity, 2);

                Commission::create([
                    'company_id' => $lockedOrder->company_id,
                    'order_id' => $lockedOrder->id,
                    'order_item_id' => $item->id,
                    'professional_id' => $professional->id,
                    'calculation_type' => $professional->commission_type,
                    'calculation_value' => $value,
                    'base_amount' => $base,
                    'amount' => $amount,
                    'status' => 'pending',
                    'generated_at' => now(),
                ]);
            }

            $lockedOrder->forceFill([
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total' => $total,
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by_user_id' => $user->id,
            ])->save();

            $this->recurrence->rewardAfterCheckout($lockedOrder->fresh(), $user);

            if ($lockedOrder->appointment_id) {
                $appointment = Appointment::query()->lockForUpdate()->find($lockedOrder->appointment_id);
                if ($appointment) {
                    $previous = $appointment->status;
                    $appointment->forceFill([
                        'status' => 'completed',
                        'service_started_at' => $appointment->service_started_at ?? now(),
                        'service_completed_at' => now(),
                    ])->save();

                    if ($previous !== 'completed') {
                        AppointmentStatusHistory::create([
                            'company_id' => $appointment->company_id,
                            'appointment_id' => $appointment->id,
                            'changed_by_user_id' => $user->id,
                            'from_status' => $previous,
                            'to_status' => 'completed',
                            'source' => 'checkout',
                        ]);
                    }
                }
            }

            return $lockedOrder->fresh(['items', 'payments', 'commissions', 'adjustments']);
        });
    }
}
