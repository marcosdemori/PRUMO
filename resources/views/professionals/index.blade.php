@extends('layouts.app')
@section('title', 'Profissionais | PRUMO')
@section('page-title', 'Profissionais')
@section('content')
<div class="split-layout"><section class="panel"><div class="panel-head"><div><p class="eyebrow">EQUIPE</p><h2>{{ $professionals->count() }} profissionais</h2></div></div><div class="cards-list">@foreach($professionals as $p)<article class="person-card"><span class="person-color" style="background:{{ $p->color }}"></span><div class="avatar">{{ strtoupper(substr($p->name,0,1)) }}</div><div><strong>{{ $p->name }}</strong><small>{{ $p->phone ?: 'Sem telefone' }}</small></div><div class="person-meta"><strong>{{ number_format((float)$p->commission_value,0) }}%</strong><small>comissão</small></div></article>@endforeach</div></section>
<aside class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Profissional</h2></div></div><form class="stack-form" method="post" action="{{ route('professionals.store') }}">@csrf<label>Nome<input name="name" required></label><label>Telefone<input name="phone"></label><label>Comissão (%)<input name="commission_value" type="number" min="0" max="100" step="0.01" value="50" required></label><label>Cor da agenda<input name="color" type="color" value="#22C55E"></label><button class="btn primary full">Cadastrar profissional</button></form></aside></div>
@endsection
