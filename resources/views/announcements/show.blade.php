@extends('layouts.public')

@section('title', $announcement->title)
@section('description', \Illuminate\Support\Str::limit(strip_tags($announcement->body), 155))

@section('content')
    <article class="content-panel announcement-detail">
        <p class="eyebrow">
            @if ($announcement->type === 'event' && $announcement->event_date)
                Event · {{ $announcement->event_date->format('M j, Y') }}
            @else
                Published {{ $announcement->published_at->format('M j, Y') }}
            @endif
        </p>
        <h1>{{ $announcement->title }}</h1>
        <div class="announcement-body">{{ $announcement->body }}</div>
        <p class="back-link">
            <a href="{{ $announcement->type === 'event' ? route('events.index') : route('announcements.index') }}">
                Back to {{ $announcement->type === 'event' ? 'events' : 'announcements' }}
            </a>
        </p>
    </article>
@endsection
