<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#111315"><title>{{ $title }} | PRUMO</title><link rel="icon" href="{{ asset('favicon.svg') }}"><link rel="stylesheet" href="{{ asset('css/prumo.css') }}?v={{ rawurlencode(config('prumo.version')) }}"></head>
<body class="booking-body"><div class="booking-shell"><header class="booking-brand"><span class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></span><small>Sua barbearia sob controle.</small></header>
<main class="booking-card action-card"><div class="action-icon {{ $ok ? 'ok' : 'warn' }}">{{ $ok ? '✓' : '!' }}</div><p class="eyebrow">AGENDAMENTO</p><h1>{{ $title }}</h1><p>{{ $message }}</p>
@if($appointment)<div class="action-appointment"><strong>{{ $appointment->service?->name ?? 'Atendimento' }}</strong><span>{{ $appointment->scheduled_at->format('d/m/Y \à\s H:i') }}</span><small>{{ $appointment->professional?->name }}</small></div>@endif
@if(!empty($actionLabel))
<form method="post" action="{{ request()->fullUrl() }}" class="booking-action-form">@csrf<button class="btn {{ ($actionClass ?? 'primary') === 'danger' ? 'danger' : 'primary' }} full">{{ $actionLabel }}</button></form>
@endif
</main><footer class="booking-footer">Powered by <strong>PRUMO</strong></footer></div></body></html>
