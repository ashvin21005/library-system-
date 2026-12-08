@extends('layouts.public')

@section('title', 'Log in')
@section('description', 'Log in to your San Isidro Elementary School Library account.')
@section('noindex', true)

@section('content')
    <section class="form-panel" aria-labelledby="login-heading">
        <p class="eyebrow">Library account</p>
        <h1 id="login-heading">Log in</h1>
        <p>Use the username and password provided by the librarian.</p>
        <form method="POST" action="{{ route('login.store') }}" data-disable-submit>
            @csrf
            <div class="form-field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" required autofocus maxlength="64" @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                @error('username')
                    <p class="field-error" id="username-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p class="field-error" id="password-error">{{ $message }}</p>
                @enderror
            </div>
            <button class="button button-full" type="submit">Log in</button>
        </form>
    </section>
@endsection
