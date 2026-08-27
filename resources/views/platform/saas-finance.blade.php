@extends('layouts.platform')
@section('title','Financeiro de assinaturas')
@section('page-title','Financeiro de assinaturas')
@section('content')
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">COBRANÇA</p><h2>Financeiro de assinaturas PRUMO</h2><p>Faturas, renovação automática e integração com o Mercado Pago em um único lugar.</p></div></div>
    <div class="stats-grid">
        <article class="stat-card"><span>Pagas</span><strong>{{ $summary['paid'] }}</strong><small>faturas confirmadas</small></article>
        <article class="stat-card"><span>Pendentes</span><strong>{{ $summary['pending'] }}</strong><small>a vencer</small></article>
        <article class="stat-card"><span>Vencidas</span><strong>{{ $summary['overdue'] }}</strong><small>exigem atenção</small></article>
        <article class="stat-card"><span>Automáticas</span><strong>{{ $summary['recurring'] }}</strong><small>renovações autorizadas</small></article>
    </div>
</section>

<form method="post" action="{{ route('platform.finance.settings.update') }}" class="mt-panel">
@csrf @method('PUT')
<div class="platform-grid saas-billing-config-grid">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">MERCADO PAGO</p><h2>Integração de cobrança</h2><p>Os dados salvos aqui têm prioridade sobre a configuração do servidor. Campos vazios preservam o valor atual.</p></div><span class="badge {{ $billingSettings['access_token_configured'] && $billingSettings['webhook_secret_configured'] ? 'status-confirmed' : 'status-scheduled' }}">{{ $billingSettings['access_token_configured'] && $billingSettings['webhook_secret_configured'] ? 'Configurada' : 'Incompleta' }}</span></div>
        <div class="stack-form">
            <label class="check"><input type="checkbox" name="mercadopago_enabled" value="1" @checked(old('mercadopago_enabled',$billingSettings['mercadopago_enabled']))><span>Ativar pagamentos online das assinaturas</span></label>
            <label class="check"><input type="checkbox" name="recurring_enabled" value="1" @checked(old('recurring_enabled',$billingSettings['recurring_enabled']))><span>Permitir novas renovações automáticas</span></label>
            <p class="billing-help">Desativar novas renovações não cancela contratos recorrentes já autorizados. Confirmações e pagamentos existentes continuam sendo processados com segurança.</p>

            <label>Chave de acesso
                <input type="password" name="mercadopago_access_token" autocomplete="new-password" placeholder="{{ $billingSettings['access_token_hint'] }}">
                <small>Origem atual: {{ $billingSettings['access_token_source'] }}.</small>
            </label>
            @if($storedSettings?->mercadopago_access_token)
            <label class="check billing-clear"><input type="checkbox" name="clear_access_token" value="1"><span>Remover chave salva no painel e usar a configuração do servidor</span></label>
            @endif

            <label>Chave de confirmação
                <input type="password" name="mercadopago_webhook_secret" autocomplete="new-password" placeholder="{{ $billingSettings['webhook_secret_configured'] ? '••••••••••••' : 'Informe a chave de confirmação configurada no Mercado Pago' }}">
                <small>Origem atual: {{ $billingSettings['webhook_secret_source'] }}.</small>
            </label>
            @if($storedSettings?->mercadopago_webhook_secret)
            <label class="check billing-clear"><input type="checkbox" name="clear_webhook_secret" value="1"><span>Remover chave salva no painel e usar a configuração do servidor</span></label>
            @endif

            <label>Endereço de confirmação automática
                <div class="readonly-copy"><input value="{{ $webhookUrl }}" readonly><button class="btn ghost" type="button" onclick="navigator.clipboard?.writeText('{{ $webhookUrl }}')">Copiar</button></div>
                <small>Cadastre este endereço no Mercado Pago para receber confirmações de pagamentos e renovações.</small>
            </label>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">REGRAS</p><h2>Ciclo de cobrança</h2><p>Esses valores passam a controlar a cobrança automática. A configuração do servidor continua sendo usada enquanto não houver dados salvos no painel.</p></div></div>
        <div class="stack-form">
            <label>Gerar fatura antes do vencimento
                <div class="input-suffix"><input type="number" name="invoice_lead_days" min="1" max="30" required value="{{ old('invoice_lead_days',$billingSettings['invoice_lead_days']) }}"><span>dias</span></div>
            </label>
            <label>Tolerância após vencimento
                <div class="input-suffix"><input type="number" name="grace_days" min="1" max="60" required value="{{ old('grace_days',$billingSettings['grace_days']) }}"><span>dias</span></div>
            </label>
            <label>Tempo máximo para validar uma confirmação
                <div class="input-suffix"><input type="number" name="webhook_tolerance_seconds" min="30" max="3600" required value="{{ old('webhook_tolerance_seconds',$billingSettings['webhook_tolerance_seconds']) }}"><span>segundos</span></div>
            </label>
            <div class="billing-rule-preview">
                <div><span>Fatura</span><strong>{{ $billingSettings['invoice_lead_days'] }} dias antes</strong></div>
                <div><span>Inadimplência</span><strong>{{ $billingSettings['grace_days'] }} dias de tolerância</strong></div>
                <div><span>Renovação</span><strong>{{ $billingSettings['recurring_enabled'] ? 'Disponível' : 'Novas autorizações bloqueadas' }}</strong></div>
            </div>
            <label>Confirme sua senha<input type="password" name="current_password" required autocomplete="current-password" placeholder="Senha atual do administrador"></label>
            <small class="billing-help">Obrigatório para alterar credenciais ou regras de cobrança sensíveis.</small>
            <button class="btn primary" type="submit">Salvar configuração</button>
        </div>
    </section>
