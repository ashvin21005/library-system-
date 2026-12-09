<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Library account">
    <title>@yield('title', 'Dashboard') | San Isidro ES Library</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar" id="dashboard-sidebar">
            <a class="brand" href="{{ auth()->user()->role->canAccessDashboard() ? route('dashboard') : route('portal') }}">
                San Isidro ES Library
            </a>
            <nav aria-label="Account navigation">
                @if (auth()->user()->role->canAccessDashboard())
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a href="{{ route('portal') }}">My portal</a>
                @endif
                @if (auth()->user()->role->canAccessDashboard())
                    <a href="{{ route('inventory.books.index') }}">Books</a>
                    <a href="{{ route('inventory.categories.index') }}">Categories</a>
                    <a href="{{ route('inventory.shelves.index') }}">Shelves</a>
                    <a href="{{ route('borrowers.index') }}">Borrowers</a>
                    <a href="{{ route('circulation.desk') }}">Circulation desk</a>
                    <a href="{{ route('circulation.loans.index') }}">Loans</a>
                @else
                    <a href="{{ route('portal.loans.index') }}">My books and history</a>
                @endif
            </nav>
            <form method="POST" action="{{ route('logout') }}" data-disable-submit>
                @csrf
                <button class="button button-secondary button-full" type="submit">Log out</button>
            </form>
        </aside>
        <div class="dashboard-main">
            <header class="dashboard-header">
                <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="dashboard-sidebar">
                    <span class="sr-only">Toggle account navigation</span>
                    <span aria-hidden="true">Menu</span>
                </button>
                <p class="user-greeting">Signed in as {{ auth()->user()->name }}</p>
            </header>
            <main id="main-content" class="dashboard-content">
                @include('components.flash')
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
