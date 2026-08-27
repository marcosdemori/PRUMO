<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#111315">
    <meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@yield('title', 'PRUMO')</title><link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><link rel="manifest" href="{{ asset('manifest.webmanifest') }}"><link rel="stylesheet" href="{{ asset('css/prumo.css') }}?v={{ rawurlencode(config('prumo.version')) }}">
</head>
<body>
<a class="skip-link" href="#main-content">Ir para o conteúdo</a>
@php
    $roleLabels=['owner'=>'Proprietário','admin'=>'Administrador','reception'=>'Recepção','barber'=>'Barbeiro'];
    $companyProfile=auth()->user()->company?->profile;
    $showOnboarding=in_array(auth()->user()->role,['owner','admin'],true) && ! $companyProfile?->onboarding_completed_at;
@endphp
<div class="app-shell">
    <aside class="sidebar" aria-label="Menu principal">
        <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a><span class="brand-caption">Sua barbearia sob controle.</span>
        <nav>
            @prumoPermission('dashboard.view')<a aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><x-icon name="home"/><span>Visão geral</span></a>@endprumoPermission
            @prumoPermission('appointments.view')<a aria-current="{{ request()->routeIs('appointments.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}" href="{{ route('appointments.index') }}"><x-icon name="calendar"/><span>Agenda</span></a>@endprumoPermission
            @prumoPermission('clients.view')<a aria-current="{{ request()->routeIs('clients.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('clients.*') ? 'active' : '' }}" href="{{ route('clients.index') }}"><x-icon name="users"/><span>Clientes</span></a>@endprumoPermission
            @prumoPermission('crm.view')<a aria-current="{{ request()->routeIs('crm.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('crm.*') ? 'active' : '' }}" href="{{ route('crm.index') }}"><x-icon name="crm"/><span>Relacionamento</span></a>@endprumoPermission
            @prumoPermission('automation.view')<a aria-current="{{ request()->routeIs('automation.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('automation.*') ? 'active' : '' }}" href="{{ route('automation.index') }}"><x-icon name="spark"/><span>Mensagens automáticas</span></a>@endprumoPermission
            @prumoPermission('recurrence.view')<a aria-current="{{ request()->routeIs('recurrence.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('recurrence.*') ? 'active' : '' }}" href="{{ route('recurrence.index') }}"><x-icon name="repeat"/><span>Benefícios e fidelidade</span></a>@endprumoPermission
            @prumoPermission('professionals.view')<a aria-current="{{ request()->routeIs('professionals.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('professionals.*') ? 'active' : '' }}" href="{{ route('professionals.index') }}"><x-icon name="professional"/><span>Profissionais</span></a>@endprumoPermission
            @prumoPermission('services.view')<a aria-current="{{ request()->routeIs('services.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}"><x-icon name="scissors"/><span>Serviços</span></a>@endprumoPermission
            @prumoPermission('orders.view')<a aria-current="{{ request()->routeIs('orders.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}"><x-icon name="receipt"/><span>Comandas</span></a>@endprumoPermission
            @prumoPermission('products.view')<a aria-current="{{ request()->routeIs('products.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><x-icon name="box"/><span>Produtos</span></a>@endprumoPermission
            @prumoPermission('finance.view')<a aria-current="{{ request()->routeIs('finance.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('finance.*') ? 'active' : '' }}" href="{{ route('finance.index') }}"><x-icon name="finance"/><span>Financeiro</span></a>@endprumoPermission
            @if(in_array(auth()->user()->role,['owner','admin'],true))<a aria-current="{{ request()->routeIs('onboarding.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('onboarding.*') ? 'active' : '' }}" href="{{ route('onboarding.index') }}"><x-icon name="rocket"/><span>Implantação</span>@if($showOnboarding)<small>NOVO</small>@endif</a>@endif
            <a aria-current="{{ request()->routeIs('account.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('account.*') ? 'active' : '' }}" href="{{ route('account.status') }}"><x-icon name="account"/><span>Minha conta</span></a>
            @prumoPermission('security.view')<a aria-current="{{ request()->routeIs('security.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('security.*') ? 'active' : '' }}" href="{{ route('security.index') }}"><x-icon name="shield"/><span>Segurança</span></a>@endprumoPermission
            @prumoPermission('privacy.view')<a aria-current="{{ request()->routeIs('privacy.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('privacy.*') ? 'active' : '' }}" href="{{ route('privacy.index') }}"><x-icon name="privacy"/><span>Privacidade</span></a>@endprumoPermission
            @prumoPermission('settings.view')<a aria-current="{{ request()->routeIs('settings.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}"><x-icon name="settings"/><span>Configurações</span></a>@endprumoPermission
        </nav>
        <div class="sidebar-user"><div class="avatar">@if(auth()->user()->google_avatar_url)<img src="{{ auth()->user()->google_avatar_url }}" alt="" referrerpolicy="no-referrer">@else{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}@endif</div><div><strong>{{ auth()->user()->name }}</strong><small>{{ \App\Support\UiLabel::role(auth()->user()->role) }}</small></div><form method="post" action="{{ route('logout') }}">@csrf<button title="Sair" aria-label="Sair do PRUMO"><x-icon name="logout" size="16"/></button></form></div>
    </aside>
    <main class="main-area" id="main-content" tabindex="-1">
        <div class="mobile-topbar"><a href="{{ route('dashboard') }}" class="mobile-brand"><span class="brand-mark"><i></i></span><strong>PRUMO</strong></a><button type="button" data-mobile-menu-open aria-label="Abrir menu" aria-controls="mobile-drawer" aria-expanded="false"><x-icon name="menu" size="22"/></button></div>
        <header class="topbar"><div><p class="eyebrow">{{ auth()->user()->company?->name ?? 'PRUMO' }}</p><h1>@yield('page-title')</h1></div><div class="top-actions"><span class="date-chip">{{ now()->translatedFormat('D, d M') }}</span>@yield('top-actions')</div></header>
        @if($showOnboarding && !request()->routeIs('onboarding.*'))<a class="release-banner" href="{{ route('onboarding.index') }}"><span><x-icon name="rocket" size="18"/></span><div><strong>Finalize a implantação do PRUMO</strong><small>Revise perfil público, equipe, serviços e horários antes da operação comercial.</small></div><b>Continuar →</b></a>@endif
        @if(session('success'))<div class="flash success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="flash error" role="alert"><strong>Confira os dados:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
