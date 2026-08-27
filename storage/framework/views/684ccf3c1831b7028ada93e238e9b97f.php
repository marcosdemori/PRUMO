<?php $__env->startSection('title','Visão geral das assinaturas | PRUMO'); ?>
<?php $__env->startSection('page-title','Visão geral das assinaturas'); ?>
<?php $__env->startSection('content'); ?>
<div class="panel"><div class="panel-head"><h2>Assinaturas do PRUMO</h2></div>
<div class="stats-grid">
<div class="stat-card"><span>Empresas</span><strong><?php echo e($metrics['companies']); ?></strong></div>
<div class="stat-card"><span>Ativas</span><strong><?php echo e($metrics['active']); ?></strong></div>
<div class="stat-card"><span>Planos ativos</span><strong><?php echo e($metrics['plans']); ?></strong></div>
<div class="stat-card"><span>Receita mensal recorrente</span><strong>R$ <?php echo e(number_format((float)$metrics['mrr'],2,',','.')); ?></strong></div>
<div class="stat-card"><span>Projeção anual recorrente</span><strong>R$ <?php echo e(number_format((float)$metrics['arr'],2,',','.')); ?></strong></div>
<div class="stat-card"><span>Novas no mês</span><strong><?php echo e($metrics['new']); ?></strong></div>
<div class="stat-card"><span>Cancelamentos no mês</span><strong><?php echo e($metrics['churn']); ?></strong></div>
<div class="stat-card"><span>Receita confirmada</span><strong>R$ <?php echo e(number_format((float)$metrics['revenue'],2,',','.')); ?></strong></div>
</div></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\saas-dashboard.blade.php ENDPATH**/ ?>