@extends('layouts.public')

@section('title', $type === 'event' ? 'Events' : 'Announcements')
@section('description', $type === 'event' ? 'Upcoming library events.' : 'News and announcements from the school library.')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Library news</p>
        <h1>{{ $type === 'event' ? 'Events' : 'Announcements' }}</h1>
        <p>Updates shared by the library. Only published items appear here.</p>
    </div>
    <nav class="action-row public-tabs" aria-label="News pages">
        <a class="button {{ $type === 'announcement' ? '' : 'button-secondary' }}" href="{{ route('announcements.index') }}" @if ($type === 'announcement') aria-current="page" @endif>Announcements</a>
        <a class="button {{ $type === 'event' ? '' : 'button-secondary' }}" href="{{ route('events.index') }}" @if ($type === 'event') aria-current="page" @endif>Events</a>
    </nav>
    <section class="content-panel public-section">
        @if ($announcements->isNotEmpty())
            <div class="announcement-cards">
                @foreach ($announcements as $announcement)
                    <article class="announcement-card">
                        <p class="eyebrow">
                            @if ($type === 'event' && $announcement->event_date)
                                {{ $announcement->event_date->format('M j, Y') }}
                            @else
                                Published {{ $announcement->published_at->format('M j, Y') }}
                            @endif
                        </p>
                        <h2>
                            <a href="{{ $type === 'event' ? route('events.show', $announcement->slug) : route('announcements.show', $announcement->slug) }}">
                                {{ $announcement->title }}
                            </a>
                        </h2>
                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 220) }}</p>
                        <a href="{{ $type === 'event' ? route('events.show', $announcement->slug) : route('announcements.show', $announcement->slug) }}">Read more</a>
                    </article>
                @endforeach
            </div>
            <x-pagination :paginator="$announcements" />
        @else
            <p class="empty-state">There are no published {{ $type === 'event' ? 'events' : 'announcements' }} yet.</p>
        @endif
    </section>
@endsection