<nav class="mobile-nav" aria-label="Atalhos principais">
    @prumoPermission('dashboard.view')<a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><x-icon name="home"/><span>Início</span></a>@endprumoPermission
    @prumoPermission('appointments.view')<a class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}" href="{{ route('appointments.index') }}"><x-icon name="calendar"/><span>Agenda</span></a>@endprumoPermission
    @prumoPermission('orders.view')<a class="mobile-plus" href="{{ route('orders.index',['status'=>'open']) }}" aria-label="Abrir comandas"><x-icon name="receipt" size="21"/></a>@endprumoPermission
    @prumoPermission('clients.view')<a class="{{ request()->routeIs('clients.*') ? 'active' : '' }}" href="{{ route('clients.index') }}"><x-icon name="users"/><span>Clientes</span></a>@endprumoPermission
    <button type="button" data-mobile-menu-open aria-label="Mais opções" aria-controls="mobile-drawer" aria-expanded="false"><x-icon name="menu"/><span>Mais</span></button>
</nav>
<div class="mobile-drawer-backdrop" data-mobile-drawer-backdrop hidden></div>
<aside class="mobile-drawer" id="mobile-drawer" data-mobile-drawer aria-hidden="true" aria-label="Mais opções">
    <div class="mobile-drawer-head"><div><span class="eyebrow">{{ auth()->user()->company?->name }}</span><strong>{{ auth()->user()->name }}</strong></div><button type="button" data-mobile-menu-close aria-label="Fechar menu"><x-icon name="close" size="22"/></button></div>
    <nav>
        @prumoPermission('crm.view')<a href="{{ route('crm.index') }}"><x-icon name="crm"/>Relacionamento</a>@endprumoPermission
        @prumoPermission('automation.view')<a href="{{ route('automation.index') }}"><x-icon name="spark"/>Mensagens automáticas</a>@endprumoPermission
        @prumoPermission('recurrence.view')<a href="{{ route('recurrence.index') }}"><x-icon name="repeat"/>Benefícios e fidelidade</a>@endprumoPermission
        @prumoPermission('professionals.view')<a href="{{ route('professionals.index') }}"><x-icon name="professional"/>Profissionais</a>@endprumoPermission
        @prumoPermission('services.view')<a href="{{ route('services.index') }}"><x-icon name="scissors"/>Serviços</a>@endprumoPermission
        @prumoPermission('products.view')<a href="{{ route('products.index') }}"><x-icon name="box"/>Produtos</a>@endprumoPermission
        @prumoPermission('finance.view')<a href="{{ route('finance.index') }}"><x-icon name="finance"/>Financeiro</a>@endprumoPermission
        @if(in_array(auth()->user()->role,['owner','admin'],true))<a href="{{ route('onboarding.index') }}"><x-icon name="rocket"/>Implantação</a>@endif
        <a href="{{ route('account.status') }}"><x-icon name="account"/>Minha conta</a>
        @prumoPermission('settings.view')<a href="{{ route('settings.index') }}"><x-icon name="settings"/>Configurações</a>@endprumoPermission
    </nav>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn ghost full"><x-icon name="logout" size="16"/> Sair do PRUMO</button></form>
</aside>
@stack('scripts')
<script src="{{ asset('js/prumo.js') }}?v={{ rawurlencode(config('prumo.version')) }}" defer></script>
@include('partials.service-worker')
</body></html>
