@extends('layouts.public')

@section('title', 'Change password')
@section('description', 'Set a new password for your library account.')
@section('noindex', true)

@section('content')
    <section class="form-panel" aria-labelledby="password-heading">
        <p class="eyebrow">Account security</p>
        <h1 id="password-heading">Choose a new password</h1>
        <p>Your temporary password must be changed before you can continue.</p>
        <form method="POST" action="{{ route('password.change.update') }}" data-disable-submit>
            @csrf
            @method('PUT')
            <div class="form-field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12" aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                <p class="field-hint" id="password-help">Use at least 12 characters.</p>
                @error('password')
                    <p class="field-error" id="password-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="form-field">
                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
            </div>
            <button class="button button-full" type="submit">Save new password</button>
        </form>
    </section>
@endsection
