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
<td>{{ ['confirmation'=>'Confirmação','reminder_24h'=>'Lembrete 24h','reminder_2h'=>'Lembrete 2h','recovery'=>'Recuperação','birthday'=>'Aniversário','waitlist'=>'Lista de espera','conversation'=>'Atendimento'][$message->type] ?? $message->type }}</td>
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
<label class="check-row"><input type="checkbox" name="conversation_enabled" value="1" @checked($settings->conversation_enabled)> Atendimento automático pelo WhatsApp</label>
<div class="conversation-setup"><strong>Agendamento por conversa</strong><small>O PRUMO entende serviço, profissional, data e horário e usa a mesma agenda do sistema para confirmar a reserva.</small><label>Chave de entrada<input type="password" name="conversation_token" autocomplete="new-password" minlength="16" placeholder="Deixe vazio para manter a atual"><small class="form-hint">Use uma chave longa e exclusiva. Ela protege o recebimento de mensagens.</small></label><div class="conversation-endpoint"><span>Endereço para receber mensagens</span><code>{{ route('automation.inbound',['company'=>auth()->user()->company->slug]) }}</code><small>Envie <b>message_id</b>, <b>phone</b> e <b>text</b> em JSON e a chave no cabeçalho <b>X-Prumo-Token</b>.</small></div></div>
<label>Cancelamento online até quantas horas antes<input type="number" min="0" max="168" name="client_cancel_min_hours" value="{{ old('client_cancel_min_hours',$settings->client_cancel_min_hours) }}" required></label>
<label>Modo de envio<select name="delivery_mode" data-delivery-mode><option value="manual" @selected($settings->delivery_mode==='manual')>Manual pelo WhatsApp</option><option value="webhook" @selected($settings->delivery_mode==='webhook')>Automático por conexão</option></select></label>
<div data-connection-settings>
<label>Tipo de conexão<select name="connector_type" data-connector-type><option value="standard_webhook" @selected($settings->connector_type==='standard_webhook')>Webhook padrão</option><option value="http_api" @selected($settings->connector_type==='http_api')>API HTTP configurável</option><option value="official_api" @selected($settings->connector_type==='official_api')>API oficial</option></select></label>
<label>URL HTTPS da conexão<input name="webhook_url" value="{{ old('webhook_url',$settings->webhook_url ?: ($settings->connector_type==='official_api' ? 'https://graph.facebook.com' : '')) }}" placeholder="https://servidor.com/api"></label>
<label>Token de acesso<input type="password" name="webhook_token" autocomplete="new-password" placeholder="Deixe vazio para manter o atual"></label>

<div data-connector-panel="http_api">
<div class="form-row"><label>Autenticação<select name="api_auth_type"><option value="bearer" @selected($settings->api_auth_type==='bearer')>Bearer Token</option><option value="header" @selected($settings->api_auth_type==='header')>Cabeçalho personalizado</option><option value="none" @selected($settings->api_auth_type==='none')>Sem autenticação</option></select></label><label>Nome do cabeçalho<input name="api_auth_header" value="{{ old('api_auth_header',$settings->api_auth_header) }}" placeholder="X-API-Key"></label></div>
<div class="form-row"><label>Identificador da instância<input name="api_instance_id" value="{{ old('api_instance_id',$settings->api_instance_id) }}"></label><label>Campo da instância<input name="api_instance_field" value="{{ old('api_instance_field',$settings->api_instance_field) }}" placeholder="instance"></label></div>
<div class="form-row"><label>Rota de envio<input name="api_send_path" value="{{ old('api_send_path',$settings->api_send_path) }}" placeholder="Deixe vazio para usar a URL"></label><label>Rota de status<input name="api_status_path" value="{{ old('api_status_path',$settings->api_status_path) }}" placeholder="status"></label></div>
<div class="form-row"><label>Campo do telefone<input name="api_phone_field" value="{{ old('api_phone_field',$settings->api_phone_field ?: 'number') }}"></label><label>Campo da mensagem<input name="api_message_field" value="{{ old('api_message_field',$settings->api_message_field ?: 'body') }}"></label></div>
<label>Campo da referência única<input name="api_reference_field" value="{{ old('api_reference_field',$settings->api_reference_field ?: 'externalKey') }}"><small class="form-hint">O valor enviado será prumo-ID e evita duplicidade.</small></label>
</div>

<div data-connector-panel="official_api">
<div class="form-row"><label>Identificador do número<input name="official_phone_number_id" value="{{ old('official_phone_number_id',$settings->official_phone_number_id) }}" inputmode="numeric"></label><label>Versão da API<input name="official_api_version" value="{{ old('official_api_version',$settings->official_api_version ?: 'v23.0') }}"></label></div>
<label>Idioma dos modelos<input name="official_template_language" value="{{ old('official_template_language',$settings->official_template_language ?: 'pt_BR') }}"></label>
<details class="template-editor"><summary>Modelos aprovados para mensagens iniciadas pela empresa</summary>
@foreach(['confirmation'=>'Confirmação','reminder_24h'=>'Lembrete 24h','reminder_2h'=>'Lembrete 2h','recovery'=>'Recuperação','birthday'=>'Aniversário','waitlist'=>'Lista de espera'] as $type=>$label)
<label>{{ $label }}<input name="official_templates[{{ $type }}]" value="{{ old('official_templates.'.$type,$settings->official_templates[$type] ?? '') }}" placeholder="nome_do_modelo_aprovado"></label>
@endforeach
<small class="form-hint">Cada modelo deve possuir um parâmetro no corpo; o PRUMO envia a mensagem renderizada nesse parâmetro. Sem modelo, será enviado texto livre, sujeito à janela de atendimento.</small>
</details>
</div>
<small class="form-hint" data-connector-panel="standard_webhook">Formato fixo e documentado do PRUMO para integrações e adaptadores externos.</small>
</div>
<details class="template-editor"><summary>Personalizar mensagens</summary>
<label>Confirmação<textarea rows="5" name="confirmation_template" placeholder="Use @{{cliente}}, @{{servico}}, @{{profissional}}, @{{data}}, @{{hora}}, @{{confirm_link}}, @{{cancel_link}}">{{ old('confirmation_template',$settings->confirmation_template) }}</textarea></label>
<label>Lembrete<textarea rows="5" name="reminder_template">{{ old('reminder_template',$settings->reminder_template) }}</textarea></label>
<label>Recuperação<textarea rows="4" name="recovery_template">{{ old('recovery_template',$settings->recovery_template) }}</textarea></label>
<label>Aniversário<textarea rows="4" name="birthday_template">{{ old('birthday_template',$settings->birthday_template) }}</textarea></label>
<label>Lista de espera<textarea rows="4" name="waitlist_template">{{ old('waitlist_template',$settings->waitlist_template) }}</textarea></label>
<small class="form-hint">Campos disponíveis variam por mensagem. Deixe vazio para usar os textos padrão do PRUMO.</small></details>
<button class="btn primary full">Salvar automação</button>
</form>
@if($settings->delivery_mode==='webhook')<form method="post" action="{{ route('automation.connection.test') }}" class="connection-test-form">@csrf<button class="btn ghost full">Testar conexão salva</button></form>@endif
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

@push('scripts')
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
@endpush
