@extends('layouts.platform')
@section('title','Operação SaaS Enterprise | PRUMO')
@section('page-title','Operação Enterprise')
@section('content')
<div class="panel">
<h1>Operação SaaS Enterprise</h1>
<div>Empresas: {{ $companies }}</div>
<div>Receita registrada: R$ {{ number_format((float)$revenue,2,',','.') }}</div>
</div>
@endsection
