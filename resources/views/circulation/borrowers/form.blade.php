@extends('layouts.dashboard')

@section('title', $borrower->exists ? 'Edit borrower' : 'Register borrower')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Circulation</p>
        <h1>{{ $borrower->exists ? 'Edit borrower' : 'Register borrower' }}</h1>
    </div>
    <section class="content-panel">
        <form
            class="inventory-form"
            method="POST"
            action="{{ $borrower->exists ? route('borrowers.update', $borrower) : route('borrowers.store') }}"
            data-disable-submit
        >
            @csrf
            @if ($borrower->exists)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="borrower_no">Borrower number</label>
                <input id="borrower_no" name="borrower_no" type="text" value="{{ old('borrower_no', $borrower->borrower_no) }}" maxlength="50" required @error('borrower_no') aria-invalid="true" aria-describedby="borrower-number-error" @enderror>
                @error('borrower_no')<p class="field-error" id="borrower-number-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="type">Borrower type</label>
                <select id="type" name="type" required @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                    <option value="">Choose type</option>
                    <option value="student" @selected(old('type', $borrower->type?->value ?? 'student') === 'student')>Student</option>
                    <option value="teacher" @selected(old('type', $borrower->type?->value) === 'teacher')>Teacher</option>
                </select>
                @error('type')<p class="field-error" id="type-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="first_name">First name</label>
                <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $borrower->first_name) }}" maxlength="120" required @error('first_name') aria-invalid="true" aria-describedby="first-name-error" @enderror>
                @error('first_name')<p class="field-error" id="first-name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="last_name">Last name</label>
                <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $borrower->last_name) }}" maxlength="120" required @error('last_name') aria-invalid="true" aria-describedby="last-name-error" @enderror>
                @error('last_name')<p class="field-error" id="last-name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="grade_level">Grade level <span class="field-hint">(required for students)</span></label>
                <input id="grade_level" name="grade_level" type="text" value="{{ old('grade_level', $borrower->grade_level) }}" maxlength="50" @error('grade_level') aria-invalid="true" aria-describedby="grade-error" @enderror>
                @error('grade_level')<p class="field-error" id="grade-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="section">Section <span class="field-hint">(students)</span></label>
                <input id="section" name="section" type="text" value="{{ old('section', $borrower->section) }}" maxlength="100" @error('section') aria-invalid="true" aria-describedby="section-error" @enderror>
                @error('section')<p class="field-error" id="section-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="department">Department <span class="field-hint">(required for teachers)</span></label>
                <input id="department" name="department" type="text" value="{{ old('department', $borrower->department) }}" maxlength="120" @error('department') aria-invalid="true" aria-describedby="department-error" @enderror>
                @error('department')<p class="field-error" id="department-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="contact_info">Contact information <span class="field-hint">(optional)</span></label>
                <textarea id="contact_info" name="contact_info" rows="3" maxlength="2000" @error('contact_info') aria-invalid="true" aria-describedby="contact-error" @enderror>{{ old('contact_info', $borrower->contact_info) }}</textarea>
                @error('contact_info')<p class="field-error" id="contact-error">{{ $message }}</p>@enderror
            </div>
            <div class="action-row">
                <button class="button" type="submit">{{ $borrower->exists ? 'Save borrower' : 'Register borrower' }}</button>
                <a class="button button-secondary" href="{{ $borrower->exists ? route('borrowers.show', $borrower) : route('borrowers.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
