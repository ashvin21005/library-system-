@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Library staff</p>
        <h1>Dashboard</h1>
    </div>
    <section class="dashboard-metrics" aria-label="Library overview">
        <article class="metric-card">
            <span class="metric-label">Total titles</span>
            <strong class="metric-value">{{ number_format($totalTitles) }}</strong>
        </article>
        <article class="metric-card">
            <span class="metric-label">Physical copies</span>
            <strong class="metric-value">{{ number_format($totalCopies) }}</strong>
        </article>
        <article class="metric-card">
            <span class="metric-label">Currently on loan</span>
            <strong class="metric-value">{{ number_format($onLoanCount) }}</strong>
        </article>
        <article class="metric-card metric-card-warning">
            <span class="metric-label">Overdue</span>
            <strong class="metric-value">{{ number_format($overdueCount) }}</strong>
        </article>
        <article class="metric-card">
            <span class="metric-label">Due today</span>
            <strong class="metric-value">{{ number_format($dueTodayCount) }}</strong>
        </article>
    </section>

    <section class="content-panel dashboard-section" aria-labelledby="shortcuts-heading">
        <div class="section-heading">
            <h2 id="shortcuts-heading">Quick links</h2>
        </div>
        <div class="dashboard-shortcuts">
            <a class="shortcut-card" href="{{ route('inventory.books.index') }}">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22.5z"></path><path d="M4 5.5v17"></path><path d="M8 7h8M8 11h8"></path></svg>
                <span>Manage inventory</span>
            </a>
            <a class="shortcut-card" href="{{ route('borrowers.index') }}">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"></circle><path d="M3 20v-1a6 6 0 0 1 12 0v1zM16 5.5a3 3 0 0 1 0 5.8M18 14a5 5 0 0 1 3 4.6v1.4"></path></svg>
                <span>Borrowers</span>
            </a>
            <a class="shortcut-card" href="{{ route('circulation.desk') }}">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h15l-3-3M20 17H5l3 3"></path><path d="M19 7a7 7 0 0 1 0 10M5 17A7 7 0 0 1 5 7"></path></svg>
                <span>Circulation desk</span>
            </a>
            <a class="shortcut-card" href="{{ route('reports.index') }}">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V4M4 20h17"></path><path d="m7 15 4-4 3 2 6-7"></path></svg>
                <span>Reports</span>
            </a>
            @if ($isAdmin)
                <a class="shortcut-card" href="{{ route('admin.announcements.index') }}">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13V6a2 2 0 0 1 2-2h10l4 4v9a2 2 0 0 1-2 2H9"></path><path d="M16 4v5h5M3 18h10M8 15l5 3-5 3z"></path></svg>
                    <span>Announcements</span>
                </a>
                <a class="shortcut-card" href="{{ route('admin.settings.edit') }}">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8z"></path></svg>
                    <span>Library settings</span>
                </a>
            @endif
        </div>
    </section>

    <section class="content-panel dashboard-section" aria-labelledby="recent-activity-heading">
        <div class="section-heading">
            <h2 id="recent-activity-heading">Recent activity</h2>
            @if ($isAdmin)
                <a href="{{ route('admin.activity-log.index') }}">View activity log</a>
            @endif
        </div>
        <div class="table-scroll" role="region" aria-label="Recent library activity" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Action</th>
                        <th scope="col">Staff member</th>
                        <th scope="col">When</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentActivity as $activity)
                        <tr>
                            <td>{{ str($activity->action)->replace('_', ' ')->title() }}</td>
                            <td>{{ $activity->user?->name ?? 'Former account' }}</td>
                            <td><time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('M j, Y g:i A') }}</time></td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><span class="empty-state">No staff activity has been recorded yet.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
