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
