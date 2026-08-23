@extends('layouts.app')

@section('title', 'Minha conta | PRUMO')
@section('page-title', 'Minha conta')

@section('content')
<div class="account-status-hero {{ $state['allowed'] ? 'allowed' : 'blocked' }}">
    <div>
        <p class="eyebrow">ASSINATURA PRUMO</p>
        <h2>{{ $subscription?->plan?->name ?? 'Plano não configurado' }}</h2>
        <p>{{ $state['message'] }}</p>
    </div>
    <span class="badge saas-status-{{ $subscription?->status ?? 'missing' }}">{{ $subscription ? \App\Support\UiLabel::status($subscription->status) : 'Sem assinatura' }}</span>
</div>
<div class="account-plan-actions"><a class="btn primary" href="{{ route('account.plan') }}">Ver plano, limites e cobranças</a></div>

<div class="stats-grid">
    <article class="stat-card"><span>Profissionais</span><strong>{{ $usage['professionals'] }}</strong><small>limite {{ $subscription?->plan?->max_professionals ?? '∞' }}</small></article>
    <article class="stat-card"><span>Agendamentos no mês</span><strong>{{ $usage['monthly_appointments'] }}</strong><small>limite {{ $subscription?->plan?->max_monthly_appointments ?? '∞' }}</small></article>
    <article class="stat-card"><span>Usuários</span><strong>{{ $usage['users'] }}</strong><small>limite {{ $subscription?->plan?->max_users ?? '∞' }}</small></article>
    <article class="stat-card"><span>Implantação</span><strong>{{ $onboarding['percent'] }}%</strong><small>{{ $onboarding['done'] }}/{{ $onboarding['total'] }} etapas</small></article>
</div>

<div class="platform-grid">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">PERÍODO</p><h2>Situação da assinatura</h2></div></div>
        <div class="account-facts">
            <div><span>Início</span><strong>{{ $subscription?->started_at?->format('d/m/Y') ?? '—' }}</strong></div>
            <div><span>Período de teste até</span><strong>{{ $subscription?->trial_ends_at?->format('d/m/Y H:i') ?? '—' }}</strong></div>
            <div><span>Período até</span><strong>{{ $subscription?->current_period_end?->format('d/m/Y H:i') ?? '—' }}</strong></div>
            <div><span>Tolerância</span><strong>{{ $subscription?->grace_until?->format('d/m/Y H:i') ?? '—' }}</strong></div>
        </div>
        @if(! $state['allowed'])
            <div class="inline-error account-block-message">O acesso operacional está temporariamente bloqueado. Entre em contato com a Administração PRUMO para regularização. Seus dados permanecem preservados.</div>
        @endif
    </section>

    <aside class="panel">
        <div class="panel-head"><div><p class="eyebrow">PROGRESSO</p><h2>Configuração inicial</h2></div></div>
        <div class="onboarding-list">
            @foreach($onboarding['items'] as $item)
                @php($done = (bool) ($item['done'] ?? false))
                <div class="{{ $done ? 'done' : '' }}">
                    <span>{{ $done ? '✓' : '·' }}</span>
                    <strong>{{ $item['label'] ?? 'Etapa' }}</strong>
                </div>
            @endforeach
        </div>
    </aside>
</div>
@endsection
