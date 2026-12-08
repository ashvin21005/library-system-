@extends('layouts.public')
@section('title', 'Temporarily unavailable')
@section('description', 'The library system is temporarily unavailable.')
@section('content')
    @include('errors.status-content', ['code' => 503, 'title' => 'Temporarily unavailable', 'message' => 'The library system is temporarily unavailable. Please try again soon.'])
@endsection
