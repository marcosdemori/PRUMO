@extends('layouts.app')
@section('title','Financeiro SaaS')
@section('content')
<section class="panel"><h2>Financeiro SaaS PRUMO</h2><div class="stats-grid"><div class="stat-card">Pagas: {{ $summary['paid'] }}</div><div class="stat-card">Pendentes: {{ $summary['pending'] }}</div><div class="stat-card">Vencidas: {{ $summary['overdue'] }}</div></div></section>
@endsection
