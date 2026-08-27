<?php $__env->startSection('title','Minha assinatura'); ?>
<?php $__env->startSection('content'); ?>
<section class="panel">
    <h2>Minha assinatura PRUMO</h2>
    <p><strong><?php echo e($subscription?->plan?->name ?? 'Sem plano'); ?></strong> · <?php echo e($subscription ? \App\Support\UiLabel::status($subscription->status) : 'Não configurada'); ?></p>
    <?php if($subscription): ?>
    <?php
        $scheduledPlan = $recurringCheckout?->plan;
        $recurringActive = $subscription->billing_mode === 'recurring' && $subscription->gateway_subscription_status === 'authorized';
        $recurringCheckoutBound = $recurringCheckout?->external_id && $subscription->gateway_subscription_id === $recurringCheckout->external_id;
        $authorizationPending = $recurringCheckout && in_array($recurringCheckout->status, ['creating','pending','authorized'], true) && ! $recurringCheckout->paid_at && ! $recurringCheckoutBound;
    ?>
    <p><?php echo e($recurringActive ? 'Renovação automática ativa pelo Mercado Pago.' : ($authorizationPending ? 'Autorização da renovação em andamento.' : 'Renovação manual.')); ?>

        <?php if($subscription->next_billing_at): ?> Próxima cobrança: <strong><?php echo e($subscription->next_billing_at->format('d/m/Y')); ?></strong>.<?php elseif($subscription->current_period_end): ?> Período atual até <strong><?php echo e($subscription->current_period_end->format('d/m/Y')); ?></strong>.<?php endif; ?>
    </p>
    <?php if($scheduledPlan && $subscription->plan && $scheduledPlan->id !== $subscription->plan->id): ?>
        <p><strong>Mudança programada:</strong> <?php echo e($subscription->plan->name); ?> → <?php echo e($scheduledPlan->name); ?>. O novo plano só entra em vigor após a cobrança correspondente ser aprovada.</p>
    <?php endif; ?>
    <?php endif; ?>
    <a class="btn ghost" href="<?php echo e(route('account.plan')); ?>">Gerenciar plano e cobrança</a>
</section>
<section class="panel mt-panel"><div class="panel-head"><h2>Faturas</h2></div><div class="table-wrap"><table><thead><tr><th>Vencimento</th><th>Período</th><th>Valor</th><th>Situação</th><th>Pagamento</th><th></th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr><td><?php echo e($invoice->due_date?->format('d/m/Y') ?? '—'); ?></td><td><?php echo e($invoice->period_start?->format('d/m/Y') ?? '—'); ?> → <?php echo e($invoice->period_end?->format('d/m/Y') ?? '—'); ?></td><td>R$ <?php echo e(number_format((float)$invoice->amount,2,',','.')); ?></td><td><?php echo e(\App\Support\UiLabel::status($invoice->status)); ?></td><td><?php echo e($invoice->paid_at?->format('d/m/Y H:i') ?? '—'); ?></td><td><?php if($invoice->status!=='paid' && in_array(auth()->user()->role,['owner','admin'],true)): ?><form method="post" action="<?php echo e(route('account.invoice.pay',$invoice)); ?>"><?php echo csrf_field(); ?><button class="btn ghost">Pagar</button></form><?php endif; ?></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6"><div class="empty">Nenhuma fatura registrada.</div></td></tr><?php endif; ?>
</tbody></table></div></section>
<section class="panel mt-panel"><div class="panel-head"><h2>Histórico financeiro</h2></div><div class="table-wrap"><table><thead><tr><th>Data</th><th>Tipo</th><th>Valor</th><th>Situação</th></tr></thead><tbody><?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e(($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i')); ?></td><td><?php echo e(\App\Support\UiLabel::type($event->type)); ?></td><td><?php echo e($event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—'); ?></td><td><?php echo e(\App\Support\UiLabel::status($event->status)); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4"><div class="empty">Nenhum evento financeiro registrado.</div></td></tr><?php endif; ?></tbody></table></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\account\saas-portal.blade.php ENDPATH**/ ?>