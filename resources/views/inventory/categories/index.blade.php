@extends('layouts.dashboard')

@section('title', 'Categories')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Inventory</p>
        <h1>Categories</h1>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <p>Organize titles into the library's book categories.</p>
            @can('create', \App\Models\Category::class)
                <a class="button" href="{{ route('inventory.categories.create') }}">Add category</a>
            @endcan
        </div>
        <div class="table-scroll" role="region" aria-label="Book categories" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col">Books</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <strong>{{ $category->name }}</strong>
                                <br><span class="field-hint">{{ $category->slug }}</span>
                            </td>
                            <td>{{ $category->books_count }}</td>
                            <td>
                                <div class="table-actions">
                                    @can('update', $category)
                                        <a class="button button-secondary" href="{{ route('inventory.categories.edit', $category) }}">Edit</a>
                                    @endcan
                                    @can('delete', $category)
                                        @if ($category->books_count === 0)
                                            <form method="POST" action="{{ route('inventory.categories.destroy', $category) }}" data-disable-submit data-confirm="Delete the {{ $category->name }} category?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="button button-danger" type="submit">Delete</button>
                                            </form>
                                        @else
                                            <span class="field-hint">In use</span>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No categories have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Category pages">{{ $categories->links() }}</nav>
    </section>
@endsection
