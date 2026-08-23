<?php

namespace App\Http\Controllers;

use App\Models\MerchantPaymentRequest;
use App\Models\Order;
use App\Services\MerchantPixService;
use App\Support\UiLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class MerchantPixController extends Controller
{
    public function create(Order $order, MerchantPixService $pix): RedirectResponse
    {
        $request = $pix->create($order, Auth::user());
        return back()->with('success', $request->status === 'approved' ? 'PIX já aprovado.' : 'Cobrança PIX gerada. Mostre o código QR ao cliente.');
    }

    public function confirm(Order $order, MerchantPaymentRequest $paymentRequest, MerchantPixService $pix): RedirectResponse
    {
        $result = $pix->confirm($order, $paymentRequest, Auth::user());
        if ($result['approved']) return redirect()->route('orders.show', $order)->with('success', 'PIX aprovado. Comanda finalizada automaticamente.');
        return back()->with('success', 'Pagamento ainda não aprovado no Mercado Pago. Situação: '.UiLabel::status($result['status'] ?: 'pending').'.');
    }
}
