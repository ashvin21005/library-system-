@extends('layouts.public')
@section('title', 'Page not found')
@section('description', 'The library page you requested could not be found.')
@section('content')
    @include('errors.status-content', ['code' => 404, 'title' => 'Page not found', 'message' => 'The page you requested could not be found.'])
@endsection
