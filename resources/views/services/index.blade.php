@extends('layouts.app')
@section('title', 'Serviços | PRUMO')
@section('page-title', 'Serviços')
@section('content')
<div class="split-layout"><section class="panel"><div class="panel-head"><div><p class="eyebrow">CATÁLOGO</p><h2>{{ $services->count() }} serviços</h2></div></div><div class="cards-list">@foreach($services as $s)<article class="service-card"><div><strong>{{ $s->name }}</strong><small>{{ $s->duration_minutes }} minutos</small></div><strong>R$ {{ number_format((float)$s->price,2,',','.') }}</strong></article>@endforeach</div></section>
<aside class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Serviço</h2></div></div><form class="stack-form" method="post" action="{{ route('services.store') }}">@csrf<label>Nome<input name="name" required></label><label>Duração (minutos)<input name="duration_minutes" type="number" min="5" step="5" value="30" required></label><label>Preço<input name="price" type="number" min="0" step="0.01" required></label><button class="btn primary full">Cadastrar serviço</button></form></aside></div>
@endsection
