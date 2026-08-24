@extends('layouts.app')
@section('title','Comissões | PRUMO')
@section('page-title','Comissões')
@section('top-actions')<a class="btn ghost" href="{{ route('finance.index') }}">← Financeiro</a>@endsection
@section('content')
<div class="commission-grid">
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">EQUIPE</p><h2>Comissões pendentes</h2><p>Marque lançamentos específicos ou informe um período. Sem filtro, o repasse considera todo o saldo pendente do profissional.</p></div></div>
    <div class="commission-cards">
    @forelse($professionals as $professional)
        @php($pending = $pendingCommissions->get($professional->id, collect()))
        <article class="commission-card commission-card-detailed">
            <div class="person-color-dot" style="background:{{ $professional->color }}"></div>
            <div class="commission-person"><strong>{{ $professional->name }}</strong><small>{{ $professional->commission_type==='percentage'?number_format((float)$professional->commission_value,2,',','.').'%':'R$ '.number_format((float)$professional->commission_value,2,',','.').' por serviço' }}</small></div>
            <div class="commission-value"><small>Pendente</small><strong>R$ {{ number_format((float)($professional->pending_commission ?? 0),2,',','.') }}</strong><small>{{ $pending->count() }} lançamento(s)</small></div>
            @if($pending->isNotEmpty())
            <form class="commission-pay-form commission-selection-form" data-commission-selection-form method="post" action="{{ route('finance.commissions.pay',$professional) }}">@csrf
                <div class="commission-filter-row">
                    <label>De<input type="date" name="period_start"></label>
                    <label>Até<input type="date" name="period_end"></label>
                    <label>Forma<select name="payment_method"><option value="pix">PIX</option><option value="bank_transfer">Transferência</option><option value="cash">Dinheiro</option><option value="other">Outro</option></select></label>
                </div>
                <div class="commission-selection-summary"><span><strong data-commission-selected-count>0</strong> selecionada(s)</span><b data-commission-selected-total>R$ 0,00</b><button type="button" class="text-action" data-commission-select-all>Selecionar todas</button></div>
                <div class="commission-pending-list">
                    @foreach($pending as $commission)
                    <label class="commission-check-item">
                        <input type="checkbox" name="commission_ids[]" value="{{ $commission->id }}" data-commission-checkbox data-amount="{{ number_format((float)$commission->amount,2,'.','') }}">
                        <span><strong>{{ $commission->order?->client?->name ?? 'Atendimento' }}</strong><small>{{ $commission->generated_at?->format('d/m/Y H:i') }} · Comanda #{{ $commission->order_id }}</small></span>
                        <b>R$ {{ number_format((float)$commission->amount,2,',','.') }}</b>
                    </label>
                    @endforeach
                </div>
                <div class="commission-filter-row commission-payment-meta">
                    <label>Referência<input name="reference" maxlength="120" placeholder="PIX, lote, comprovante..."></label>
                    <label>Observação<input name="notes" maxlength="1000" placeholder="Opcional"></label>
                    <button class="btn primary">Registrar repasse</button>
                </div>
                <small class="muted-note">Se houver comissões marcadas, somente elas serão pagas. Sem marcação, o período informado é aplicado; sem período, todo o saldo pendente é usado.</small>
            </form>
            @else
                <span class="badge">Em dia</span>
            @endif
        </article>
    @empty
        <div class="empty">Nenhum profissional ativo.</div>
    @endforelse
    </div>
</section>

<aside class="panel">
    <div class="panel-head"><div><p class="eyebrow">REPASSES</p><h2>Histórico recente</h2></div></div>
    <div class="commission-history">
    @forelse($recentPayments as $payment)
        <div class="commission-history-entry">
            <span><strong>{{ $payment->professional?->name ?? 'Profissional' }}</strong><small>{{ $payment->paid_at?->format('d/m/Y H:i') }} · {{ \App\Support\UiLabel::paymentMethod($payment->payment_method) }} · {{ $payment->items->count() }} comissão(ões)</small>@if($payment->reference)<small>Ref.: {{ $payment->reference }}</small>@endif</span>
            <b>R$ {{ number_format((float)$payment->amount,2,',','.') }}</b>
        </div>
    @empty
        <div class="empty">Nenhum repasse registrado.</div>
    @endforelse
    </div>
</aside>
</div>
@endsection
