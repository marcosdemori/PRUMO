@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Saúde operacional do PRUMO corporativo</h1>
    <p>Monitoramento simplificado da operação.</p>
    @foreach($health as $key => $value)
        <div><strong>{{ \App\Support\UiLabel::healthCheck($key) }}:</strong> {{ is_bool($value) ? \App\Support\UiLabel::yesNo($value) : (is_array($value) ? json_encode($value) : $value) }}</div>
    @endforeach
</div>
@endsection
