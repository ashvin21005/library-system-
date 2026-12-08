@extends('layouts.public')
@section('title', 'Something went wrong')
@section('description', 'The library system could not complete your request.')
@section('content')
    @include('errors.status-content', ['code' => 500, 'title' => 'Something went wrong', 'message' => 'We could not complete your request. Please try again later.'])
@endsection
