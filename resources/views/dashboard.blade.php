@extends('layouts.app')
@section('title', 'Visão geral | PRUMO')
@section('page-title', 'Visão geral')
@section('top-actions')<a href="{{ route('appointments.index') }}" class="btn primary">+ Novo agendamento</a>@endsection
@section('content')
<section class="welcome-strip"><div><span>Olá, {{ explode(' ', auth()->user()->name)[0] }}.</span><strong>Hoje é dia de manter tudo no prumo.</strong></div><a class="signal" href="{{ route('finance.index') }}"><i class="{{ $cashRegisterOpen ? '' : 'signal-off' }}"></i> {{ $cashRegisterOpen ? 'Caixa aberto' : 'Caixa fechado' }}</a></section>
<div class="stats-grid">
    <article class="stat-card"><span>Faturamento hoje</span><strong>R$ {{ number_format($revenue, 2, ',', '.') }}</strong><small>comandas + pacotes/clube</small></article>
    <article class="stat-card"><span>Agendamentos</span><strong>{{ $today->count() }}</strong><small>{{ $today->where('status','confirmed')->count() }} confirmados · {{ $today->where('status','in_service')->count() }} em atendimento</small></article>
    <article class="stat-card"><span>Comandas abertas</span><strong>{{ $openOrders }}</strong><small>aguardando fechamento</small></article>
    <article class="stat-card"><span>Comissões pendentes</span><strong>R$ {{ number_format($pendingCommission,2,',','.') }}</strong><small>controle financeiro da equipe</small></article>
</div>
<section class="panel business-intelligence">
    <div class="panel-head business-head"><div><p class="eyebrow">INTELIGÊNCIA DO NEGÓCIO</p><h2>Desempenho do mês</h2><small>Indicadores calculados com os dados que o PRUMO já registra na operação.</small></div><span class="trend-pill {{ $business['revenue_trend'] >= 0 ? 'positive' : 'negative' }}">{{ $business['revenue_trend'] >= 0 ? '+' : '' }}{{ number_format($business['revenue_trend'],1,',','.') }}% vs. período anterior</span></div>
    <div class="insight-kpis">
        <article><span>Ocupação da agenda</span><strong>{{ number_format($business['occupancy'],1,',','.') }}%</strong><small>{{ number_format($business['scheduled_hours'],1,',','.') }}h ocupadas de {{ number_format($business['capacity_hours'],1,',','.') }}h disponíveis</small><i><b style="width:{{ min(100,$business['occupancy']) }}%"></b></i></article>
        <article><span>Ticket médio</span><strong>R$ {{ number_format($business['ticket_average'],2,',','.') }}</strong><small>média das comandas fechadas no mês</small></article>
        <article><span>Retenção em 90 dias</span><strong>{{ number_format($business['retention_90d'],1,',','.') }}%</strong><small>{{ $business['repeat_clients_90d'] }} de {{ $business['served_clients_90d'] }} clientes voltaram</small></article>
        <article><span>Faltas</span><strong>{{ number_format($business['no_show_rate'],1,',','.') }}%</strong><small>cancelamentos: {{ number_format($business['cancellation_rate'],1,',','.') }}%</small></article>
    </div>
    <div class="business-detail-grid">
        <div class="revenue-chart"><div class="revenue-chart-head"><div><span>Faturamento do mês</span><strong>R$ {{ number_format($business['month_revenue'],2,',','.') }}</strong></div><div><span>Projeção</span><strong>R$ {{ number_format($business['projection'],2,',','.') }}</strong></div></div><div class="revenue-bars" aria-label="Faturamento dos últimos 14 dias">@foreach($business['revenue_series'] as $point)<div class="revenue-bar" title="{{ $point['label'] }} · R$ {{ number_format($point['value'],2,',','.') }}"><i style="height:{{ $point['percent'] }}%"></i><small>{{ $loop->iteration % 2 ? $point['label'] : '' }}</small></div>@endforeach</div></div>
        <div class="business-highlights">
            <article><span>Profissional em destaque</span><strong>{{ $business['top_professional']['name'] ?? 'Sem dados ainda' }}</strong>@if($business['top_professional'])<small>R$ {{ number_format($business['top_professional']['revenue'],2,',','.') }} em {{ $business['top_professional']['orders'] }} comanda(s)</small>@endif</article>
            <article><span>Serviço em destaque</span><strong>{{ $business['top_service']['name'] ?? 'Sem dados ainda' }}</strong>@if($business['top_service'])<small>R$ {{ number_format($business['top_service']['revenue'],2,',','.') }} faturados</small>@endif</article>
            <article><span>Horário mais procurado</span><strong>{{ $business['peak_hour'] ?? 'Sem dados ainda' }}</strong><small>com base nos últimos 90 dias</small></article>
            <article><span>Receita por cliente</span><strong>R$ {{ number_format($business['revenue_per_client_90d'],2,',','.') }}</strong><small>média dos últimos 90 dias</small></article>
        </div>
    </div>
