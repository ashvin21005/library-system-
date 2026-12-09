@extends('layouts.dashboard')

@section('title', 'My portal')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Borrower account</p>
        <h1>My library portal</h1>
    </div>
    <section class="content-panel">
        <h2>Hello, {{ auth()->user()->name }}</h2>
        <p>Your current loans and borrowing history will appear here.</p>
        <a class="button" href="{{ route('portal.loans.index') }}">View my books and loan history</a>
        <a href="{{ route('password.change.edit') }}">Change password</a>
    </section>
@endsection
