@extends('layouts.app')
@section('title','Meu Plano | PRUMO')
@section('page-title','Meu Plano')
@section('content')
@php
    $currentPlan = $subscription?->plan;
    $recurringActive = $subscription?->billing_mode === 'recurring' && $subscription?->gateway_subscription_status === 'authorized';
    $recurringCheckoutBound = $recurringCheckout?->external_id && $subscription?->gateway_subscription_id === $recurringCheckout->external_id;
    $authorizationPending = $recurringCheckout
        && in_array($recurringCheckout->status, ['creating','pending','authorized'], true)
        && ! $recurringCheckout->paid_at
        && ! $recurringCheckoutBound;
    $scheduledRecurringPlan = $recurringCheckout?->plan;
    $hasScheduledPlanChange = $recurringActive && $recurringCheckoutBound && $recurringCheckout?->status === 'authorized'
        && $scheduledRecurringPlan && $currentPlan && $scheduledRecurringPlan->id !== $currentPlan->id;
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
        <p><strong>Cobrança:</strong> {{ $recurringActive ? 'renovação automática pelo Mercado Pago' : ($authorizationPending ? 'autorização de renovação em andamento' : 'renovação manual') }}@if($subscription?->next_billing_at) · próxima cobrança {{ $subscription->next_billing_at->format('d/m/Y') }}@endif</p>
        @if($hasScheduledPlanChange)<p><strong>Próximo plano:</strong> {{ $scheduledRecurringPlan->name }}. A troca será efetivada somente quando a próxima cobrança for aprovada.</p>@endif
    </div>
    <div class="plan-hero-price">
        <span class="badge saas-status-{{ $subscription?->status ?? 'missing' }}">{{ $subscription ? \App\Support\UiLabel::status($subscription->status) : 'Sem assinatura' }}</span>
        <strong>R$ {{ number_format((float)($currentPlan?->monthly_price ?? 0),2,',','.') }}</strong><small>/ mês</small>
        @if(($recurringActive || $authorizationPending) && in_array(auth()->user()->role,['owner','admin'],true))
        <form method="post" action="{{ route('account.recurring.cancel') }}" onsubmit="return confirm('Cancelar a renovação automática ou autorização em andamento? O período já pago continuará válido.');">@csrf
            <input type="hidden" name="scope" value="{{ $authorizationPending ? 'pending' : 'all' }}">
            <button class="btn ghost full" type="submit">{{ $authorizationPending ? 'Cancelar nova autorização' : 'Cancelar renovação automática' }}</button>
        </form>
        @endif
    </div>
</section>

@if($authorizationPending)
<div class="release-banner plan-request-banner">
    <span><x-icon name="spark" size="18"/></span>
    <div><strong>Autorização de renovação em andamento</strong><small>Plano {{ $scheduledRecurringPlan?->name ?? 'selecionado' }}. Conclua a autorização no Mercado Pago ou cancele a tentativa antes de iniciar outra alteração.</small></div>
    <b>PENDENTE</b>
</div>
@endif

@if($hasScheduledPlanChange)
<div class="release-banner plan-request-banner">
    <span><x-icon name="spark" size="18"/></span>
    <div><strong>Mudança de plano programada</strong><small>{{ $currentPlan->name }} → {{ $scheduledRecurringPlan->name }}@if($subscription?->next_billing_at) na cobrança de {{ $subscription->next_billing_at->format('d/m/Y') }}@endif. O plano atual permanece válido até o pagamento da nova cobrança.</small></div>
    <b>PROGRAMADA</b>
</div>
@endif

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

@if($openInvoices->isNotEmpty())
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">PENDÊNCIAS</p><h2>Cobranças em aberto</h2><p>O Mercado Pago tenta novamente cobranças recorrentes recusadas. Você também pode regularizar uma fatura manualmente.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Vencimento</th><th>Período</th><th>Valor</th><th>Situação</th><th></th></tr></thead><tbody>
    @foreach($openInvoices as $invoice)
        <tr>
            <td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
            <td>{{ $invoice->period_start?->format('d/m/Y') ?? '—' }} → {{ $invoice->period_end?->format('d/m/Y') ?? '—' }}</td>
            <td>R$ {{ number_format((float)$invoice->amount,2,',','.') }}</td>
            <td>{{ \App\Support\UiLabel::status($invoice->status) }}</td>
            <td>@if(in_array(auth()->user()->role,['owner','admin'],true))<form method="post" action="{{ route('account.invoice.pay',$invoice) }}">@csrf<button class="btn ghost">Pagar agora</button></form>@endif</td>
        </tr>
    @endforeach
    </tbody></table></div>
