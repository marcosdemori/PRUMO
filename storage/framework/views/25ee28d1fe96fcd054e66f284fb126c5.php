<?php $__env->startSection('title', 'Automação | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Automação e relacionamento'); ?>
<?php $__env->startSection('top-actions'); ?>
<form method="post" action="<?php echo e(route('automation.run')); ?>"><?php echo csrf_field(); ?><button class="btn primary">Executar agora</button></form>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid automation-stats">
    <article class="stat-card"><span>Pendentes</span><strong><?php echo e($stats['pending']); ?></strong><small>mensagens aguardando envio</small></article>
    <article class="stat-card"><span>Enviadas hoje</span><strong><?php echo e($stats['sent_today']); ?></strong><small>registradas com sucesso</small></article>
    <article class="stat-card"><span>Falhas</span><strong><?php echo e($stats['failed']); ?></strong><small>pedem revisão</small></article>
    <article class="stat-card"><span>Lista de espera</span><strong><?php echo e($stats['waitlist']); ?></strong><small>clientes aguardando horário</small></article>
</div>

<div class="automation-grid">
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">MENSAGENS</p><h2>Fila de relacionamento</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Quando</th><th>Cliente</th><th>Tipo</th><th>Mensagem</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr>
<td><?php echo e($message->scheduled_for->format('d/m H:i')); ?></td>
<td><strong><?php echo e($message->client?->name ?? 'Cliente removido'); ?></strong><small class="table-sub"><?php echo e($message->recipient); ?></small></td>
<td><?php echo e(['confirmation'=>'Confirmação','reminder_24h'=>'Lembrete 24h','reminder_2h'=>'Lembrete 2h','recovery'=>'Recuperação','birthday'=>'Aniversário','waitlist'=>'Lista de espera','conversation'=>'Atendimento'][$message->type] ?? $message->type); ?></td>
<td class="message-preview"><?php echo e(\Illuminate\Support\Str::limit($message->message, 110)); ?></td>
<td><span class="badge message-<?php echo e($message->status); ?>"><?php echo e(['pending'=>'Pendente','sending'=>'Enviando','sent'=>'Enviada','failed'=>'Falhou','cancelled'=>'Cancelada'][$message->status] ?? $message->status); ?></span><?php if($message->error_message): ?><small class="table-sub error-text"><?php echo e($message->error_message); ?></small><?php endif; ?></td>
<td><div class="row-actions">
<?php if(in_array($message->status,['pending','failed'],true)): ?><a target="_blank" rel="noopener" class="btn ghost small" href="<?php echo e(route('automation.messages.whatsapp',$message)); ?>">Abrir WhatsApp</a><?php endif; ?>
<?php if(in_array($message->status,['pending','failed'],true)): ?><form method="post" action="<?php echo e(route('automation.messages.sent',$message)); ?>"><?php echo csrf_field(); ?><button class="btn ghost small">Marcar enviada</button></form><?php endif; ?>
<?php if(in_array($message->status,['failed','cancelled'],true)): ?><form method="post" action="<?php echo e(route('automation.messages.retry',$message)); ?>"><?php echo csrf_field(); ?><button class="btn ghost small">Repetir</button></form><?php endif; ?>
<?php if(in_array($message->status,['pending','failed'],true)): ?><form method="post" action="<?php echo e(route('automation.messages.cancel',$message)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button class="link-danger">Cancelar</button></form><?php endif; ?>
</div></td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6"><div class="empty">Nenhuma mensagem gerada ainda.</div></td></tr><?php endif; ?>
</tbody></table></div><div class="pagination"><?php echo e($messages->links()); ?></div>
</section>

