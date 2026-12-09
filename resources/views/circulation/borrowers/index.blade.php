@extends('layouts.dashboard')

@section('title', 'Borrowers')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Circulation</p>
        <h1>Borrowers</h1>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <form method="GET" action="{{ route('borrowers.index') }}" class="inventory-toolbar" role="search">
                <div class="form-field">
                    <label for="search">Search borrower number or name</label>
                    <input id="search" name="search" type="search" value="{{ old('search', request('search')) }}" maxlength="100">
                </div>
                <button class="button button-secondary" type="submit">Search</button>
                @error('search')<p class="field-error">{{ $message }}</p>@enderror
            </form>
            @can('create', \App\Models\Borrower::class)
                <a class="button" href="{{ route('borrowers.create') }}">Register borrower</a>
            @endcan
        </div>
        <div class="table-scroll" role="region" aria-label="Borrowers" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Borrower</th>
                        <th scope="col">Type</th>
                        <th scope="col">Open loans</th>
                        <th scope="col">Account</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($borrowers as $borrower)
                        <tr>
                            <td>
                                <strong>{{ $borrower->fullName() }}</strong>
                                <br><span class="field-hint">{{ $borrower->borrower_no }}</span>
                            </td>
                            <td>{{ ucfirst($borrower->type->value) }}</td>
                            <td>{{ $borrower->open_loans_count }}</td>
                            <td>
                                @if (! $borrower->is_active)
                                    <span class="status-badge status-inactive">Inactive</span>
                                @elseif ($borrower->user)
                                    <span class="status-badge status-active">Login active</span>
                                @else
                                    <span class="status-badge status-neutral">No login</span>
                                @endif
                            </td>
                            <td><a class="button button-secondary" href="{{ route('borrowers.show', $borrower) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No borrowers match this search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Borrower pages">{{ $borrowers->links() }}</nav>
    </section>
@endsection
