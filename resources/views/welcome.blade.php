@extends('layouts.public')

@section('title', 'Welcome')
@section('description', 'Welcome to the San Isidro Elementary School Library.')

@section('content')
    <section class="hero-panel" aria-labelledby="welcome-heading">
        <p class="eyebrow">San Isidro Elementary School</p>
        <h1 id="welcome-heading">Welcome to our library</h1>
        <p>Explore books for young readers, discover library news, and find your next story.</p>
        <div class="action-row">
            <a class="button" href="{{ route('catalog.index') }}">Browse the catalog</a>
            <a class="button button-secondary" href="{{ route('login') }}">Library account</a>
        </div>
    </section>
@endsection