</section>
<div class="dashboard-grid">
    <section class="panel"><div class="panel-head"><div><p class="eyebrow">AGENDA</p><h2>Hoje</h2></div><a href="{{ route('appointments.index') }}">Ver agenda →</a></div>
        <div class="timeline">
        @forelse($today as $appointment)
            <div class="timeline-item"><time>{{ $appointment->scheduled_at->format('H:i') }}</time><span class="timeline-dot status-{{ $appointment->status }}"></span><div><strong>{{ $appointment->client->name }}</strong><small>{{ $appointment->service->name }} · {{ $appointment->professional->name }}</small></div>
                @if($appointment->status==='in_service' && $appointment->order)<a class="badge order-status-open" href="{{ route('orders.show',$appointment->order) }}">Comanda →</a>@else<span class="badge status-{{ $appointment->status }}">{{ ['scheduled'=>'Agendado','confirmed'=>'Confirmado','in_service'=>'Em atendimento','completed'=>'Finalizado','cancelled'=>'Cancelado','no_show'=>'Faltou'][$appointment->status] }}</span>@endif
            </div>
        @empty <div class="empty">Nenhum atendimento hoje.</div> @endforelse
        </div>
    </section>
    <aside class="panel attention-panel"><div class="panel-head"><div><p class="eyebrow">ATENÇÃO</p><h2>Próximas ações</h2></div></div>
        <a class="attention-item" href="{{ route('orders.index',['status'=>'open']) }}"><span>01</span><div><strong>Comandas em aberto</strong><small>{{ $openOrders }} atendimento(s) ainda não finalizado(s).</small></div></a>
        <a class="attention-item" href="{{ route('products.index') }}"><span>02</span><div><strong>Estoque baixo</strong><small>{{ $lowStock }} produto(s) no mínimo ou abaixo dele.</small></div></a>
        <a class="attention-item" href="{{ route('finance.index') }}"><span>03</span><div><strong>Pendências financeiras</strong><small>{{ $overdueFinancial }} conta(s) vencida(s) aguardando baixa.</small></div></a>
        <a class="attention-item" href="{{ route('crm.index') }}"><span>04</span><div><strong>Clientes para recuperar</strong><small>{{ $returnDueClients }} cliente(s) passaram do ciclo estimado de retorno.</small></div></a>
        <a class="attention-item" href="{{ route('crm.index') }}"><span>05</span><div><strong>Aniversariantes</strong><small>{{ $birthdayClients }} cliente(s) fazem aniversário neste mês.</small></div></a>
        <a class="attention-item" href="{{ route('recurrence.index') }}"><span>06</span><div><strong>Clube da barbearia</strong><small>{{ $activeMemberships }} assinatura(s) com ciclo ativo.</small></div></a>
        <a class="attention-item" href="{{ route('automation.index') }}"><span>07</span><div><strong>Mensagens pendentes</strong><small>{{ $pendingMessages }} mensagem(ns) pronta(s) para envio · {{ $waitlistCount }} pessoa(s) na espera.</small></div></a>
        <a class="attention-item" href="{{ route('appointments.index') }}"><span>08</span><div><strong>Confirmações pendentes</strong><small>{{ $today->where('status','scheduled')->count() }} agendamento(s) aguardando confirmação.</small></div></a>
    </aside>
</div>
@endsection
