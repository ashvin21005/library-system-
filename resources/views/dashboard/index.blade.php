@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Library staff</p>
        <h1>Dashboard</h1>
    </div>
    <section class="content-panel">
        <h2>Welcome, {{ auth()->user()->name }}</h2>
        <p>Your library workspace is ready.</p>
        <div class="action-row">
            <a class="button" href="{{ route('inventory.books.index') }}">Manage inventory</a>
            <a class="button button-secondary" href="{{ route('inventory.categories.index') }}">Categories</a>
            <a class="button button-secondary" href="{{ route('inventory.shelves.index') }}">Shelves</a>
            <a class="button button-secondary" href="{{ route('borrowers.index') }}">Borrowers</a>
            <a class="button button-secondary" href="{{ route('circulation.desk') }}">Circulation desk</a>
            <a class="button button-secondary" href="{{ route('circulation.loans.index') }}">Loans</a>
        </div>
    </section>
@endsection
