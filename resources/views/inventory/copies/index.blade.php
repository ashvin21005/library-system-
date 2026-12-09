@extends('layouts.dashboard')

@section('title', 'Copies for '.$book->title)

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>Copies</h1>
        <p><a href="{{ route('inventory.books.show', $book) }}">{{ $book->title }}</a></p>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <p>Each physical copy has its own accession number and status.</p>
            @can('create', \App\Models\BookCopy::class)
                @if (! $book->archived_at)
                    <a class="button" href="{{ route('inventory.books.copies.create', $book) }}">Add copy</a>
                @endif
            @endcan
        </div>
        <div class="table-scroll" role="region" aria-label="Book copies" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Accession number</th>
                        <th scope="col">Status</th>
                        <th scope="col">Shelf</th>
                        <th scope="col">Acquired</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($copies as $copy)
                        <tr>
                            <td><strong>{{ $copy->accession_number }}</strong></td>
                            <td><span class="status-badge status-{{ $copy->status->value }}">{{ ucfirst($copy->status->value) }}</span></td>
                            <td>{{ $copy->shelf ? $copy->shelf->code.' - '.$copy->shelf->name : 'Unassigned' }}</td>
                            <td>{{ $copy->acquired_at?->format('M j, Y') ?: 'Not recorded' }}</td>
                            <td>
                                <div class="table-actions">
                                    @can('update', $copy)
                                        <a class="button button-secondary" href="{{ route('inventory.books.copies.edit', [$book, $copy]) }}">Edit</a>
                                    @endcan
                                    @can('delete', $copy)
                                        @if ($copy->transactions_count === 0)
                                            <form method="POST" action="{{ route('inventory.books.copies.destroy', [$book, $copy]) }}" data-disable-submit data-confirm="Delete copy {{ $copy->accession_number }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button button-danger" type="submit">Delete</button>
                                            </form>
                                        @else
                                            <span class="field-hint">Loan history</span>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No copies have been added to this title.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Copy pages">{{ $copies->links() }}</nav>
    </section>
@endsection
