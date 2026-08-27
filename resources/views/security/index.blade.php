@extends('layouts.app')
@section('title','Segurança | PRUMO')
@section('page-title','Segurança e histórico')
@section('content')
<div class="stats-grid">
    <article class="stat-card"><span>Usuários ativos</span><strong>{{ $users->where('active',true)->count() }}</strong><small>acessos da empresa</small></article>
    <article class="stat-card"><span>Falhas de acesso</span><strong>{{ $securityEvents->where('event','login_failed')->count() }}</strong><small>janela recente exibida</small></article>
    <article class="stat-card"><span>Alterações registradas</span><strong>{{ $auditLogs->count() }}</strong><small>últimas 80 ações</small></article>
</div>
<section class="panel mt-panel">
    <div class="panel-head"><div><p class="eyebrow">ACESSOS</p><h2>Último acesso da equipe</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Usuário</th><th>Perfil</th><th>Último acesso</th><th>Origem</th><th>Situação</th></tr></thead><tbody>@foreach($users as $user)<tr><td><strong>{{ $user->name }}</strong><small class="table-subtext">{{ $user->email }}</small></td><td>{{ \App\Support\UiLabel::role($user->role) }}</td><td>{{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Nunca registrado' }}</td><td>{{ $user->last_login_ip ?: '—' }}</td><td><span class="badge {{ $user->active?'status-confirmed':'status-cancelled' }}">{{ $user->active?'Ativo':'Inativo' }}</span></td></tr>@endforeach</tbody></table></div>
</section>
<div class="platform-grid mt-panel">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">ACESSOS</p><h2>Histórico de acessos</h2></div></div><div class="table-wrap"><table><thead><tr><th>Quando</th><th>Evento</th><th>E-mail</th><th>Origem</th></tr></thead><tbody>@forelse($securityEvents as $event)<tr><td>{{ $event->created_at?->format('d/m H:i') }}</td><td>{{ \App\Support\UiLabel::type($event->event) }}</td><td>{{ $event->email ?: '—' }}</td><td>{{ $event->ip_address ?: '—' }}</td></tr>@empty<tr><td colspan="4">Sem eventos registrados.</td></tr>@endforelse</tbody></table></div></section>
<section class="panel"><div class="panel-head"><div><p class="eyebrow">OPERAÇÃO</p><h2>Histórico de alterações</h2></div></div><div class="table-wrap"><table><thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Área</th></tr></thead><tbody>@forelse($auditLogs as $log)<tr><td>{{ $log->created_at?->format('d/m H:i') }}</td><td>{{ $log->user?->name ?? 'Sistema' }}</td><td>{{ $log->method }}</td><td>{{ $log->route_name ?: $log->path }}</td></tr>@empty<tr><td colspan="4">Sem alterações auditadas.</td></tr>@endforelse</tbody></table></div></section>
</div>
@endsection
