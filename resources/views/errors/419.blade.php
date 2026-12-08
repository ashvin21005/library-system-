@extends('layouts.public')
@section('title', 'Page expired')
@section('description', 'Your library session expired. Return to the page and try again.')
@section('content')
    @include('errors.status-content', ['code' => 419, 'title' => 'Page expired', 'message' => 'Your session expired. Return to the page and try again.'])
@endsection
