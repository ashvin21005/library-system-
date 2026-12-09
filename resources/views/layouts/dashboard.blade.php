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
                <svg class="icon brand-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 7v14"></path>
                    <path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"></path>
                    <path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"></path>
                </svg>
                <span>San Isidro ES Library</span>
            </a>
            <nav aria-label="Account navigation">
                @if (auth()->user()->role->canAccessDashboard())
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('portal') }}" @if (request()->routeIs('portal')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v14"></path><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v18H5.5A2.5 2.5 0 0 0 3 23z"></path><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v18h6.5a2.5 2.5 0 0 1 2.5 2z"></path></svg>
                        <span>My portal</span>
                    </a>
                @endif
                @if (auth()->user()->role->canAccessDashboard())
                    <a href="{{ route('inventory.books.index') }}" @if (request()->routeIs('inventory.books.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22.5z"></path><path d="M4 5.5v17"></path><path d="M8 7h8M8 11h8"></path></svg>
                        <span>Books</span>
                    </a>
                    <a href="{{ route('inventory.categories.index') }}" @if (request()->routeIs('inventory.categories.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="8" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect><rect x="13" y="13" width="8" height="8" rx="1"></rect></svg>
                        <span>Categories</span>
                    </a>
                    <a href="{{ route('inventory.shelves.index') }}" @if (request()->routeIs('inventory.shelves.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18M3 12h18M3 19h18"></path><path d="M6 5v7M11 12v7M17 5v7"></path></svg>
                        <span>Shelves</span>
                    </a>
                    <a href="{{ route('borrowers.index') }}" @if (request()->routeIs('borrowers.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"></circle><path d="M3 20v-1a6 6 0 0 1 12 0v1zM16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.6v1.4"></path></svg>
                        <span>Borrowers</span>
                    </a>
                    <a href="{{ route('circulation.desk') }}" @if (request()->routeIs('circulation.desk')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h15l-3-3M20 17H5l3 3"></path><path d="M19 7a7 7 0 0 1 0 10M5 17A7 7 0 0 1 5 7"></path></svg>
                        <span>Circulation desk</span>
                    </a>
                    <a href="{{ route('circulation.loans.index') }}" @if (request()->routeIs('circulation.loans.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 4.5h6M9 10h6M9 14h6M9 18h3"></path></svg>
                        <span>Loans</span>
                    </a>
                    <a href="{{ route('reports.index') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V4M4 20h17"></path><path d="m7 15 4-4 3 2 6-7"></path></svg>
                        <span>Reports</span>
                    </a>
                    @can('viewAny', \App\Models\User::class)
                        <a href="{{ route('admin.announcements.index') }}" @if (request()->routeIs('admin.announcements.*')) aria-current="page" @endif>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13V6a2 2 0 0 1 2-2h10l4 4v9a2 2 0 0 1-2 2H9"></path><path d="M16 4v5h5M3 18h10M8 15l5 3-5 3z"></path></svg>
                            <span>Announcements</span>
                        </a>
                        <a href="{{ route('admin.inquiries.index') }}" @if (request()->routeIs('admin.inquiries.*')) aria-current="page" @endif>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v12H9l-5 4z"></path><path d="M8 9h8M8 13h5"></path></svg>
                            <span>Inquiries</span>
                        </a>
                        <a href="{{ route('admin.settings.edit') }}" @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8z"></path></svg>
                            <span>Settings</span>
                        </a>
                        <a href="{{ route('admin.staff.index') }}" @if (request()->routeIs('admin.staff.*')) aria-current="page" @endif>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"></circle><path d="M3 20v-1a6 6 0 0 1 12 0v1zM16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.6v1.4"></path></svg>
                            <span>Staff accounts</span>
                        </a>
                        <a href="{{ route('admin.activity-log.index') }}" @if (request()->routeIs('admin.activity-log.*')) aria-current="page" @endif>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                            <span>Activity log</span>
                        </a>
                    @endcan
                @else
                    <a href="{{ route('portal.loans.index') }}" @if (request()->routeIs('portal.loans.*')) aria-current="page" @endif>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 4.5h6M9 10h6M9 14h6M9 18h3"></path></svg>
                        <span>My books and history</span>
                    </a>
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