<aside class="panel form-panel automation-settings">
<div class="panel-head"><div><p class="eyebrow">CONFIGURAÇÃO</p><h2>Regras automáticas</h2></div></div>
<form class="stack-form" method="post" action="<?php echo e(route('automation.settings.update')); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
<label class="check-row"><input type="checkbox" name="enabled" value="1" <?php if($settings->enabled): echo 'checked'; endif; ?>> Automação ativa</label>
<label class="check-row"><input type="checkbox" name="confirmation_enabled" value="1" <?php if($settings->confirmation_enabled): echo 'checked'; endif; ?>> Confirmação ao criar horário</label>
<label class="check-row"><input type="checkbox" name="reminder_24h_enabled" value="1" <?php if($settings->reminder_24h_enabled): echo 'checked'; endif; ?>> Lembrete até 24h antes</label>
<label class="check-row"><input type="checkbox" name="reminder_2h_enabled" value="1" <?php if($settings->reminder_2h_enabled): echo 'checked'; endif; ?>> Lembrete até 2h antes</label>
<label class="check-row"><input type="checkbox" name="recovery_enabled" value="1" <?php if($settings->recovery_enabled): echo 'checked'; endif; ?>> Recuperação de retorno atrasado</label>
<label class="check-row"><input type="checkbox" name="birthday_enabled" value="1" <?php if($settings->birthday_enabled): echo 'checked'; endif; ?>> Aniversário</label>
<label class="check-row"><input type="checkbox" name="waitlist_enabled" value="1" <?php if($settings->waitlist_enabled): echo 'checked'; endif; ?>> Lista de espera</label>
<label class="check-row"><input type="checkbox" name="conversation_enabled" value="1" <?php if($settings->conversation_enabled): echo 'checked'; endif; ?>> Atendimento automático pelo WhatsApp</label>
<div class="conversation-setup"><strong>Agendamento por conversa</strong><small>O PRUMO entende serviço, profissional, data e horário e usa a mesma agenda do sistema para confirmar a reserva.</small><label>Chave de entrada<input type="password" name="conversation_token" autocomplete="new-password" minlength="16" placeholder="Deixe vazio para manter a atual"><small class="form-hint">Use uma chave longa e exclusiva. Ela protege o recebimento de mensagens.</small></label><div class="conversation-endpoint"><span>Endereço para receber mensagens</span><code><?php echo e(route('automation.inbound',['company'=>auth()->user()->company->slug])); ?></code><small>Envie <b>message_id</b>, <b>phone</b> e <b>text</b> em JSON e a chave no cabeçalho <b>X-Prumo-Token</b>.</small></div></div>
<label>Cancelamento online até quantas horas antes<input type="number" min="0" max="168" name="client_cancel_min_hours" value="<?php echo e(old('client_cancel_min_hours',$settings->client_cancel_min_hours)); ?>" required></label>
<label>Modo de envio<select name="delivery_mode" data-delivery-mode><option value="manual" <?php if($settings->delivery_mode==='manual'): echo 'selected'; endif; ?>>Manual pelo WhatsApp</option><option value="webhook" <?php if($settings->delivery_mode==='webhook'): echo 'selected'; endif; ?>>Automático por conexão</option></select></label>
<div data-connection-settings>
<label>Tipo de conexão<select name="connector_type" data-connector-type><option value="standard_webhook" <?php if($settings->connector_type==='standard_webhook'): echo 'selected'; endif; ?>>Webhook padrão</option><option value="http_api" <?php if($settings->connector_type==='http_api'): echo 'selected'; endif; ?>>API HTTP configurável</option><option value="official_api" <?php if($settings->connector_type==='official_api'): echo 'selected'; endif; ?>>API oficial</option></select></label>
<label>URL HTTPS da conexão<input name="webhook_url" value="<?php echo e(old('webhook_url',$settings->webhook_url ?: ($settings->connector_type==='official_api' ? 'https://graph.facebook.com' : ''))); ?>" placeholder="https://servidor.com/api"></label>
<label>Token de acesso<input type="password" name="webhook_token" autocomplete="new-password" placeholder="Deixe vazio para manter o atual"></label>

