<?php $__env->startSection('title','Administração | PRUMO'); ?>
<?php $__env->startSection('page-title','Empresas e planos'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid">
    <article class="stat-card"><span>Empresas</span><strong><?php echo e($metrics['companies']); ?></strong><small>barbearias cadastradas</small></article>
    <article class="stat-card"><span>Ativas / em teste</span><strong><?php echo e($metrics['active']); ?></strong><small><?php echo e($metrics['trial']); ?> em avaliação</small></article>
    <article class="stat-card"><span>Exigem atenção</span><strong><?php echo e($metrics['attention']); ?></strong><small>inadimplentes ou suspensas</small></article>
    <article class="stat-card"><span>Receita mensal recorrente</span><strong>R$ <?php echo e(number_format($metrics['mrr'],2,',','.')); ?></strong><small>assinaturas ativas</small></article>
</div>

<div class="platform-grid">
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">CARTEIRA</p><h2>Barbearias</h2></div><form class="platform-filter" method="get"><input name="q" value="<?php echo e(request('q')); ?>" placeholder="Buscar nome ou identificador"><select name="status"><option value="">Todas as situações</option><?php $__currentLoopData = ['trial'=>'Período de teste','active'=>'Ativo','past_due'=>'Pendente','suspended'=>'Suspenso','cancelled'=>'Cancelado']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if(request('status')===$value): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select><button class="btn ghost">Filtrar</button></form></div>
    <div class="table-wrap platform-company-table-wrap"><table class="platform-company-table"><thead><tr><th>Empresa</th><th>Plano</th><th>Situação</th><th>Uso</th><th>Implantação</th><th></th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $companies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $company): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($u=$usage[$company->id] ?? []); ?>
        <tr><td data-label="Empresa"><strong><?php echo e($company->name); ?></strong><small class="table-subtext">Código no aplicativo: <?php echo e($company->slug); ?></small></td><td data-label="Plano"><?php echo e($company->subscription?->plan?->name ?? 'Sem plano'); ?></td><td data-label="Situação"><span class="badge saas-status-<?php echo e($company->subscription?->status ?? 'missing'); ?>"><?php echo e($company->subscription ? \App\Support\UiLabel::status($company->subscription->status) : 'Sem assinatura'); ?></span><?php if(!$company->active): ?><small class="table-subtext text-negative">empresa desativada</small><?php endif; ?></td><td data-label="Uso"><small><?php echo e($u['professionals'] ?? 0); ?> prof. · <?php echo e($u['monthly_appointments'] ?? 0); ?> agend./mês</small></td><td data-label="Implantação"><small><?php echo e($company->branches_count); ?> unidade(s)</small></td><td data-label="Ações"><a class="table-link" href="<?php echo e(route('platform.companies.show',$company)); ?>">gerenciar →</a></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr class="platform-empty-row"><td colspan="6"><div class="empty">Nenhuma empresa encontrada.</div></td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<aside class="panel">
    <div class="panel-head"><div><p class="eyebrow">IMPLANTAÇÃO</p><h2>Nova barbearia</h2></div></div>
    <form class="stack-form" method="post" action="<?php echo e(route('platform.companies.store')); ?>"><?php echo csrf_field(); ?>
        <label>Nome da barbearia<input name="name" value="<?php echo e(old('name')); ?>" required maxlength="140"></label>
        <label>Código de identificação<input name="slug" value="<?php echo e(old('slug')); ?>" placeholder="deixe vazio para gerar automaticamente"></label>
        <label>Unidade inicial<input name="branch_name" value="<?php echo e(old('branch_name','Unidade Principal')); ?>" required></label>
        <div class="form-row"><label>Responsável<input name="owner_name" value="<?php echo e(old('owner_name')); ?>" required></label><label>E-mail<input type="email" name="owner_email" value="<?php echo e(old('owner_email')); ?>" required></label></div>
        <label>Senha inicial<input type="password" name="owner_password" minlength="12" required autocomplete="new-password"></label>
        <div class="form-row"><label>Plano<select name="saas_plan_id" required><?php $__currentLoopData = $plans->where('active',true); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($plan->id); ?>"><?php echo e($plan->name); ?> · R$ <?php echo e(number_format((float)$plan->monthly_price,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label><label>Início<select name="start_as"><option value="trial">Período de teste</option><option value="active">Ativo</option></select></label></div>
        <button class="btn primary">Criar barbearia</button>
    </form>
</aside>
</div>

<section class="panel mt-panel" id="planos-saas">
<div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Planos de assinatura</h2></div></div>
<div class="plan-admin-grid">
<?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<form class="plan-admin-card" method="post" action="<?php echo e(route('platform.plans.update',$plan)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
    <input name="name" value="<?php echo e($plan->name); ?>" required><label>Código interno<input name="slug" value="<?php echo e($plan->slug); ?>" required></label>
    <textarea name="description" rows="2" placeholder="Descrição"><?php echo e($plan->description); ?></textarea>
    <div class="form-row"><label>Mensalidade<input type="number" name="monthly_price" step="0.01" min="0" value="<?php echo e($plan->monthly_price); ?>"></label><label>Período de teste (dias)<input type="number" name="trial_days" min="0" max="90" value="<?php echo e($plan->trial_days); ?>"></label></div>
    <div class="plan-limits"><label>Unidades<input type="number" name="max_branches" min="1" value="<?php echo e($plan->max_branches); ?>" placeholder="∞"></label><label>Usuários<input type="number" name="max_users" min="1" value="<?php echo e($plan->max_users); ?>" placeholder="∞"></label><label>Profissionais<input type="number" name="max_professionals" min="1" value="<?php echo e($plan->max_professionals); ?>" placeholder="∞"></label><label>Agend./mês<input type="number" name="max_monthly_appointments" min="1" value="<?php echo e($plan->max_monthly_appointments); ?>" placeholder="∞"></label></div>
    <input type="hidden" name="sort_order" value="<?php echo e($plan->sort_order); ?>"><label class="check"><input type="checkbox" name="active" value="1" <?php if($plan->active): echo 'checked'; endif; ?>><span>Disponível para novas assinaturas</span></label><button class="btn ghost">Salvar plano</button>
</form>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<form class="plan-admin-card new-plan" method="post" action="<?php echo e(route('platform.plans.store')); ?>"><?php echo csrf_field(); ?>
    <strong>Novo plano</strong><input name="name" placeholder="Nome" required><input name="slug" placeholder="Código interno" required><textarea name="description" rows="2" placeholder="Descrição"></textarea>
    <div class="form-row"><label>Mensalidade<input type="number" name="monthly_price" min="0" step="0.01" value="0"></label><label>Período de teste<input type="number" name="trial_days" min="0" max="90" value="7"></label></div>
    <div class="plan-limits"><label>Unidades<input name="max_branches" type="number" min="1"></label><label>Usuários<input name="max_users" type="number" min="1"></label><label>Profissionais<input name="max_professionals" type="number" min="1"></label><label>Agend./mês<input name="max_monthly_appointments" type="number" min="1"></label></div>
    <input type="hidden" name="sort_order" value="10"><label class="check"><input type="checkbox" name="active" value="1" checked><span>Ativo</span></label><button class="btn primary">Criar plano</button>
</form>
</div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\index.blade.php ENDPATH**/ ?>