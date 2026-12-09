@extends('layouts.dashboard')

@section('title', $book->title)

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>{{ $book->title }}</h1>
        @if ($book->archived_at)
            <p><span class="status-badge status-archived">Archived</span></p>
        @endif
    </div>
    <section class="content-panel">
        <div class="book-details">
            <x-book-cover :book="$book" large />
            <div>
                <dl>
                    <dt>Author</dt><dd>{{ $book->author }}</dd>
                    <dt>Subtitle</dt><dd>{{ $book->subtitle ?: 'Not provided' }}</dd>
                    <dt>ISBN</dt><dd>{{ $book->isbn ?: 'Not provided' }}</dd>
                    <dt>Category</dt><dd>{{ $book->category->name }}</dd>
                    <dt>Grade band</dt><dd>{{ str_replace('_', ' ', ucfirst($book->grade_band->value)) }}</dd>
                    <dt>Publisher</dt><dd>{{ $book->publisher ?: 'Not provided' }}</dd>
                    <dt>Published year</dt><dd>{{ $book->published_year ?: 'Not provided' }}</dd>
                    <dt>Copies</dt><dd>{{ $book->copies_count }}</dd>
                </dl>
                @if ($book->synopsis)
                    <h2>Synopsis</h2>
                    <p>{{ $book->synopsis }}</p>
                @endif
                <div class="action-row">
                    <a class="button button-secondary" href="{{ route('inventory.books.copies.index', $book) }}">Manage copies</a>
                    @can('update', $book)
                        <a class="button" href="{{ route('inventory.books.edit', $book) }}">Edit book</a>
                    @endcan
                    @can('create', \App\Models\BookCopy::class)
                        @if (! $book->archived_at)
                            <a class="button button-secondary" href="{{ route('inventory.books.copies.create', $book) }}">Add copy</a>
                        @endif
                    @endcan
                    @can('archive', $book)
                        @if (! $book->archived_at)
                            <form method="POST" action="{{ route('inventory.books.archive', $book) }}" data-disable-submit data-confirm="Archive {{ $book->title }}? It will no longer be offered in the catalog.">
                                @csrf
                                @method('PATCH')
                                <button class="button button-danger" type="submit">Archive book</button>
                            </form>
                        @endif
                    @endcan
                    @can('delete', $book)
                        @if ($book->copies_with_history_count === 0)
                            <form method="POST" action="{{ route('inventory.books.destroy', $book) }}" data-disable-submit data-confirm="Permanently delete {{ $book->title }} and its copies?">
                                @csrf
                                @method('DELETE')
                                <button class="button button-danger" type="submit">Delete book</button>
                            </form>
                        @else
                            <p class="field-hint">This book has loan history and cannot be deleted.</p>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </section>
@endsection
