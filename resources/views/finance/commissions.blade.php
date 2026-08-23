@extends('layouts.app')
@section('title','Comissões | PRUMO')
@section('page-title','Comissões')
@section('top-actions')<a class="btn ghost" href="{{ route('finance.index') }}">← Financeiro</a>@endsection
@section('content')
<div class="commission-grid">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">EQUIPE</p><h2>Comissões pendentes</h2></div></div><div class="commission-cards">
@forelse($professionals as $professional)
<article class="commission-card"><div class="person-color-dot" style="background:{{ $professional->color }}"></div><div><strong>{{ $professional->name }}</strong><small>{{ $professional->commission_type==='percentage'?number_format((float)$professional->commission_value,2,',','.').'%':'R$ '.number_format((float)$professional->commission_value,2,',','.').' por serviço' }}</small></div><div class="commission-value"><small>Pendente</small><strong>R$ {{ number_format((float)($professional->pending_commission ?? 0),2,',','.') }}</strong></div>
@if((float)($professional->pending_commission ?? 0)>0)<form class="commission-pay-form" method="post" action="{{ route('finance.commissions.pay',$professional) }}">@csrf<select name="payment_method"><option value="pix">PIX</option><option value="bank_transfer">Transferência</option><option value="cash">Dinheiro</option><option value="other">Outro</option></select><input name="reference" maxlength="120" placeholder="Referência opcional"><button class="btn primary">Pagar tudo</button></form>@else<span class="badge">Em dia</span>@endif</article>
@empty<div class="empty">Nenhum profissional ativo.</div>@endforelse
</div></section>
<aside class="panel"><div class="panel-head"><div><p class="eyebrow">REPASSES</p><h2>Histórico recente</h2></div></div><div class="commission-history">@forelse($recentPayments as $payment)<div><div><strong>{{ $payment->professional->name }}</strong><small>{{ $payment->paid_at->format('d/m/Y H:i') }} · {{ \App\Support\UiLabel::paymentMethod($payment->payment_method) }}</small></div><b>R$ {{ number_format((float)$payment->amount,2,',','.') }}</b></div>@empty<div class="empty">Nenhum repasse registrado.</div>@endforelse</div></aside>
</div>
@endsection
