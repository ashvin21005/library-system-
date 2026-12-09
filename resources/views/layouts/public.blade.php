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
        <a class="brand" href="{{ route('home') }}">San Isidro ES Library</a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="public-navigation">
            <span class="sr-only">Toggle navigation</span>
            <span aria-hidden="true">Menu</span>
        </button>
        <nav class="public-navigation" id="public-navigation" aria-label="Main navigation">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('catalog.index') }}">Catalog</a>
            <a href="{{ route('announcements.index') }}">Announcements</a>
            <a href="{{ route('events.index') }}">Events</a>
            <a href="{{ route('rules') }}">Borrowing rules</a>
            <a href="{{ route('about') }}">About</a>
            <a href="{{ route('contact') }}">Contact</a>
            <a href="{{ route('login') }}">Log in</a>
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