</section>
@endif

<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">PLANOS</p><h2>Compare e evolua quando precisar</h2><p>A contratação online configura a renovação no Mercado Pago, mas nenhuma troca de plano ou reativação ocorre antes da confirmação financeira. A solicitação manual continua disponível para atendimento pela Administração PRUMO.</p></div></div>
    <div class="plan-comparison-grid">
        @foreach($plans as $plan)
        @php
            $isCurrent = $currentPlan && $currentPlan->id === $plan->id;
            $isRecurringTarget = $recurringActive && $scheduledRecurringPlan && $scheduledRecurringPlan->id === $plan->id;
        @endphp
        <article class="plan-option {{ $isCurrent ? 'current' : '' }}">
            <div><span class="eyebrow">{{ $isCurrent ? 'PLANO ATUAL' : 'PRUMO' }}</span><h3>{{ $plan->name }}</h3><p>{{ $plan->description ?: 'Plano PRUMO para acompanhar o crescimento da operação.' }}</p></div>
            <div class="plan-price"><strong>R$ {{ number_format((float)$plan->monthly_price,2,',','.') }}</strong><small>/mês</small></div>
            <ul>
                <li>{{ $plan->max_branches ?? 'Ilimitadas' }} unidade(s)</li>
                <li>{{ $plan->max_users ?? 'Ilimitados' }} usuário(s)</li>
                <li>{{ $plan->max_professionals ?? 'Ilimitados' }} profissional(is)</li>
                <li>{{ $plan->max_monthly_appointments ?? 'Ilimitados' }} agendamento(s)/mês</li>
                @foreach(array_slice($plan->features ?? [], 0, 4) as $feature)<li>{{ is_string($feature) ? $feature : 'Recurso do plano' }}</li>@endforeach
            </ul>
            @if(in_array(auth()->user()->role,['owner','admin'],true))
                @if(config('services.mercadopago.enabled'))
                    @if($authorizationPending)
                        <button class="btn ghost full" type="button" disabled>{{ $scheduledRecurringPlan && $scheduledRecurringPlan->id === $plan->id ? 'Autorização em andamento' : 'Finalize ou cancele a autorização atual' }}</button>
                    @elseif($recurringActive && $isRecurringTarget)
                        <button class="btn ghost full" type="button" disabled>{{ $isCurrent ? 'Renovação automática ativa' : 'Mudança programada para cobrança' }}</button>
                    @elseif($hasScheduledPlanChange)
                        <button class="btn ghost full" type="button" disabled>{{ $isCurrent ? 'Plano vigente até a próxima cobrança' : 'Já existe uma mudança programada' }}</button>
                    @elseif($isCurrent && $recurringActive)
                        <button class="btn ghost full" type="button" disabled>Renovação automática ativa</button>
                    @else
                        <form method="post" action="{{ route('account.plan.checkout',$plan) }}" class="stack-form">@csrf
                            <button class="btn primary full" type="submit">{{ $isCurrent ? 'Ativar renovação automática' : 'Assinar '.$plan->name.' com renovação automática' }}</button>
                            <small>{{ $isCurrent ? 'Se o período atual já estiver pago, a primeira cobrança recorrente será programada para o próximo vencimento.' : 'A troca online fica programada para o próximo vencimento e só é efetivada após pagamento aprovado.' }}</small>
                        </form>
                    @endif
                    @if(!$isCurrent)<div class="plan-option-divider"><span>ou</span></div>@endif
                @endif
                @if(!$isCurrent)
                    @if($authorizationPending || $hasScheduledPlanChange)
                        <button class="btn ghost full" type="button" disabled>Alteração online já em andamento</button>
                    @else
                        <form method="post" action="{{ route('account.plan.change-request') }}" class="stack-form">@csrf
                            <input type="hidden" name="saas_plan_id" value="{{ $plan->id }}">
                            <textarea name="message" rows="2" maxlength="1000" placeholder="Observação opcional para a Administração PRUMO"></textarea>
                            <button class="btn ghost full" type="submit">Solicitar {{ $plan->name }} manualmente</button>
                        </form>
                    @endif
                @endif
            @else
                <small class="plan-owner-note">Somente proprietário ou administrador pode alterar a assinatura.</small>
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
