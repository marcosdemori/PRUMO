@extends('layouts.app')
@section('title','Implantação | PRUMO')
@section('page-title','Implantação')
@section('top-actions')<a href="{{ route('booking.show',auth()->user()->company->slug) }}" target="_blank" rel="noopener" class="btn ghost">Ver agendamento público</a>@endsection
@section('content')
<section class="onboarding-hero {{ $state['completed'] ? 'complete' : '' }}">
    <div><p class="eyebrow">PRUMO</p><h2>{{ $state['completed'] ? 'Barbearia pronta para operar.' : 'Coloque sua operação no prumo.' }}</h2><p>{{ $state['completed'] ? 'A implantação foi concluída. Você pode revisar os dados a qualquer momento.' : 'Finalize os pontos abaixo antes de considerar a implantação comercial concluída.' }}</p></div>
    <div class="onboarding-progress"><strong>{{ $state['percent'] }}%</strong><span>{{ $state['done'] }}/{{ $state['total'] }} etapas</span><i><b style="width:{{ $state['percent'] }}%"></b></i></div>
</section>
<div class="onboarding-layout">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">LISTA DE VERIFICAÇÃO</p><h2>Preparação da barbearia</h2></div></div>
    <div class="commercial-checklist">
    @foreach($state['items'] as $key=>$item)
        <div class="{{ $item['done'] ? 'done' : '' }}"><span>{{ $item['done'] ? '✓' : $loop->iteration }}</span><div><strong>{{ $item['label'] }}</strong><small>{{ $item['description'] }}</small></div>
        @if(!$item['done'])
            @if($key==='branch')<a href="{{ route('settings.index') }}">Configurar</a>@elseif($key==='professional')<a href="{{ route('professionals.index') }}">Cadastrar</a>@elseif($key==='service')<a href="{{ route('services.index') }}">Cadastrar</a>@elseif($key==='schedule')<a href="{{ route('appointments.index') }}">Definir</a>@endif
        @endif</div>
    @endforeach
    </div>
    @if(!$state['completed'])<form method="post" action="{{ route('onboarding.complete') }}" class="onboarding-complete-form">@csrf<button class="btn primary full" @disabled(!$state['ready'])>Concluir implantação</button>@if(!$state['ready'])<small>O botão será liberado quando todas as etapas estiverem concluídas.</small>@endif</form>@endif
</section>
<section class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">PERFIL PÚBLICO</p><h2>Como o cliente encontra você</h2></div></div>
<form class="stack-form" method="post" action="{{ route('onboarding.profile.update') }}">@csrf @method('put')
    <label>Telefone público<input name="public_phone" value="{{ old('public_phone',$state['profile']->public_phone) }}" required maxlength="30" inputmode="tel"></label>
    <label>WhatsApp<input name="public_whatsapp" value="{{ old('public_whatsapp',$state['profile']->public_whatsapp) }}" maxlength="30" inputmode="tel"></label>
    <label>E-mail público<input type="email" name="public_email" value="{{ old('public_email',$state['profile']->public_email) }}" maxlength="150"></label>
    <div class="form-row"><label>Cidade<input name="city" value="{{ old('city',$state['profile']->city) }}" required maxlength="100"></label><label>UF<input name="state" value="{{ old('state',$state['profile']->state) }}" required maxlength="2" minlength="2" autocapitalize="characters"></label></div>
    <label>Frase curta<input name="tagline" value="{{ old('tagline',$state['profile']->tagline) }}" maxlength="160" placeholder="Ex.: Corte, barba e cuidado no seu estilo."></label>
    <label>Texto do agendamento<textarea name="booking_intro" rows="4" maxlength="600" placeholder="Explique em poucas linhas como funciona o atendimento.">{{ old('booking_intro',$state['profile']->booking_intro) }}</textarea></label>
    <label class="check"><input type="checkbox" name="booking_enabled" value="1" @checked($state['profile']->booking_enabled)><span>Agendamento online ativo</span></label>
    <button class="btn primary">Salvar perfil</button>
</form>
</section>
</div>
@endsection
