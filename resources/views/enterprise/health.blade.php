@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Situação geral do PRUMO</h1>
    <p>Conferência simplificada dos serviços essenciais.</p>
    @foreach($health as $key => $value)
        <div><strong>{{ \App\Support\UiLabel::healthCheck($key) }}:</strong> {{ is_bool($value) ? \App\Support\UiLabel::yesNo($value) : (is_array($value) ? 'Disponível' : $value) }}</div>
    @endforeach
</div>
@endsection
