@props(['book', 'idPrefix' => 'catalog'])

<article class="book-card">
    <a class="book-card-cover" href="{{ route('catalog.show', $book) }}" aria-label="View {{ $book->title }}">
        <x-book-cover :book="$book" :id-prefix="$idPrefix" />
    </a>
    <div class="book-card-content">
        <h3><a href="{{ route('catalog.show', $book) }}">{{ $book->title }}</a></h3>
        <p class="book-card-author">{{ $book->author }}</p>
        <span class="availability-badge {{ $book->available_copies_count > 0 ? 'is-available' : 'is-unavailable' }}">
            @if ($book->available_copies_count > 0)
                Available: {{ $book->available_copies_count }} of {{ $book->public_copies_count }} copies
            @else
                Not currently available ({{ $book->available_copies_count }} of {{ $book->public_copies_count }} copies)
            @endif
        </span>
    </div>
</article>
