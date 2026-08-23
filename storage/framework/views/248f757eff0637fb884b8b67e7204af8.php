<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#111315"><title><?php echo e($title); ?> | PRUMO</title><link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>"></head>
<body class="booking-body"><div class="booking-shell"><header class="booking-brand"><span class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></span><small>Sua barbearia sob controle.</small></header>
<main class="booking-card action-card"><div class="action-icon <?php echo e($ok ? 'ok' : 'warn'); ?>"><?php echo e($ok ? '✓' : '!'); ?></div><p class="eyebrow">AGENDAMENTO</p><h1><?php echo e($title); ?></h1><p><?php echo e($message); ?></p>
<?php if($appointment): ?><div class="action-appointment"><strong><?php echo e($appointment->service?->name ?? 'Atendimento'); ?></strong><span><?php echo e($appointment->scheduled_at->format('d/m/Y \à\s H:i')); ?></span><small><?php echo e($appointment->professional?->name); ?></small></div><?php endif; ?>
<?php if(!empty($actionLabel)): ?>
<form method="post" action="<?php echo e(request()->fullUrl()); ?>" class="booking-action-form"><?php echo csrf_field(); ?><button class="btn <?php echo e(($actionClass ?? 'primary') === 'danger' ? 'danger' : 'primary'); ?> full"><?php echo e($actionLabel); ?></button></form>
<?php endif; ?>
</main><footer class="booking-footer">Powered by <strong>PRUMO</strong></footer></div></body></html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\booking\action.blade.php ENDPATH**/ ?>