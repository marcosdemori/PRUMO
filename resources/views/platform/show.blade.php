@extends('layouts.platform')
@section('title',$company->name.' | PRUMO')
@section('page-title',$company->name)
@section('top-actions')<a class="btn ghost" href="{{ route('platform.dashboard') }}">← Empresas</a>@endsection
@section('content')
<div class="welcome-strip platform-company-access"><div><span>Agendamento público</span><strong>{{ url('/agendar/'.$company->slug) }}</strong><small>Código no aplicativo: <b>{{ $company->slug }}</b></small></div><div class="signal"><i></i>{{ $state['message'] }}</div></div>
@if($pendingPlanChange)
<div class="release-banner plan-request-banner"><span><x-icon name="spark" size="18"/></span><div><strong>Alteração de plano solicitada</strong><small>{{ $pendingPlanChange->currentPlan?->name ?? 'Plano atual' }} → {{ $pendingPlanChange->requestedPlan?->name }} por {{ $pendingPlanChange->requestedBy?->name ?? 'cliente' }}@if($pendingPlanChange->message) · {{ $pendingPlanChange->message }}@endif</small></div><b>REVISAR</b></div>
@endif
<div class="stats-grid">
    <article class="stat-card"><span>Plano</span><strong>{{ $company->subscription?->plan?->name ?? '—' }}</strong><small>{{ $company->subscription ? \App\Support\UiLabel::status($company->subscription->status) : 'Sem assinatura' }}</small></article>
    <article class="stat-card"><span>Profissionais</span><strong>{{ $usage['professionals'] }}</strong><small>limite {{ $company->subscription?->plan?->max_professionals ?? '∞' }}</small></article>
    <article class="stat-card"><span>Agendamentos no mês</span><strong>{{ $usage['monthly_appointments'] }}</strong><small>limite {{ $company->subscription?->plan?->max_monthly_appointments ?? '∞' }}</small></article>
    <article class="stat-card"><span>Implantação</span><strong>{{ $onboarding['percent'] }}%</strong><small>{{ $onboarding['done'] }}/{{ $onboarding['total'] }} etapas</small></article>
</div>
<div class="platform-grid">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">ASSINATURA</p><h2>Plano e acesso</h2></div></div>
<form class="stack-form" method="post" action="{{ route('platform.companies.subscription.update',$company) }}">@csrf @method('PUT')
<div class="form-row"><label>Plano<select name="saas_plan_id" required>@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($company->subscription?->saas_plan_id===$plan->id)>{{ $plan->name }} · R$ {{ number_format((float)$plan->monthly_price,2,',','.') }}</option>@endforeach</select></label><label>Situação<select name="status" required>@foreach(['trial'=>'Período de teste','active'=>'Ativo','past_due'=>'Pagamento pendente','suspended'=>'Suspenso','cancelled'=>'Cancelado'] as $value=>$label)<option value="{{ $value }}" @selected($company->subscription?->status===$value)>{{ $label }}</option>@endforeach</select></label></div>
<div class="form-row"><label>Fim do período de teste<input type="datetime-local" name="trial_ends_at" value="{{ $company->subscription?->trial_ends_at?->format('Y-m-d\\TH:i') }}"></label><label>Fim do período<input type="datetime-local" name="current_period_end" value="{{ $company->subscription?->current_period_end?->format('Y-m-d\\TH:i') }}"></label></div>
<label>Tolerância até<input type="datetime-local" name="grace_until" value="{{ $company->subscription?->grace_until?->format('Y-m-d\\TH:i') }}"></label>
<label>Notas internas<textarea name="manual_notes" rows="4">{{ $company->subscription?->manual_notes }}</textarea></label><button class="btn primary">Salvar assinatura</button>
</form>
<hr class="soft-divider">
<form method="post" action="{{ route('platform.companies.toggle',$company) }}">@csrf @method('PATCH')<input type="hidden" name="active" value="{{ $company->active ? 0 : 1 }}"><button class="btn {{ $company->active?'danger-soft':'ghost' }}">{{ $company->active?'Desativar empresa':'Reativar empresa' }}</button></form>
</section>
<aside class="panel"><div class="panel-head"><div><p class="eyebrow">IMPLANTAÇÃO</p><h2>Lista de verificação operacional</h2></div></div>
<div class="onboarding-list">@foreach(['profile'=>'Perfil público','branch'=>'Unidade criada','owner'=>'Responsável com acesso','professional'=>'Profissional cadastrado','service'=>'Serviço cadastrado','schedule'=>'Expediente configurado'] as $key=>$label)<div class="{{ $onboarding['items'][$key]?'done':'' }}"><span>{{ $onboarding['items'][$key]?'✓':'·' }}</span><strong>{{ $label }}</strong></div>@endforeach</div>
<div class="panel-head compact-head"><div><p class="eyebrow">RESPONSÁVEIS</p><h2>Acessos principais</h2></div></div>@forelse($owners as $owner)<div class="owner-row"><div class="avatar">{{ strtoupper(substr($owner->name,0,1)) }}</div><div><strong>{{ $owner->name }}</strong><small>{{ $owner->email }} · {{ \App\Support\UiLabel::role($owner->role) }}</small></div></div>@empty<div class="empty">Nenhum responsável ativo.</div>@endforelse
</aside>
</div>
<section class="panel mt-panel"><div class="panel-head"><div><p class="eyebrow">HISTÓRICO</p><h2>Últimas ações da administração</h2></div></div><div class="table-wrap"><table><thead><tr><th>Data</th><th>Ação</th><th>Administrador</th><th>Detalhes</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at?->format('d/m/Y H:i') }}</td><td><strong>{{ \App\Support\UiLabel::auditAction($log->action) }}</strong></td><td>{{ $log->admin?->user?->name ?? 'Sistema' }}</td><td><small>{{ $log->metadata ? json_encode($log->metadata, JSON_UNESCAPED_UNICODE) : '—' }}</small></td></tr>@empty<tr><td colspan="4"><div class="empty">Nenhuma ação registrada ainda.</div></td></tr>@endforelse</tbody></table></div></section>
@endsection
