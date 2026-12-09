@extends('layouts.dashboard')

@section('title', 'Announcements and events')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Admin tools</p>
        <h1>Announcements and events</h1>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <p>Drafts stay private. Published items appear on the public portal.</p>
            <a class="button" href="{{ route('admin.announcements.create') }}">Add announcement</a>
        </div>
        <div class="table-scroll" role="region" aria-label="Announcements and events" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Type</th>
                        <th scope="col">Publication</th>
                        <th scope="col">Event date</th>
                        <th scope="col">Created by</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $announcement)
                        <tr>
                            <td>
                                <strong>{{ $announcement->title }}</strong>
                                <br><span class="field-hint">/{{ $announcement->slug }}</span>
                            </td>
                            <td>{{ ucfirst($announcement->type) }}</td>
                            <td>
                                @if ($announcement->published_at && $announcement->published_at->isPast())
                                    <span class="status-badge status-active">Published</span>
                                @else
                                    <span class="status-badge status-neutral">Draft</span>
                                @endif
                            </td>
                            <td>{{ $announcement->event_date?->format('M j, Y') ?? '—' }}</td>
                            <td>{{ $announcement->creator?->name ?? 'Former account' }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="button button-secondary" href="{{ route('admin.announcements.edit', $announcement) }}">Edit</a>
                                    <button class="button button-danger" type="button" data-open-dialog="delete-announcement-{{ $announcement->id }}">Delete</button>
                                </div>
                                <dialog class="confirm-dialog" id="delete-announcement-{{ $announcement->id }}" aria-labelledby="delete-announcement-title-{{ $announcement->id }}">
                                    <h2 id="delete-announcement-title-{{ $announcement->id }}">Delete this item?</h2>
                                    <p>“{{ $announcement->title }}” will be permanently removed from the library portal.</p>
                                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" data-disable-submit>
                                        @csrf
                                        @method('DELETE')
                                        <div class="action-row">
                                            <button class="button button-danger" type="submit">Delete item</button>
                                            <button class="button button-secondary" type="button" data-close-dialog>Cancel</button>
                                        </div>
                                    </form>
                                </dialog>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><span class="empty-state">No announcements or events have been created.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Announcement pages">{{ $announcements->links() }}</nav>
    </section>
@endsection
