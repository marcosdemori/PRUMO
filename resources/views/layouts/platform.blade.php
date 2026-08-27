<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#111315">
    <title>@yield('title','Plataforma PRUMO')</title><link rel="icon" href="{{ asset('favicon.svg') }}"><link rel="stylesheet" href="{{ asset('css/prumo.css') }}?v={{ rawurlencode(config('prumo.version')) }}">
</head>
<body class="platform-body">
<a class="skip-link" href="#main-content">Ir para o conteúdo</a>
<div class="platform-shell">
    <aside class="platform-sidebar" aria-label="Administração PRUMO">
        <a href="{{ route('platform.dashboard') }}" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a>
        <span class="brand-caption">Administração PRUMO</span>
        <nav>
            <a class="{{ request()->routeIs('platform.dashboard') || request()->routeIs('platform.companies.*') ? 'active' : '' }}" href="{{ route('platform.dashboard') }}">▦ <span>Empresas e planos</span></a>
            <a class="{{ request()->routeIs('platform.saas.dashboard') ? 'active' : '' }}" href="{{ route('platform.saas.dashboard') }}">◫ <span>Visão geral</span></a>
            <a class="{{ request()->routeIs('platform.billing.*') ? 'active' : '' }}" href="{{ route('platform.billing.index') }}">$ <span>Cobranças e mudanças de plano</span></a>
            <a class="{{ request()->routeIs('platform.finance.*') ? 'active' : '' }}" href="{{ route('platform.finance.index') }}">◈ <span>Financeiro de assinaturas</span></a>
            <a class="{{ request()->routeIs('platform.operations.*') ? 'active' : '' }}" href="{{ route('platform.operations.index') }}">◎ <span>Acompanhamento</span></a>
            <a class="{{ request()->routeIs('platform.support.*') ? 'active' : '' }}" href="{{ route('platform.support.index') }}">? <span>Suporte</span></a>
        </nav>
        <div class="sidebar-user"><div class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</div><div><strong>{{ auth()->user()->name }}</strong><small>Administrador PRUMO</small></div><form method="post" action="{{ route('logout') }}">@csrf<button title="Sair" aria-label="Sair do PRUMO">↗</button></form></div>
    </aside>
    <main class="main-area platform-main" id="main-content" tabindex="-1">
        <div class="mobile-topbar platform-mobile-topbar"><a href="{{ route('platform.dashboard') }}" class="mobile-brand"><span class="brand-mark"><i></i></span><strong>PRUMO</strong></a><button type="button" data-mobile-menu-open aria-label="Abrir menu da plataforma" aria-controls="mobile-drawer" aria-expanded="false"><x-icon name="menu" size="22"/></button></div>
        <header class="topbar"><div><p class="eyebrow">ADMINISTRAÇÃO PRUMO</p><h1>@yield('page-title')</h1></div><div class="top-actions"><span class="date-chip">v{{ config('prumo.version') }}</span>@yield('top-actions')</div></header>
        @if(session('success'))<div class="flash success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="flash error" role="alert"><strong>Confira os dados:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
<div class="mobile-drawer-backdrop" data-mobile-drawer-backdrop hidden></div>
<aside class="mobile-drawer platform-mobile-drawer" id="mobile-drawer" data-mobile-drawer aria-hidden="true" aria-label="Menu da plataforma">
    <div class="mobile-drawer-head"><div><span class="eyebrow">ADMINISTRAÇÃO PRUMO</span><strong>{{ auth()->user()->name }}</strong></div><button type="button" data-mobile-menu-close aria-label="Fechar menu"><x-icon name="close" size="22"/></button></div>
    <nav>
        <a href="{{ route('platform.dashboard') }}">▦ Empresas e planos</a>
        <a href="{{ route('platform.saas.dashboard') }}">◫ Visão geral</a>
        <a href="{{ route('platform.billing.index') }}">$ Cobranças e mudanças de plano</a>
        <a href="{{ route('platform.finance.index') }}">◈ Financeiro de assinaturas</a>
        <a href="{{ route('platform.operations.index') }}">◎ Acompanhamento</a>
        <a href="{{ route('platform.support.index') }}">? Suporte</a>
    </nav>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn ghost full">Sair do PRUMO</button></form>
</aside>
<script src="{{ asset('js/prumo.js') }}?v={{ rawurlencode(config('prumo.version')) }}" defer></script>
</body></html>
