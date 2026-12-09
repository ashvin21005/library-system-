@extends('layouts.dashboard')

@section('title', 'Contact inquiries')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Admin tools</p>
        <h1>Contact inquiries</h1>
        <p>Messages from the public contact form. Handle messages privately and avoid sharing student details.</p>
    </div>
    <section class="content-panel">
        <div class="table-scroll" role="region" aria-label="Contact inquiries" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Status</th>
                        <th scope="col">Name</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Received</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inquiries as $inquiry)
                        <tr>
                            <td>
                                @if ($inquiry->read_at)
                                    <span class="status-badge status-neutral">Read</span>
                                @else
                                    <span class="status-badge status-open">Unread</span>
                                @endif
                            </td>
                            <td>{{ $inquiry->name }}</td>
                            <td>{{ $inquiry->contact }}</td>
                            <td><time datetime="{{ $inquiry->created_at->toIso8601String() }}">{{ $inquiry->created_at->format('M j, Y g:i A') }}</time></td>
                            <td><a class="button button-secondary" href="{{ route('admin.inquiries.show', $inquiry) }}">Read message</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><span class="empty-state">There are no contact inquiries.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Inquiry pages">{{ $inquiries->links() }}</nav>
    </section>
@endsection
