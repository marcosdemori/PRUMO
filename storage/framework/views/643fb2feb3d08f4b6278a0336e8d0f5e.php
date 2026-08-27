<?php $__env->startSection('title',$company->name.' | PRUMO'); ?>
<?php $__env->startSection('page-title',$company->name); ?>
<?php $__env->startSection('top-actions'); ?><a class="btn ghost" href="<?php echo e(route('platform.dashboard')); ?>">← Empresas</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="welcome-strip platform-company-access"><div><span>Agendamento público</span><strong><?php echo e(url('/agendar/'.$company->slug)); ?></strong><small>Código no aplicativo: <b><?php echo e($company->slug); ?></b></small></div><div class="signal"><i></i><?php echo e($state['message']); ?></div></div>
<?php if($pendingPlanChange): ?>
<div class="release-banner plan-request-banner"><span><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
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
<?php endif; ?></span><div><strong>Alteração de plano solicitada</strong><small><?php echo e($pendingPlanChange->currentPlan?->name ?? 'Plano atual'); ?> → <?php echo e($pendingPlanChange->requestedPlan?->name); ?> por <?php echo e($pendingPlanChange->requestedBy?->name ?? 'cliente'); ?><?php if($pendingPlanChange->message): ?> · <?php echo e($pendingPlanChange->message); ?><?php endif; ?></small></div><b>REVISAR</b></div>
<?php endif; ?>
<div class="stats-grid">
    <article class="stat-card"><span>Plano</span><strong><?php echo e($company->subscription?->plan?->name ?? '—'); ?></strong><small><?php echo e($company->subscription ? \App\Support\UiLabel::status($company->subscription->status) : 'Sem assinatura'); ?></small></article>
    <article class="stat-card"><span>Profissionais</span><strong><?php echo e($usage['professionals']); ?></strong><small>limite <?php echo e($company->subscription?->plan?->max_professionals ?? '∞'); ?></small></article>
    <article class="stat-card"><span>Agendamentos no mês</span><strong><?php echo e($usage['monthly_appointments']); ?></strong><small>limite <?php echo e($company->subscription?->plan?->max_monthly_appointments ?? '∞'); ?></small></article>
    <article class="stat-card"><span>Implantação</span><strong><?php echo e($onboarding['percent']); ?>%</strong><small><?php echo e($onboarding['done']); ?>/<?php echo e($onboarding['total']); ?> etapas</small></article>
</div>
<div class="platform-grid">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">ASSINATURA</p><h2>Plano e acesso</h2></div></div>
<form class="stack-form" method="post" action="<?php echo e(route('platform.companies.subscription.update',$company)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
<div class="form-row"><label>Plano<select name="saas_plan_id" required><?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($plan->id); ?>" <?php if($company->subscription?->saas_plan_id===$plan->id): echo 'selected'; endif; ?>><?php echo e($plan->name); ?> · R$ <?php echo e(number_format((float)$plan->monthly_price,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label><label>Situação<select name="status" required><?php $__currentLoopData = ['trial'=>'Período de teste','active'=>'Ativo','past_due'=>'Pagamento pendente','suspended'=>'Suspenso','cancelled'=>'Cancelado']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if($company->subscription?->status===$value): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label></div>
<div class="form-row"><label>Fim do período de teste<input type="datetime-local" name="trial_ends_at" value="<?php echo e($company->subscription?->trial_ends_at?->format('Y-m-d\\TH:i')); ?>"></label><label>Fim do período<input type="datetime-local" name="current_period_end" value="<?php echo e($company->subscription?->current_period_end?->format('Y-m-d\\TH:i')); ?>"></label></div>
<label>Tolerância até<input type="datetime-local" name="grace_until" value="<?php echo e($company->subscription?->grace_until?->format('Y-m-d\\TH:i')); ?>"></label>
<label>Notas internas<textarea name="manual_notes" rows="4"><?php echo e($company->subscription?->manual_notes); ?></textarea></label><button class="btn primary">Salvar assinatura</button>
</form>
<hr class="soft-divider">
<form method="post" action="<?php echo e(route('platform.companies.toggle',$company)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><input type="hidden" name="active" value="<?php echo e($company->active ? 0 : 1); ?>"><button class="btn <?php echo e($company->active?'danger-soft':'ghost'); ?>"><?php echo e($company->active?'Desativar empresa':'Reativar empresa'); ?></button></form>
</section>
<aside class="panel"><div class="panel-head"><div><p class="eyebrow">IMPLANTAÇÃO</p><h2>Lista de verificação operacional</h2></div></div>
<div class="onboarding-list"><?php $__currentLoopData = ['profile'=>'Perfil público','branch'=>'Unidade criada','owner'=>'Responsável com acesso','professional'=>'Profissional cadastrado','service'=>'Serviço cadastrado','schedule'=>'Expediente configurado']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="<?php echo e($onboarding['items'][$key]?'done':''); ?>"><span><?php echo e($onboarding['items'][$key]?'✓':'·'); ?></span><strong><?php echo e($label); ?></strong></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<div class="panel-head compact-head"><div><p class="eyebrow">RESPONSÁVEIS</p><h2>Acessos principais</h2></div></div><?php $__empty_1 = true; $__currentLoopData = $owners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $owner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="owner-row"><div class="avatar"><?php echo e(strtoupper(substr($owner->name,0,1))); ?></div><div><strong><?php echo e($owner->name); ?></strong><small><?php echo e($owner->email); ?> · <?php echo e(\App\Support\UiLabel::role($owner->role)); ?></small></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="empty">Nenhum responsável ativo.</div><?php endif; ?>
</aside>
</div>
<section class="panel mt-panel"><div class="panel-head"><div><p class="eyebrow">HISTÓRICO</p><h2>Últimas ações da administração</h2></div></div><div class="table-wrap"><table><thead><tr><th>Data</th><th>Ação</th><th>Administrador</th><th>Detalhes</th></tr></thead><tbody><?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><?php echo e($log->created_at?->format('d/m/Y H:i')); ?></td><td><strong><?php echo e(\App\Support\UiLabel::auditAction($log->action)); ?></strong></td><td><?php echo e($log->admin?->user?->name ?? 'Sistema'); ?></td><td><small><?php echo e($log->metadata ? json_encode($log->metadata, JSON_UNESCAPED_UNICODE) : '—'); ?></small></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4"><div class="empty">Nenhuma ação registrada ainda.</div></td></tr><?php endif; ?></tbody></table></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\show.blade.php ENDPATH**/ ?>