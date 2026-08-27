<?php $__env->startSection('title', 'Clientes | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Clientes'); ?>
<?php $__env->startSection('top-actions'); ?>
<?php if (\Illuminate\Support\Facades\Blade::check('prumoPermission', 'crm.view')): ?>
<a href="<?php echo e(route('crm.index')); ?>" class="btn ghost">Relacionamento e retornos</a>
<?php endif; ?>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="client-toolbar panel">
    <form class="client-search" method="get" action="<?php echo e(route('clients.index')); ?>">
        <input type="search" name="q" value="<?php echo e($search); ?>" placeholder="Buscar por nome, telefone ou e-mail">
        <select name="filter">
            <option value="">Clientes ativos</option>
            <option value="birthday" <?php if($filter==='birthday'): echo 'selected'; endif; ?>>Aniversariantes do mês</option>
            <option value="return_due" <?php if($filter==='return_due'): echo 'selected'; endif; ?>>Retorno em atraso</option>
            <option value="loyal" <?php if($filter==='loyal'): echo 'selected'; endif; ?>>Clientes fiéis</option>
            <option value="inactive" <?php if($filter==='inactive'): echo 'selected'; endif; ?>>Inativos</option>
        </select>
        <button class="btn ghost">Filtrar</button>
        <?php if($search || $filter): ?><a class="btn ghost" href="<?php echo e(route('clients.index')); ?>">Limpar</a><?php endif; ?>
    </form>
</div>
<div class="split-layout">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">BASE</p><h2><?php echo e($clients->total()); ?> clientes</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Última visita</th><th>Retorno</th><th>Preferência</th><th>Gasto médio</th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $clients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $client): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<?php ($insight = $clientInsights[$client->id] ?? []); ?>
<tr class="clickable-row" onclick="window.location='<?php echo e(route('clients.show',$client)); ?>'">
<td><a href="<?php echo e(route('clients.show',$client)); ?>"><strong><?php echo e($client->name); ?></strong><small class="table-sub"><?php echo e($client->phone); ?></small></a></td>
<td><?php echo e(($insight['last_visit'] ?? null)?->format('d/m/Y') ?? 'Primeira visita'); ?><small class="table-sub"><?php echo e($insight['visit_count'] ?? 0); ?> atendimento(s)</small></td>
<td>
<?php if(($insight['days_overdue'] ?? 0)>0): ?><span class="badge status-cancelled"><?php echo e($insight['days_overdue']); ?>d em atraso</span>
<?php elseif($insight['next_return'] ?? null): ?><span class="badge status-confirmed"><?php echo e($insight['next_return']->format('d/m')); ?></span>
<?php else: ?><span class="badge">Sem padrão ainda</span><?php endif; ?>
</td>
<td><?php echo e(($insight['preferred_professional'] ?? null)?->name ?? '—'); ?></td>
<td>R$ <?php echo e(number_format($insight['average_ticket'] ?? 0,2,',','.')); ?></td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="5"><div class="empty">Nenhum cliente encontrado.</div></td></tr><?php endif; ?>
</tbody></table></div><div class="pagination"><?php echo e($clients->links()); ?></div></section>
<?php if (\Illuminate\Support\Facades\Blade::check('prumoPermission', 'clients.manage')): ?><aside class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Cliente</h2></div></div><form class="stack-form" method="post" action="<?php echo e(route('clients.store')); ?>"><?php echo csrf_field(); ?><label>Nome<input name="name" required value="<?php echo e(old('name')); ?>"></label><label>Telefone<input name="phone" required value="<?php echo e(old('phone')); ?>" placeholder="(28) 99999-9999"></label><label>E-mail<input name="email" type="email" value="<?php echo e(old('email')); ?>"></label><label>Nascimento<input name="birth_date" type="date" value="<?php echo e(old('birth_date')); ?>"></label><label>Observações iniciais<textarea name="notes" rows="3"><?php echo e(old('notes')); ?></textarea></label><label class="check-row"><input type="checkbox" name="marketing_opt_in" value="1" <?php if(old('marketing_opt_in')): echo 'checked'; endif; ?>> Autoriza mensagens de relacionamento e aniversário</label><button class="btn primary full">Cadastrar e abrir ficha</button></form></aside><?php endif; ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\clients\index.blade.php ENDPATH**/ ?>