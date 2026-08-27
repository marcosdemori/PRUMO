<?php $__env->startSection('title','Financeiro de assinaturas'); ?>
<?php $__env->startSection('page-title','Financeiro de assinaturas'); ?>
<?php $__env->startSection('content'); ?>
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">COBRANÇA</p><h2>Financeiro de assinaturas PRUMO</h2><p>Faturas, renovação automática e integração com o Mercado Pago em um único lugar.</p></div></div>
    <div class="stats-grid">
        <article class="stat-card"><span>Pagas</span><strong><?php echo e($summary['paid']); ?></strong><small>faturas confirmadas</small></article>
        <article class="stat-card"><span>Pendentes</span><strong><?php echo e($summary['pending']); ?></strong><small>a vencer</small></article>
        <article class="stat-card"><span>Vencidas</span><strong><?php echo e($summary['overdue']); ?></strong><small>exigem atenção</small></article>
        <article class="stat-card"><span>Automáticas</span><strong><?php echo e($summary['recurring']); ?></strong><small>renovações autorizadas</small></article>
    </div>
</section>

<form method="post" action="<?php echo e(route('platform.finance.settings.update')); ?>" class="mt-panel">
<?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
<div class="platform-grid saas-billing-config-grid">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">MERCADO PAGO</p><h2>Integração de cobrança</h2><p>Os dados salvos aqui têm prioridade sobre a configuração do servidor. Campos vazios preservam o valor atual.</p></div><span class="badge <?php echo e($billingSettings['access_token_configured'] && $billingSettings['webhook_secret_configured'] ? 'status-confirmed' : 'status-scheduled'); ?>"><?php echo e($billingSettings['access_token_configured'] && $billingSettings['webhook_secret_configured'] ? 'Configurada' : 'Incompleta'); ?></span></div>
        <div class="stack-form">
            <label class="check"><input type="checkbox" name="mercadopago_enabled" value="1" <?php if(old('mercadopago_enabled',$billingSettings['mercadopago_enabled'])): echo 'checked'; endif; ?>><span>Ativar pagamentos online das assinaturas</span></label>
            <label class="check"><input type="checkbox" name="recurring_enabled" value="1" <?php if(old('recurring_enabled',$billingSettings['recurring_enabled'])): echo 'checked'; endif; ?>><span>Permitir novas renovações automáticas</span></label>
            <p class="billing-help">Desativar novas renovações não cancela contratos recorrentes já autorizados. Confirmações e pagamentos existentes continuam sendo processados com segurança.</p>

            <label>Chave de acesso
                <input type="password" name="mercadopago_access_token" autocomplete="new-password" placeholder="<?php echo e($billingSettings['access_token_hint']); ?>">
                <small>Origem atual: <?php echo e($billingSettings['access_token_source']); ?>.</small>
            </label>
            <?php if($storedSettings?->mercadopago_access_token): ?>
            <label class="check billing-clear"><input type="checkbox" name="clear_access_token" value="1"><span>Remover chave salva no painel e usar a configuração do servidor</span></label>
            <?php endif; ?>

            <label>Chave de confirmação
                <input type="password" name="mercadopago_webhook_secret" autocomplete="new-password" placeholder="<?php echo e($billingSettings['webhook_secret_configured'] ? '••••••••••••' : 'Informe a chave de confirmação configurada no Mercado Pago'); ?>">
                <small>Origem atual: <?php echo e($billingSettings['webhook_secret_source']); ?>.</small>
            </label>
            <?php if($storedSettings?->mercadopago_webhook_secret): ?>
            <label class="check billing-clear"><input type="checkbox" name="clear_webhook_secret" value="1"><span>Remover chave salva no painel e usar a configuração do servidor</span></label>
            <?php endif; ?>

            <label>Endereço de confirmação automática
                <div class="readonly-copy"><input value="<?php echo e($webhookUrl); ?>" readonly><button class="btn ghost" type="button" onclick="navigator.clipboard?.writeText('<?php echo e($webhookUrl); ?>')">Copiar</button></div>
                <small>Cadastre este endereço no Mercado Pago para receber confirmações de pagamentos e renovações.</small>
            </label>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">REGRAS</p><h2>Ciclo de cobrança</h2><p>Esses valores passam a controlar a cobrança automática. A configuração do servidor continua sendo usada enquanto não houver dados salvos no painel.</p></div></div>
        <div class="stack-form">
            <label>Gerar fatura antes do vencimento
                <div class="input-suffix"><input type="number" name="invoice_lead_days" min="1" max="30" required value="<?php echo e(old('invoice_lead_days',$billingSettings['invoice_lead_days'])); ?>"><span>dias</span></div>
            </label>
            <label>Tolerância após vencimento
                <div class="input-suffix"><input type="number" name="grace_days" min="1" max="60" required value="<?php echo e(old('grace_days',$billingSettings['grace_days'])); ?>"><span>dias</span></div>
            </label>
            <label>Tempo máximo para validar uma confirmação
                <div class="input-suffix"><input type="number" name="webhook_tolerance_seconds" min="30" max="3600" required value="<?php echo e(old('webhook_tolerance_seconds',$billingSettings['webhook_tolerance_seconds'])); ?>"><span>segundos</span></div>
            </label>
            <div class="billing-rule-preview">
                <div><span>Fatura</span><strong><?php echo e($billingSettings['invoice_lead_days']); ?> dias antes</strong></div>
                <div><span>Inadimplência</span><strong><?php echo e($billingSettings['grace_days']); ?> dias de tolerância</strong></div>
                <div><span>Renovação</span><strong><?php echo e($billingSettings['recurring_enabled'] ? 'Disponível' : 'Novas autorizações bloqueadas'); ?></strong></div>
            </div>
            <label>Confirme sua senha<input type="password" name="current_password" required autocomplete="current-password" placeholder="Senha atual do administrador"></label>
            <small class="billing-help">Obrigatório para alterar credenciais ou regras de cobrança sensíveis.</small>
            <button class="btn primary" type="submit">Salvar configuração</button>
        </div>
    </section>
