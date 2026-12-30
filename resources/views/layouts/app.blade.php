<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#081a2f">
    <meta name="description" content="Unofficial demo for Hobort Shipping: US to Ghana parcel shipping with clear quotes, tracking and delivery updates.">
    <title>@yield('title', 'Parcels from the US to Ghana') · {{ config('hobort.company') }} (unofficial demo)</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('hobort-theme');
                if (saved === 'light' || saved === 'dark') document.documentElement.dataset.theme = saved;
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}?v=5">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<div class="demo-banner" role="note">
    <span class="demo-pill">Unofficial demo</span>
    <span>Not affiliated with Hobort Shipping · Sample data · Payments and messages are simulated</span>
</div>

<header class="site-header">
    <div class="container header-top">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark" aria-hidden="true">H</span>
            <span>Hobort Shipping <small>Concept demo · US → Ghana</small></span>
        </a>
        <div class="header-tools">
            <button type="button" class="theme-btn" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false">Dark mode</button>
            <button type="button" class="menu-toggle" data-menu-toggle aria-expanded="false" aria-controls="primary-nav">
                <span class="menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
                <span class="menu-label">Menu</span>
            </button>
        </div>
    </div>

    <nav class="container main-nav" id="primary-nav" aria-label="Main">
        @auth
            @php $homeRoute = auth()->user()->homeRouteName(); @endphp
            <a href="{{ route($homeRoute) }}" @if(request()->routeIs($homeRoute)) aria-current="page" @endif>Dashboard</a>
        @else
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
        @endauth
        <a href="{{ route('services') }}" @if(request()->routeIs('services')) aria-current="page" @endif>Services</a>
        <a class="nav-quote" href="{{ route('quote.show') }}" @if(request()->routeIs('quote.*')) aria-current="page" @endif>Get a quote</a>
        <a href="{{ route('track.form') }}" @if(request()->routeIs('track.*')) aria-current="page" @endif>Track a parcel</a>
        @auth
            @if(auth()->user()->isCustomer())
                <a href="{{ route('support.show') }}" @if(request()->routeIs('support.*')) aria-current="page" @endif>Support chat</a>
                <a href="{{ route('customer.alerts.index') }}" class="@if(request()->routeIs('customer.alerts.*')) is-current @endif">
                    Alerts @if($navUnread > 0)<span class="badge-count" aria-label="{{ $navUnread }} unread">{{ $navUnread }}</span>@endif
                </a>
            @endif
            @if(auth()->user()->isStaff())
                <a href="{{ route('staff.messages.index') }}" @if(request()->routeIs('staff.messages.*')) aria-current="page" @endif>Messages</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Sign out</button>
            </form>
        @else
            <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
            <a class="nav-cta" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Create account</a>
        @endauth
    </nav>
</header>

@auth
    @include('partials.subnav')
@endauth

<div class="signal-strip" aria-hidden="true">
    <div class="signal-track">
        <span>US to Ghana <b>✦</b> Air &amp; sea freight <b>✦</b> Live tracking <b>✦</b> Arrival photos <b>✦</b> Consolidation savings <b>✦</b> Test-mode payments <b>✦</b> Door-to-door care <b>✦</b></span>
        <span>US to Ghana <b>✦</b> Air &amp; sea freight <b>✦</b> Live tracking <b>✦</b> Arrival photos <b>✦</b> Consolidation savings <b>✦</b> Test-mode payments <b>✦</b> Door-to-door care <b>✦</b></span>
    </div>
</div>

<main id="main-content" class="container page-main" tabindex="-1">
    @include('partials.errors')

    @foreach (['success' => 'flash-success', 'error' => 'flash-error', 'info' => 'flash-info', 'warning' => 'flash-warn', 'status' => 'flash-info'] as $flashKey => $flashClass)
        @if (session()->has($flashKey))
            <div class="flash {{ $flashClass }}" role="{{ $flashKey === 'error' ? 'alert' : 'status' }}">
                <div>{{ session($flashKey) }}</div>
            </div>
        @endif
    @endforeach

    @if (session()->has('delivery_code'))
        <div class="flash flash-warn" role="status">
            <div>
                <strong>Demo one-time delivery code:</strong>
                <span class="demo-code">{{ session('delivery_code') }}</span><br>
                <span class="small">Valid for 30 minutes and can be used once. In a real service this code goes by SMS or WhatsApp. In this demo it is shown here only.</span>
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand-col">
            <a class="brand footer-brand" href="{{ route('home') }}">
                <span class="brand-mark" aria-hidden="true">H</span>
                <span>Hobort Shipping <small>Concept demo · US → Ghana</small></span>
            </a>
            <p class="footer-note">A modern parcel shipping experience for the US to Ghana route. Clear prices, real-time style tracking and care at every step.</p>
            <span class="footer-demo-tag">Unofficial demo</span>
        </div>
        <div>
            <h3>Explore</h3>
            <div class="footer-col">
                <a href="{{ route('services') }}">Services</a>
                <a href="{{ route('quote.show') }}">Shipping estimate</a>
                <a href="{{ route('track.form') }}">Track a parcel</a>
                @auth
                    <a href="{{ route(auth()->user()->homeRouteName()) }}">Dashboard</a>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a href="{{ route('register') }}">Create account</a>
                @endauth
            </div>
        </div>
        <div>
            <h3>About this demo</h3>
            <p class="footer-note">Not affiliated with, endorsed by, or connected to Hobort Shipping. All names, parcels, photos, payments and messages are sample data. No real money moves. SMS, WhatsApp and email are simulated.</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© {{ date('Y') }} Hobort Shipping concept demo</span>
        <span>Built with Laravel · Blade · PostgreSQL</span>
    </div>
</footer>

@if (! auth()->check() || auth()->user()->isCustomer())
    <a class="fab" href="{{ route('support.show') }}" aria-label="Open support chat">Support chat</a>
@endif

    <script src="{{ asset('js/app.js') }}?v=5" defer></script>
</body>
</html>
