@extends('layouts.app')
@section('title', 'Agenda | PRUMO')
@section('page-title', 'Agenda')
@section('top-actions')
@prumoPermission('appointments.manage')<a class="btn ghost" href="{{ route('booking.show', ['company' => auth()->user()->company?->slug ?? 'barbearia-modelo']) }}" target="_blank" rel="noopener">Agendamento público ↗</a>@endprumoPermission
@endsection
@section('content')
<div class="agenda-toolbar">
    <a class="icon-btn" href="?date={{ $date->copy()->subDay()->toDateString() }}">←</a>
    <div><strong>{{ $date->translatedFormat('l') }}</strong><span>{{ $date->format('d/m/Y') }}</span></div>
    <a class="icon-btn" href="?date={{ $date->copy()->addDay()->toDateString() }}">→</a>
    <a class="btn ghost" href="{{ route('appointments.index') }}">Hoje</a>
</div>

<div class="agenda-v2-layout">
<section class="panel agenda-grid-panel">
    <div class="panel-head agenda-grid-head">
        <div><p class="eyebrow">GRADE DO DIA</p><h2>{{ $appointments->count() }} atendimento{{ $appointments->count() === 1 ? '' : 's' }}</h2></div>
        <div class="agenda-legend"><span><i class="dot confirmed"></i> Confirmado</span><span><i class="dot in-service"></i> Em atendimento</span><span><i class="dot blocked"></i> Bloqueio</span></div>
    </div>

    <div class="schedule-grid-wrap">
        <div class="schedule-grid" style="--professionals: {{ max(1, $professionals->count()) }}">
            <div class="schedule-corner">Horário</div>
            @foreach($professionals as $professional)
                @php
                    $todaySchedule = optional(($schedules->get($professional->id) ?? collect())->firstWhere('weekday', $date->dayOfWeek));
                @endphp
                <div class="schedule-professional">
                    <span class="person-color-dot" style="background:{{ $professional->color }}"></span>
                    <div><strong>{{ $professional->name }}</strong><small>{{ $todaySchedule && $todaySchedule->is_working ? substr($todaySchedule->start_time,0,5).'–'.substr($todaySchedule->end_time,0,5) : 'Folga' }}</small></div>
                </div>
            @endforeach

            @foreach($timeSlots as $slot)
                <div class="schedule-time">{{ $slot->format('H:i') }}</div>
                @foreach($professionals as $professional)
                    @php
                        $slotEnd = $slot->copy()->addMinutes(30);
                        $appointment = $appointments->first(fn($a) => $a->professional_id === $professional->id && $a->scheduled_at->format('H:i') === $slot->format('H:i'));
                        $block = $blocks->first(fn($b) => $b->professional_id === $professional->id && $b->starts_at->lt($slotEnd) && $b->ends_at->gt($slot));
                    @endphp
                    <div class="schedule-cell">
                        @if($appointment)
                            <details class="grid-appointment status-{{ $appointment->status }}">
                                <summary>
                                    <strong>{{ $appointment->client->name }}</strong>
                                    <small>{{ $appointment->service->name }} · {{ $appointment->scheduled_at->format('H:i') }}–{{ $appointment->end_at->format('H:i') }}</small>
                                    @if($appointment->is_walk_in)<span class="mini-tag">Encaixe</span>@endif
                                </summary>
                                <div class="grid-appointment-detail">
                                    <p><strong>R$ {{ number_format((float)$appointment->price, 2, ',', '.') }}</strong> · {{ ucfirst(str_replace('_',' ', $appointment->booking_source)) }}</p>
                                    @if($appointment->notes)<p>{{ $appointment->notes }}</p>@endif
                                    <div class="appointment-actions">
                                        @if(!in_array($appointment->status,['cancelled','no_show','completed'],true))
                                            @if(!$appointment->checked_in_at)
                                            <form method="post" action="{{ route('appointments.checkin',$appointment) }}">@csrf<button class="mini-action" type="submit">✓ Registrar chegada</button></form>
                                            @endif
                                            @if($appointment->status!=='in_service')
                                            <form method="post" action="{{ route('appointments.start',$appointment) }}">@csrf<button class="mini-action primary" type="submit">▶ Iniciar atendimento</button></form>
                                            @elseif($appointment->order)
                                            <a class="mini-action primary" href="{{ route('orders.show',$appointment->order) }}">Abrir comanda →</a>
                                            @else
                                            <form method="post" action="{{ route('orders.open',$appointment) }}">@csrf<button class="mini-action primary" type="submit">Abrir comanda →</button></form>
                                            @endif
                                        @elseif($appointment->status==='completed' && $appointment->order)
                                            <a class="mini-action" href="{{ route('orders.show',$appointment->order) }}">Ver comanda #{{ $appointment->order->id }}</a>
                                        @endif
                                    </div>
                                    @prumoPermission('appointments.manage')
                                    @if(!in_array($appointment->status,['in_service','completed'],true))
                                    <form method="post" action="{{ route('appointments.status', $appointment) }}">@csrf @method('PATCH')
                                        <select name="status" onchange="this.form.submit()">
                                            @foreach(['scheduled'=>'Agendado','confirmed'=>'Confirmado','cancelled'=>'Cancelado','no_show'=>'Faltou'] as $key=>$label)
                                                <option value="{{ $key }}" @selected($appointment->status===$key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    @endif
                                    @endprumoPermission
                                    <div class="appointment-timestamps">
                                        @if($appointment->checked_in_at)<small>Chegada {{ $appointment->checked_in_at->format('H:i') }}</small>@endif
                                        @if($appointment->service_started_at)<small>Início {{ $appointment->service_started_at->format('H:i') }}</small>@endif
                                        @if($appointment->service_completed_at)<small>Fim {{ $appointment->service_completed_at->format('H:i') }}</small>@endif
                                    </div>
                                    @if($appointment->statusHistory->isNotEmpty())
                                        <div class="history-list"><strong>Histórico</strong>
                                        @foreach($appointment->statusHistory->take(5) as $history)
                                            <small>{{ $history->created_at->format('d/m H:i') }} · {{ $history->from_status ? \App\Support\UiLabel::status($history->from_status) : 'Novo' }} → {{ \App\Support\UiLabel::status($history->to_status) }}</small>
                                        @endforeach
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @elseif($block)
                            <div class="grid-block"><strong>Bloqueado</strong><small>{{ $block->reason ?: 'Indisponível' }}</small></div>
                        @else
                            <span class="free-slot">livre</span>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</section>

<aside class="agenda-side-stack">
@prumoPermission('appointments.manage')
<section class="panel form-panel agenda-form-panel">
    <div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Agendamento</h2></div></div>
    <form method="post" action="{{ route('appointments.store') }}" class="stack-form">@csrf
        <label>Cliente<select name="client_id" required><option value="">Selecione</option>@foreach($clients as $client)<option value="{{ $client->id }}" @selected(old('client_id')==$client->id)>{{ $client->name }}</option>@endforeach</select></label>
        <label>Profissional<select name="professional_id" required><option value="">Selecione</option>@foreach($professionals as $professional)<option value="{{ $professional->id }}" @selected(old('professional_id')==$professional->id)>{{ $professional->name }}</option>@endforeach</select></label>
        <label>Serviço<select name="service_id" required><option value="">Selecione</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('service_id')==$service->id)>{{ $service->name }} · {{ $service->duration_minutes }}min · R$ {{ number_format((float)$service->price,2,',','.') }}</option>@endforeach</select></label>
        <label>Data e hora<input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $date->format('Y-m-d').'T09:00') }}" required></label>
        <label>Observações<textarea name="notes" rows="2">{{ old('notes') }}</textarea></label>
        <label class="check"><input type="checkbox" name="is_walk_in" value="1" @checked(old('is_walk_in'))> <span>Encaixe (pode ser fora do expediente)</span></label>
        <button class="btn primary full">Salvar agendamento</button>
    </form>
