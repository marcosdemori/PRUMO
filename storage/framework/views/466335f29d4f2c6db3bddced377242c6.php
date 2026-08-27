<?php $__env->startSection('title', 'Agenda | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Agenda'); ?>
<?php $__env->startSection('top-actions'); ?>
<?php if (\Illuminate\Support\Facades\Blade::check('prumoPermission', 'appointments.manage')): ?><a class="btn ghost" href="<?php echo e(route('booking.show', ['company' => auth()->user()->company?->slug ?? 'barbearia-modelo'])); ?>" target="_blank" rel="noopener">Agendamento público ↗</a><?php endif; ?>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<div class="agenda-toolbar">
    <a class="icon-btn" href="?date=<?php echo e($date->copy()->subDay()->toDateString()); ?>">←</a>
    <div><strong><?php echo e($date->translatedFormat('l')); ?></strong><span><?php echo e($date->format('d/m/Y')); ?></span></div>
    <a class="icon-btn" href="?date=<?php echo e($date->copy()->addDay()->toDateString()); ?>">→</a>
    <a class="btn ghost" href="<?php echo e(route('appointments.index')); ?>">Hoje</a>
</div>

<div class="agenda-v2-layout">
<section class="panel agenda-grid-panel">
    <div class="panel-head agenda-grid-head">
        <div><p class="eyebrow">GRADE DO DIA</p><h2><?php echo e($appointments->count()); ?> atendimento<?php echo e($appointments->count() === 1 ? '' : 's'); ?></h2></div>
        <div class="agenda-legend"><span><i class="dot confirmed"></i> Confirmado</span><span><i class="dot in-service"></i> Em atendimento</span><span><i class="dot blocked"></i> Bloqueio</span></div>
    </div>

    <div class="schedule-grid-wrap">
        <div class="schedule-grid" style="--professionals: <?php echo e(max(1, $professionals->count())); ?>">
            <div class="schedule-corner">Horário</div>
            <?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $todaySchedule = optional(($schedules->get($professional->id) ?? collect())->firstWhere('weekday', $date->dayOfWeek));
                ?>
                <div class="schedule-professional">
                    <span class="person-color-dot" style="background:<?php echo e($professional->color); ?>"></span>
                    <div><strong><?php echo e($professional->name); ?></strong><small><?php echo e($todaySchedule && $todaySchedule->is_working ? substr($todaySchedule->start_time,0,5).'–'.substr($todaySchedule->end_time,0,5) : 'Folga'); ?></small></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <?php $__currentLoopData = $timeSlots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="schedule-time"><?php echo e($slot->format('H:i')); ?></div>
                <?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $slotEnd = $slot->copy()->addMinutes(30);
                        $appointment = $appointments->first(fn($a) => $a->professional_id === $professional->id && $a->scheduled_at->format('H:i') === $slot->format('H:i'));
                        $block = $blocks->first(fn($b) => $b->professional_id === $professional->id && $b->starts_at->lt($slotEnd) && $b->ends_at->gt($slot));
                    ?>
                    <div class="schedule-cell">
                        <?php if($appointment): ?>
                            <details class="grid-appointment status-<?php echo e($appointment->status); ?>">
                                <summary>
                                    <strong><?php echo e($appointment->client->name); ?></strong>
                                    <small><?php echo e($appointment->service->name); ?> · <?php echo e($appointment->scheduled_at->format('H:i')); ?>–<?php echo e($appointment->end_at->format('H:i')); ?></small>
                                    <?php if($appointment->is_walk_in): ?><span class="mini-tag">Encaixe</span><?php endif; ?>
                                </summary>
                                <div class="grid-appointment-detail">
                                    <p><strong>R$ <?php echo e(number_format((float)$appointment->price, 2, ',', '.')); ?></strong> · <?php echo e(ucfirst(str_replace('_',' ', $appointment->booking_source))); ?></p>
                                    <?php if($appointment->notes): ?><p><?php echo e($appointment->notes); ?></p><?php endif; ?>
                                    <div class="appointment-actions">
                                        <?php if(!in_array($appointment->status,['cancelled','no_show','completed'],true)): ?>
                                            <?php if(!$appointment->checked_in_at): ?>
                                            <form method="post" action="<?php echo e(route('appointments.checkin',$appointment)); ?>"><?php echo csrf_field(); ?><button class="mini-action" type="submit">✓ Registrar chegada</button></form>
                                            <?php endif; ?>
                                            <?php if($appointment->status!=='in_service'): ?>
                                            <form method="post" action="<?php echo e(route('appointments.start',$appointment)); ?>"><?php echo csrf_field(); ?><button class="mini-action primary" type="submit">▶ Iniciar atendimento</button></form>
                                            <?php elseif($appointment->order): ?>
                                            <a class="mini-action primary" href="<?php echo e(route('orders.show',$appointment->order)); ?>">Abrir comanda →</a>
                                            <?php else: ?>
                                            <form method="post" action="<?php echo e(route('orders.open',$appointment)); ?>"><?php echo csrf_field(); ?><button class="mini-action primary" type="submit">Abrir comanda →</button></form>
                                            <?php endif; ?>
                                        <?php elseif($appointment->status==='completed' && $appointment->order): ?>
                                            <a class="mini-action" href="<?php echo e(route('orders.show',$appointment->order)); ?>">Ver comanda #<?php echo e($appointment->order->id); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (\Illuminate\Support\Facades\Blade::check('prumoPermission', 'appointments.manage')): ?>
                                    <?php if(!in_array($appointment->status,['in_service','completed'],true)): ?>
                                    <form method="post" action="<?php echo e(route('appointments.status', $appointment)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                                        <select name="status" onchange="this.form.submit()">
                                            <?php $__currentLoopData = ['scheduled'=>'Agendado','confirmed'=>'Confirmado','cancelled'=>'Cancelado','no_show'=>'Faltou']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($key); ?>" <?php if($appointment->status===$key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                    </form>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                    <div class="appointment-timestamps">
                                        <?php if($appointment->checked_in_at): ?><small>Chegada <?php echo e($appointment->checked_in_at->format('H:i')); ?></small><?php endif; ?>
                                        <?php if($appointment->service_started_at): ?><small>Início <?php echo e($appointment->service_started_at->format('H:i')); ?></small><?php endif; ?>
                                        <?php if($appointment->service_completed_at): ?><small>Fim <?php echo e($appointment->service_completed_at->format('H:i')); ?></small><?php endif; ?>
                                    </div>
                                    <?php if($appointment->statusHistory->isNotEmpty()): ?>
                                        <div class="history-list"><strong>Histórico</strong>
                                        <?php $__currentLoopData = $appointment->statusHistory->take(5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $history): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <small><?php echo e($history->created_at->format('d/m H:i')); ?> · <?php echo e($history->from_status ? \App\Support\UiLabel::status($history->from_status) : 'Novo'); ?> → <?php echo e(\App\Support\UiLabel::status($history->to_status)); ?></small>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </details>
                        <?php elseif($block): ?>
                            <div class="grid-block"><strong>Bloqueado</strong><small><?php echo e($block->reason ?: 'Indisponível'); ?></small></div>
                        <?php else: ?>
                            <span class="free-slot">livre</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>

