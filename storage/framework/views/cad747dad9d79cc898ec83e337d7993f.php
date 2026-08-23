<?php $__env->startSection('title','Meu Plano | PRUMO'); ?>
<?php $__env->startSection('page-title','Meu Plano'); ?>
<?php $__env->startSection('content'); ?>
<?php
    $currentPlan = $subscription?->plan;
    $limits = [
        ['label'=>'Unidades','used'=>$usage['branches'],'limit'=>$currentPlan?->max_branches],
        ['label'=>'Usuários','used'=>$usage['users'],'limit'=>$currentPlan?->max_users],
        ['label'=>'Profissionais','used'=>$usage['professionals'],'limit'=>$currentPlan?->max_professionals],
        ['label'=>'Agendamentos no mês','used'=>$usage['monthly_appointments'],'limit'=>$currentPlan?->max_monthly_appointments],
    ];
?>

<section class="plan-hero panel">
    <div>
        <p class="eyebrow">ASSINATURA PRUMO</p>
        <h2><?php echo e($currentPlan?->name ?? 'Plano não configurado'); ?></h2>
        <p><?php echo e($currentPlan?->description ?: 'Acompanhe consumo, limites, cobrança e opções disponíveis para sua empresa.'); ?></p>
    </div>
    <div class="plan-hero-price">
        <span class="badge saas-status-<?php echo e($subscription?->status ?? 'missing'); ?>"><?php echo e(strtoupper($subscription?->status ?? 'SEM ASSINATURA')); ?></span>
        <strong>R$ <?php echo e(number_format((float)($currentPlan?->monthly_price ?? 0),2,',','.')); ?></strong><small>/ mês</small>
    </div>
</section>

<?php if($pendingRequest): ?>
<div class="release-banner plan-request-banner">
    <span><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'spark','size' => '18']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'spark','size' => '18']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></span>
    <div><strong>Alteração de plano em análise</strong><small>Solicitação: <?php echo e($pendingRequest->currentPlan?->name ?? 'Plano atual'); ?> → <?php echo e($pendingRequest->requestedPlan?->name); ?>. A Administração PRUMO fará a revisão.</small></div>
    <b>PENDENTE</b>
</div>
<?php endif; ?>

<div class="stats-grid">
<?php $__currentLoopData = $limits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
    $limit = $item['limit'];
    $percent = $limit ? min(100, (int) round(($item['used'] / max(1,$limit))*100)) : 0;
?>
<article class="stat-card plan-usage-card">
    <span><?php echo e($item['label']); ?></span><strong><?php echo e($item['used']); ?></strong><small>limite <?php echo e($limit ?? '∞'); ?></small>
    <?php if($limit): ?><i><b style="width:<?php echo e($percent); ?>%"></b></i><small><?php echo e($percent); ?>% utilizado</small><?php endif; ?>
</article>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Compare e evolua quando precisar</h2><p>A alteração não é aplicada automaticamente: sua solicitação passa pela Administração PRUMO.</p></div></div>
    <div class="plan-comparison-grid">
        <?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($isCurrent = $currentPlan && $currentPlan->id === $plan->id); ?>
        <article class="plan-option <?php echo e($isCurrent ? 'current' : ''); ?>">
            <div><span class="eyebrow"><?php echo e($isCurrent ? 'PLANO ATUAL' : 'PRUMO'); ?></span><h3><?php echo e($plan->name); ?></h3><p><?php echo e($plan->description ?: 'Plano PRUMO para acompanhar o crescimento da operação.'); ?></p></div>
            <div class="plan-price"><strong>R$ <?php echo e(number_format((float)$plan->monthly_price,2,',','.')); ?></strong><small>/mês</small></div>
            <ul>
                <li><?php echo e($plan->max_branches ?? 'Ilimitadas'); ?> unidade(s)</li>
                <li><?php echo e($plan->max_users ?? 'Ilimitados'); ?> usuário(s)</li>
                <li><?php echo e($plan->max_professionals ?? 'Ilimitados'); ?> profissional(is)</li>
                <li><?php echo e($plan->max_monthly_appointments ?? 'Ilimitados'); ?> agendamento(s)/mês</li>
                <?php $__currentLoopData = array_slice($plan->features ?? [], 0, 4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $feature): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($feature); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
            <?php if($isCurrent): ?>
                <button class="btn ghost full" type="button" disabled>Plano atual</button>
            <?php elseif(in_array(auth()->user()->role,['owner','admin'],true)): ?>
                <?php if(config('services.mercadopago.enabled')): ?>
                <form method="post" action="<?php echo e(route('account.plan.checkout',$plan)); ?>" class="stack-form"><?php echo csrf_field(); ?>
                    <button class="btn primary full" type="submit">Contratar <?php echo e($plan->name); ?> online</button>
                    <small>Pagamento processado pelo Mercado Pago. O plano só é ativado após confirmação segura do webhook.</small>
                </form>
                <div class="plan-option-divider"><span>ou</span></div>
                <?php endif; ?>
                <form method="post" action="<?php echo e(route('account.plan.change-request')); ?>" class="stack-form"><?php echo csrf_field(); ?>
                    <input type="hidden" name="saas_plan_id" value="<?php echo e($plan->id); ?>">
                    <textarea name="message" rows="2" maxlength="1000" placeholder="Observação opcional para a Administração PRUMO"></textarea>
                    <button class="btn primary full" type="submit">Solicitar <?php echo e($plan->name); ?></button>
                </form>
            <?php else: ?>
                <small class="plan-owner-note">Somente proprietário ou administrador pode solicitar alteração.</small>
            <?php endif; ?>
        </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">COBRANÇAS</p><h2>Histórico recente</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Data</th><th>Tipo</th><th>Referência</th><th>Valor</th><th>Status</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $billingEvents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr><td><?php echo e(($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i')); ?></td><td><?php echo e($event->type); ?></td><td><?php echo e($event->reference ?: '—'); ?></td><td><?php echo e($event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—'); ?></td><td><span class="badge saas-status-<?php echo e($event->status); ?>"><?php echo e(strtoupper($event->status)); ?></span></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="5"><div class="empty">Nenhum evento de cobrança registrado ainda.</div></td></tr>
    <?php endif; ?>
    </tbody></table></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/account/plan.blade.php ENDPATH**/ ?>