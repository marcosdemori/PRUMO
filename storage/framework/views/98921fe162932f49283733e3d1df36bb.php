<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#111315">
    <title><?php echo $__env->yieldContent('title','Plataforma PRUMO'); ?></title><link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=123">
</head>
<body>
<div class="platform-shell">
    <aside class="platform-sidebar">
        <a href="<?php echo e(route('platform.dashboard')); ?>" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a>
        <span class="brand-caption">Administração PRUMO</span>
        <nav><a class="<?php echo e(request()->routeIs('platform.dashboard') || request()->routeIs('platform.companies.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.dashboard')); ?>">▦ <span>Empresas e planos</span></a><a class="<?php echo e(request()->routeIs('platform.billing.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.billing.index')); ?>">$ <span>Cobranças e upgrades</span></a></nav>
        <div class="sidebar-user"><div class="avatar"><?php echo e(strtoupper(substr(auth()->user()->name,0,1))); ?></div><div><strong><?php echo e(auth()->user()->name); ?></strong><small>Admin PRUMO</small></div><form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button title="Sair">↗</button></form></div>
    </aside>
    <main class="main-area">
        <header class="topbar"><div><p class="eyebrow">PLATAFORMA PRUMO</p><h1><?php echo $__env->yieldContent('page-title'); ?></h1></div><div class="top-actions"><span class="date-chip">v<?php echo e(config('prumo.version')); ?></span><?php echo $__env->yieldContent('top-actions'); ?></div></header>
        <?php if(session('success')): ?><div class="flash success"><?php echo e(session('success')); ?></div><?php endif; ?>
        <?php if($errors->any()): ?><div class="flash error"><strong>Confira os dados:</strong><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
<script src="<?php echo e(asset('js/prumo.js')); ?>" defer></script>
</body></html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/layouts/platform.blade.php ENDPATH**/ ?>