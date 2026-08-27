<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#111315">
    <title><?php echo $__env->yieldContent('title','Plataforma PRUMO'); ?></title><link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>">
</head>
<body class="platform-body">
<a class="skip-link" href="#main-content">Ir para o conteúdo</a>
<div class="platform-shell">
    <aside class="platform-sidebar" aria-label="Administração PRUMO">
        <a href="<?php echo e(route('platform.dashboard')); ?>" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a>
        <span class="brand-caption">Administração PRUMO</span>
        <nav>
            <a class="<?php echo e(request()->routeIs('platform.dashboard') || request()->routeIs('platform.companies.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.dashboard')); ?>">▦ <span>Empresas e planos</span></a>
            <a class="<?php echo e(request()->routeIs('platform.saas.dashboard') ? 'active' : ''); ?>" href="<?php echo e(route('platform.saas.dashboard')); ?>">◫ <span>Visão geral</span></a>
            <a class="<?php echo e(request()->routeIs('platform.billing.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.billing.index')); ?>">$ <span>Cobranças e mudanças de plano</span></a>
            <a class="<?php echo e(request()->routeIs('platform.finance.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.finance.index')); ?>">◈ <span>Financeiro de assinaturas</span></a>
            <a class="<?php echo e(request()->routeIs('platform.operations.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.operations.index')); ?>">◎ <span>Acompanhamento</span></a>
            <a class="<?php echo e(request()->routeIs('platform.support.*') ? 'active' : ''); ?>" href="<?php echo e(route('platform.support.index')); ?>">? <span>Suporte</span></a>
        </nav>
        <div class="sidebar-user"><div class="avatar"><?php echo e(mb_strtoupper(mb_substr(auth()->user()->name,0,1))); ?></div><div><strong><?php echo e(auth()->user()->name); ?></strong><small>Administrador PRUMO</small></div><form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button title="Sair" aria-label="Sair do PRUMO">↗</button></form></div>
    </aside>
    <main class="main-area platform-main" id="main-content" tabindex="-1">
        <div class="mobile-topbar platform-mobile-topbar"><a href="<?php echo e(route('platform.dashboard')); ?>" class="mobile-brand"><span class="brand-mark"><i></i></span><strong>PRUMO</strong></a><button type="button" data-mobile-menu-open aria-label="Abrir menu da plataforma" aria-controls="mobile-drawer" aria-expanded="false"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'menu','size' => '22']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'menu','size' => '22']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button></div>
        <header class="topbar"><div><p class="eyebrow">ADMINISTRAÇÃO PRUMO</p><h1><?php echo $__env->yieldContent('page-title'); ?></h1></div><div class="top-actions"><span class="date-chip">v<?php echo e(config('prumo.version')); ?></span><?php echo $__env->yieldContent('top-actions'); ?></div></header>
        <?php if(session('success')): ?><div class="flash success" role="status"><?php echo e(session('success')); ?></div><?php endif; ?>
        <?php if($errors->any()): ?><div class="flash error" role="alert"><strong>Confira os dados:</strong><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
<div class="mobile-drawer-backdrop" data-mobile-drawer-backdrop hidden></div>
<aside class="mobile-drawer platform-mobile-drawer" id="mobile-drawer" data-mobile-drawer aria-hidden="true" aria-label="Menu da plataforma">
    <div class="mobile-drawer-head"><div><span class="eyebrow">ADMINISTRAÇÃO PRUMO</span><strong><?php echo e(auth()->user()->name); ?></strong></div><button type="button" data-mobile-menu-close aria-label="Fechar menu"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'close','size' => '22']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'close','size' => '22']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></button></div>
    <nav>
        <a href="<?php echo e(route('platform.dashboard')); ?>">▦ Empresas e planos</a>
        <a href="<?php echo e(route('platform.saas.dashboard')); ?>">◫ Visão geral</a>
        <a href="<?php echo e(route('platform.billing.index')); ?>">$ Cobranças e mudanças de plano</a>
        <a href="<?php echo e(route('platform.finance.index')); ?>">◈ Financeiro de assinaturas</a>
        <a href="<?php echo e(route('platform.operations.index')); ?>">◎ Acompanhamento</a>
        <a href="<?php echo e(route('platform.support.index')); ?>">? Suporte</a>
    </nav>
    <form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button class="btn ghost full">Sair do PRUMO</button></form>
</aside>
<script src="<?php echo e(asset('js/prumo.js')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>" defer></script>
</body></html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\layouts\platform.blade.php ENDPATH**/ ?>