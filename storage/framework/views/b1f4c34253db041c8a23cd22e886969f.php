<?php $__env->startSection('title','Meu Plano | PRUMO'); ?>
<?php $__env->startSection('page-title','Meu Plano'); ?>
<?php $__env->startSection('content'); ?>
<?php
    $currentPlan = $subscription?->plan;
    $recurringActive = $subscription?->billing_mode === 'recurring' && $subscription?->gateway_subscription_status === 'authorized';
    $recurringCheckoutBound = $recurringCheckout?->external_id && $subscription?->gateway_subscription_id === $recurringCheckout->external_id;
    $authorizationPending = $recurringCheckout
        && in_array($recurringCheckout->status, ['creating','pending','authorized'], true)
        && ! $recurringCheckout->paid_at
        && ! $recurringCheckoutBound;
    $scheduledRecurringPlan = $recurringCheckout?->plan;
    $hasScheduledPlanChange = $recurringActive && $recurringCheckoutBound && $recurringCheckout?->status === 'authorized'
        && $scheduledRecurringPlan && $currentPlan && $scheduledRecurringPlan->id !== $currentPlan->id;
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
        <p><strong>Cobrança:</strong> <?php echo e($recurringActive ? 'renovação automática pelo Mercado Pago' : ($authorizationPending ? 'autorização de renovação em andamento' : 'renovação manual')); ?><?php if($subscription?->next_billing_at): ?> · próxima cobrança <?php echo e($subscription->next_billing_at->format('d/m/Y')); ?><?php endif; ?></p>
        <?php if($hasScheduledPlanChange): ?><p><strong>Próximo plano:</strong> <?php echo e($scheduledRecurringPlan->name); ?>. A troca será efetivada somente quando a próxima cobrança for aprovada.</p><?php endif; ?>
    </div>
    <div class="plan-hero-price">
        <span class="badge saas-status-<?php echo e($subscription?->status ?? 'missing'); ?>"><?php echo e($subscription ? \App\Support\UiLabel::status($subscription->status) : 'Sem assinatura'); ?></span>
        <strong>R$ <?php echo e(number_format((float)($currentPlan?->monthly_price ?? 0),2,',','.')); ?></strong><small>/ mês</small>
        <?php if(($recurringActive || $authorizationPending) && in_array(auth()->user()->role,['owner','admin'],true)): ?>
        <form method="post" action="<?php echo e(route('account.recurring.cancel')); ?>" onsubmit="return confirm('Cancelar a renovação automática ou autorização em andamento? O período já pago continuará válido.');"><?php echo csrf_field(); ?>
            <input type="hidden" name="scope" value="<?php echo e($authorizationPending ? 'pending' : 'all'); ?>">
            <button class="btn ghost full" type="submit"><?php echo e($authorizationPending ? 'Cancelar nova autorização' : 'Cancelar renovação automática'); ?></button>
        </form>
        <?php endif; ?>
    </div>
</section>

<?php if($authorizationPending): ?>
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
    <div><strong>Autorização de renovação em andamento</strong><small>Plano <?php echo e($scheduledRecurringPlan?->name ?? 'selecionado'); ?>. Conclua a autorização no Mercado Pago ou cancele a tentativa antes de iniciar outra alteração.</small></div>
    <b>PENDENTE</b>
</div>
<?php endif; ?>

<?php if($hasScheduledPlanChange): ?>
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
    <div><strong>Mudança de plano programada</strong><small><?php echo e($currentPlan->name); ?> → <?php echo e($scheduledRecurringPlan->name); ?><?php if($subscription?->next_billing_at): ?> na cobrança de <?php echo e($subscription->next_billing_at->format('d/m/Y')); ?><?php endif; ?>. O plano atual permanece válido até o pagamento da nova cobrança.</small></div>
    <b>PROGRAMADA</b>
</div>
<?php endif; ?>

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

