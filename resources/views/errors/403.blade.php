@extends('layouts.public')
@section('title', 'Access denied')
@section('description', 'You do not have permission to view this library page.')
@section('noindex', true)
@section('content')
    @include('errors.status-content', ['code' => 403, 'title' => 'Access denied', 'message' => 'You do not have permission to view this page.'])
@endsection
