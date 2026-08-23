@extends('layouts.platform')
@section('title','Operação SaaS Corporativa | PRUMO')
@section('page-title','Operação corporativa')
@section('content')
<div class="panel">
<h1>Operação SaaS corporativa</h1>
<div>Empresas: {{ $companies }}</div>
<div>Receita registrada: R$ {{ number_format((float)$revenue,2,',','.') }}</div>
</div>
@endsection
