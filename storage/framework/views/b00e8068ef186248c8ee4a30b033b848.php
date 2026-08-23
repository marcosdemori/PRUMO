<?php $__env->startSection('title','Operação SaaS | PRUMO'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel"><div class="panel-head"><h2>Operação SaaS PRUMO</h2></div>
<div class="stats-grid">
<div class="stat-card"><span>Ativas</span><strong><?php echo e($metrics['active']); ?></strong></div>
<div class="stat-card"><span>Trial</span><strong><?php echo e($metrics['trial']); ?></strong></div>
<div class="stat-card"><span>Atenção</span><strong><?php echo e($metrics['attention']); ?></strong></div>
</div>
</div>
<div class="panel"><h2>Alertas operacionais</h2>
<?php $__empty_1 = true; $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $alert): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><p><?php echo e($alert->message); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p>Nenhum alerta registrado.</p><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\operations.blade.php ENDPATH**/ ?>