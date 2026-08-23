<?php $__env->startSection('content'); ?>
<div class="container">
    <h1>PRUMO Enterprise Health</h1>
    <p>Monitoramento simplificado da operação.</p>
    <?php $__currentLoopData = $health; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div><strong><?php echo e($key); ?>:</strong> <?php echo e(is_array($value) ? json_encode($value) : $value); ?></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\enterprise\health.blade.php ENDPATH**/ ?>