@extends('layouts.dashboard')

@section('title', 'Books')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>Books</h1>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <form method="GET" action="{{ route('inventory.books.index') }}" role="search" class="inventory-toolbar">
                <div class="form-field">
                    <label for="search">Search titles, authors, ISBNs or accession numbers</label>
                    <input id="search" name="search" type="search" value="{{ old('search', request('search')) }}" maxlength="100">
                </div>
                <button class="button button-secondary" type="submit">Search</button>
                @error('search')<p class="field-error">{{ $message }}</p>@enderror
            </form>
            @can('create', \App\Models\Book::class)
                <a class="button" href="{{ route('inventory.books.create') }}">Add book</a>
            @endcan
        </div>
        <div class="table-scroll" role="region" aria-label="Book inventory" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Cover</th>
                        <th scope="col">Title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Copies</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $book)
                        <tr>
                            <td><x-book-cover :book="$book" /></td>
                            <td>
                                <strong>{{ $book->title }}</strong>
                                <br><span class="field-hint">{{ $book->author }}</span>
                            </td>
                            <td>{{ $book->category->name }}</td>
                            <td>{{ $book->copies_count }}</td>
                            <td>
                                @if ($book->archived_at)
                                    <span class="status-badge status-archived">Archived</span>
                                @else
                                    <span class="status-badge status-active">Active</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="button button-secondary" href="{{ route('inventory.books.show', $book) }}">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No books match this search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Book pages">{{ $books->links() }}</nav>
    </section>
@endsection