<div data-connector-panel="http_api">
<div class="form-row"><label>Autenticação<select name="api_auth_type"><option value="bearer" <?php if($settings->api_auth_type==='bearer'): echo 'selected'; endif; ?>>Bearer Token</option><option value="header" <?php if($settings->api_auth_type==='header'): echo 'selected'; endif; ?>>Cabeçalho personalizado</option><option value="none" <?php if($settings->api_auth_type==='none'): echo 'selected'; endif; ?>>Sem autenticação</option></select></label><label>Nome do cabeçalho<input name="api_auth_header" value="<?php echo e(old('api_auth_header',$settings->api_auth_header)); ?>" placeholder="X-API-Key"></label></div>
<div class="form-row"><label>Identificador da instância<input name="api_instance_id" value="<?php echo e(old('api_instance_id',$settings->api_instance_id)); ?>"></label><label>Campo da instância<input name="api_instance_field" value="<?php echo e(old('api_instance_field',$settings->api_instance_field)); ?>" placeholder="instance"></label></div>
<div class="form-row"><label>Rota de envio<input name="api_send_path" value="<?php echo e(old('api_send_path',$settings->api_send_path)); ?>" placeholder="Deixe vazio para usar a URL"></label><label>Rota de status<input name="api_status_path" value="<?php echo e(old('api_status_path',$settings->api_status_path)); ?>" placeholder="status"></label></div>
<div class="form-row"><label>Campo do telefone<input name="api_phone_field" value="<?php echo e(old('api_phone_field',$settings->api_phone_field ?: 'number')); ?>"></label><label>Campo da mensagem<input name="api_message_field" value="<?php echo e(old('api_message_field',$settings->api_message_field ?: 'body')); ?>"></label></div>
<label>Campo da referência única<input name="api_reference_field" value="<?php echo e(old('api_reference_field',$settings->api_reference_field ?: 'externalKey')); ?>"><small class="form-hint">O valor enviado será prumo-ID e evita duplicidade.</small></label>
</div>

<div data-connector-panel="official_api">
<div class="form-row"><label>Identificador do número<input name="official_phone_number_id" value="<?php echo e(old('official_phone_number_id',$settings->official_phone_number_id)); ?>" inputmode="numeric"></label><label>Versão da API<input name="official_api_version" value="<?php echo e(old('official_api_version',$settings->official_api_version ?: 'v23.0')); ?>"></label></div>
<label>Idioma dos modelos<input name="official_template_language" value="<?php echo e(old('official_template_language',$settings->official_template_language ?: 'pt_BR')); ?>"></label>
<details class="template-editor"><summary>Modelos aprovados para mensagens iniciadas pela empresa</summary>
<?php $__currentLoopData = ['confirmation'=>'Confirmação','reminder_24h'=>'Lembrete 24h','reminder_2h'=>'Lembrete 2h','recovery'=>'Recuperação','birthday'=>'Aniversário','waitlist'=>'Lista de espera']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label><?php echo e($label); ?><input name="official_templates[<?php echo e($type); ?>]" value="<?php echo e(old('official_templates.'.$type,$settings->official_templates[$type] ?? '')); ?>" placeholder="nome_do_modelo_aprovado"></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<small class="form-hint">Cada modelo deve possuir um parâmetro no corpo; o PRUMO envia a mensagem renderizada nesse parâmetro. Sem modelo, será enviado texto livre, sujeito à janela de atendimento.</small>
</details>
</div>
<small class="form-hint" data-connector-panel="standard_webhook">Formato fixo e documentado do PRUMO para integrações e adaptadores externos.</small>
</div>
<details class="template-editor"><summary>Personalizar mensagens</summary>
<label>Confirmação<textarea rows="5" name="confirmation_template" placeholder="Use {{cliente}}, {{servico}}, {{profissional}}, {{data}}, {{hora}}, {{confirm_link}}, {{cancel_link}}"><?php echo e(old('confirmation_template',$settings->confirmation_template)); ?></textarea></label>
<label>Lembrete<textarea rows="5" name="reminder_template"><?php echo e(old('reminder_template',$settings->reminder_template)); ?></textarea></label>
<label>Recuperação<textarea rows="4" name="recovery_template"><?php echo e(old('recovery_template',$settings->recovery_template)); ?></textarea></label>
<label>Aniversário<textarea rows="4" name="birthday_template"><?php echo e(old('birthday_template',$settings->birthday_template)); ?></textarea></label>
<label>Lista de espera<textarea rows="4" name="waitlist_template"><?php echo e(old('waitlist_template',$settings->waitlist_template)); ?></textarea></label>
<small class="form-hint">Campos disponíveis variam por mensagem. Deixe vazio para usar os textos padrão do PRUMO.</small></details>
<button class="btn primary full">Salvar automação</button>
</form>
<?php if($settings->delivery_mode==='webhook'): ?><form method="post" action="<?php echo e(route('automation.connection.test')); ?>" class="connection-test-form"><?php echo csrf_field(); ?><button class="btn ghost full">Testar conexão salva</button></form><?php endif; ?>
</aside>
</div>

