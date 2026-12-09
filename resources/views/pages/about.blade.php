@extends('layouts.public')

@section('title', 'About the library')
@section('description', 'Learn about the San Isidro Elementary School Library and how to get help.')

@section('content')
    <article class="content-panel public-prose">
        <p class="eyebrow">San Isidro Elementary School</p>
        <h1>About the library</h1>
        <p>The school library supports students and teachers with books for reading, learning and classroom use. Browse the catalog or ask library staff for help finding a book.</p>
        <dl class="public-book-details">
            <dt>Address</dt><dd>{{ $settings['school_address'] }}</dd>
            <dt>Librarian</dt><dd>{{ $settings['librarian_name'] }}</dd>
            <dt>Library hours</dt><dd>{{ $settings['library_hours'] }}</dd>
            <dt>Phone</dt><dd>{{ $settings['school_phone'] }}</dd>
            <dt>Email</dt><dd>{{ $settings['school_email'] }}</dd>
        </dl>
        <p><a class="button" href="{{ route('contact') }}">Contact the library</a></p>
    </article>
@endsection
