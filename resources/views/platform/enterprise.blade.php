@extends('layouts.platform')
@section('title','Resumo corporativo | PRUMO')
@section('page-title','Resumo corporativo')
@section('content')
<div class="panel">
<h1>Resumo corporativo do PRUMO</h1>
<div>Empresas: {{ $companies }}</div>
<div>Receita registrada: R$ {{ number_format((float)$revenue,2,',','.') }}</div>
</div>
@endsection
