<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f7f8f1">
    <title>@yield('title', 'EcoRise')@hasSection('title') · EcoRise @endif</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="shell header-inner">
            <x-brand />

            <nav class="main-nav" aria-label="Main navigation">
                <a href="{{ route('campaigns.index') }}" @if(request()->routeIs('campaigns.*')) aria-current="page" @endif>Campaigns</a>
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.home') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>Admin</a>
                    @endif
                    <a href="{{ route('saved-campaigns.index') }}" @if(request()->routeIs('saved-campaigns.*')) aria-current="page" @endif>Saved</a>
                    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard*')) aria-current="page" @endif>My account</a>
                @endauth
            </nav>

            <div class="header-actions">
                @auth
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-outline button-small" type="submit">Sign out</button>
                    </form>
                @else
                    <a class="header-login" href="{{ route('signin') }}">Sign in</a>
                    <a class="button button-small" href="{{ route('signup') }}">Join EcoRise</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1">
        @yield('body')
    </main>

    <footer class="site-footer">
        <div class="shell footer-inner">
            <x-brand />
            <span>Environmental crowdfunding in Bangladesh</span>
            <a href="{{ route('campaigns.index') }}">Explore campaigns <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
