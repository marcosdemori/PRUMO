@extends('layouts.app')
@section('title','Privacidade | PRUMO')
@section('page-title','Privacidade e dados')
@section('content')
<div class="stats-grid">
    <article class="stat-card"><span>Solicitações registradas</span><strong>{{ $requests->count() }}</strong><small>últimas 50 operações</small></article>
    <article class="stat-card"><span>Exportações</span><strong>{{ $requests->where('type','export')->count() }}</strong><small>dados entregues ao cliente</small></article>
    <article class="stat-card"><span>Anonimizações</span><strong>{{ $requests->where('type','anonymize')->where('status','completed')->count() }}</strong><small>dados pessoais removidos com histórico preservado</small></article>
</div>
<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">PRIVACIDADE</p><h2>Operações sobre dados do cliente</h2></div></div>
    <p class="muted">A exportação e a anonimização são executadas a partir da ficha do cliente. A anonimização remove dados pessoais diretos, fotos privadas e informações de relacionamento, mas preserva registros financeiros e operacionais necessários para integridade histórica. Agendamentos futuros e comandas abertas precisam ser resolvidos antes.</p>
    <a class="btn primary" href="{{ route('clients.index') }}">Abrir clientes</a>
</section>
<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">HISTÓRICO</p><h2>Histórico de solicitações</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Quando</th><th>Cliente</th><th>Operação</th><th>Situação</th><th>Responsável</th><th>Observação</th></tr></thead><tbody>
    @forelse($requests as $item)<tr><td>{{ $item->created_at?->format('d/m/Y H:i') }}</td><td>{{ $item->client?->name ?? 'Cliente removido' }}</td><td>{{ $item->type==='export'?'Exportação':'Anonimização' }}</td><td><span class="badge {{ $item->status==='completed'?'status-confirmed':'status-cancelled' }}">{{ \App\Support\UiLabel::status($item->status) }}</span></td><td>{{ $item->requestedBy?->name ?? 'Sistema' }}</td><td>{{ $item->notes ?: '—' }}</td></tr>@empty<tr><td colspan="6">Nenhuma solicitação registrada.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
