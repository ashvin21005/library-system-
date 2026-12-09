@extends('layouts.dashboard')

@section('title', 'Activity log')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Admin tools</p>
        <h1>Activity log</h1>
        <p>Recent staff actions are shown here. Borrower contact information is not included in activity descriptions.</p>
    </div>
    <section class="content-panel">
        <div class="table-scroll" role="region" aria-label="Library activity log" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">Staff member</th>
                        <th scope="col">Action</th>
                        <th scope="col">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activityLogs as $activity)
                        <tr>
                            <td><time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('M j, Y g:i A') }}</time></td>
                            <td>{{ $activity->user?->name ?? 'Former account' }}</td>
                            <td>{{ str($activity->action)->replace('_', ' ')->title() }}</td>
                            <td>{{ $activity->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><span class="empty-state">No activity has been recorded yet.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Activity log pages">{{ $activityLogs->links() }}</nav>
    </section>
@endsection
