@extends('layouts.public')

@section('title', 'Catalog')
@section('description', 'Search books in the San Isidro Elementary School Library catalog.')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Library collection</p>
        <h1>Book catalog</h1>
        <p>Search titles, authors, ISBNs or copy accession numbers. Use the filters to narrow the list.</p>
    </div>
    <section class="content-panel catalog-panel" aria-label="Catalog search and filters">
        <form class="catalog-filters" method="GET" action="{{ route('catalog.index') }}">
            <div class="form-field catalog-search-field">
                <label for="catalog-search">Search books</label>
                <input id="catalog-search" name="q" type="search" value="{{ $filters['q'] }}" maxlength="120">
                @error('q')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="grade_band">Grade level</label>
                <select id="grade_band" name="grade_band">
                    <option value="">All grade levels</option>
                    <option value="grades_1_3" @selected($filters['grade_band'] === 'grades_1_3')>Grades 1–3</option>
                    <option value="grades_4_6" @selected($filters['grade_band'] === 'grades_4_6')>Grades 4–6</option>
                    <option value="all_levels" @selected($filters['grade_band'] === 'all_levels')>All levels</option>
                </select>
                @error('grade_band')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="availability">Availability</label>
                <select id="availability" name="availability">
                    <option value="all" @selected($filters['availability'] === 'all')>Show all books</option>
                    <option value="available" @selected($filters['availability'] === 'available')>Available now</option>
                </select>
                @error('availability')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort">
                    <option value="newest" @selected($filters['sort'] === 'newest')>Recently added</option>
                    <option value="title" @selected($filters['sort'] === 'title')>Title</option>
                    <option value="author" @selected($filters['sort'] === 'author')>Author</option>
                    <option value="availability" @selected($filters['sort'] === 'availability')>Availability</option>
                </select>
                @error('sort')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="catalog-actions">
                <button class="button" type="submit">Apply filters</button>
                <a class="button button-secondary" href="{{ route('catalog.index') }}">Clear</a>
            </div>
        </form>
    </section>

    <section class="public-section" aria-label="Catalog results">
        <p class="result-count" aria-live="polite">
            {{ $books->total() }} {{ \Illuminate\Support\Str::plural('book', $books->total()) }} found
        </p>
        @if ($books->isNotEmpty())
            <div class="book-grid">
                @foreach ($books as $book)
                    <x-public-book-card :book="$book" id-prefix="catalog" />
                @endforeach
            </div>
            <x-pagination :paginator="$books" />
        @else
            <p class="empty-state">No books match these search options. Try a different word or clear the filters.</p>
        @endif
    </section>
@endsection
