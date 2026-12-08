@extends('layouts.public')
@section('title', 'Please slow down')
@section('description', 'Too many requests were made. Please wait a moment and try again.')
@section('content')
    @include('errors.status-content', ['code' => 429, 'title' => 'Please slow down', 'message' => 'Too many requests were made. Please wait a moment and try again.'])
@endsection
