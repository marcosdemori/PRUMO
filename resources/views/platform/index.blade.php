@extends('layouts.platform')
@section('title','Administração | PRUMO')
@section('page-title','Empresas e planos')
@section('content')
<div class="stats-grid">
    <article class="stat-card"><span>Empresas</span><strong>{{ $metrics['companies'] }}</strong><small>barbearias cadastradas</small></article>
    <article class="stat-card"><span>Ativas / em teste</span><strong>{{ $metrics['active'] }}</strong><small>{{ $metrics['trial'] }} em avaliação</small></article>
    <article class="stat-card"><span>Exigem atenção</span><strong>{{ $metrics['attention'] }}</strong><small>inadimplentes ou suspensas</small></article>
    <article class="stat-card"><span>Receita mensal recorrente</span><strong>R$ {{ number_format($metrics['mrr'],2,',','.') }}</strong><small>assinaturas ativas</small></article>
</div>

<div class="platform-grid">
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">CARTEIRA</p><h2>Barbearias</h2></div><form class="platform-filter" method="get"><input name="q" value="{{ request('q') }}" placeholder="Buscar nome ou identificador"><select name="status"><option value="">Todas as situações</option>@foreach(['trial'=>'Período de teste','active'=>'Ativo','past_due'=>'Pendente','suspended'=>'Suspenso','cancelled'=>'Cancelado'] as $value=>$label)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $label }}</option>@endforeach</select><button class="btn ghost">Filtrar</button></form></div>
    <div class="table-wrap platform-company-table-wrap"><table class="platform-company-table"><thead><tr><th>Empresa</th><th>Plano</th><th>Situação</th><th>Uso</th><th>Implantação</th><th></th></tr></thead><tbody>
    @forelse($companies as $company)
        @php($u=$usage[$company->id] ?? [])
        <tr><td data-label="Empresa"><strong>{{ $company->name }}</strong><small class="table-subtext">Código no aplicativo: {{ $company->slug }}</small></td><td data-label="Plano">{{ $company->subscription?->plan?->name ?? 'Sem plano' }}</td><td data-label="Situação"><span class="badge saas-status-{{ $company->subscription?->status ?? 'missing' }}">{{ $company->subscription ? \App\Support\UiLabel::status($company->subscription->status) : 'Sem assinatura' }}</span>@if(!$company->active)<small class="table-subtext text-negative">empresa desativada</small>@endif</td><td data-label="Uso"><small>{{ $u['professionals'] ?? 0 }} prof. · {{ $u['monthly_appointments'] ?? 0 }} agend./mês</small></td><td data-label="Implantação"><small>{{ $company->branches_count }} unidade(s)</small></td><td data-label="Ações"><a class="table-link" href="{{ route('platform.companies.show',$company) }}">gerenciar →</a></td></tr>
    @empty<tr class="platform-empty-row"><td colspan="6"><div class="empty">Nenhuma empresa encontrada.</div></td></tr>@endforelse
    </tbody></table></div>
</section>

<aside class="panel">
    <div class="panel-head"><div><p class="eyebrow">IMPLANTAÇÃO</p><h2>Nova barbearia</h2></div></div>
    <form class="stack-form" method="post" action="{{ route('platform.companies.store') }}">@csrf
        <label>Nome da barbearia<input name="name" value="{{ old('name') }}" required maxlength="140"></label>
        <label>Código de identificação<input name="slug" value="{{ old('slug') }}" placeholder="deixe vazio para gerar automaticamente"></label>
        <label>Unidade inicial<input name="branch_name" value="{{ old('branch_name','Unidade Principal') }}" required></label>
        <div class="form-row"><label>Responsável<input name="owner_name" value="{{ old('owner_name') }}" required></label><label>E-mail<input type="email" name="owner_email" value="{{ old('owner_email') }}" required></label></div>
        <label>Senha inicial<input type="password" name="owner_password" minlength="12" required autocomplete="new-password"></label>
        <div class="form-row"><label>Plano<select name="saas_plan_id" required>@foreach($plans->where('active',true) as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} · R$ {{ number_format((float)$plan->monthly_price,2,',','.') }}</option>@endforeach</select></label><label>Início<select name="start_as"><option value="trial">Período de teste</option><option value="active">Ativo</option></select></label></div>
        <button class="btn primary">Criar barbearia</button>
    </form>
</aside>
</div>

<section class="panel mt-panel" id="planos-saas">
<div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Planos de assinatura</h2></div></div>
<div class="plan-admin-grid">
@foreach($plans as $plan)
<form class="plan-admin-card" method="post" action="{{ route('platform.plans.update',$plan) }}">@csrf @method('PUT')
    <input name="name" value="{{ $plan->name }}" required><label>Código interno<input name="slug" value="{{ $plan->slug }}" required></label>
    <textarea name="description" rows="2" placeholder="Descrição">{{ $plan->description }}</textarea>
    <div class="form-row"><label>Mensalidade<input type="number" name="monthly_price" step="0.01" min="0" value="{{ $plan->monthly_price }}"></label><label>Período de teste (dias)<input type="number" name="trial_days" min="0" max="90" value="{{ $plan->trial_days }}"></label></div>
    <div class="plan-limits"><label>Unidades<input type="number" name="max_branches" min="1" value="{{ $plan->max_branches }}" placeholder="∞"></label><label>Usuários<input type="number" name="max_users" min="1" value="{{ $plan->max_users }}" placeholder="∞"></label><label>Profissionais<input type="number" name="max_professionals" min="1" value="{{ $plan->max_professionals }}" placeholder="∞"></label><label>Agend./mês<input type="number" name="max_monthly_appointments" min="1" value="{{ $plan->max_monthly_appointments }}" placeholder="∞"></label></div>
    <input type="hidden" name="sort_order" value="{{ $plan->sort_order }}"><label class="check"><input type="checkbox" name="active" value="1" @checked($plan->active)><span>Disponível para novas assinaturas</span></label><button class="btn ghost">Salvar plano</button>
</form>
@endforeach
<form class="plan-admin-card new-plan" method="post" action="{{ route('platform.plans.store') }}">@csrf
    <strong>Novo plano</strong><input name="name" placeholder="Nome" required><input name="slug" placeholder="Código interno" required><textarea name="description" rows="2" placeholder="Descrição"></textarea>
    <div class="form-row"><label>Mensalidade<input type="number" name="monthly_price" min="0" step="0.01" value="0"></label><label>Período de teste<input type="number" name="trial_days" min="0" max="90" value="7"></label></div>
    <div class="plan-limits"><label>Unidades<input name="max_branches" type="number" min="1"></label><label>Usuários<input name="max_users" type="number" min="1"></label><label>Profissionais<input name="max_professionals" type="number" min="1"></label><label>Agend./mês<input name="max_monthly_appointments" type="number" min="1"></label></div>
    <input type="hidden" name="sort_order" value="10"><label class="check"><input type="checkbox" name="active" value="1" checked><span>Ativo</span></label><button class="btn primary">Criar plano</button>
</form>
</div></section>
@endsection
