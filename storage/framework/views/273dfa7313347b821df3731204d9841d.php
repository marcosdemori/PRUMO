<?php $__env->startSection('title','Operação SaaS Enterprise | PRUMO'); ?>
<?php $__env->startSection('page-title','Operação Enterprise'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel">
<h1>Operação SaaS Enterprise</h1>
<div>Empresas: <?php echo e($companies); ?></div>
<div>Receita registrada: R$ <?php echo e(number_format((float)$revenue,2,',','.')); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\enterprise.blade.php ENDPATH**/ ?>