@extends('layouts.app')
@section('title', 'Comanda #'.$order->id.' | PRUMO')
@section('page-title', 'Comanda #'.str_pad($order->id,4,'0',STR_PAD_LEFT))
@section('top-actions')
<a class="btn ghost" href="{{ route('orders.index') }}">← Comandas</a>
@endsection
@section('content')
@php
$paymentLabels=['cash'=>'Dinheiro','pix'=>'PIX','debit_card'=>'Cartão débito','credit_card'=>'Cartão crédito','other'=>'Outro'];
@endphp
<div class="order-workspace">
    <section class="panel order-main-panel">
        <div class="order-hero">
            <div>
                <p class="eyebrow">{{ $order->status==='open' ? 'EM ATENDIMENTO' : 'ATENDIMENTO FINALIZADO' }}</p>
                <h2>{{ $order->client->name }}</h2>
                <span>{{ $order->professional->name }} @if($order->appointment) · {{ $order->appointment->scheduled_at->format('d/m/Y H:i') }} @endif</span>
            </div>
            <div class="order-total"><small>Total</small><strong>R$ {{ number_format((float)$order->total,2,',','.') }}</strong><span class="badge order-status-{{ $order->status }}">{{ $order->status==='open'?'Em aberto':'Finalizada' }}</span></div>
        </div>

        @if($order->appointment)
        <div class="service-progress">
            <div class="{{ $order->appointment->checked_in_at ? 'done' : '' }}"><i>1</i><span>Chegada<small>{{ optional($order->appointment->checked_in_at)->format('H:i') ?: 'pendente' }}</small></span></div>
            <b></b>
            <div class="{{ $order->appointment->service_started_at ? 'done' : '' }}"><i>2</i><span>Atendimento<small>{{ optional($order->appointment->service_started_at)->format('H:i') ?: 'pendente' }}</small></span></div>
            <b></b>
            <div class="{{ $order->appointment->service_completed_at ? 'done' : '' }}"><i>3</i><span>Pagamento<small>{{ optional($order->appointment->service_completed_at)->format('H:i') ?: 'pendente' }}</small></span></div>
        </div>
        @endif

        <div class="panel-head order-items-head"><div><p class="eyebrow">COMANDA</p><h2>Itens</h2></div>@if($order->status==='open')<span class="muted-note">Estoque é baixado somente ao finalizar.</span>@endif</div>
        <div class="order-items">
            @forelse($order->items as $item)
            <div class="order-item-row">
                <span class="item-kind">{{ $item->item_type==='service' ? 'S' : 'P' }}</span>
                <div><strong>{{ $item->description }}</strong><small>{{ rtrim(rtrim(number_format((float)$item->quantity,3,',','.'),'0'),',') }} × R$ {{ number_format((float)$item->unit_price,2,',','.') }}</small></div>
                <strong>R$ {{ number_format((float)$item->total_price,2,',','.') }}</strong>
                @if($order->status==='open' && !$pixLocksOrder)
                <form method="post" action="{{ route('orders.items.destroy',[$order,$item]) }}">@csrf @method('DELETE')<button class="remove-item" title="Remover">×</button></form>
                @endif
            </div>
            @empty <div class="empty">Nenhum item na comanda.</div> @endforelse
        </div>
        <div class="order-summary"><span>Subtotal</span><strong>R$ {{ number_format((float)$order->subtotal,2,',','.') }}</strong>@if((float)$order->discount_amount>0)<span>Benefícios</span><strong>- R$ {{ number_format((float)$order->discount_amount,2,',','.') }}</strong>@endif<span>Total</span><strong class="grand-total">R$ {{ number_format((float)$order->total,2,',','.') }}</strong></div>

        @if($order->status==='closed')
        @if($order->adjustments->isNotEmpty())<div class="order-adjustments">@foreach($order->adjustments as $adjustment)<div><span>{{ $adjustment->description }}</span><strong>- R$ {{ number_format((float)$adjustment->amount,2,',','.') }}</strong></div>@endforeach</div>@endif
        <div class="closed-details-grid">
            <div><p class="eyebrow">PAGAMENTOS</p>@foreach($order->payments as $payment)<div class="detail-line"><span>{{ $paymentLabels[$payment->method] ?? $payment->method }}</span><strong>R$ {{ number_format((float)$payment->amount,2,',','.') }}</strong></div>@endforeach</div>
            <div><p class="eyebrow">COMISSÃO</p>@forelse($order->commissions as $commission)<div class="detail-line"><span>{{ $commission->calculation_type==='percentage' ? number_format((float)$commission->calculation_value,2,',','.').'%' : 'Fixa' }}</span><strong>R$ {{ number_format((float)$commission->amount,2,',','.') }}</strong></div>@empty<div class="muted-note">Sem comissão configurada.</div>@endforelse</div>
        </div>
        @endif
    </section>

    <aside class="order-side-stack">
        @if($order->status==='open')
        <section class="panel">
            <div class="panel-head"><div><p class="eyebrow">ADICIONAR</p><h2>Serviço ou produto</h2></div></div>
            @if($pixLocksOrder)<div class="cash-required-alert"><strong>Cobrança PIX em andamento</strong><span>Os itens ficam protegidos até a confirmação ou expiração da cobrança para evitar divergência de valor.</span></div>@endif
            <form class="stack-form" method="post" action="{{ route('orders.items.store',$order) }}">@csrf
                <label>Tipo<select name="item_type" data-order-item-type><option value="service">Serviço</option><option value="product">Produto</option></select></label>
                <label>Item
                    <select name="item_id" required data-order-service-select>
                        <option value="">Selecione</option>
                        @foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }} · R$ {{ number_format((float)$service->price,2,',','.') }}</option>@endforeach
                    </select>
                    <select name="item_id_product" data-order-product-select hidden disabled>
                        <option value="">Selecione</option>
                        @foreach($products as $product)<option value="{{ $product->id }}" @disabled((float)$product->stock_quantity<=0)>{{ $product->name }} · R$ {{ number_format((float)$product->sale_price,2,',','.') }} · estoque {{ rtrim(rtrim(number_format((float)$product->stock_quantity,3,',','.'),'0'),',') }}</option>@endforeach
                    </select>
                </label>
                <label>Quantidade<input type="number" name="quantity" value="1" min="0.001" max="999" step="0.001" required></label>
                <button class="btn ghost full" @disabled($pixLocksOrder)>Adicionar item</button>
            </form>
        </section>

        <section class="panel checkout-panel">
            <div class="panel-head"><div><p class="eyebrow">FECHAMENTO</p><h2>Pagamento</h2></div></div>
            @if(!$cashRegister)<div class="cash-required-alert"><strong>Caixa fechado</strong><span>Abra o caixa no Financeiro antes de receber esta comanda.</span><a class="btn ghost full" href="{{ route('finance.index') }}">Abrir caixa</a></div>@endif
            @if($pixSetting?->mercadopago_pix_enabled)
            <div class="integrated-pix">
                <div><strong>PIX Mercado Pago</strong><small>Gera a cobrança e confirma o pagamento sem duplicar o fechamento da comanda.</small></div>
                @if($pixRequest && in_array($pixRequest->status,['pending','approved'],true) && abs((float)$pixRequest->amount-(float)$order->total)<0.009)
                    @if($pixRequest->qr_code_base64)<img class="pix-qr" src="data:image/png;base64,{{ $pixRequest->qr_code_base64 }}" alt="Código QR PIX">@endif
                    @if($pixRequest->qr_code)<div class="pix-copy"><textarea readonly id="pix-code-{{ $pixRequest->id }}">{{ $pixRequest->qr_code }}</textarea><button type="button" class="btn ghost full" onclick="navigator.clipboard?.writeText(document.getElementById('pix-code-{{ $pixRequest->id }}').value)">Copiar PIX</button></div>@endif
                    <form method="post" action="{{ route('orders.pix.confirm',[$order,$pixRequest]) }}">@csrf<button class="btn primary full" @disabled(!$cashRegister)>Verificar pagamento e finalizar</button></form>
                    <small class="muted">Situação: {{ \App\Support\UiLabel::status($pixRequest->provider_status ?: 'pending') }} · R$ {{ number_format((float)$pixRequest->amount,2,',','.') }}</small>
                @else
                    <form method="post" action="{{ route('orders.pix.create',$order) }}">@csrf<button class="btn ghost full" @disabled(!$cashRegister || (float)$order->total<=0)>Gerar cobrança PIX</button></form>
                    <small class="muted">Para usar benefícios, aplique-os pelo fechamento normal. O PIX integrado usa o valor atual da comanda.</small>
                @endif
            </div>
            @endif
            <form class="stack-form" method="post" action="{{ route('orders.checkout',$order) }}" data-checkout-form data-order-total="{{ number_format((float)$order->subtotal,2,'.','') }}">@csrf
                <div class="benefit-box checkout-benefits" data-checkout-benefits data-point-value="{{ (float)$benefits['settings']->currency_per_point }}" data-points-balance="{{ (int)$benefits['account']->points_balance }}">
                    <strong>Benefícios do cliente</strong>
                    <label>Pacote<select name="client_package_id" data-package-benefit><option value="">Não usar</option>@foreach($benefits['packages'] as $cp)@php $benefitDiscount=0; foreach($cp->package->items as $bi){$remaining=(int)$bi->remaining;foreach($order->items->where('item_type','service')->where('service_id',$bi->service_id) as $oi){$qty=min($remaining,(int)floor((float)$oi->quantity));$benefitDiscount+=$qty*(float)$oi->unit_price;$remaining-=$qty;if($remaining<=0)break;}} @endphp<option value="{{ $cp->id }}" data-discount="{{ number_format($benefitDiscount,2,'.','') }}">{{ $cp->package->name }} · até R$ {{ number_format($benefitDiscount,2,',','.') }}</option>@endforeach</select></label>
                    <label>Clube<select name="client_membership_id" data-membership-benefit><option value="">Não usar</option>@foreach($benefits['memberships'] as $cm)@php $benefitDiscount=0; foreach($cm->plan->items as $bi){$remaining=(int)$bi->remaining;foreach($order->items->where('item_type','service')->where('service_id',$bi->service_id) as $oi){$qty=min($remaining,(int)floor((float)$oi->quantity));$benefitDiscount+=$qty*(float)$oi->unit_price;$remaining-=$qty;if($remaining<=0)break;}} @endphp<option value="{{ $cm->id }}" data-discount="{{ number_format($benefitDiscount,2,'.','') }}">{{ $cm->plan->name }} · até R$ {{ number_format($benefitDiscount,2,',','.') }}</option>@endforeach</select></label>
                    <label>Cupom<select name="coupon_code" data-coupon-benefit><option value="">Sem cupom</option>@foreach($benefits['coupons'] as $coupon)<option value="{{ $coupon->code }}" data-type="{{ $coupon->discount_type }}" data-value="{{ (float)$coupon->discount_value }}" data-min="{{ (float)$coupon->minimum_order_value }}" data-max="{{ $coupon->maximum_discount!==null?(float)$coupon->maximum_discount:'' }}">{{ $coupon->code }} · {{ $coupon->name }}</option>@endforeach</select></label>
                    <label>Pontos <small class="muted-note">saldo {{ number_format((int)$benefits['account']->points_balance,0,',','.') }} · mínimo {{ $benefits['settings']->minimum_redeem_points }}</small><input type="number" name="loyalty_points" min="0" max="{{ (int)$benefits['account']->points_balance }}" step="1" value="0" data-loyalty-points></label>
                    <div class="benefit-preview"><span>Desconto estimado</span><strong data-benefit-discount>R$ 0,00</strong><span>Total estimado</span><strong data-benefit-total>R$ {{ number_format((float)$order->subtotal,2,',','.') }}</strong></div>
                    <small class="muted-note">O PRUMO revalida saldo, cupom e usos disponíveis no fechamento. Pacote e clube não podem ser usados juntos.</small>
                </div>
                <div data-payment-rows>
                    <div class="payment-row">
                        <label>Forma<select name="payments[0][method]"><option value="pix">PIX</option><option value="cash">Dinheiro</option><option value="debit_card">Cartão débito</option><option value="credit_card">Cartão crédito</option><option value="other">Outro</option></select></label>
                        <label>Valor<input type="number" name="payments[0][amount]" min="0.01" step="0.01" value="{{ number_format((float)$order->subtotal,2,'.','') }}" required data-primary-payment></label>
                        <label class="payment-reference">Referência<input name="payments[0][reference]" maxlength="120" placeholder="Opcional"></label>
                    </div>
                </div>
                <button type="button" class="text-action" data-add-payment>+ Dividir pagamento</button>
                <div class="payment-balance"><span>Total após benefícios</span><strong data-payment-total>R$ {{ number_format((float)$order->subtotal,2,',','.') }}</strong></div>
                <button class="btn primary full" @disabled((float)$order->total<=0 || !$cashRegister)>Finalizar atendimento e receber</button>
                <small class="checkout-help">Ao finalizar, o PRUMO vincula o recebimento ao caixa aberto, baixa produtos do estoque e gera a comissão dos serviços.</small>
            </form>
        </section>
        @else
        <section class="panel final-receipt">
            <p class="eyebrow">CONCLUÍDO</p><h2>Comanda fechada</h2>
            <strong>R$ {{ number_format((float)$order->total,2,',','.') }}</strong>
            <span>{{ optional($order->closed_at)->format('d/m/Y \à\s H:i') }}</span>
            @if($order->appointment)<a class="btn ghost full" href="{{ route('appointments.index',['date'=>$order->appointment->scheduled_at->toDateString()]) }}">Ver na agenda</a>@endif
        </section>
        @endif
    </aside>
</div>
@endsection
