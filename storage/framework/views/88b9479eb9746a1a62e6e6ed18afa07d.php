<?php $__env->startSection('title','Privacidade | PRUMO'); ?>
<?php $__env->startSection('page-title','Privacidade e dados'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid">
    <article class="stat-card"><span>Solicitações registradas</span><strong><?php echo e($requests->count()); ?></strong><small>últimas 50 operações</small></article>
    <article class="stat-card"><span>Exportações</span><strong><?php echo e($requests->where('type','export')->count()); ?></strong><small>dados entregues ao cliente</small></article>
    <article class="stat-card"><span>Anonimizações</span><strong><?php echo e($requests->where('type','anonymize')->where('status','completed')->count()); ?></strong><small>dados pessoais removidos com histórico preservado</small></article>
</div>
<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">PRIVACIDADE</p><h2>Operações sobre dados do cliente</h2></div></div>
    <p class="muted">A exportação e a anonimização são executadas a partir da ficha do cliente. A anonimização remove dados pessoais diretos, fotos privadas e informações de relacionamento, mas preserva registros financeiros e operacionais necessários para integridade histórica. Agendamentos futuros e comandas abertas precisam ser resolvidos antes.</p>
    <a class="btn primary" href="<?php echo e(route('clients.index')); ?>">Abrir clientes</a>
</section>
<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">HISTÓRICO</p><h2>Histórico de solicitações</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Quando</th><th>Cliente</th><th>Operação</th><th>Situação</th><th>Responsável</th><th>Observação</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $requests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($item->created_at?->format('d/m/Y H:i')); ?></td><td><?php echo e($item->client?->name ?? 'Cliente removido'); ?></td><td><?php echo e($item->type==='export'?'Exportação':'Anonimização'); ?></td><td><span class="badge <?php echo e($item->status==='completed'?'status-confirmed':'status-cancelled'); ?>"><?php echo e(\App\Support\UiLabel::status($item->status)); ?></span></td><td><?php echo e($item->requestedBy?->name ?? 'Sistema'); ?></td><td><?php echo e($item->notes ?: '—'); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6">Nenhuma solicitação registrada.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/privacy/index.blade.php ENDPATH**/ ?>