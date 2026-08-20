<?php $__env->startSection('title', 'Visão geral | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Visão geral'); ?>
<?php $__env->startSection('top-actions'); ?><a href="<?php echo e(route('appointments.index')); ?>" class="btn primary">+ Novo agendamento</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<section class="welcome-strip"><div><span>Olá, <?php echo e(explode(' ', auth()->user()->name)[0]); ?>.</span><strong>Hoje é dia de manter tudo no prumo.</strong></div><a class="signal" href="<?php echo e(route('finance.index')); ?>"><i class="<?php echo e($cashRegisterOpen ? '' : 'signal-off'); ?>"></i> <?php echo e($cashRegisterOpen ? 'Caixa aberto' : 'Caixa fechado'); ?></a></section>
<div class="stats-grid">
    <article class="stat-card"><span>Faturamento hoje</span><strong>R$ <?php echo e(number_format($revenue, 2, ',', '.')); ?></strong><small>comandas + pacotes/clube</small></article>
    <article class="stat-card"><span>Agendamentos</span><strong><?php echo e($today->count()); ?></strong><small><?php echo e($today->where('status','confirmed')->count()); ?> confirmados · <?php echo e($today->where('status','in_service')->count()); ?> em atendimento</small></article>
    <article class="stat-card"><span>Comandas abertas</span><strong><?php echo e($openOrders); ?></strong><small>aguardando fechamento</small></article>
    <article class="stat-card"><span>Comissões pendentes</span><strong>R$ <?php echo e(number_format($pendingCommission,2,',','.')); ?></strong><small>controle financeiro da equipe</small></article>
</div>
<div class="dashboard-grid">
    <section class="panel"><div class="panel-head"><div><p class="eyebrow">AGENDA</p><h2>Hoje</h2></div><a href="<?php echo e(route('appointments.index')); ?>">Ver agenda →</a></div>
        <div class="timeline">
        <?php $__empty_1 = true; $__currentLoopData = $today; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $appointment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="timeline-item"><time><?php echo e($appointment->scheduled_at->format('H:i')); ?></time><span class="timeline-dot status-<?php echo e($appointment->status); ?>"></span><div><strong><?php echo e($appointment->client->name); ?></strong><small><?php echo e($appointment->service->name); ?> · <?php echo e($appointment->professional->name); ?></small></div>
                <?php if($appointment->status==='in_service' && $appointment->order): ?><a class="badge order-status-open" href="<?php echo e(route('orders.show',$appointment->order)); ?>">Comanda →</a><?php else: ?><span class="badge status-<?php echo e($appointment->status); ?>"><?php echo e(['scheduled'=>'Agendado','confirmed'=>'Confirmado','in_service'=>'Em atendimento','completed'=>'Finalizado','cancelled'=>'Cancelado','no_show'=>'Faltou'][$appointment->status]); ?></span><?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <div class="empty">Nenhum atendimento hoje.</div> <?php endif; ?>
        </div>
    </section>
    <aside class="panel attention-panel"><div class="panel-head"><div><p class="eyebrow">ATENÇÃO</p><h2>Próximas ações</h2></div></div>
        <a class="attention-item" href="<?php echo e(route('orders.index',['status'=>'open'])); ?>"><span>01</span><div><strong>Comandas em aberto</strong><small><?php echo e($openOrders); ?> atendimento(s) ainda não finalizado(s).</small></div></a>
        <a class="attention-item" href="<?php echo e(route('products.index')); ?>"><span>02</span><div><strong>Estoque baixo</strong><small><?php echo e($lowStock); ?> produto(s) no mínimo ou abaixo dele.</small></div></a>
        <a class="attention-item" href="<?php echo e(route('finance.index')); ?>"><span>03</span><div><strong>Pendências financeiras</strong><small><?php echo e($overdueFinancial); ?> conta(s) vencida(s) aguardando baixa.</small></div></a>
        <a class="attention-item" href="<?php echo e(route('crm.index')); ?>"><span>04</span><div><strong>Clientes para recuperar</strong><small><?php echo e($returnDueClients); ?> cliente(s) passaram do ciclo estimado de retorno.</small></div></a>
        <a class="attention-item" href="<?php echo e(route('crm.index')); ?>"><span>05</span><div><strong>Aniversariantes</strong><small><?php echo e($birthdayClients); ?> cliente(s) fazem aniversário neste mês.</small></div></a>
        <a class="attention-item" href="<?php echo e(route('recurrence.index')); ?>"><span>06</span><div><strong>Clube da barbearia</strong><small><?php echo e($activeMemberships); ?> assinatura(s) com ciclo ativo.</small></div></a>
        <a class="attention-item" href="<?php echo e(route('automation.index')); ?>"><span>07</span><div><strong>Mensagens pendentes</strong><small><?php echo e($pendingMessages); ?> mensagem(ns) pronta(s) para envio · <?php echo e($waitlistCount); ?> pessoa(s) na espera.</small></div></a>
        <a class="attention-item" href="<?php echo e(route('appointments.index')); ?>"><span>08</span><div><strong>Confirmações pendentes</strong><small><?php echo e($today->where('status','scheduled')->count()); ?> agendamento(s) aguardando confirmação.</small></div></a>
    </aside>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\dashboard.blade.php ENDPATH**/ ?>