</div>
</form>

<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">CONFERÊNCIA</p><h2>Situação da cobrança</h2><p>Acompanhe se pagamentos e renovações estão funcionando corretamente.</p></div><div class="billing-actions"><form method="post" action="{{ route('platform.finance.mercadopago.test') }}">@csrf<button class="btn ghost">Testar Mercado Pago</button></form><form method="post" action="{{ route('platform.finance.monitor.run') }}">@csrf<button class="btn ghost">Processar cobranças agora</button></form></div></div>
    <div class="billing-health-grid">
        <article class="billing-health-card"><span>Acesso ao Mercado Pago</span><strong>{{ $billingSettings['access_token_configured'] ? 'Pronta' : 'Pendente' }}</strong><small>{{ $billingSettings['access_token_source'] }}</small><i class="health-dot {{ $billingSettings['access_token_configured'] ? 'ok' : 'warn' }}"></i></article>
        <article class="billing-health-card"><span>Confirmações automáticas</span><strong>{{ $webhookRouteReady && $billingSettings['webhook_secret_configured'] ? 'Pronto localmente' : 'Incompleto' }}</strong><small>{{ $billingSettings['webhook_secret_source'] }}</small><i class="health-dot {{ $webhookRouteReady && $billingSettings['webhook_secret_configured'] ? 'ok' : 'warn' }}"></i></article>
        <article class="billing-health-card"><span>Último teste</span><strong>{{ $storedSettings?->last_connection_test_at?->format('d/m H:i') ?? 'Nunca' }}</strong><small>{{ $storedSettings?->last_connection_test_message ?: 'Use “Testar Mercado Pago”.' }}</small><i class="health-dot {{ $storedSettings?->last_connection_test_status === 'ok' ? 'ok' : ($storedSettings?->last_connection_test_status === 'error' ? 'error' : 'muted') }}"></i></article>
        <article class="billing-health-card"><span>Última confirmação recebida</span><strong>{{ $lastWebhook?->created_at?->format('d/m H:i') ?? 'Nunca recebido' }}</strong><small>{{ $lastWebhook ? (($lastWebhook->event_type ?: 'evento').' · '.\App\Support\UiLabel::status($lastWebhook->status)) : 'Aguardando confirmação do Mercado Pago.' }}</small><i class="health-dot {{ $lastWebhook?->status === 'processed' ? 'ok' : ($lastWebhook && in_array($lastWebhook->status,['error','rejected']) ? 'error' : 'muted') }}"></i></article>
        <article class="billing-health-card"><span>Última cobrança</span><strong>{{ $lastBilling?->occurred_at?->format('d/m H:i') ?? 'Sem movimentação' }}</strong><small>{{ $lastBilling ? (\App\Support\UiLabel::type($lastBilling->type).' · '.\App\Support\UiLabel::status($lastBilling->status)) : 'Nenhum evento financeiro registrado.' }}</small><i class="health-dot {{ $lastBilling?->status === 'paid' ? 'ok' : ($lastBilling?->status === 'failed' ? 'error' : 'muted') }}"></i></article>
        <article class="billing-health-card"><span>Último processamento</span><strong>{{ $storedSettings?->last_monitor_run_at?->format('d/m H:i') ?? 'Ainda não registrado' }}</strong><small>@if($storedSettings?->last_monitor_summary){{ ($storedSettings->last_monitor_summary['invoices_created'] ?? 0) }} fatura(s), {{ ($storedSettings->last_monitor_summary['past_due'] ?? 0) }} vencida(s), {{ ($storedSettings->last_monitor_summary['suspended'] ?? 0) }} suspensa(s)@elseO processamento automático é executado diariamente às 07:00.@endif</small><i class="health-dot {{ $storedSettings?->last_monitor_status === 'ok' ? 'ok' : ($storedSettings?->last_monitor_status === 'error' ? 'error' : 'muted') }}"></i></article>
        <article class="billing-health-card"><span>Recorrências</span><strong>{{ $summary['recurring'] }}</strong><small>assinatura(s) automática(s) autorizada(s)</small><i class="health-dot {{ $summary['recurring'] > 0 ? 'ok' : 'muted' }}"></i></article>
        <article class="billing-health-card"><span>Falhas em 7 dias</span><strong>{{ $recentFailures->count() }}</strong><small>{{ $recentFailures->isEmpty() ? 'Nenhuma falha recente de confirmação.' : 'Veja os eventos abaixo.' }}</small><i class="health-dot {{ $recentFailures->isEmpty() ? 'ok' : 'error' }}"></i></article>
    </div>
    @if($recentFailures->isNotEmpty())
    <div class="billing-failures"><strong>Falhas recentes</strong>@foreach($recentFailures as $failure)<div><span>{{ $failure->created_at?->format('d/m/Y H:i') }} · {{ $failure->event_type ?: 'evento' }}</span><small>{{ $failure->error ?: \App\Support\UiLabel::status($failure->status) }}</small></div>@endforeach</div>
    @endif