</div>
</form>

<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">CONFERÊNCIA</p><h2>Situação da cobrança</h2><p>Acompanhe se pagamentos e renovações estão funcionando corretamente.</p></div><div class="billing-actions"><form method="post" action="<?php echo e(route('platform.finance.mercadopago.test')); ?>"><?php echo csrf_field(); ?><button class="btn ghost">Testar Mercado Pago</button></form><form method="post" action="<?php echo e(route('platform.finance.monitor.run')); ?>"><?php echo csrf_field(); ?><button class="btn ghost">Processar cobranças agora</button></form></div></div>
    <div class="billing-health-grid">
        <article class="billing-health-card"><span>Acesso ao Mercado Pago</span><strong><?php echo e($billingSettings['access_token_configured'] ? 'Pronta' : 'Pendente'); ?></strong><small><?php echo e($billingSettings['access_token_source']); ?></small><i class="health-dot <?php echo e($billingSettings['access_token_configured'] ? 'ok' : 'warn'); ?>"></i></article>
        <article class="billing-health-card"><span>Confirmações automáticas</span><strong><?php echo e($webhookRouteReady && $billingSettings['webhook_secret_configured'] ? 'Pronto localmente' : 'Incompleto'); ?></strong><small><?php echo e($billingSettings['webhook_secret_source']); ?></small><i class="health-dot <?php echo e($webhookRouteReady && $billingSettings['webhook_secret_configured'] ? 'ok' : 'warn'); ?>"></i></article>
        <article class="billing-health-card"><span>Último teste</span><strong><?php echo e($storedSettings?->last_connection_test_at?->format('d/m H:i') ?? 'Nunca'); ?></strong><small><?php echo e($storedSettings?->last_connection_test_message ?: 'Use “Testar Mercado Pago”.'); ?></small><i class="health-dot <?php echo e($storedSettings?->last_connection_test_status === 'ok' ? 'ok' : ($storedSettings?->last_connection_test_status === 'error' ? 'error' : 'muted')); ?>"></i></article>
        <article class="billing-health-card"><span>Última confirmação recebida</span><strong><?php echo e($lastWebhook?->created_at?->format('d/m H:i') ?? 'Nunca recebido'); ?></strong><small><?php echo e($lastWebhook ? (($lastWebhook->event_type ?: 'evento').' · '.\App\Support\UiLabel::status($lastWebhook->status)) : 'Aguardando confirmação do Mercado Pago.'); ?></small><i class="health-dot <?php echo e($lastWebhook?->status === 'processed' ? 'ok' : ($lastWebhook && in_array($lastWebhook->status,['error','rejected']) ? 'error' : 'muted')); ?>"></i></article>
        <article class="billing-health-card"><span>Última cobrança</span><strong><?php echo e($lastBilling?->occurred_at?->format('d/m H:i') ?? 'Sem movimentação'); ?></strong><small><?php echo e($lastBilling ? (\App\Support\UiLabel::type($lastBilling->type).' · '.\App\Support\UiLabel::status($lastBilling->status)) : 'Nenhum evento financeiro registrado.'); ?></small><i class="health-dot <?php echo e($lastBilling?->status === 'paid' ? 'ok' : ($lastBilling?->status === 'failed' ? 'error' : 'muted')); ?>"></i></article>
        <article class="billing-health-card"><span>Último processamento</span><strong><?php echo e($storedSettings?->last_monitor_run_at?->format('d/m H:i') ?? 'Ainda não registrado'); ?></strong><small><?php if($storedSettings?->last_monitor_summary): ?><?php echo e(($storedSettings->last_monitor_summary['invoices_created'] ?? 0)); ?> fatura(s), <?php echo e(($storedSettings->last_monitor_summary['past_due'] ?? 0)); ?> vencida(s), <?php echo e(($storedSettings->last_monitor_summary['suspended'] ?? 0)); ?> suspensa(s)@elseO processamento automático é executado diariamente às 07:00.<?php endif; ?></small><i class="health-dot <?php echo e($storedSettings?->last_monitor_status === 'ok' ? 'ok' : ($storedSettings?->last_monitor_status === 'error' ? 'error' : 'muted')); ?>"></i></article>
        <article class="billing-health-card"><span>Recorrências</span><strong><?php echo e($summary['recurring']); ?></strong><small>assinatura(s) automática(s) autorizada(s)</small><i class="health-dot <?php echo e($summary['recurring'] > 0 ? 'ok' : 'muted'); ?>"></i></article>
        <article class="billing-health-card"><span>Falhas em 7 dias</span><strong><?php echo e($recentFailures->count()); ?></strong><small><?php echo e($recentFailures->isEmpty() ? 'Nenhuma falha recente de confirmação.' : 'Veja os eventos abaixo.'); ?></small><i class="health-dot <?php echo e($recentFailures->isEmpty() ? 'ok' : 'error'); ?>"></i></article>
    </div>
    <?php if($recentFailures->isNotEmpty()): ?>
    <div class="billing-failures"><strong>Falhas recentes</strong><?php $__currentLoopData = $recentFailures; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $failure): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><span><?php echo e($failure->created_at?->format('d/m/Y H:i')); ?> · <?php echo e($failure->event_type ?: 'evento'); ?></span><small><?php echo e($failure->error ?: \App\Support\UiLabel::status($failure->status)); ?></small></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
    <?php endif; ?>
