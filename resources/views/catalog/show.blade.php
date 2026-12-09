@extends('layouts.public')

@section('title', $book->title)
@section('description', \Illuminate\Support\Str::limit(strip_tags($book->synopsis ?: $book->title.' by '.$book->author), 155))

@section('content')
    <div class="page-heading">
        <p class="eyebrow"><a href="{{ route('catalog.index') }}">Book catalog</a></p>
        <h1>{{ $book->title }}</h1>
        @if ($book->subtitle)
            <p>{{ $book->subtitle }}</p>
        @endif
    </div>
    <section class="content-panel book-details">
        <x-book-cover :book="$book" large id-prefix="details" />
        <div>
            <p class="book-detail-author">By {{ $book->author }}</p>
            <span class="availability-badge {{ $book->available_copies_count > 0 ? 'is-available' : 'is-unavailable' }}">
                @if ($book->available_copies_count > 0)
                    Available: {{ $book->available_copies_count }} of {{ $book->public_copies_count }} copies
                @else
                    Not currently available: {{ $book->available_copies_count }} of {{ $book->public_copies_count }} copies
                @endif
            </span>
            <dl class="public-book-details">
                <dt>Category</dt><dd>{{ $book->category->name }}</dd>
                <dt>Grade level</dt>
                <dd>{{ match ($book->grade_band->value) {
                    'grades_1_3' => 'Grades 1–3',
                    'grades_4_6' => 'Grades 4–6',
                    default => 'All levels',
                } }}</dd>
                @if ($book->isbn)
                    <dt>ISBN</dt><dd>{{ $book->isbn }}</dd>
                @endif
                @if ($book->publisher)
                    <dt>Publisher</dt><dd>{{ $book->publisher }}</dd>
                @endif
                @if ($book->published_year)
                    <dt>Published</dt><dd>{{ $book->published_year }}</dd>
                @endif
            </dl>
            @if ($book->synopsis)
                <h2>About this book</h2>
                <p class="book-synopsis">{{ $book->synopsis }}</p>
            @endif
            <h2>Available shelf locations</h2>
            @if ($book->copies->isNotEmpty())
                <ul class="shelf-list">
                    @foreach ($book->copies as $copy)
                        <li>
                            @if ($copy->shelf)
                                {{ $copy->shelf->code }} — {{ $copy->shelf->name }}
                            @else
                                Ask library staff for the shelf location.
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty-state">No copies are currently available on the shelves.</p>
            @endif
        </div>
    </section>
@endsection
