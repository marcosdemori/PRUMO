@extends('layouts.platform')
@section('title','Visão geral das assinaturas | PRUMO')
@section('page-title','Visão geral das assinaturas')
@section('content')
<div class="panel"><div class="panel-head"><h2>Assinaturas do PRUMO</h2></div>
<div class="stats-grid">
<div class="stat-card"><span>Empresas</span><strong>{{ $metrics['companies'] }}</strong></div>
<div class="stat-card"><span>Ativas</span><strong>{{ $metrics['active'] }}</strong></div>
<div class="stat-card"><span>Planos ativos</span><strong>{{ $metrics['plans'] }}</strong></div>
<div class="stat-card"><span>Receita mensal recorrente</span><strong>R$ {{ number_format((float)$metrics['mrr'],2,',','.') }}</strong></div>
<div class="stat-card"><span>Projeção anual recorrente</span><strong>R$ {{ number_format((float)$metrics['arr'],2,',','.') }}</strong></div>
<div class="stat-card"><span>Novas no mês</span><strong>{{ $metrics['new'] }}</strong></div>
<div class="stat-card"><span>Cancelamentos no mês</span><strong>{{ $metrics['churn'] }}</strong></div>
<div class="stat-card"><span>Receita confirmada</span><strong>R$ {{ number_format((float)$metrics['revenue'],2,',','.') }}</strong></div>
</div></div>
@endsection
