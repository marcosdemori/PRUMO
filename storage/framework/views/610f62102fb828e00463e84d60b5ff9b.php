<?php $__env->startSection('title', 'Comandas | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Comandas'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid compact-stats">
    <article class="stat-card"><span>Em aberto</span><strong><?php echo e($orders->getCollection()->where('status','open')->count()); ?></strong><small>na página atual</small></article>
    <article class="stat-card"><span>Total em aberto</span><strong>R$ <?php echo e(number_format((float)$openTotal,2,',','.')); ?></strong><small>aguardando fechamento</small></article>
    <article class="stat-card"><span>Faturamento hoje</span><strong>R$ <?php echo e(number_format((float)$todayRevenue,2,',','.')); ?></strong><small>comandas fechadas</small></article>
</div>

<section class="panel">
    <div class="panel-head order-list-head">
        <div><p class="eyebrow">ATENDIMENTOS</p><h2>Histórico de comandas</h2></div>
        <div class="filter-pills">
            <a class="<?php echo e($status==='' ? 'active' : ''); ?>" href="<?php echo e(route('orders.index')); ?>">Todas</a>
            <a class="<?php echo e($status==='open' ? 'active' : ''); ?>" href="<?php echo e(route('orders.index',['status'=>'open'])); ?>">Abertas</a>
            <a class="<?php echo e($status==='closed' ? 'active' : ''); ?>" href="<?php echo e(route('orders.index',['status'=>'closed'])); ?>">Finalizadas</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Comanda</th><th>Cliente</th><th>Profissional</th><th>Aberta em</th><th>Situação</th><th>Total</th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><strong>#<?php echo e(str_pad($order->id,4,'0',STR_PAD_LEFT)); ?></strong></td>
                    <td><?php echo e($order->client->name); ?></td>
                    <td><?php echo e($order->professional->name); ?></td>
                    <td><?php echo e(optional($order->opened_at)->format('d/m/Y H:i')); ?></td>
                    <td><span class="badge order-status-<?php echo e($order->status); ?>"><?php echo e($order->status==='open' ? 'Em aberto' : ($order->status==='closed' ? 'Finalizada' : 'Cancelada')); ?></span></td>
                    <td><strong>R$ <?php echo e(number_format((float)$order->total,2,',','.')); ?></strong></td>
                    <td><a class="table-link" href="<?php echo e(route('orders.show',$order)); ?>">Abrir →</a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7"><div class="empty">Nenhuma comanda encontrada. Inicie um atendimento pela Agenda.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination"><?php echo e($orders->links()); ?></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\orders\index.blade.php ENDPATH**/ ?>