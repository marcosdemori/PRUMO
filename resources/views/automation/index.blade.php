@extends('layouts.app')
@section('title', 'Automação | PRUMO')
@section('page-title', 'Automação e relacionamento')
@section('top-actions')
<form method="post" action="{{ route('automation.run') }}">@csrf<button class="btn primary">Executar agora</button></form>
@endsection
@section('content')
<div class="stats-grid automation-stats">
    <article class="stat-card"><span>Pendentes</span><strong>{{ $stats['pending'] }}</strong><small>mensagens aguardando envio</small></article>
    <article class="stat-card"><span>Enviadas hoje</span><strong>{{ $stats['sent_today'] }}</strong><small>registradas com sucesso</small></article>
    <article class="stat-card"><span>Falhas</span><strong>{{ $stats['failed'] }}</strong><small>pedem revisão</small></article>
    <article class="stat-card"><span>Lista de espera</span><strong>{{ $stats['waitlist'] }}</strong><small>clientes aguardando horário</small></article>
</div>

<div class="automation-grid">
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">MENSAGENS</p><h2>Fila de relacionamento</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Quando</th><th>Cliente</th><th>Tipo</th><th>Mensagem</th><th>Status</th><th>Ações</th></tr></thead><tbody>
@forelse($messages as $message)
<tr>
<td>{{ $message->scheduled_for->format('d/m H:i') }}</td>
<td><strong>{{ $message->client?->name ?? 'Cliente removido' }}</strong><small class="table-sub">{{ $message->recipient }}</small></td>
<td>{{ ['confirmation'=>'Confirmação','reminder_24h'=>'Lembrete 24h','reminder_2h'=>'Lembrete 2h','recovery'=>'Recuperação','birthday'=>'Aniversário','waitlist'=>'Lista de espera'][$message->type] ?? $message->type }}</td>
<td class="message-preview">{{ \Illuminate\Support\Str::limit($message->message, 110) }}</td>
<td><span class="badge message-{{ $message->status }}">{{ ['pending'=>'Pendente','sending'=>'Enviando','sent'=>'Enviada','failed'=>'Falhou','cancelled'=>'Cancelada'][$message->status] ?? $message->status }}</span>@if($message->error_message)<small class="table-sub error-text">{{ $message->error_message }}</small>@endif</td>
<td><div class="row-actions">
@if(in_array($message->status,['pending','failed'],true))<a target="_blank" rel="noopener" class="btn ghost small" href="{{ route('automation.messages.whatsapp',$message) }}">Abrir WhatsApp</a>@endif
@if(in_array($message->status,['pending','failed'],true))<form method="post" action="{{ route('automation.messages.sent',$message) }}">@csrf<button class="btn ghost small">Marcar enviada</button></form>@endif
@if(in_array($message->status,['failed','cancelled'],true))<form method="post" action="{{ route('automation.messages.retry',$message) }}">@csrf<button class="btn ghost small">Repetir</button></form>@endif
@if(in_array($message->status,['pending','failed'],true))<form method="post" action="{{ route('automation.messages.cancel',$message) }}">@csrf @method('PATCH')<button class="link-danger">Cancelar</button></form>@endif
</div></td>
</tr>
@empty<tr><td colspan="6"><div class="empty">Nenhuma mensagem gerada ainda.</div></td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $messages->links() }}</div>
</section>

