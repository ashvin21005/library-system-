@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Library staff</p>
        <h1>Dashboard</h1>
    </div>
    <section class="content-panel">
        <h2>Welcome, {{ auth()->user()->name }}</h2>
        <p>Your library workspace is ready. Inventory and circulation tools will appear here as they are added.</p>
    </section>
@endsection
