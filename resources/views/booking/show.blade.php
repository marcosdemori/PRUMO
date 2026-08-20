<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#111315">
<title>Agendar | {{ $company->name }} · PRUMO</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="stylesheet" href="{{ asset('css/prumo.css') }}?v=113">
</head>
<body class="booking-body">
<div class="booking-shell">
<header class="booking-brand"><a href="{{ route('landing') }}" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a><small>Sua barbearia sob controle.</small></header>
<main class="booking-card">
    <div class="booking-intro"><p class="eyebrow">AGENDAMENTO ONLINE</p><h1>{{ $company->name }}</h1><p>{{ $profile?->booking_intro ?: ($profile?->tagline ?: 'Escolha serviço, profissional e um horário livre. Sem ligação e sem espera.') }}</p>@if($profile && ($profile->city || $profile->public_phone))<div class="booking-company-meta">@if($profile->city)<span>{{ $profile->city }}{{ $profile->state ? ' · '.$profile->state : '' }}</span>@endif @if($profile->public_phone)<span>{{ $profile->public_phone }}</span>@endif</div>@endif</div>
    @if(session('booking_success'))<div class="booking-success"><strong>✓ Tudo certo.</strong><span>{{ session('booking_success') }}</span><small>A barbearia recebeu seu horário.</small></div>@endif
    @if($errors->any())<div class="flash error"><strong>Confira os dados:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form method="get" class="booking-picker">
        <label>Serviço<select name="service_id" required onchange="this.form.submit()"><option value="">Escolha</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected($selectedService?->id===$service->id)>{{ $service->name }} · {{ $service->duration_minutes }} min · R$ {{ number_format((float)$service->price,2,',','.') }}</option>@endforeach</select></label>
        <label>Profissional<select name="professional_id" required onchange="this.form.submit()"><option value="">Escolha</option>@foreach($professionals as $professional)<option value="{{ $professional->id }}" @selected($selectedProfessional?->id===$professional->id)>{{ $professional->name }}</option>@endforeach</select></label>
        <label>Data<input type="date" name="date" min="{{ now()->toDateString() }}" value="{{ $date->toDateString() }}" onchange="this.form.submit()"></label>
    </form>

    @if($selectedProfessional && $selectedService)
        <div class="booking-slots"><div class="slot-title"><strong>Horários disponíveis</strong><span>{{ $date->format('d/m/Y') }} · {{ $selectedProfessional->name }}</span></div>
        @if($slots->isEmpty())<div class="empty">Sem horários livres nesta data. Tente outro dia.</div>@else
            <div class="slot-grid">@foreach($slots as $slot)<button type="button" data-slot="{{ $slot->format('Y-m-d\TH:i') }}">{{ $slot->format('H:i') }}</button>@endforeach</div>
        @endif</div>
    @endif

    @if($selectedProfessional && $selectedService && $slots->isNotEmpty())
    <form method="post" action="{{ route('booking.store', ['company'=>$company->slug]) }}" class="booking-client-form" id="booking-client-form">@csrf
        <input type="hidden" name="professional_id" value="{{ $selectedProfessional->id }}"><input type="hidden" name="service_id" value="{{ $selectedService->id }}"><input type="hidden" name="scheduled_at" id="booking-slot" required>
        <div class="selected-slot" id="selected-slot">Selecione um horário acima</div>
        <div class="form-row"><label>Seu nome<input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label><label>WhatsApp<input name="phone" value="{{ old('phone') }}" required maxlength="30" inputmode="tel" autocomplete="tel"></label></div>
        <label>E-mail <small>(opcional)</small><input type="email" name="email" value="{{ old('email') }}" autocomplete="email"></label>
        <label>Observação <small>(opcional)</small><textarea name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></label>
        <label class="check-row booking-consent"><input type="checkbox" name="marketing_opt_in" value="1"> Quero receber avisos de retorno, aniversário e novidades da barbearia.</label>
        <button class="btn primary full" id="booking-submit" disabled>Confirmar agendamento</button>
    </form>
    @endif
    @if($automationSettings->enabled && $automationSettings->waitlist_enabled && $selectedService)
    <section class="booking-waitlist"><div class="slot-title"><strong>Não achou o horário ideal?</strong><span>Entre na lista de espera e avisamos quando surgir uma vaga compatível.</span></div>
    <form method="post" action="{{ route('booking.waitlist.store',['company'=>$company->slug]) }}" class="booking-client-form">@csrf
        <input type="hidden" name="service_id" value="{{ $selectedService->id }}"><input type="hidden" name="professional_id" value="{{ $selectedProfessional?->id }}">
        <div class="form-row"><label>Seu nome<input name="name" required maxlength="120"></label><label>WhatsApp<input name="phone" required maxlength="30" inputmode="tel"></label></div>
        <label>E-mail <small>(opcional)</small><input type="email" name="email"></label>
        <div class="form-row"><label>De<input type="date" name="desired_from" min="{{ now()->toDateString() }}" value="{{ $date->toDateString() }}" required></label><label>Até<input type="date" name="desired_until" min="{{ $date->toDateString() }}" value="{{ $date->copy()->addDays(7)->toDateString() }}" required></label></div>
        <label>Melhor período<select name="day_period"><option value="any">Qualquer horário</option><option value="morning">Manhã</option><option value="afternoon">Tarde</option><option value="evening">Noite</option></select></label>
        <label>Observação<textarea name="notes" rows="2" maxlength="500"></textarea></label>
        <label class="check-row booking-consent"><input type="checkbox" name="marketing_opt_in" value="1"> Também quero receber novidades e lembretes de retorno.</label>
        <button class="btn ghost full">Entrar na lista de espera</button>
    </form></section>
    @endif
</main>
<footer class="booking-footer">Powered by <a href="{{ route('landing') }}"><strong>PRUMO</strong></a> · Gestão para barbearias</footer>
</div>
<script>
document.querySelectorAll('[data-slot]').forEach(button=>button.addEventListener('click',()=>{document.querySelectorAll('[data-slot]').forEach(b=>b.classList.remove('selected'));button.classList.add('selected');document.getElementById('booking-slot').value=button.dataset.slot;document.getElementById('selected-slot').textContent='Horário selecionado: '+button.textContent;document.getElementById('booking-submit').disabled=false;}));
</script>
</body>
</html>
