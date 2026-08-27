@extends('layouts.platform')
@section('title','Cobranças e mudanças de plano | PRUMO')
@section('page-title','Cobranças e mudanças de plano')
@section('content')
<div class="stats-grid">
<article class="stat-card"><span>Eventos</span><strong>{{ $metrics['total'] }}</strong><small>cobranças registradas</small></article>
<article class="stat-card"><span>Pendentes</span><strong>{{ $metrics['pending'] }}</strong><small>cobranças em acompanhamento</small></article>
<article class="stat-card"><span>Pagos</span><strong>{{ $metrics['paid'] }}</strong><small>confirmados</small></article>
<article class="stat-card"><span>Mudanças de plano</span><strong>{{ $metrics['plan_changes'] }}</strong><small>solicitações em análise</small></article>
</div>
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">COMERCIAL</p><h2>Solicitações de alteração de plano</h2><p>O pedido é criado pelo cliente e fica visível aqui para tratamento pela Administração PRUMO.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Atual</th><th>Solicitado</th><th>Solicitante</th><th>Data</th><th>Ação</th></tr></thead><tbody>
@forelse($planChangeRequests as $change)
<tr><td><strong>{{ $change->company?->name }}</strong></td><td>{{ $change->currentPlan?->name ?? '—' }}</td><td>{{ $change->requestedPlan?->name }}</td><td>{{ $change->requestedBy?->name ?? '—' }}</td><td>{{ $change->created_at->format('d/m/Y H:i') }}</td><td><a class="table-link" href="{{ route('platform.companies.show',$change->company_id) }}">abrir empresa →</a></td></tr>
@if($change->message)<tr class="table-note-row"><td colspan="6"><small><strong>Observação:</strong> {{ $change->message }}</small></td></tr>@endif
@empty<tr><td colspan="6"><div class="empty">Nenhuma solicitação de alteração pendente.</div></td></tr>@endforelse
</tbody></table></div>
</section>
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">ASSINATURAS</p><h2>Histórico de cobrança</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Tipo</th><th>Valor</th><th>Situação</th><th>Data</th></tr></thead><tbody>
@forelse($events as $event)
<tr><td>{{ $event->company?->name ?? 'Sem empresa' }}</td><td>{{ \App\Support\UiLabel::type($event->type) }}</td><td>{{ $event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—' }}</td><td>{{ \App\Support\UiLabel::status($event->status) }}</td><td>{{ ($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i') }}</td></tr>
@empty<tr><td colspan="5"><div class="empty">Nenhuma cobrança registrada.</div></td></tr>@endforelse
</tbody></table></div>
</section>
@endsection
