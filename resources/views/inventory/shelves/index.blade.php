@extends('layouts.dashboard')

@section('title', 'Shelves')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>Shelves</h1>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <p>Maintain shelf locations for physical copies.</p>
            @can('create', \App\Models\Shelf::class)
                <a class="button" href="{{ route('inventory.shelves.create') }}">Add shelf</a>
            @endcan
        </div>
        <div class="table-scroll" role="region" aria-label="Library shelves" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Shelf</th>
                        <th scope="col">Copies</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shelves as $shelf)
                        <tr>
                            <td><strong>{{ $shelf->code }}</strong></td>
                            <td>{{ $shelf->name }}</td>
                            <td>{{ $shelf->copies_count }}</td>
                            <td>
                                <div class="table-actions">
                                    @can('update', $shelf)
                                        <a class="button button-secondary" href="{{ route('inventory.shelves.edit', $shelf) }}">Edit</a>
                                    @endcan
                                    @can('delete', $shelf)
                                        <form method="POST" action="{{ route('inventory.shelves.destroy', $shelf) }}" data-disable-submit data-confirm="Delete shelf {{ $shelf->code }}? Assigned copies will become unassigned.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button button-danger" type="submit">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No shelves have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Shelf pages">{{ $shelves->links() }}</nav>
    </section>
@endsection
