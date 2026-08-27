<?php $__env->startSection('title', 'Minha conta | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Minha conta'); ?>

<?php $__env->startSection('content'); ?>
<div class="account-status-hero <?php echo e($state['allowed'] ? 'allowed' : 'blocked'); ?>">
    <div>
        <p class="eyebrow">ASSINATURA PRUMO</p>
        <h2><?php echo e($subscription?->plan?->name ?? 'Plano não configurado'); ?></h2>
        <p><?php echo e($state['message']); ?></p>
    </div>
    <span class="badge saas-status-<?php echo e($subscription?->status ?? 'missing'); ?>"><?php echo e($subscription ? \App\Support\UiLabel::status($subscription->status) : 'Sem assinatura'); ?></span>
</div>
<div class="account-plan-actions"><a class="btn primary" href="<?php echo e(route('account.plan')); ?>">Ver plano, limites e cobranças</a></div>

<div class="stats-grid">
    <article class="stat-card"><span>Profissionais</span><strong><?php echo e($usage['professionals']); ?></strong><small>limite <?php echo e($subscription?->plan?->max_professionals ?? '∞'); ?></small></article>
    <article class="stat-card"><span>Agendamentos no mês</span><strong><?php echo e($usage['monthly_appointments']); ?></strong><small>limite <?php echo e($subscription?->plan?->max_monthly_appointments ?? '∞'); ?></small></article>
    <article class="stat-card"><span>Usuários</span><strong><?php echo e($usage['users']); ?></strong><small>limite <?php echo e($subscription?->plan?->max_users ?? '∞'); ?></small></article>
    <article class="stat-card"><span>Implantação</span><strong><?php echo e($onboarding['percent']); ?>%</strong><small><?php echo e($onboarding['done']); ?>/<?php echo e($onboarding['total']); ?> etapas</small></article>
</div>

<div class="platform-grid">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">PERÍODO</p><h2>Situação da assinatura</h2></div></div>
        <div class="account-facts">
            <div><span>Início</span><strong><?php echo e($subscription?->started_at?->format('d/m/Y') ?? '—'); ?></strong></div>
            <div><span>Período de teste até</span><strong><?php echo e($subscription?->trial_ends_at?->format('d/m/Y H:i') ?? '—'); ?></strong></div>
            <div><span>Período até</span><strong><?php echo e($subscription?->current_period_end?->format('d/m/Y H:i') ?? '—'); ?></strong></div>
            <div><span>Tolerância</span><strong><?php echo e($subscription?->grace_until?->format('d/m/Y H:i') ?? '—'); ?></strong></div>
        </div>
        <?php if(! $state['allowed']): ?>
            <div class="inline-error account-block-message">O acesso operacional está temporariamente bloqueado. Entre em contato com a Administração PRUMO para regularização. Seus dados permanecem preservados.</div>
        <?php endif; ?>
    </section>

    <aside class="panel">
        <div class="panel-head"><div><p class="eyebrow">PROGRESSO</p><h2>Configuração inicial</h2></div></div>
        <div class="onboarding-list">
            <?php $__currentLoopData = $onboarding['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($done = (bool) ($item['done'] ?? false)); ?>
                <div class="<?php echo e($done ? 'done' : ''); ?>">
                    <span><?php echo e($done ? '✓' : '·'); ?></span>
                    <strong><?php echo e($item['label'] ?? 'Etapa'); ?></strong>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </aside>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\account\status.blade.php ENDPATH**/ ?>