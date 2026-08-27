@extends('layouts.app')
@section('title', 'Clientes | PRUMO')
@section('page-title', 'Clientes')
@section('top-actions')
@prumoPermission('crm.view')
<a href="{{ route('crm.index') }}" class="btn ghost">Relacionamento e retornos</a>
@endprumoPermission
@endsection
@section('content')
<div class="client-toolbar panel">
    <form class="client-search" method="get" action="{{ route('clients.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Buscar por nome, telefone ou e-mail">
        <select name="filter">
            <option value="">Clientes ativos</option>
            <option value="birthday" @selected($filter==='birthday')>Aniversariantes do mês</option>
            <option value="return_due" @selected($filter==='return_due')>Retorno em atraso</option>
            <option value="loyal" @selected($filter==='loyal')>Clientes fiéis</option>
            <option value="inactive" @selected($filter==='inactive')>Inativos</option>
        </select>
        <button class="btn ghost">Filtrar</button>
        @if($search || $filter)<a class="btn ghost" href="{{ route('clients.index') }}">Limpar</a>@endif
    </form>
</div>
<div class="split-layout">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">BASE</p><h2>{{ $clients->total() }} clientes</h2></div></div>
<div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Última visita</th><th>Retorno</th><th>Preferência</th><th>Gasto médio</th></tr></thead><tbody>
@forelse($clients as $client)
@php($insight = $clientInsights[$client->id] ?? [])
<tr class="clickable-row" onclick="window.location='{{ route('clients.show',$client) }}'">
<td><a href="{{ route('clients.show',$client) }}"><strong>{{ $client->name }}</strong><small class="table-sub">{{ $client->phone }}</small></a></td>
<td>{{ ($insight['last_visit'] ?? null)?->format('d/m/Y') ?? 'Primeira visita' }}<small class="table-sub">{{ $insight['visit_count'] ?? 0 }} atendimento(s)</small></td>
<td>
@if(($insight['days_overdue'] ?? 0)>0)<span class="badge status-cancelled">{{ $insight['days_overdue'] }}d em atraso</span>
@elseif($insight['next_return'] ?? null)<span class="badge status-confirmed">{{ $insight['next_return']->format('d/m') }}</span>
@else<span class="badge">Sem padrão ainda</span>@endif
</td>
<td>{{ ($insight['preferred_professional'] ?? null)?->name ?? '—' }}</td>
<td>R$ {{ number_format($insight['average_ticket'] ?? 0,2,',','.') }}</td>
</tr>
@empty<tr><td colspan="5"><div class="empty">Nenhum cliente encontrado.</div></td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $clients->links() }}</div></section>
@prumoPermission('clients.manage')<aside class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Cliente</h2></div></div><form class="stack-form" method="post" action="{{ route('clients.store') }}">@csrf<label>Nome<input name="name" required value="{{ old('name') }}"></label><label>Telefone<input name="phone" required value="{{ old('phone') }}" placeholder="(28) 99999-9999"></label><label>E-mail<input name="email" type="email" value="{{ old('email') }}"></label><label>Nascimento<input name="birth_date" type="date" value="{{ old('birth_date') }}"></label><label>Observações iniciais<textarea name="notes" rows="3">{{ old('notes') }}</textarea></label><label class="check-row"><input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in'))> Autoriza mensagens de relacionamento e aniversário</label><button class="btn primary full">Cadastrar e abrir ficha</button></form></aside>@endprumoPermission</div>
@endsection
