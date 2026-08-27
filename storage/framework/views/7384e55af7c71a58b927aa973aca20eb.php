<?php $__env->startSection('title','Comissões | PRUMO'); ?>
<?php $__env->startSection('page-title','Comissões'); ?>
<?php $__env->startSection('top-actions'); ?><a class="btn ghost" href="<?php echo e(route('finance.index')); ?>">← Financeiro</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="commission-grid">
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">EQUIPE</p><h2>Comissões pendentes</h2><p>Marque lançamentos específicos ou informe um período. Sem filtro, o repasse considera todo o saldo pendente do profissional.</p></div></div>
    <div class="commission-cards">
    <?php $__empty_1 = true; $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($pending = $pendingCommissions->get($professional->id, collect())); ?>
        <article class="commission-card commission-card-detailed">
            <div class="person-color-dot" style="background:<?php echo e($professional->color); ?>"></div>
            <div class="commission-person"><strong><?php echo e($professional->name); ?></strong><small><?php echo e($professional->commission_type==='percentage'?number_format((float)$professional->commission_value,2,',','.').'%':'R$ '.number_format((float)$professional->commission_value,2,',','.').' por serviço'); ?></small></div>
            <div class="commission-value"><small>Pendente</small><strong>R$ <?php echo e(number_format((float)($professional->pending_commission ?? 0),2,',','.')); ?></strong><small><?php echo e($pending->count()); ?> lançamento(s)</small></div>
            <?php if($pending->isNotEmpty()): ?>
            <form class="commission-pay-form commission-selection-form" data-commission-selection-form method="post" action="<?php echo e(route('finance.commissions.pay',$professional)); ?>"><?php echo csrf_field(); ?>
                <div class="commission-filter-row">
                    <label>De<input type="date" name="period_start"></label>
                    <label>Até<input type="date" name="period_end"></label>
                    <label>Forma<select name="payment_method"><option value="pix">PIX</option><option value="bank_transfer">Transferência</option><option value="cash">Dinheiro</option><option value="other">Outro</option></select></label>
                </div>
                <div class="commission-selection-summary"><span><strong data-commission-selected-count>0</strong> selecionada(s)</span><b data-commission-selected-total>R$ 0,00</b><button type="button" class="text-action" data-commission-select-all>Selecionar todas</button></div>
                <div class="commission-pending-list">
                    <?php $__currentLoopData = $pending; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $commission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <label class="commission-check-item">
                        <input type="checkbox" name="commission_ids[]" value="<?php echo e($commission->id); ?>" data-commission-checkbox data-amount="<?php echo e(number_format((float)$commission->amount,2,'.','')); ?>">
                        <span><strong><?php echo e($commission->order?->client?->name ?? 'Atendimento'); ?></strong><small><?php echo e($commission->generated_at?->format('d/m/Y H:i')); ?> · Comanda #<?php echo e($commission->order_id); ?></small></span>
                        <b>R$ <?php echo e(number_format((float)$commission->amount,2,',','.')); ?></b>
                    </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="commission-filter-row commission-payment-meta">
                    <label>Referência<input name="reference" maxlength="120" placeholder="PIX, lote, comprovante..."></label>
                    <label>Observação<input name="notes" maxlength="1000" placeholder="Opcional"></label>
                    <button class="btn primary">Registrar repasse</button>
                </div>
                <small class="muted-note">Se houver comissões marcadas, somente elas serão pagas. Sem marcação, o período informado é aplicado; sem período, todo o saldo pendente é usado.</small>
            </form>
            <?php else: ?>
                <span class="badge">Em dia</span>
            <?php endif; ?>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="empty">Nenhum profissional ativo.</div>
    <?php endif; ?>
    </div>
</section>

<aside class="panel">
    <div class="panel-head"><div><p class="eyebrow">REPASSES</p><h2>Histórico recente</h2></div></div>
    <div class="commission-history">
    <?php $__empty_1 = true; $__currentLoopData = $recentPayments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="commission-history-entry">
            <span><strong><?php echo e($payment->professional?->name ?? 'Profissional'); ?></strong><small><?php echo e($payment->paid_at?->format('d/m/Y H:i')); ?> · <?php echo e(\App\Support\UiLabel::paymentMethod($payment->payment_method)); ?> · <?php echo e($payment->items->count()); ?> comissão(ões)</small><?php if($payment->reference): ?><small>Ref.: <?php echo e($payment->reference); ?></small><?php endif; ?></span>
            <b>R$ <?php echo e(number_format((float)$payment->amount,2,',','.')); ?></b>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="empty">Nenhum repasse registrado.</div>
    <?php endif; ?>
    </div>
</aside>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\finance\commissions.blade.php ENDPATH**/ ?>