</section>
@endprumoPermission

@prumoPermission('schedule.manage')
<details class="panel agenda-config-card">
    <summary><strong>Bloqueios e folgas</strong><span>Gerenciar</span></summary>
    <form method="post" action="{{ route('schedule.blocks.store') }}" class="stack-form compact-form">@csrf
        <label>Profissional<select name="professional_id" required>@foreach($professionals as $professional)<option value="{{ $professional->id }}">{{ $professional->name }}</option>@endforeach</select></label>
        <div class="form-row"><label>Início<input type="datetime-local" name="starts_at" value="{{ $date->format('Y-m-d').'T12:00' }}" required></label><label>Fim<input type="datetime-local" name="ends_at" value="{{ $date->format('Y-m-d').'T13:00' }}" required></label></div>
        <label>Motivo<input name="reason" maxlength="150" placeholder="Almoço, folga, compromisso..."></label>
        <button class="btn ghost full">Adicionar bloqueio</button>
    </form>
    @if($blocks->isNotEmpty())
    <div class="block-list">
        @foreach($blocks as $block)
        <div><span><strong>{{ $block->professional->name }}</strong><small>{{ $block->starts_at->format('H:i') }}–{{ $block->ends_at->format('H:i') }} · {{ $block->reason }}</small></span><form method="post" action="{{ route('schedule.blocks.destroy', $block) }}">@csrf @method('DELETE')<button title="Remover">×</button></form></div>
        @endforeach
    </div>
    @endif
</details>

<details class="panel agenda-config-card">
    <summary><strong>Expediente semanal</strong><span>Configurar</span></summary>
    @php($weekdayNames = [0=>'Dom',1=>'Seg',2=>'Ter',3=>'Qua',4=>'Qui',5=>'Sex',6=>'Sáb'])
    @foreach($professionals as $professional)
    <details class="professional-hours">
        <summary><span class="person-color-dot" style="background:{{ $professional->color }}"></span>{{ $professional->name }}</summary>
        <div class="hours-list">
        @foreach($weekdayNames as $weekday => $weekdayName)
            @php($schedule = optional(($schedules->get($professional->id) ?? collect())->firstWhere('weekday', $weekday)))
            <form method="post" action="{{ route('schedule.hours.update', $professional) }}" class="hours-row" data-auto-save-hours>@csrf @method('PUT')
                <input type="hidden" name="weekday" value="{{ $weekday }}">
                <span>{{ $weekdayName }}</span>
                <label class="switch-check"><input type="checkbox" name="is_working" value="1" @checked($schedule && $schedule->is_working)><i></i></label>
                <input type="time" name="start_time" value="{{ $schedule && $schedule->start_time ? substr($schedule->start_time,0,5) : '09:00' }}">
                <input type="time" name="end_time" value="{{ $schedule && $schedule->end_time ? substr($schedule->end_time,0,5) : '19:00' }}">
                <small class="hours-save-status" role="status" aria-live="polite"></small>
            </form>
        @endforeach
        </div>
    </details>
    @endforeach
</details>
@endprumoPermission
</aside>
</div>
@endsection

@push('scripts')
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
@endpush