</section>

<section class="panel mt-panel" id="planos-financeiro">
    <div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Regra comercial ativa</h2><p>Esta tela apenas consulta os planos existentes. A edição continua centralizada em “Empresas e planos”, evitando regras duplicadas.</p></div><a class="btn ghost" href="{{ route('platform.dashboard') }}#planos-saas">Gerenciar planos</a></div>
    <div class="table-wrap"><table><thead><tr><th>Plano</th><th>Mensalidade</th><th>Teste</th><th>Unidades</th><th>Profissionais</th><th>Agend./mês</th><th>Situação</th></tr></thead><tbody>
    @foreach($plans as $plan)<tr><td><strong>{{ $plan->name }}</strong></td><td>R$ {{ number_format((float)$plan->monthly_price,2,',','.') }}</td><td>{{ $plan->trial_days }} dias</td><td>{{ $plan->max_branches ?? '∞' }}</td><td>{{ $plan->max_professionals ?? '∞' }}</td><td>{{ $plan->max_monthly_appointments ?? '∞' }}</td><td><span class="badge {{ $plan->active ? 'status-confirmed' : 'status-cancelled' }}">{{ $plan->active ? 'Ativo' : 'Inativo' }}</span></td></tr>@endforeach
    </tbody></table></div>
</section>

<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">FATURAS</p><h2>Movimentação recente</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Plano</th><th>Período</th><th>Vencimento</th><th>Valor</th><th>Origem</th><th>Situação</th></tr></thead><tbody>
    @forelse($invoices as $invoice)
        <tr>
            <td>{{ $invoice->company?->name ?? 'Empresa removida' }}</td>
            <td>{{ $invoice->plan?->name ?? '—' }}</td>
            <td>{{ $invoice->period_start?->format('d/m/Y') ?? '—' }} → {{ $invoice->period_end?->format('d/m/Y') ?? '—' }}</td>
            <td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
            <td>R$ {{ number_format((float)$invoice->amount,2,',','.') }}</td>
            <td>{{ $invoice->gateway === 'mercadopago_subscription' ? 'Renovação automática' : ($invoice->gateway === 'mercadopago' ? 'Pagamento online' : 'Manual') }}</td>
            <td>{{ \App\Support\UiLabel::status($invoice->status) }}</td>
        </tr>
    @empty<tr><td colspan="7"><div class="empty">Nenhuma fatura registrada.</div></td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
