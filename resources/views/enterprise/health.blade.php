@extends('layouts.app')

@section('content')
<div class="container">
    <h1>PRUMO Enterprise Health</h1>
    <p>Monitoramento simplificado da operação.</p>
    @foreach($health as $key => $value)
        <div><strong>{{ $key }}:</strong> {{ is_array($value) ? json_encode($value) : $value }}</div>
    @endforeach
</div>
@endsection
