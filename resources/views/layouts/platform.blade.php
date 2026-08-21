<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#111315">
    <title>@yield('title','Plataforma PRUMO')</title><link rel="icon" href="{{ asset('favicon.svg') }}"><link rel="stylesheet" href="{{ asset('css/prumo.css') }}?v=123">
</head>
<body>
<div class="platform-shell">
    <aside class="platform-sidebar">
        <a href="{{ route('platform.dashboard') }}" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a>
        <span class="brand-caption">Administração PRUMO</span>
        <nav><a class="{{ request()->routeIs('platform.dashboard') || request()->routeIs('platform.companies.*') ? 'active' : '' }}" href="{{ route('platform.dashboard') }}">▦ <span>Empresas e planos</span></a><a class="{{ request()->routeIs('platform.billing.*') ? 'active' : '' }}" href="{{ route('platform.billing.index') }}">$ <span>Cobranças e upgrades</span></a></nav>
        <div class="sidebar-user"><div class="avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</div><div><strong>{{ auth()->user()->name }}</strong><small>Admin PRUMO</small></div><form method="post" action="{{ route('logout') }}">@csrf<button title="Sair">↗</button></form></div>
    </aside>
    <main class="main-area">
        <header class="topbar"><div><p class="eyebrow">PLATAFORMA PRUMO</p><h1>@yield('page-title')</h1></div><div class="top-actions"><span class="date-chip">v{{ config('prumo.version') }}</span>@yield('top-actions')</div></header>
        @if(session('success'))<div class="flash success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="flash error"><strong>Confira os dados:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/prumo.js') }}" defer></script>
</body></html>
