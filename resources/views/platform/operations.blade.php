@extends('layouts.platform')
@section('title','Operação SaaS | PRUMO')
@section('content')
<div class="panel"><div class="panel-head"><h2>Operação SaaS PRUMO</h2></div>
<div class="stats-grid">
<div class="stat-card"><span>Ativas</span><strong>{{ $metrics['active'] }}</strong></div>
<div class="stat-card"><span>Período de teste</span><strong>{{ $metrics['trial'] }}</strong></div>
<div class="stat-card"><span>Atenção</span><strong>{{ $metrics['attention'] }}</strong></div>
</div>
</div>
<div class="panel"><h2>Alertas operacionais</h2>
@forelse($alerts as $alert)<p>{{ $alert->message }}</p>@empty<p>Nenhum alerta registrado.</p>@endforelse
</div>
@endsection