<aside class="agenda-side-stack">
<?php if (\Illuminate\Support\Facades\Blade::check('prumoPermission', 'appointments.manage')): ?>
<section class="panel form-panel agenda-form-panel">
    <div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Agendamento</h2></div></div>
    <form method="post" action="<?php echo e(route('appointments.store')); ?>" class="stack-form"><?php echo csrf_field(); ?>
        <label>Cliente<select name="client_id" required><option value="">Selecione</option><?php $__currentLoopData = $clients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $client): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($client->id); ?>" <?php if(old('client_id')==$client->id): echo 'selected'; endif; ?>><?php echo e($client->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <label>Profissional<select name="professional_id" required><option value="">Selecione</option><?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($professional->id); ?>" <?php if(old('professional_id')==$professional->id): echo 'selected'; endif; ?>><?php echo e($professional->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <label>Serviço<select name="service_id" required><option value="">Selecione</option><?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($service->id); ?>" <?php if(old('service_id')==$service->id): echo 'selected'; endif; ?>><?php echo e($service->name); ?> · <?php echo e($service->duration_minutes); ?>min · R$ <?php echo e(number_format((float)$service->price,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <label>Data e hora<input type="datetime-local" name="scheduled_at" value="<?php echo e(old('scheduled_at', $date->format('Y-m-d').'T09:00')); ?>" required></label>
        <label>Observações<textarea name="notes" rows="2"><?php echo e(old('notes')); ?></textarea></label>
        <label class="check"><input type="checkbox" name="is_walk_in" value="1" <?php if(old('is_walk_in')): echo 'checked'; endif; ?>> <span>Encaixe (pode ser fora do expediente)</span></label>
        <button class="btn primary full">Salvar agendamento</button>
    </form>
</section>
<?php endif; ?>

<?php if (\Illuminate\Support\Facades\Blade::check('prumoPermission', 'schedule.manage')): ?>
<details class="panel agenda-config-card">
    <summary><strong>Bloqueios e folgas</strong><span>Gerenciar</span></summary>
    <form method="post" action="<?php echo e(route('schedule.blocks.store')); ?>" class="stack-form compact-form"><?php echo csrf_field(); ?>
        <label>Profissional<select name="professional_id" required><?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($professional->id); ?>"><?php echo e($professional->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <div class="form-row"><label>Início<input type="datetime-local" name="starts_at" value="<?php echo e($date->format('Y-m-d').'T12:00'); ?>" required></label><label>Fim<input type="datetime-local" name="ends_at" value="<?php echo e($date->format('Y-m-d').'T13:00'); ?>" required></label></div>
        <label>Motivo<input name="reason" maxlength="150" placeholder="Almoço, folga, compromisso..."></label>
        <button class="btn ghost full">Adicionar bloqueio</button>
    </form>
    <?php if($blocks->isNotEmpty()): ?>
    <div class="block-list">
        <?php $__currentLoopData = $blocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $block): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div><span><strong><?php echo e($block->professional->name); ?></strong><small><?php echo e($block->starts_at->format('H:i')); ?>–<?php echo e($block->ends_at->format('H:i')); ?> · <?php echo e($block->reason); ?></small></span><form method="post" action="<?php echo e(route('schedule.blocks.destroy', $block)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button title="Remover">×</button></form></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php endif; ?>
