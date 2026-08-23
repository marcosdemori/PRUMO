<?php $__env->startSection('title','Comunicações SaaS | PRUMO'); ?>
<?php $__env->startSection('page-title','Comunicações SaaS'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel"><div class="panel-head"><h2>Comunicações SaaS</h2></div><table><thead><tr><th>Tipo</th><th>Assunto</th><th>Status</th><th>Data</th></tr></thead><tbody><?php $__empty_1 = true; $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($n->type); ?></td><td><?php echo e($n->subject); ?></td><td><?php echo e($n->status); ?></td><td><?php echo e($n->created_at?->format('d/m/Y H:i')); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4">Nenhuma comunicação.</td></tr><?php endif; ?></tbody></table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\notifications.blade.php ENDPATH**/ ?>