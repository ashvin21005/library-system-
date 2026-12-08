@extends('layouts.public')

@section('title', 'Welcome')
@section('description', 'Welcome to the San Isidro Elementary School Library.')

@section('content')
    <section class="hero-panel" aria-labelledby="welcome-heading">
        <p class="eyebrow">San Isidro Elementary School</p>
        <h1 id="welcome-heading">Welcome to our library</h1>
        <p>Explore stories, learn something new, and visit the library for help finding your next book.</p>
        <a class="button" href="{{ route('login') }}">Log in to your account</a>
    </section>
    <section class="content-panel">
        <h2>A place to read and learn</h2>
        <p>Students and staff can sign in to see their library account. Ask the librarian for help if you need a username or a temporary password.</p>
    </section>
@endsection