<div class="automation-grid waitlist-section">
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">LISTA DE ESPERA</p><h2>Clientes aguardando vaga</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Serviço</th><th>Preferência</th><th>Período</th><th>Status</th><th></th></tr></thead><tbody>
<?php $__empty_1 = true; $__currentLoopData = $waitlist; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><strong><?php echo e($entry->client->name); ?></strong><small class="table-sub"><?php echo e($entry->client->phone); ?></small></td><td><?php echo e($entry->service->name); ?></td><td><?php echo e($entry->professional?->name ?? 'Qualquer profissional'); ?></td><td><?php echo e($entry->desired_from->format('d/m')); ?> → <?php echo e($entry->desired_until->format('d/m')); ?><small class="table-sub"><?php echo e(['any'=>'qualquer horário','morning'=>'manhã','afternoon'=>'tarde','evening'=>'noite'][$entry->day_period]); ?></small></td><td><span class="badge"><?php echo e($entry->status==='waiting'?'Aguardando':'Contatado'); ?></span></td><td><form method="post" action="<?php echo e(route('automation.waitlist.update',$entry)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><select name="status" onchange="this.form.submit()"><option value="waiting" <?php if($entry->status==='waiting'): echo 'selected'; endif; ?>>Aguardando</option><option value="contacted" <?php if($entry->status==='contacted'): echo 'selected'; endif; ?>>Contatado</option><option value="booked">Agendou</option><option value="cancelled">Cancelar</option></select></form></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6"><div class="empty">Lista de espera vazia.</div></td></tr><?php endif; ?>
</tbody></table></div>
</section>
<aside class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Adicionar à espera</h2></div></div>
<form class="stack-form" method="post" action="<?php echo e(route('automation.waitlist.store')); ?>"><?php echo csrf_field(); ?>
<label>Cliente<select name="client_id" required><option value="">Escolha</option><?php $__currentLoopData = $clients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $client): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($client->id); ?>"><?php echo e($client->name); ?> · <?php echo e($client->phone); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label>Serviço<select name="service_id" required><option value="">Escolha</option><?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($service->id); ?>"><?php echo e($service->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label>Profissional<select name="professional_id"><option value="">Qualquer profissional</option><?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($professional->id); ?>"><?php echo e($professional->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<div class="form-row"><label>De<input type="date" name="desired_from" min="<?php echo e(today()->toDateString()); ?>" value="<?php echo e(today()->toDateString()); ?>" required></label><label>Até<input type="date" name="desired_until" min="<?php echo e(today()->toDateString()); ?>" value="<?php echo e(today()->addDays(7)->toDateString()); ?>" required></label></div>
<label>Período<select name="day_period"><option value="any">Qualquer horário</option><option value="morning">Manhã</option><option value="afternoon">Tarde</option><option value="evening">Noite</option></select></label>
<label>Observação<textarea name="notes" rows="2"></textarea></label><button class="btn primary full">Adicionar à lista</button>
</form></aside>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
(() => {
    const mode = document.querySelector('[data-delivery-mode]');
    const type = document.querySelector('[data-connector-type]');
    const settings = document.querySelector('[data-connection-settings]');
    if (!mode || !type || !settings) return;
    const refresh = () => {
        settings.hidden = mode.value !== 'webhook';
        document.querySelectorAll('[data-connector-panel]').forEach(panel => panel.hidden = panel.dataset.connectorPanel !== type.value);
    };
    mode.addEventListener('change', refresh);
    type.addEventListener('change', refresh);
    refresh();
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\automation\index.blade.php ENDPATH**/ ?>