</details>

<details class="panel agenda-config-card">
    <summary><strong>Expediente semanal</strong><span>Configurar</span></summary>
    <?php ($weekdayNames = [0=>'Dom',1=>'Seg',2=>'Ter',3=>'Qua',4=>'Qui',5=>'Sex',6=>'Sáb']); ?>
    <?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <details class="professional-hours">
        <summary><span class="person-color-dot" style="background:<?php echo e($professional->color); ?>"></span><?php echo e($professional->name); ?></summary>
        <div class="hours-list">
        <?php $__currentLoopData = $weekdayNames; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $weekday => $weekdayName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($schedule = optional(($schedules->get($professional->id) ?? collect())->firstWhere('weekday', $weekday))); ?>
            <form method="post" action="<?php echo e(route('schedule.hours.update', $professional)); ?>" class="hours-row" data-auto-save-hours><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                <input type="hidden" name="weekday" value="<?php echo e($weekday); ?>">
                <span><?php echo e($weekdayName); ?></span>
                <label class="switch-check"><input type="checkbox" name="is_working" value="1" <?php if($schedule && $schedule->is_working): echo 'checked'; endif; ?>><i></i></label>
                <input type="time" name="start_time" value="<?php echo e($schedule && $schedule->start_time ? substr($schedule->start_time,0,5) : '09:00'); ?>">
                <input type="time" name="end_time" value="<?php echo e($schedule && $schedule->end_time ? substr($schedule->end_time,0,5) : '19:00'); ?>">
                <small class="hours-save-status" role="status" aria-live="polite"></small>
            </form>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </details>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</details>
<?php endif; ?>
</aside>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
document.querySelectorAll('[data-auto-save-hours]').forEach((form) => {
    let saving = false;
    let pending = false;
    const status = form.querySelector('.hours-save-status');
    const snapshot = () => new URLSearchParams(new FormData(form)).toString();
    const showStatus = (message, state = '') => {
        status.textContent = message;
        status.dataset.state = state;
    };

    const save = async () => {
        if (saving) {
            pending = true;
            return;
        }

        saving = true;
        do {
            pending = false;
            const body = snapshot();
            showStatus('Salvando…', 'saving');
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const errors = result.errors ? Object.values(result.errors).flat() : [];
                    throw new Error(errors[0] || result.message || 'Não foi possível salvar.');
                }
                showStatus('Salvo', 'saved');
            } catch (error) {
                showStatus(error.message || 'Erro ao salvar', 'error');
            }
            // Repete somente quando o usuário alterou a linha durante a requisição.
            // Erros de validação ficam visíveis e não entram em repetição infinita.
            if (snapshot() !== body) pending = true;
        } while (pending);
        saving = false;
    };

    form.addEventListener('change', save);
});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/appointments/index.blade.php ENDPATH**/ ?>