</section>

<section class="panel mt-panel" id="planos-financeiro">
    <div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Regra comercial ativa</h2><p>Esta tela apenas consulta os planos existentes. A edição continua centralizada em “Empresas e planos”, evitando regras duplicadas.</p></div><a class="btn ghost" href="<?php echo e(route('platform.dashboard')); ?>#planos-saas">Gerenciar planos</a></div>
    <div class="table-wrap"><table><thead><tr><th>Plano</th><th>Mensalidade</th><th>Teste</th><th>Unidades</th><th>Profissionais</th><th>Agend./mês</th><th>Situação</th></tr></thead><tbody>
    <?php $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><strong><?php echo e($plan->name); ?></strong></td><td>R$ <?php echo e(number_format((float)$plan->monthly_price,2,',','.')); ?></td><td><?php echo e($plan->trial_days); ?> dias</td><td><?php echo e($plan->max_branches ?? '∞'); ?></td><td><?php echo e($plan->max_professionals ?? '∞'); ?></td><td><?php echo e($plan->max_monthly_appointments ?? '∞'); ?></td><td><span class="badge <?php echo e($plan->active ? 'status-confirmed' : 'status-cancelled'); ?>"><?php echo e($plan->active ? 'Ativo' : 'Inativo'); ?></span></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody></table></div>
</section>

<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">FATURAS</p><h2>Movimentação recente</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Plano</th><th>Período</th><th>Vencimento</th><th>Valor</th><th>Origem</th><th>Situação</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td><?php echo e($invoice->company?->name ?? 'Empresa removida'); ?></td>
            <td><?php echo e($invoice->plan?->name ?? '—'); ?></td>
            <td><?php echo e($invoice->period_start?->format('d/m/Y') ?? '—'); ?> → <?php echo e($invoice->period_end?->format('d/m/Y') ?? '—'); ?></td>
            <td><?php echo e($invoice->due_date?->format('d/m/Y') ?? '—'); ?></td>
            <td>R$ <?php echo e(number_format((float)$invoice->amount,2,',','.')); ?></td>
            <td><?php echo e($invoice->gateway === 'mercadopago_subscription' ? 'Renovação automática' : ($invoice->gateway === 'mercadopago' ? 'Pagamento online' : 'Manual')); ?></td>
            <td><?php echo e(\App\Support\UiLabel::status($invoice->status)); ?></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7"><div class="empty">Nenhuma fatura registrada.</div></td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.platform', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\platform\saas-finance.blade.php ENDPATH**/ ?>