<?php if($openInvoices->isNotEmpty()): ?>
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">PENDÊNCIAS</p><h2>Cobranças em aberto</h2><p>O Mercado Pago tenta novamente cobranças recorrentes recusadas. Você também pode regularizar uma fatura manualmente.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Vencimento</th><th>Período</th><th>Valor</th><th>Situação</th><th></th></tr></thead><tbody>
    <?php $__currentLoopData = $openInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
            <td><?php echo e($invoice->due_date?->format('d/m/Y') ?? '—'); ?></td>
            <td><?php echo e($invoice->period_start?->format('d/m/Y') ?? '—'); ?> → <?php echo e($invoice->period_end?->format('d/m/Y') ?? '—'); ?></td>
            <td>R$ <?php echo e(number_format((float)$invoice->amount,2,',','.')); ?></td>
            <td><?php echo e(\App\Support\UiLabel::status($invoice->status)); ?></td>
            <td><?php if(in_array(auth()->user()->role,['owner','admin'],true)): ?><form method="post" action="<?php echo e(route('account.invoice.pay',$invoice)); ?>"><?php echo csrf_field(); ?><button class="btn ghost">Pagar agora</button></form><?php endif; ?></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Compare e evolua quando precisar</h2><p>A contratação online configura a renovação no Mercado Pago, mas nenhuma troca de plano ou reativação ocorre antes da confirmação financeira. A solicitação manual continua disponível para atendimento pela Administração PRUMO.</p></div></div>
    <div class="plan-comparison-grid">
        <?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $isCurrent = $currentPlan && $currentPlan->id === $plan->id;
            $isRecurringTarget = $recurringActive && $scheduledRecurringPlan && $scheduledRecurringPlan->id === $plan->id;
        ?>
        <article class="plan-option <?php echo e($isCurrent ? 'current' : ''); ?>">
            <div><span class="eyebrow"><?php echo e($isCurrent ? 'PLANO ATUAL' : 'PRUMO'); ?></span><h3><?php echo e($plan->name); ?></h3><p><?php echo e($plan->description ?: 'Plano PRUMO para acompanhar o crescimento da operação.'); ?></p></div>
            <div class="plan-price"><strong>R$ <?php echo e(number_format((float)$plan->monthly_price,2,',','.')); ?></strong><small>/mês</small></div>
            <ul>
                <li><?php echo e($plan->max_branches ?? 'Ilimitadas'); ?> unidade(s)</li>
                <li><?php echo e($plan->max_users ?? 'Ilimitados'); ?> usuário(s)</li>
                <li><?php echo e($plan->max_professionals ?? 'Ilimitados'); ?> profissional(is)</li>
                <li><?php echo e($plan->max_monthly_appointments ?? 'Ilimitados'); ?> agendamento(s)/mês</li>
                <?php $__currentLoopData = array_slice($plan->features ?? [], 0, 4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $feature): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e(is_string($feature) ? $feature : 'Recurso do plano'); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
            <?php if(in_array(auth()->user()->role,['owner','admin'],true)): ?>
                <?php if(config('services.mercadopago.enabled')): ?>
                    <?php if($authorizationPending): ?>
                        <button class="btn ghost full" type="button" disabled><?php echo e($scheduledRecurringPlan && $scheduledRecurringPlan->id === $plan->id ? 'Autorização em andamento' : 'Finalize ou cancele a autorização atual'); ?></button>
                    <?php elseif($recurringActive && $isRecurringTarget): ?>
                        <button class="btn ghost full" type="button" disabled><?php echo e($isCurrent ? 'Renovação automática ativa' : 'Mudança programada para cobrança'); ?></button>
                    <?php elseif($hasScheduledPlanChange): ?>
                        <button class="btn ghost full" type="button" disabled><?php echo e($isCurrent ? 'Plano vigente até a próxima cobrança' : 'Já existe uma mudança programada'); ?></button>
                    <?php elseif($isCurrent && $recurringActive): ?>
                        <button class="btn ghost full" type="button" disabled>Renovação automática ativa</button>
                    <?php else: ?>
                        <form method="post" action="<?php echo e(route('account.plan.checkout',$plan)); ?>" class="stack-form"><?php echo csrf_field(); ?>
                            <button class="btn primary full" type="submit"><?php echo e($isCurrent ? 'Ativar renovação automática' : 'Assinar '.$plan->name.' com renovação automática'); ?></button>
                            <small><?php echo e($isCurrent ? 'Se o período atual já estiver pago, a primeira cobrança recorrente será programada para o próximo vencimento.' : 'A troca online fica programada para o próximo vencimento e só é efetivada após pagamento aprovado.'); ?></small>
                        </form>
                    <?php endif; ?>
                    <?php if(!$isCurrent): ?><div class="plan-option-divider"><span>ou</span></div><?php endif; ?>
                <?php endif; ?>
                <?php if(!$isCurrent): ?>
                    <?php if($authorizationPending || $hasScheduledPlanChange): ?>
                        <button class="btn ghost full" type="button" disabled>Alteração online já em andamento</button>
                    <?php else: ?>
                        <form method="post" action="<?php echo e(route('account.plan.change-request')); ?>" class="stack-form"><?php echo csrf_field(); ?>
                            <input type="hidden" name="saas_plan_id" value="<?php echo e($plan->id); ?>">
                            <textarea name="message" rows="2" maxlength="1000" placeholder="Observação opcional para a Administração PRUMO"></textarea>
                            <button class="btn ghost full" type="submit">Solicitar <?php echo e($plan->name); ?> manualmente</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            <?php else: ?>
                <small class="plan-owner-note">Somente proprietário ou administrador pode alterar a assinatura.</small>
            <?php endif; ?>
        </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">COBRANÇAS</p><h2>Histórico recente</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Data</th><th>Tipo</th><th>Referência</th><th>Valor</th><th>Situação</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $billingEvents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr><td><?php echo e(($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i')); ?></td><td><?php echo e(\App\Support\UiLabel::type($event->type)); ?></td><td><?php echo e($event->reference ?: '—'); ?></td><td><?php echo e($event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—'); ?></td><td><span class="badge saas-status-<?php echo e($event->status); ?>"><?php echo e(\App\Support\UiLabel::status($event->status)); ?></span></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="5"><div class="empty">Nenhum evento de cobrança registrado ainda.</div></td></tr>
    <?php endif; ?>
    </tbody></table></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\account\plan.blade.php ENDPATH**/ ?>