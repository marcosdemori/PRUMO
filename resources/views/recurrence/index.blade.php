@extends('layouts.app')
@section('title','Benefícios e fidelidade | PRUMO')
@section('page-title','Benefícios e fidelidade')
@section('content')
@php $methods=['pix'=>'PIX','cash'=>'Dinheiro','debit_card'=>'Débito','credit_card'=>'Crédito','bank_transfer'=>'Transferência','other'=>'Outro']; @endphp
<div class="stats-grid">
    <article class="stat-card"><span>Receita com benefícios no mês</span><strong>R$ {{ number_format((float)$sales,2,',','.') }}</strong><small>pacotes e clube vendidos</small></article>
    <article class="stat-card"><span>Pacotes ativos</span><strong>{{ $activePackageCount }}</strong><small>benefícios em aberto</small></article>
    <article class="stat-card"><span>Clubes ativos</span><strong>{{ $activeMembershipCount }}</strong><small>ciclos vigentes</small></article>
    <article class="stat-card"><span>Pontos em circulação</span><strong>{{ number_format((int)$loyaltyPoints,0,',','.') }}</strong><small>saldo dos clientes</small></article>
</div>

<div class="recurrence-grid">
<section class="panel">
<div class="panel-head"><div><p class="eyebrow">VENDA</p><h2>Liberar benefício</h2></div>@if(!$cashRegister)<span class="badge">caixa fechado</span>@endif</div>
<div class="recurrence-sale-grid">
<form class="stack-form" method="post" action="{{ route('recurrence.packages.sell') }}">@csrf
<strong>Vender pacote</strong><label>Cliente<select name="client_id" required><option value="">Selecione</option>@foreach($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></label>
<label>Pacote<select name="package_id" required><option value="">Selecione</option>@foreach($packages->where('active',true) as $package)<option value="{{ $package->id }}">{{ $package->name }} · R$ {{ number_format((float)$package->price,2,',','.') }}</option>@endforeach</select></label>
<label>Pagamento<select name="payment_method">@foreach($methods as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label><button class="btn primary">Vender pacote</button></form>
<form class="stack-form" method="post" action="{{ route('recurrence.memberships.sell') }}">@csrf
<strong>Ativar clube</strong><label>Cliente<select name="client_id" required><option value="">Selecione</option>@foreach($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></label>
<label>Plano<select name="membership_plan_id" required><option value="">Selecione</option>@foreach($plans->where('active',true) as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} · R$ {{ number_format((float)$plan->price,2,',','.') }}</option>@endforeach</select></label>
<label>Pagamento<select name="payment_method">@foreach($methods as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label><button class="btn primary">Ativar clube</button></form>
</div><small class="muted-note">Venda em dinheiro exige caixa aberto. PIX/cartões/transferência ficam registrados na receita de benefícios sem alterar o saldo físico.</small>
</section>

<section class="panel">
<div class="panel-head"><div><p class="eyebrow">FIDELIDADE</p><h2>Pontos e indicação</h2></div></div>
<form class="stack-form" method="post" action="{{ route('recurrence.settings.update') }}">@csrf @method('PUT')
<label class="check"><input type="checkbox" name="enabled" value="1" @checked($settings->enabled)> Programa ativo</label>
<div class="form-row"><label>Pontos por R$ 1<input type="number" step="0.01" min="0" name="points_per_currency" value="{{ $settings->points_per_currency }}" required></label><label>Valor de cada ponto (R$)<input type="number" step="0.001" min="0.001" name="currency_per_point" value="{{ $settings->currency_per_point }}" required></label></div>
<div class="form-row"><label>Mínimo para resgate<input type="number" name="minimum_redeem_points" min="1" value="{{ $settings->minimum_redeem_points }}" required></label><label>Bônus de quem indicou<input type="number" name="referrer_reward_points" min="0" value="{{ $settings->referrer_reward_points }}" required></label></div>
<label>Bônus do indicado<input type="number" name="referred_reward_points" min="0" value="{{ $settings->referred_reward_points }}" required></label><button class="btn ghost">Salvar fidelidade</button></form>
<hr class="soft-rule">
<form class="stack-form" method="post" action="{{ route('recurrence.referrals.store') }}">@csrf<strong>Registrar indicação</strong><div class="form-row"><label>Quem indicou<select name="referrer_client_id" required><option value="">Selecione</option>@foreach($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></label><label>Novo cliente indicado<select name="referred_client_id" required><option value="">Selecione</option>@foreach($clients as $client)<option value="{{ $client->id }}">{{ $client->name }}</option>@endforeach</select></label></div><button class="btn ghost">Registrar indicação</button><small class="muted-note">Os bônus entram automaticamente após a primeira comanda concluída do indicado.</small></form>
</section>
</div>

<div class="recurrence-grid recurrence-config-grid">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">PACOTES</p><h2>Novo pacote</h2></div></div><form class="stack-form" method="post" action="{{ route('recurrence.packages.store') }}">@csrf<label>Nome<input name="name" maxlength="120" required placeholder="Ex.: 4 Cortes"></label><div class="form-row"><label>Preço<input type="number" name="price" min="0.01" step="0.01" required></label><label>Validade (dias)<input type="number" name="validity_days" min="1" max="730" value="90" required></label></div><label>Descrição<textarea name="description" rows="2"></textarea></label><div class="benefit-service-list"><strong>Serviços incluídos</strong>@foreach($services as $service)<label><span>{{ $service->name }}</span><input type="number" min="0" max="100" value="0" name="services[{{ $service->id }}]"></label>@endforeach</div><button class="btn primary">Criar pacote</button></form></section>
<section class="panel"><div class="panel-head"><div><p class="eyebrow">CLUBE</p><h2>Novo plano</h2></div></div><form class="stack-form" method="post" action="{{ route('recurrence.plans.store') }}">@csrf<label>Nome<input name="name" maxlength="120" required placeholder="Ex.: Clube Essencial"></label><div class="form-row"><label>Mensalidade / ciclo<input type="number" name="price" min="0.01" step="0.01" required></label><label>Ciclo (dias)<input type="number" name="cycle_days" min="7" max="365" value="30" required></label></div><label>Descrição<textarea name="description" rows="2"></textarea></label><div class="benefit-service-list"><strong>Usos por ciclo</strong>@foreach($services as $service)<label><span>{{ $service->name }}</span><input type="number" min="0" max="100" value="0" name="services[{{ $service->id }}]"></label>@endforeach</div><button class="btn primary">Criar plano</button></form></section>
<section class="panel"><div class="panel-head"><div><p class="eyebrow">CUPOM</p><h2>Novo cupom</h2></div></div><form class="stack-form" method="post" action="{{ route('recurrence.coupons.store') }}">@csrf<div class="form-row"><label>Código<input name="code" maxlength="40" required placeholder="VOLTE10"></label><label>Nome<input name="name" maxlength="120" required></label></div><div class="form-row"><label>Tipo<select name="discount_type"><option value="percentage">Percentual</option><option value="fixed">Valor fixo</option></select></label><label>Valor<input type="number" name="discount_value" min="0.01" step="0.01" required></label></div><div class="form-row"><label>Pedido mínimo<input type="number" name="minimum_order_value" min="0" step="0.01" value="0" required></label><label>Desconto máximo<input type="number" name="maximum_discount" min="0.01" step="0.01"></label></div><div class="form-row"><label>Início<input type="datetime-local" name="starts_at"></label><label>Fim<input type="datetime-local" name="ends_at"></label></div><div class="form-row"><label>Limite total<input type="number" name="max_redemptions" min="1"></label><label>Por cliente<input type="number" name="max_per_client" min="1" value="1" required></label></div><button class="btn primary">Criar cupom</button></form></section>
</div>

<section class="panel"><div class="panel-head"><div><p class="eyebrow">ATIVOS</p><h2>Clientes com benefícios ativos</h2></div></div><div class="table-wrap"><table><thead><tr><th>Cliente</th><th>Benefício</th><th>Tipo</th><th>Validade / ciclo</th><th>Situação</th></tr></thead><tbody>
@foreach($activePackages as $cp)<tr><td><a class="table-link" href="{{ route('clients.show',$cp->client_id) }}">{{ $cp->client->name }}</a></td><td>{{ $cp->package->name }}</td><td>Pacote</td><td>{{ $cp->expires_at?->format('d/m/Y') ?? 'Sem vencimento' }}</td><td><span class="badge">Ativo</span></td></tr>@endforeach
@foreach($activeMemberships as $cm)<tr><td><a class="table-link" href="{{ route('clients.show',$cm->client_id) }}">{{ $cm->client->name }}</a></td><td>{{ $cm->plan->name }}</td><td>Clube</td><td>{{ $cm->current_period_start->format('d/m') }} → {{ $cm->current_period_end->format('d/m/Y') }}</td><td><span class="badge">Ativo</span></td></tr>@endforeach
@if($activePackages->isEmpty() && $activeMemberships->isEmpty())<tr><td colspan="5"><div class="empty">Nenhum benefício ativo.</div></td></tr>@endif
</tbody></table></div></section>
@endsection
