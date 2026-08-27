<?php $__env->startSection('title','Cobranças e mudanças de plano | PRUMO'); ?>
<?php $__env->startSection('page-title','Cobranças e mudanças de plano'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid">
<article class="stat-card"><span>Eventos</span><strong><?php echo e($metrics['total']); ?></strong><small>cobranças registradas</small></article>
<article class="stat-card"><span>Pendentes</span><strong><?php echo e($metrics['pending']); ?></strong><small>cobranças em acompanhamento</small></article>
<article class="stat-card"><span>Pagos</span><strong><?php echo e($metrics['paid']); ?></strong><small>confirmados</small></article>
<article class="stat-card"><span>Mudanças de plano</span><strong><?php echo e($metrics['plan_changes']); ?></strong><small>solicitações em análise</small></article>
</div>
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">COMERCIAL</p><h2>Solicitações de alteração de plano</h2><p>O pedido é criado pelo cliente e fica visível aqui para tratamento pela Administração PRUMO.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Atual</th><th>Solicitado</th><th>Solicitante</th><th>Data</th><th>Ação</th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $planChangeRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $change): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr><td><strong><?php echo e($change->company?->name); ?></strong></td><td><?php echo e($change->currentPlan?->name ?? '—'); ?></td><td><?php echo e($change->requestedPlan?->name); ?></td><td><?php echo e($change->requestedBy?->name ?? '—'); ?></td><td><?php echo e($change->created_at->format('d/m/Y H:i')); ?></td><td><a class="table-link" href="<?php echo e(route('platform.companies.show',$change->company_id)); ?>">abrir empresa →</a></td></tr>
<?php if($change->message): ?><tr class="table-note-row"><td colspan="6"><small><strong>Observação:</strong> <?php echo e($change->message); ?></small></td></tr><?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6"><div class="empty">Nenhuma solicitação de alteração pendente.</div></td></tr><?php endif; ?>
</tbody></table></div>
</section>
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">ASSINATURAS</p><h2>Histórico de cobrança</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Tipo</th><th>Valor</th><th>Situação</th><th>Data</th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr><td><?php echo e($event->company?->name ?? 'Sem empresa'); ?></td><td><?php echo e(\App\Support\UiLabel::type($event->type)); ?></td><td><?php echo e($event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—'); ?></td><td><?php echo e(\App\Support\UiLabel::status($event->status)); ?></td><td><?php echo e(($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i')); ?></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="5"><div class="empty">Nenhuma cobrança registrada.</div></td></tr><?php endif; ?>
</tbody></table></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\billing.blade.php ENDPATH**/ ?>