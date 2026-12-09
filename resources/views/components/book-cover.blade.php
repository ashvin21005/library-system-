@props(['book', 'large' => false, 'idPrefix' => 'cover'])

@if ($book->cover_path)
    <img
        class="book-cover{{ $large ? ' book-cover-large' : '' }}"
        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($book->cover_path) }}"
        alt="Cover of {{ $book->title }}"
        loading="lazy"
    >
@else
    <svg
        class="book-cover{{ $large ? ' book-cover-large' : '' }}"
        viewBox="0 0 160 220"
        role="img"
        aria-labelledby="book-cover-title-{{ $idPrefix }}-{{ $book->id }}"
    >
        <title id="book-cover-title-{{ $idPrefix }}-{{ $book->id }}">{{ $book->title }}</title>
        <rect width="160" height="220" rx="6" fill="#e8efe9"></rect>
        <path d="M24 28h112v164H24z" fill="#fff" stroke="#1b3a5c" stroke-width="3"></path>
        <text x="80" y="106" fill="#122941" font-size="12" font-weight="700" text-anchor="middle">
            {{ \Illuminate\Support\Str::limit($book->title, 24) }}
        </text>
    </svg>
@endif
