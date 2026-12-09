@extends('layouts.public')

@section('title', 'Welcome')
@section('description', 'Welcome to the San Isidro Elementary School Library.')

@section('content')
    <section class="hero-panel" aria-labelledby="welcome-heading">
        <p class="eyebrow">San Isidro Elementary School</p>
        <h1 id="welcome-heading">Welcome to our library</h1>
        <p>Explore books for young readers, discover library news, and find your next story.</p>
        <form class="home-search" method="GET" action="{{ route('catalog.index') }}">
            <label for="home-search">Search books by title, author, ISBN or accession number</label>
            <div class="home-search-row">
                <input id="home-search" name="q" type="search" value="{{ request('q') }}" maxlength="120">
                <button class="button" type="submit">Search catalog</button>
            </div>
        </form>
    </section>
    <section class="public-section" aria-labelledby="featured-books-heading">
        <div class="section-heading">
            <h2 id="featured-books-heading">Featured books</h2>
            <a href="{{ route('catalog.index') }}">Browse the catalog</a>
        </div>
        @if ($featuredBooks->isNotEmpty())
            <div class="book-grid">
                @foreach ($featuredBooks as $book)
                    <x-public-book-card :book="$book" id-prefix="featured" />
                @endforeach
            </div>
        @else
            <p class="empty-state">No featured books are available yet. Browse the catalog to see the collection.</p>
        @endif
    </section>
    <section class="public-section" aria-labelledby="new-books-heading">
        <div class="section-heading">
            <h2 id="new-books-heading">Recently added</h2>
            <a href="{{ route('catalog.index', ['sort' => 'newest']) }}">See all books</a>
        </div>
        @if ($newBooks->isNotEmpty())
            <div class="book-grid">
                @foreach ($newBooks as $book)
                    <x-public-book-card :book="$book" id-prefix="new" />
                @endforeach
            </div>
        @else
            <p class="empty-state">There are no books in the catalog yet.</p>
        @endif
    </section>
    <section class="content-panel public-section" aria-labelledby="library-news-heading">
        <div class="section-heading">
            <h2 id="library-news-heading">Library news</h2>
            <a href="{{ route('announcements.index') }}">All announcements</a>
        </div>
        @if ($announcements->isNotEmpty())
            <ul class="announcement-list">
                @foreach ($announcements as $announcement)
                    <li>
                        <a href="{{ $announcement->type === 'event' ? route('events.show', $announcement->slug) : route('announcements.show', $announcement->slug) }}">
                            {{ $announcement->title }}
                        </a>
                        <span class="field-hint">
                            {{ $announcement->published_at->format('M j, Y') }}
                            · {{ $announcement->type === 'event' ? 'Event' : 'Announcement' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">There are no published announcements yet.</p>
        @endif
    </section>
    <section class="content-panel public-section" aria-labelledby="visit-heading">
        <h2 id="visit-heading">Visit the library</h2>
        <p><strong>Library hours:</strong> {{ $libraryHours }}</p>
        <p>Students and staff can <a href="{{ route('login') }}">log in to their library account</a>. Ask the librarian if you need a username or temporary password.</p>
        <a href="{{ route('rules') }}">Read the borrowing rules</a>
    </section>
@endsection
