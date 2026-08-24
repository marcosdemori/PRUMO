@extends('layouts.app')
@section('title','Minha assinatura')
@section('content')
<section class="panel">
    <h2>Minha assinatura PRUMO</h2>
    <p><strong>{{ $subscription?->plan?->name ?? 'Sem plano' }}</strong> · {{ $subscription ? \App\Support\UiLabel::status($subscription->status) : 'Não configurada' }}</p>
    @if($subscription)
    @php
        $scheduledPlan = $recurringCheckout?->plan;
        $recurringActive = $subscription->billing_mode === 'recurring' && $subscription->gateway_subscription_status === 'authorized';
        $recurringCheckoutBound = $recurringCheckout?->external_id && $subscription->gateway_subscription_id === $recurringCheckout->external_id;
        $authorizationPending = $recurringCheckout && in_array($recurringCheckout->status, ['creating','pending','authorized'], true) && ! $recurringCheckout->paid_at && ! $recurringCheckoutBound;
    @endphp
    <p>{{ $recurringActive ? 'Renovação automática ativa pelo Mercado Pago.' : ($authorizationPending ? 'Autorização da renovação em andamento.' : 'Renovação manual.') }}
        @if($subscription->next_billing_at) Próxima cobrança: <strong>{{ $subscription->next_billing_at->format('d/m/Y') }}</strong>.@elseif($subscription->current_period_end) Período atual até <strong>{{ $subscription->current_period_end->format('d/m/Y') }}</strong>.@endif
    </p>
    @if($scheduledPlan && $subscription->plan && $scheduledPlan->id !== $subscription->plan->id)
        <p><strong>Mudança programada:</strong> {{ $subscription->plan->name }} → {{ $scheduledPlan->name }}. O novo plano só entra em vigor após a cobrança correspondente ser aprovada.</p>
    @endif
    @endif
    <a class="btn ghost" href="{{ route('account.plan') }}">Gerenciar plano e cobrança</a>
</section>
<section class="panel mt-panel"><div class="panel-head"><h2>Faturas</h2></div><div class="table-wrap"><table><thead><tr><th>Vencimento</th><th>Período</th><th>Valor</th><th>Situação</th><th>Pagamento</th><th></th></tr></thead><tbody>
@forelse($invoices as $invoice)
<tr><td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td><td>{{ $invoice->period_start?->format('d/m/Y') ?? '—' }} → {{ $invoice->period_end?->format('d/m/Y') ?? '—' }}</td><td>R$ {{ number_format((float)$invoice->amount,2,',','.') }}</td><td>{{ \App\Support\UiLabel::status($invoice->status) }}</td><td>{{ $invoice->paid_at?->format('d/m/Y H:i') ?? '—' }}</td><td>@if($invoice->status!=='paid' && in_array(auth()->user()->role,['owner','admin'],true))<form method="post" action="{{ route('account.invoice.pay',$invoice) }}">@csrf<button class="btn ghost">Pagar</button></form>@endif</td></tr>
@empty<tr><td colspan="6"><div class="empty">Nenhuma fatura registrada.</div></td></tr>@endforelse
</tbody></table></div></section>
<section class="panel mt-panel"><div class="panel-head"><h2>Histórico financeiro</h2></div><div class="table-wrap"><table><thead><tr><th>Data</th><th>Tipo</th><th>Valor</th><th>Situação</th></tr></thead><tbody>@forelse($events as $event)<tr><td>{{ ($event->occurred_at ?? $event->created_at)?->format('d/m/Y H:i') }}</td><td>{{ \App\Support\UiLabel::type($event->type) }}</td><td>{{ $event->amount !== null ? 'R$ '.number_format((float)$event->amount,2,',','.') : '—' }}</td><td>{{ \App\Support\UiLabel::status($event->status) }}</td></tr>@empty<tr><td colspan="4"><div class="empty">Nenhum evento financeiro registrado.</div></td></tr>@endforelse</tbody></table></div></section>
@endsection
