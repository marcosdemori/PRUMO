@extends('layouts.platform')
@section('title','Acompanhamento das assinaturas | PRUMO')
@section('content')
<div class="panel"><div class="panel-head"><h2>Acompanhamento das assinaturas</h2></div>
<div class="stats-grid">
<div class="stat-card"><span>Ativas</span><strong>{{ $metrics['active'] }}</strong></div>
<div class="stat-card"><span>Período de teste</span><strong>{{ $metrics['trial'] }}</strong></div>
<div class="stat-card"><span>Atenção</span><strong>{{ $metrics['attention'] }}</strong></div>
</div>
</div>
<div class="panel"><h2>Avisos que precisam de atenção</h2>
@forelse($alerts as $alert)<p>{{ $alert->message }}</p>@empty<p>Nenhum alerta registrado.</p>@endforelse
</div>
@endsection
