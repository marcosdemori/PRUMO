@extends('layouts.app')
@section('title','Meu Plano | PRUMO')
@section('page-title','Meu Plano')
@section('content')
@php
    $currentPlan = $subscription?->plan;
    $limits = [
        ['label'=>'Unidades','used'=>$usage['branches'],'limit'=>$currentPlan?->max_branches],
        ['label'=>'Usuários','used'=>$usage['users'],'limit'=>$currentPlan?->max_users],
        ['label'=>'Profissionais','used'=>$usage['professionals'],'limit'=>$currentPlan?->max_professionals],
        ['label'=>'Agendamentos no mês','used'=>$usage['monthly_appointments'],'limit'=>$currentPlan?->max_monthly_appointments],
    ];
@endphp

<section class="plan-hero panel">
    <div>
        <p class="eyebrow">ASSINATURA PRUMO</p>
        <h2>{{ $currentPlan?->name ?? 'Plano não configurado' }}</h2>
        <p>{{ $currentPlan?->description ?: 'Acompanhe consumo, limites, cobrança e opções disponíveis para sua empresa.' }}</p>
    </div>
    <div class="plan-hero-price">
        <span class="badge saas-status-{{ $subscription?->status ?? 'missing' }}">{{ $subscription ? \App\Support\UiLabel::status($subscription->status) : 'Sem assinatura' }}</span>
        <strong>R$ {{ number_format((float)($currentPlan?->monthly_price ?? 0),2,',','.') }}</strong><small>/ mês</small>
    </div>
</section>

@if($pendingRequest)
<div class="release-banner plan-request-banner">
    <span><x-icon name="spark" size="18"/></span>
    <div><strong>Alteração de plano em análise</strong><small>Solicitação: {{ $pendingRequest->currentPlan?->name ?? 'Plano atual' }} → {{ $pendingRequest->requestedPlan?->name }}. A Administração PRUMO fará a revisão.</small></div>
    <b>PENDENTE</b>
</div>
@endif

<div class="stats-grid">
@foreach($limits as $item)
@php
    $limit = $item['limit'];
    $percent = $limit ? min(100, (int) round(($item['used'] / max(1,$limit))*100)) : 0;
@endphp
<article class="stat-card plan-usage-card">
    <span>{{ $item['label'] }}</span><strong>{{ $item['used'] }}</strong><small>limite {{ $limit ?? '∞' }}</small>
    @if($limit)<i><b style="width:{{ $percent }}%"></b></i><small>{{ $percent }}% utilizado</small>@endif
</article>
@endforeach
</div>

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Compare e evolua quando precisar</h2><p>A alteração não é aplicada automaticamente: sua solicitação passa pela Administração PRUMO.</p></div></div>
    <div class="plan-comparison-grid">
        @foreach($plans as $plan)
        @php($isCurrent = $currentPlan && $currentPlan->id === $plan->id)
        <article class="plan-option {{ $isCurrent ? 'current' : '' }}">
            <div><span class="eyebrow">{{ $isCurrent ? 'PLANO ATUAL' : 'PRUMO' }}</span><h3>{{ $plan->name }}</h3><p>{{ $plan->description ?: 'Plano PRUMO para acompanhar o crescimento da operação.' }}</p></div>
            <div class="plan-price"><strong>R$ {{ number_format((float)$plan->monthly_price,2,',','.') }}</strong><small>/mês</small></div>
            <ul>
                <li>{{ $plan->max_branches ?? 'Ilimitadas' }} unidade(s)</li>
                <li>{{ $plan->max_users ?? 'Ilimitados' }} usuário(s)</li>
                <li>{{ $plan->max_professionals ?? 'Ilimitados' }} profissional(is)</li>
                <li>{{ $plan->max_monthly_appointments ?? 'Ilimitados' }} agendamento(s)/mês</li>
                @foreach(array_slice($plan->features ?? [], 0, 4) as $feature)<li>{{ $feature }}</li>@endforeach
            </ul>
            @if($isCurrent)
                <button class="btn ghost full" type="button" disabled>Plano atual</button>
            @elseif(in_array(auth()->user()->role,['owner','admin'],true))
                @if(config('services.mercadopago.enabled'))
                <form method="post" action="{{ route('account.plan.checkout',$plan) }}" class="stack-form">@csrf
                    <button class="btn primary full" type="submit">Contratar {{ $plan->name }} online</button>
                    <small>Pagamento processado pelo Mercado Pago. O plano só é ativado após confirmação segura da notificação automática do provedor.</small>
                </form>
                <div class="plan-option-divider"><span>ou</span></div>
                @endif
                <form method="post" action="{{ route('account.plan.change-request') }}" class="stack-form">@csrf
                    <input type="hidden" name="saas_plan_id" value="{{ $plan->id }}">
                    <textarea name="message" rows="2" maxlength="1000" placeholder="Observação opcional para a Administração PRUMO"></textarea>
                    <button class="btn primary full" type="submit">Solicitar {{ $plan->name }}</button>
                </form>
            @else
                <small class="plan-owner-note">Somente proprietário ou administrador pode solicitar alteração.</small>
            @endif
        </article>
        @endforeach
    </div>
</section>

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">COBRANÇAS</p><h2>Histórico recente</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Data</th><th>Tipo</th><th>Referência</th><th>Valor</th><th>Situação</th></tr></thead><tbody>
    @forelse($billingEvents as $event)
        <tr><td>{{ ($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i') }}</td><td>{{ \App\Support\UiLabel::type($event->type) }}</td><td>{{ $event->reference ?: '—' }}</td><td>{{ $event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—' }}</td><td><span class="badge saas-status-{{ $event->status }}">{{ \App\Support\UiLabel::status($event->status) }}</span></td></tr>
    @empty
        <tr><td colspan="5"><div class="empty">Nenhum evento de cobrança registrado ainda.</div></td></tr>
    @endforelse
    </tbody></table></div>
</section>
@endsection
