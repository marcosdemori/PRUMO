<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\CompanyPaymentSetting;
use App\Models\MerchantPaymentRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use App\Services\OrderService;
use App\Services\CashRegisterService;
use App\Services\RecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $companyId = Auth::user()->company_id;
        $status = $request->string('status')->toString();
        $orders = Order::with(['client', 'professional', 'appointment'])
            ->where('company_id', $companyId)
            ->when(in_array($status, ['open', 'closed'], true), fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        $openTotal = Order::where('company_id', $companyId)->where('status', 'open')->sum('total');
        $todayRevenue = Order::where('company_id', $companyId)->where('status', 'closed')->whereDate('closed_at', today())->sum('total');

        return view('orders.index', compact('orders', 'status', 'openTotal', 'todayRevenue'));
    }

    public function open(Appointment $appointment, OrderService $orders): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($appointment->company_id === $user->company_id, 404);
        $order = $orders->openFromAppointment($appointment);
        return redirect()->route('orders.show', $order);
    }

    public function show(Order $order, CashRegisterService $cashRegisters, RecurrenceService $recurrence): View
    {
        $companyId = Auth::user()->company_id;
        abort_unless($order->company_id === $companyId, 404);
        $order->load(['appointment.statusHistory', 'client', 'professional', 'items.service', 'items.product', 'payments', 'commissions', 'adjustments']);
        $services = Service::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $products = Product::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
        $cashRegister = $cashRegisters->current(Auth::user());
        $benefits = $recurrence->availableFor($order->client);
        $pixSetting = CompanyPaymentSetting::where('company_id', $companyId)->first();
        $pixRequest = MerchantPaymentRequest::where('company_id', $companyId)->where('order_id', $order->id)->latest('id')->first();
        $pixLocksOrder = $pixRequest
            && $pixRequest->status === 'pending'
            && filled($pixRequest->provider_payment_id)
            && (! $pixRequest->expires_at || $pixRequest->expires_at->isFuture());

        return view('orders.show', compact('order', 'services', 'products', 'cashRegister', 'benefits', 'pixSetting', 'pixRequest', 'pixLocksOrder'));
    }

    public function addItem(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($order->company_id === $user->company_id, 404);
        abort_unless($order->status === 'open', 422);

        $data = $request->validate([
            'item_type' => ['required', 'in:service,product'],
            'item_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999'],
        ]);

        $quantity = round((float) $data['quantity'], 3);
        if ($data['item_type'] === 'service') {
            $source = Service::where('company_id', $user->company_id)->where('active', true)->findOrFail($data['item_id']);
            $payload = ['service_id' => $source->id, 'product_id' => null, 'description' => $source->name, 'unit_price' => (float) $source->price];
        } else {
            $source = Product::where('company_id', $user->company_id)->where('active', true)->findOrFail($data['item_id']);
            if ((float) $source->stock_quantity + 0.0001 < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Quantidade superior ao estoque disponível.']);
            }
            $payload = ['service_id' => null, 'product_id' => $source->id, 'description' => $source->name, 'unit_price' => (float) $source->sale_price];
        }

        DB::transaction(function () use ($order, $user, $data, $quantity, $payload, $orders) {
            OrderItem::create([
                'company_id' => $user->company_id,
                'order_id' => $order->id,
                'item_type' => $data['item_type'],
                'service_id' => $payload['service_id'],
                'product_id' => $payload['product_id'],
                'description' => $payload['description'],
                'quantity' => $quantity,
                'unit_price' => round($payload['unit_price'], 2),
                'total_price' => round($payload['unit_price'] * $quantity, 2),
            ]);
            $orders->recalculate($order);
        });

        return back()->with('success', 'Item adicionado à comanda.');
    }

    public function removeItem(Order $order, OrderItem $item, OrderService $orders): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($order->company_id === $user->company_id && $item->order_id === $order->id, 404);
        abort_unless($order->status === 'open', 422);
        DB::transaction(function () use ($item, $order, $orders) {
            $item->delete();
            $orders->recalculate($order);
        });
        return back()->with('success', 'Item removido.');
    }

    public function checkout(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($order->company_id === $user->company_id, 404);
        $data = $request->validate([
            'payments' => ['nullable', 'array', 'max:5'],
            'payments.*.method' => ['required_with:payments.*.amount', 'in:cash,pix,debit_card,credit_card,other'],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0.01'],
            'payments.*.reference' => ['nullable', 'string', 'max:120'],
            'client_package_id' => ['nullable', 'integer'],
            'client_membership_id' => ['nullable', 'integer'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'loyalty_points' => ['nullable', 'integer', 'min:0'],
        ]);

        $payments = collect($data['payments'] ?? [])->filter(fn ($payment) => isset($payment['amount']) && (float)$payment['amount'] > 0)->values()->all();
        $benefitData = collect($data)->only(['client_package_id','client_membership_id','coupon_code','loyalty_points'])->all();
        $orders->finalize($order, $payments, $user, $benefitData);
        return redirect()->route('orders.show', $order)->with('success', 'Atendimento finalizado, pagamento registrado, estoque baixado e comissão gerada.');
    }
}
