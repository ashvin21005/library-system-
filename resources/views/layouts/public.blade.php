<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'San Isidro Elementary School Library')">
    @hasSection('noindex')
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>@yield('title', 'San Isidro ES Library') | San Isidro ES Library</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body class="public-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <header class="public-header">
        <a class="brand" href="{{ route('home') }}">
            <svg class="icon brand-icon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 7v14"></path>
                <path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"></path>
                <path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"></path>
            </svg>
            <span>San Isidro ES Library</span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="public-navigation">
            <span class="sr-only">Toggle navigation</span>
            <span aria-hidden="true">Menu</span>
        </button>
        <nav class="public-navigation" id="public-navigation" aria-label="Main navigation">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*')) aria-current="page" @endif>Catalog</a>
            <a href="{{ route('announcements.index') }}" @if (request()->routeIs('announcements.*')) aria-current="page" @endif>Announcements</a>
            <a href="{{ route('events.index') }}" @if (request()->routeIs('events.*')) aria-current="page" @endif>Events</a>
            <a href="{{ route('rules') }}" @if (request()->routeIs('rules')) aria-current="page" @endif>Borrowing rules</a>
            <a href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif>About</a>
            <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
            <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Log in</a>
        </nav>
    </header>
    <main id="main-content" class="public-main">
        @include('components.flash')
        @yield('content')
    </main>
    <footer class="public-footer">
        <p>San Isidro Elementary School Library</p>
    </footer>
</body>
</html>
