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
<td><?php echo e(['confirmation'=>'Confirmação','reminder_24h'=>'Lembrete 24h','reminder_2h'=>'Lembrete 2h','recovery'=>'Recuperação','birthday'=>'Aniversário','waitlist'=>'Lista de espera'][$message->type] ?? $message->type); ?></td>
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
<label>Cancelamento online até quantas horas antes<input type="number" min="0" max="168" name="client_cancel_min_hours" value="<?php echo e(old('client_cancel_min_hours',$settings->client_cancel_min_hours)); ?>" required></label>
<label>Modo de envio<select name="delivery_mode"><option value="manual" <?php if($settings->delivery_mode==='manual'): echo 'selected'; endif; ?>>Manual pelo WhatsApp</option><option value="webhook" <?php if($settings->delivery_mode==='webhook'): echo 'selected'; endif; ?>>Webhook automático</option></select></label>
<label>Webhook HTTPS<input name="webhook_url" value="<?php echo e(old('webhook_url',$settings->webhook_url)); ?>" placeholder="https://.../whatsapp"></label>
<label>Token do webhook<input type="password" name="webhook_token" autocomplete="new-password" placeholder="Deixe vazio para manter o atual"></label>
<details class="template-editor"><summary>Personalizar mensagens</summary>
<label>Confirmação<textarea rows="5" name="confirmation_template" placeholder="Use {{cliente}}, {{servico}}, {{profissional}}, {{data}}, {{hora}}, {{confirm_link}}, {{cancel_link}}"><?php echo e(old('confirmation_template',$settings->confirmation_template)); ?></textarea></label>
<label>Lembrete<textarea rows="5" name="reminder_template"><?php echo e(old('reminder_template',$settings->reminder_template)); ?></textarea></label>
<label>Recuperação<textarea rows="4" name="recovery_template"><?php echo e(old('recovery_template',$settings->recovery_template)); ?></textarea></label>
<label>Aniversário<textarea rows="4" name="birthday_template"><?php echo e(old('birthday_template',$settings->birthday_template)); ?></textarea></label>
<label>Lista de espera<textarea rows="4" name="waitlist_template"><?php echo e(old('waitlist_template',$settings->waitlist_template)); ?></textarea></label>
<small class="form-hint">Campos disponíveis variam por mensagem. Deixe vazio para usar os textos padrão do PRUMO.</small></details>
<button class="btn primary full">Salvar automação</button>
</form>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\automation\index.blade.php ENDPATH**/ ?>