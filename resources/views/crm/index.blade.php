@extends('layouts.app')
@section('title', 'Relacionamento | PRUMO')
@section('page-title', 'Relacionamento com clientes')
@section('top-actions')<a href="{{ route('automation.index') }}" class="btn ghost">Mensagens automáticas</a><a href="{{ route('clients.index') }}" class="btn primary">Abrir clientes</a>@endsection
@section('content')
<div class="stats-grid crm-stats">
    <article class="stat-card"><span>Clientes ativos</span><strong>{{ $stats['active'] }}</strong><small>base apta para relacionamento</small></article>
    <article class="stat-card"><span>Precisam retornar</span><strong>{{ $stats['return_due'] }}</strong><small>ciclo estimado vencido</small></article>
    <article class="stat-card"><span>Aniversariantes</span><strong>{{ $stats['birthdays'] }}</strong><small>neste mês</small></article>
    <article class="stat-card"><span>Clientes fiéis</span><strong>{{ $stats['loyal'] }}</strong><small>6+ atendimentos recentes</small></article>
</div>
<div class="crm-grid">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">RETENÇÃO</p><h2>Hora de voltar</h2></div><a href="{{ route('clients.index',['filter'=>'return_due']) }}">Ver clientes →</a></div>
<div class="crm-list">@forelse($returnDue as $client) @php($i=$clientInsights[$client->id])
<a class="crm-client" href="{{ route('clients.show',$client) }}"><div class="avatar small">{{ strtoupper(substr($client->name,0,1)) }}</div><div><strong>{{ $client->name }}</strong><small>{{ $i['preferred_professional']?->name ?? 'Sem barbeiro definido' }} · última visita {{ $i['last_visit']?->format('d/m/Y') }}</small></div><span class="badge status-cancelled">{{ $i['days_overdue'] }}d atraso</span></a>
@empty<div class="empty">Nenhum cliente em atraso de retorno.</div>@endforelse</div></section>
<section class="panel"><div class="panel-head"><div><p class="eyebrow">RELACIONAMENTO</p><h2>Aniversariantes do mês</h2></div></div>
<div class="crm-list">@forelse($birthdays as $client)<a class="crm-client" href="{{ route('clients.show',$client) }}"><div class="avatar small">{{ strtoupper(substr($client->name,0,1)) }}</div><div><strong>{{ $client->name }}</strong><small>{{ $client->birth_date->format('d/m') }} · {{ $client->phone }}</small></div><span class="badge status-confirmed">Aniversário</span></a>@empty<div class="empty">Nenhum aniversário cadastrado neste mês.</div>@endforelse</div></section>
<section class="panel crm-wide"><div class="panel-head"><div><p class="eyebrow">VALOR</p><h2>Clientes fiéis</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Visitas</th><th>Gasto médio</th><th>Total histórico</th><th>Profissional preferido</th></tr></thead><tbody>@forelse($loyal as $client) @php($i=$clientInsights[$client->id])<tr><td><a href="{{ route('clients.show',$client) }}"><strong>{{ $client->name }}</strong></a></td><td>{{ $i['visit_count'] }}</td><td>R$ {{ number_format($i['average_ticket'],2,',','.') }}</td><td>R$ {{ number_format($i['total_spent'],2,',','.') }}</td><td>{{ $i['preferred_professional']?->name ?? '—' }}</td></tr>@empty<tr><td colspan="5"><div class="empty">A base ainda não possui clientes com 6 ou mais atendimentos.</div></td></tr>@endforelse</tbody></table></div>
</section>
</div>
@endsection