<aside class="panel form-panel automation-settings">
<div class="panel-head"><div><p class="eyebrow">CONFIGURAÇÃO</p><h2>Regras automáticas</h2></div></div>
<form class="stack-form" method="post" action="{{ route('automation.settings.update') }}">@csrf @method('PUT')
<label class="check-row"><input type="checkbox" name="enabled" value="1" @checked($settings->enabled)> Automação ativa</label>
<label class="check-row"><input type="checkbox" name="confirmation_enabled" value="1" @checked($settings->confirmation_enabled)> Confirmação ao criar horário</label>
<label class="check-row"><input type="checkbox" name="reminder_24h_enabled" value="1" @checked($settings->reminder_24h_enabled)> Lembrete até 24h antes</label>
<label class="check-row"><input type="checkbox" name="reminder_2h_enabled" value="1" @checked($settings->reminder_2h_enabled)> Lembrete até 2h antes</label>
<label class="check-row"><input type="checkbox" name="recovery_enabled" value="1" @checked($settings->recovery_enabled)> Recuperação de retorno atrasado</label>
<label class="check-row"><input type="checkbox" name="birthday_enabled" value="1" @checked($settings->birthday_enabled)> Aniversário</label>
<label class="check-row"><input type="checkbox" name="waitlist_enabled" value="1" @checked($settings->waitlist_enabled)> Lista de espera</label>
<label>Cancelamento online até quantas horas antes<input type="number" min="0" max="168" name="client_cancel_min_hours" value="{{ old('client_cancel_min_hours',$settings->client_cancel_min_hours) }}" required></label>
<label>Modo de envio<select name="delivery_mode"><option value="manual" @selected($settings->delivery_mode==='manual')>Manual pelo WhatsApp</option><option value="webhook" @selected($settings->delivery_mode==='webhook')>Webhook automático</option></select></label>
<label>Webhook HTTPS<input name="webhook_url" value="{{ old('webhook_url',$settings->webhook_url) }}" placeholder="https://.../whatsapp"></label>
<label>Token do webhook<input type="password" name="webhook_token" autocomplete="new-password" placeholder="Deixe vazio para manter o atual"></label>
<details class="template-editor"><summary>Personalizar mensagens</summary>
<label>Confirmação<textarea rows="5" name="confirmation_template" placeholder="Use @{{cliente}}, @{{servico}}, @{{profissional}}, @{{data}}, @{{hora}}, @{{confirm_link}}, @{{cancel_link}}">{{ old('confirmation_template',$settings->confirmation_template) }}</textarea></label>
<label>Lembrete<textarea rows="5" name="reminder_template">{{ old('reminder_template',$settings->reminder_template) }}</textarea></label>
<label>Recuperação<textarea rows="4" name="recovery_template">{{ old('recovery_template',$settings->recovery_template) }}</textarea></label>
<label>Aniversário<textarea rows="4" name="birthday_template">{{ old('birthday_template',$settings->birthday_template) }}</textarea></label>
<label>Lista de espera<textarea rows="4" name="waitlist_template">{{ old('waitlist_template',$settings->waitlist_template) }}</textarea></label>
<small class="form-hint">Campos disponíveis variam por mensagem. Deixe vazio para usar os textos padrão do PRUMO.</small></details>
<button class="btn primary full">Salvar automação</button>
</form>
</aside>
</div>

<div class="automation-grid waitlist-section">
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">LISTA DE ESPERA</p><h2>Clientes aguardando vaga</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Serviço</th><th>Preferência</th><th>Período</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($waitlist as $entry)<tr><td><strong>{{ $entry->client->name }}</strong><small class="table-sub">{{ $entry->client->phone }}</small></td><td>{{ $entry->service->name }}</td><td>{{ $entry->professional?->name ?? 'Qualquer profissional' }}</td><td>{{ $entry->desired_from->format('d/m') }} → {{ $entry->desired_until->format('d/m') }}<small class="table-sub">{{ ['any'=>'qualquer horário','morning'=>'manhã','afternoon'=>'tarde','evening'=>'noite'][$entry->day_period] }}</small></td><td><span class="badge">{{ $entry->status==='waiting'?'Aguardando':'Contatado' }}</span></td><td><form method="post" action="{{ route('automation.waitlist.update',$entry) }}">@csrf @method('PATCH')<select name="status" onchange="this.form.submit()"><option value="waiting" @selected($entry->status==='waiting')>Aguardando</option><option value="contacted" @selected($entry->status==='contacted')>Contatado</option><option value="booked">Agendou</option><option value="cancelled">Cancelar</option></select></form></td></tr>
@empty<tr><td colspan="6"><div class="empty">Lista de espera vazia.</div></td></tr>@endforelse
</tbody></table></div>
</section>
<aside class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Adicionar à espera</h2></div></div>
<form class="stack-form" method="post" action="{{ route('automation.waitlist.store') }}">@csrf
<label>Cliente<select name="client_id" required><option value="">Escolha</option>@foreach($clients as $client)<option value="{{ $client->id }}">{{ $client->name }} · {{ $client->phone }}</option>@endforeach</select></label>
<label>Serviço<select name="service_id" required><option value="">Escolha</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select></label>
<label>Profissional<select name="professional_id"><option value="">Qualquer profissional</option>@foreach($professionals as $professional)<option value="{{ $professional->id }}">{{ $professional->name }}</option>@endforeach</select></label>
<div class="form-row"><label>De<input type="date" name="desired_from" min="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required></label><label>Até<input type="date" name="desired_until" min="{{ today()->toDateString() }}" value="{{ today()->addDays(7)->toDateString() }}" required></label></div>
<label>Período<select name="day_period"><option value="any">Qualquer horário</option><option value="morning">Manhã</option><option value="afternoon">Tarde</option><option value="evening">Noite</option></select></label>
<label>Observação<textarea name="notes" rows="2"></textarea></label><button class="btn primary full">Adicionar à lista</button>
</form></aside>
</div>
@endsection
