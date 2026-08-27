<?php $__env->startSection('title', 'Comanda #'.$order->id.' | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Comanda #'.str_pad($order->id,4,'0',STR_PAD_LEFT)); ?>
<?php $__env->startSection('top-actions'); ?>
<a class="btn ghost" href="<?php echo e(route('orders.index')); ?>">← Comandas</a>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<?php
$paymentLabels=['cash'=>'Dinheiro','pix'=>'PIX','debit_card'=>'Cartão débito','credit_card'=>'Cartão crédito','other'=>'Outro'];
?>
<div class="order-workspace">
    <section class="panel order-main-panel">
        <div class="order-hero">
            <div>
                <p class="eyebrow"><?php echo e($order->status==='open' ? 'EM ATENDIMENTO' : 'ATENDIMENTO FINALIZADO'); ?></p>
                <h2><?php echo e($order->client->name); ?></h2>
                <span><?php echo e($order->professional->name); ?> <?php if($order->appointment): ?> · <?php echo e($order->appointment->scheduled_at->format('d/m/Y H:i')); ?> <?php endif; ?></span>
            </div>
            <div class="order-total"><small>Total</small><strong>R$ <?php echo e(number_format((float)$order->total,2,',','.')); ?></strong><span class="badge order-status-<?php echo e($order->status); ?>"><?php echo e($order->status==='open'?'Em aberto':'Finalizada'); ?></span></div>
        </div>

        <?php if($order->appointment): ?>
        <div class="service-progress">
            <div class="<?php echo e($order->appointment->checked_in_at ? 'done' : ''); ?>"><i>1</i><span>Chegada<small><?php echo e(optional($order->appointment->checked_in_at)->format('H:i') ?: 'pendente'); ?></small></span></div>
            <b></b>
            <div class="<?php echo e($order->appointment->service_started_at ? 'done' : ''); ?>"><i>2</i><span>Atendimento<small><?php echo e(optional($order->appointment->service_started_at)->format('H:i') ?: 'pendente'); ?></small></span></div>
            <b></b>
            <div class="<?php echo e($order->appointment->service_completed_at ? 'done' : ''); ?>"><i>3</i><span>Pagamento<small><?php echo e(optional($order->appointment->service_completed_at)->format('H:i') ?: 'pendente'); ?></small></span></div>
        </div>
        <?php endif; ?>

        <div class="panel-head order-items-head"><div><p class="eyebrow">COMANDA</p><h2>Itens</h2></div><?php if($order->status==='open'): ?><span class="muted-note">Estoque é baixado somente ao finalizar.</span><?php endif; ?></div>
        <div class="order-items">
            <?php $__empty_1 = true; $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="order-item-row">
                <span class="item-kind"><?php echo e($item->item_type==='service' ? 'S' : 'P'); ?></span>
                <div><strong><?php echo e($item->description); ?></strong><small><?php echo e(rtrim(rtrim(number_format((float)$item->quantity,3,',','.'),'0'),',')); ?> × R$ <?php echo e(number_format((float)$item->unit_price,2,',','.')); ?></small></div>
                <strong>R$ <?php echo e(number_format((float)$item->total_price,2,',','.')); ?></strong>
                <?php if($order->status==='open' && !$pixLocksOrder): ?>
                <form method="post" action="<?php echo e(route('orders.items.destroy',[$order,$item])); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="remove-item" title="Remover">×</button></form>
                <?php endif; ?>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <div class="empty">Nenhum item na comanda.</div> <?php endif; ?>
        </div>
        <div class="order-summary"><span>Subtotal</span><strong>R$ <?php echo e(number_format((float)$order->subtotal,2,',','.')); ?></strong><?php if((float)$order->discount_amount>0): ?><span>Benefícios</span><strong>- R$ <?php echo e(number_format((float)$order->discount_amount,2,',','.')); ?></strong><?php endif; ?><span>Total</span><strong class="grand-total">R$ <?php echo e(number_format((float)$order->total,2,',','.')); ?></strong></div>

        <?php if($order->status==='closed'): ?>
        <?php if($order->adjustments->isNotEmpty()): ?><div class="order-adjustments"><?php $__currentLoopData = $order->adjustments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $adjustment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><span><?php echo e($adjustment->description); ?></span><strong>- R$ <?php echo e(number_format((float)$adjustment->amount,2,',','.')); ?></strong></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
        <div class="closed-details-grid">
            <div><p class="eyebrow">PAGAMENTOS</p><?php $__currentLoopData = $order->payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="detail-line"><span><?php echo e($paymentLabels[$payment->method] ?? $payment->method); ?></span><strong>R$ <?php echo e(number_format((float)$payment->amount,2,',','.')); ?></strong></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
            <div><p class="eyebrow">COMISSÃO</p><?php $__empty_1 = true; $__currentLoopData = $order->commissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $commission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="detail-line"><span><?php echo e($commission->calculation_type==='percentage' ? number_format((float)$commission->calculation_value,2,',','.').'%' : 'Fixa'); ?></span><strong>R$ <?php echo e(number_format((float)$commission->amount,2,',','.')); ?></strong></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="muted-note">Sem comissão configurada.</div><?php endif; ?></div>
        </div>
        <?php endif; ?>
    </section>

    <aside class="order-side-stack">
        <?php if($order->status==='open'): ?>
        <section class="panel">
            <div class="panel-head"><div><p class="eyebrow">ADICIONAR</p><h2>Serviço ou produto</h2></div></div>
            <?php if($pixLocksOrder): ?><div class="cash-required-alert"><strong>Cobrança PIX em andamento</strong><span>Os itens ficam protegidos até a confirmação ou expiração da cobrança para evitar divergência de valor.</span></div><?php endif; ?>
            <form class="stack-form" method="post" action="<?php echo e(route('orders.items.store',$order)); ?>"><?php echo csrf_field(); ?>
                <label>Tipo<select name="item_type" data-order-item-type><option value="service">Serviço</option><option value="product">Produto</option></select></label>
                <label>Item
                    <select name="item_id" required data-order-service-select>
                        <option value="">Selecione</option>
                        <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($service->id); ?>"><?php echo e($service->name); ?> · R$ <?php echo e(number_format((float)$service->price,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <select name="item_id_product" data-order-product-select hidden disabled>
                        <option value="">Selecione</option>
                        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($product->id); ?>" <?php if((float)$product->stock_quantity<=0): echo 'disabled'; endif; ?>><?php echo e($product->name); ?> · R$ <?php echo e(number_format((float)$product->sale_price,2,',','.')); ?> · estoque <?php echo e(rtrim(rtrim(number_format((float)$product->stock_quantity,3,',','.'),'0'),',')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </label>
                <label>Quantidade<input type="number" name="quantity" value="1" min="0.001" max="999" step="0.001" required></label>
                <button class="btn ghost full" <?php if($pixLocksOrder): echo 'disabled'; endif; ?>>Adicionar item</button>
            </form>
        </section>

        <section class="panel checkout-panel">
            <div class="panel-head"><div><p class="eyebrow">FECHAMENTO</p><h2>Pagamento</h2></div></div>
            <?php if(!$cashRegister): ?><div class="cash-required-alert"><strong>Caixa fechado</strong><span>Abra o caixa no Financeiro antes de receber esta comanda.</span><a class="btn ghost full" href="<?php echo e(route('finance.index')); ?>">Abrir caixa</a></div><?php endif; ?>
            <?php if($pixSetting?->mercadopago_pix_enabled): ?>
            <div class="integrated-pix">
                <div><strong>PIX Mercado Pago</strong><small>Gera a cobrança e confirma o pagamento sem duplicar o fechamento da comanda.</small></div>
                <?php if($pixRequest && in_array($pixRequest->status,['pending','approved'],true) && abs((float)$pixRequest->amount-(float)$order->total)<0.009): ?>
                    <?php if($pixRequest->qr_code_base64): ?><img class="pix-qr" src="data:image/png;base64,<?php echo e($pixRequest->qr_code_base64); ?>" alt="Código QR PIX"><?php endif; ?>
                    <?php if($pixRequest->qr_code): ?><div class="pix-copy"><textarea readonly id="pix-code-<?php echo e($pixRequest->id); ?>"><?php echo e($pixRequest->qr_code); ?></textarea><button type="button" class="btn ghost full" onclick="navigator.clipboard?.writeText(document.getElementById('pix-code-<?php echo e($pixRequest->id); ?>').value)">Copiar PIX</button></div><?php endif; ?>
                    <form method="post" action="<?php echo e(route('orders.pix.confirm',[$order,$pixRequest])); ?>"><?php echo csrf_field(); ?><button class="btn primary full" <?php if(!$cashRegister): echo 'disabled'; endif; ?>>Verificar pagamento e finalizar</button></form>
                    <small class="muted">Situação: <?php echo e(\App\Support\UiLabel::status($pixRequest->provider_status ?: 'pending')); ?> · R$ <?php echo e(number_format((float)$pixRequest->amount,2,',','.')); ?></small>
                <?php else: ?>
                    <form method="post" action="<?php echo e(route('orders.pix.create',$order)); ?>"><?php echo csrf_field(); ?><button class="btn ghost full" <?php if(!$cashRegister || (float)$order->total<=0): echo 'disabled'; endif; ?>>Gerar cobrança PIX</button></form>
                    <small class="muted">Para usar benefícios, aplique-os pelo fechamento normal. O PIX integrado usa o valor atual da comanda.</small>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <form class="stack-form" method="post" action="<?php echo e(route('orders.checkout',$order)); ?>" data-checkout-form data-order-total="<?php echo e(number_format((float)$order->subtotal,2,'.','')); ?>"><?php echo csrf_field(); ?>
                <div class="benefit-box checkout-benefits" data-checkout-benefits data-point-value="<?php echo e((float)$benefits['settings']->currency_per_point); ?>" data-points-balance="<?php echo e((int)$benefits['account']->points_balance); ?>">
                    <strong>Benefícios do cliente</strong>
                    <label>Pacote<select name="client_package_id" data-package-benefit><option value="">Não usar</option><?php $__currentLoopData = $benefits['packages']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php $benefitDiscount=0; foreach($cp->package->items as $bi){$remaining=(int)$bi->remaining;foreach($order->items->where('item_type','service')->where('service_id',$bi->service_id) as $oi){$qty=min($remaining,(int)floor((float)$oi->quantity));$benefitDiscount+=$qty*(float)$oi->unit_price;$remaining-=$qty;if($remaining<=0)break;}} ?><option value="<?php echo e($cp->id); ?>" data-discount="<?php echo e(number_format($benefitDiscount,2,'.','')); ?>"><?php echo e($cp->package->name); ?> · até R$ <?php echo e(number_format($benefitDiscount,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
                    <label>Clube<select name="client_membership_id" data-membership-benefit><option value="">Não usar</option><?php $__currentLoopData = $benefits['memberships']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php $benefitDiscount=0; foreach($cm->plan->items as $bi){$remaining=(int)$bi->remaining;foreach($order->items->where('item_type','service')->where('service_id',$bi->service_id) as $oi){$qty=min($remaining,(int)floor((float)$oi->quantity));$benefitDiscount+=$qty*(float)$oi->unit_price;$remaining-=$qty;if($remaining<=0)break;}} ?><option value="<?php echo e($cm->id); ?>" data-discount="<?php echo e(number_format($benefitDiscount,2,'.','')); ?>"><?php echo e($cm->plan->name); ?> · até R$ <?php echo e(number_format($benefitDiscount,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
                    <label>Cupom<select name="coupon_code" data-coupon-benefit><option value="">Sem cupom</option><?php $__currentLoopData = $benefits['coupons']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $coupon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($coupon->code); ?>" data-type="<?php echo e($coupon->discount_type); ?>" data-value="<?php echo e((float)$coupon->discount_value); ?>" data-min="<?php echo e((float)$coupon->minimum_order_value); ?>" data-max="<?php echo e($coupon->maximum_discount!==null?(float)$coupon->maximum_discount:''); ?>"><?php echo e($coupon->code); ?> · <?php echo e($coupon->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
                    <label>Pontos <small class="muted-note">saldo <?php echo e(number_format((int)$benefits['account']->points_balance,0,',','.')); ?> · mínimo <?php echo e($benefits['settings']->minimum_redeem_points); ?></small><input type="number" name="loyalty_points" min="0" max="<?php echo e((int)$benefits['account']->points_balance); ?>" step="1" value="0" data-loyalty-points></label>
                    <div class="benefit-preview"><span>Desconto estimado</span><strong data-benefit-discount>R$ 0,00</strong><span>Total estimado</span><strong data-benefit-total>R$ <?php echo e(number_format((float)$order->subtotal,2,',','.')); ?></strong></div>
                    <small class="muted-note">O PRUMO revalida saldo, cupom e usos disponíveis no fechamento. Pacote e clube não podem ser usados juntos.</small>
                </div>
                <div data-payment-rows>
                    <div class="payment-row">
                        <label>Forma<select name="payments[0][method]"><option value="pix">PIX</option><option value="cash">Dinheiro</option><option value="debit_card">Cartão débito</option><option value="credit_card">Cartão crédito</option><option value="other">Outro</option></select></label>
                        <label>Valor<input type="number" name="payments[0][amount]" min="0.01" step="0.01" value="<?php echo e(number_format((float)$order->subtotal,2,'.','')); ?>" required data-primary-payment></label>
                        <label class="payment-reference">Referência<input name="payments[0][reference]" maxlength="120" placeholder="Opcional"></label>
                    </div>
                </div>
                <button type="button" class="text-action" data-add-payment>+ Dividir pagamento</button>
                <div class="payment-balance"><span>Total após benefícios</span><strong data-payment-total>R$ <?php echo e(number_format((float)$order->subtotal,2,',','.')); ?></strong></div>
                <button class="btn primary full" <?php if((float)$order->total<=0 || !$cashRegister): echo 'disabled'; endif; ?>>Finalizar atendimento e receber</button>
                <small class="checkout-help">Ao finalizar, o PRUMO vincula o recebimento ao caixa aberto, baixa produtos do estoque e gera a comissão dos serviços.</small>
            </form>
        </section>
        <?php else: ?>
        <section class="panel final-receipt">
            <p class="eyebrow">CONCLUÍDO</p><h2>Comanda fechada</h2>
            <strong>R$ <?php echo e(number_format((float)$order->total,2,',','.')); ?></strong>
            <span><?php echo e(optional($order->closed_at)->format('d/m/Y \à\s H:i')); ?></span>
            <?php if($order->appointment): ?><a class="btn ghost full" href="<?php echo e(route('appointments.index',['date'=>$order->appointment->scheduled_at->toDateString()])); ?>">Ver na agenda</a><?php endif; ?>
        </section>
        <?php endif; ?>
    </aside>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\orders\show.blade.php ENDPATH**/ ?>