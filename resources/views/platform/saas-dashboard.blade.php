@extends('layouts.app')
@section('title','Dashboard SaaS | PRUMO')
@section('content')
<div class="panel"><div class="panel-head"><h2>Dashboard SaaS PRUMO</h2></div>
<div class="stats-grid">
<div class="stat-card"><span>Empresas</span><strong>{{ $metrics['companies'] }}</strong></div>
<div class="stat-card"><span>Ativas</span><strong>{{ $metrics['active'] }}</strong></div>
<div class="stat-card"><span>Planos ativos</span><strong>{{ $metrics['plans'] }}</strong></div>
<div class="stat-card"><span>MRR estimado</span><strong>R$ {{ number_format((float)$metrics['mrr'],2,',','.') }}</strong></div>
</div></div>
@endsection
