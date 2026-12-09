@extends('layouts.dashboard')

@section('title', $staff->exists ? 'Edit staff account' : 'Create staff account')

@section('content')
    <div class="page-heading">
        <p class="eyebrow"><a href="{{ route('admin.staff.index') }}">Staff accounts</a></p>
        <h1>{{ $staff->exists ? 'Edit staff account' : 'Create staff account' }}</h1>
    </div>
    <section class="content-panel staff-form-sections">
        <form class="inventory-form" method="POST" action="{{ $staff->exists ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" data-disable-submit>
            @csrf
            @if ($staff->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $staff->name) }}" maxlength="255" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username', $staff->username) }}" maxlength="80" autocomplete="username" required @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                @error('username')<p class="field-error" id="username-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="email">Email <span class="field-hint">(optional)</span></label>
                <input id="email" name="email" type="email" value="{{ old('email', $staff->email) }}" maxlength="255" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
            </div>
            @unless ($staff->exists)
                <p class="field-hint">The staff member will be required to change this temporary password after signing in.</p>
                <div class="form-field">
                    <label for="password">Temporary password</label>
                    <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Confirm temporary password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                </div>
            @endunless
            <div class="action-row">
                <button class="button" type="submit">{{ $staff->exists ? 'Save account' : 'Create account' }}</button>
                <a class="button button-secondary" href="{{ route('admin.staff.index') }}">Cancel</a>
            </div>
        </form>

        @if ($staff->exists)
            <section class="staff-password-section" aria-labelledby="reset-password-heading">
                <h2 id="reset-password-heading">Set a temporary password</h2>
                <p>The staff member will need to choose a new password at their next sign-in.</p>
                <form class="inventory-form" method="POST" action="{{ route('admin.staff.password.reset', $staff) }}" data-disable-submit>
                    @csrf
                    @method('PUT')
                    <div class="form-field">
                        <label for="reset_password">Temporary password</label>
                        <input id="reset_password" name="password" type="password" minlength="12" autocomplete="new-password" required @error('password') aria-invalid="true" aria-describedby="reset-password-error" @enderror>
                        @error('password')<p class="field-error" id="reset-password-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="reset_password_confirmation">Confirm temporary password</label>
                        <input id="reset_password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                    </div>
                    <button class="button button-secondary" type="submit">Set temporary password</button>
                </form>
            </section>
        @endif
    </section>
@endsection
