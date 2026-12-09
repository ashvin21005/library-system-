@extends('layouts.dashboard')

@section('title', $announcement->exists ? 'Edit announcement' : 'Create announcement')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Admin tools</p>
        <h1>{{ $announcement->exists ? 'Edit announcement or event' : 'Create announcement or event' }}</h1>
    </div>
    <section class="content-panel">
        <form class="inventory-form" method="POST" action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" data-disable-submit>
            @csrf
            @if ($announcement->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="title">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title', $announcement->title) }}" maxlength="255" required @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @error('title')<p class="field-error" id="title-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="type">Content type</label>
                <select id="type" name="type" required @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                    <option value="announcement" @selected(old('type', $announcement->type ?? 'announcement') === 'announcement')>Announcement</option>
                    <option value="event" @selected(old('type', $announcement->type) === 'event')>Event</option>
                </select>
                @error('type')<p class="field-error" id="type-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="event_date">Event date <span class="field-hint">(required for events)</span></label>
                <input id="event_date" name="event_date" type="date" value="{{ old('event_date', $announcement->event_date?->toDateString()) }}" @error('event_date') aria-invalid="true" aria-describedby="event-date-error" @enderror>
                @error('event_date')<p class="field-error" id="event-date-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="body">Message</label>
                <textarea id="body" name="body" rows="10" maxlength="20000" required @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body', $announcement->body) }}</textarea>
                @error('body')<p class="field-error" id="body-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field checkbox-field">
                <input type="hidden" name="is_published" value="0">
                <input id="is_published" name="is_published" type="checkbox" value="1" @checked(old('is_published', $announcement->published_at ? '1' : '0') === '1') @error('is_published') aria-invalid="true" aria-describedby="publish-error" @enderror>
                <label for="is_published">Publish on the public portal</label>
            </div>
            @error('is_published')<p class="field-error" id="publish-error">{{ $message }}</p>@enderror
            <div class="action-row">
                <button class="button" type="submit">{{ $announcement->exists ? 'Save changes' : 'Create item' }}</button>
                <a class="button button-secondary" href="{{ route('admin.announcements.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
