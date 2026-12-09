@extends('layouts.dashboard')

@section('title', 'Contact inquiry')

@section('content')
    <div class="page-heading">
        <p class="eyebrow"><a href="{{ route('admin.inquiries.index') }}">Contact inquiries</a></p>
        <h1>Contact inquiry</h1>
    </div>
    <article class="content-panel inquiry-detail">
        <dl class="public-book-details">
            <dt>Status</dt>
            <dd>
                @if ($inquiry->read_at)
                    <span class="status-badge status-neutral">Read</span>
                @else
                    <span class="status-badge status-open">Unread</span>
                @endif
            </dd>
            <dt>Name</dt><dd>{{ $inquiry->name }}</dd>
            <dt>Contact</dt><dd>{{ $inquiry->contact }}</dd>
            <dt>Received</dt><dd><time datetime="{{ $inquiry->created_at->toIso8601String() }}">{{ $inquiry->created_at->format('M j, Y g:i A') }}</time></dd>
        </dl>
        <h2>Message</h2>
        <p class="inquiry-message">{{ $inquiry->message }}</p>
        <div class="action-row">
            @if (! $inquiry->read_at)
                <form method="POST" action="{{ route('admin.inquiries.read', $inquiry) }}" data-disable-submit>
                    @csrf
                    @method('PATCH')
                    <button class="button" type="submit">Mark as read</button>
                </form>
            @endif
            <a class="button button-secondary" href="{{ route('admin.inquiries.index') }}">Back to inquiries</a>
        </div>
    </article>
@endsection
