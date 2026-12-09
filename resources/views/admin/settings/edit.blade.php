@extends('layouts.dashboard')

@section('title', 'Library settings')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Admin tools</p>
        <h1>Library settings</h1>
        <p>Update public contact details and circulation rules. Values appear on public pages and are used for new loans.</p>
    </div>
    <section class="content-panel">
        <form class="inventory-form settings-form" method="POST" action="{{ route('admin.settings.update') }}" data-disable-submit>
            @csrf
            @method('PUT')

            <h2>Public details</h2>
            <div class="form-field">
                <label for="school_address">School address</label>
                <input id="school_address" name="school_address" type="text" value="{{ old('school_address', $settings['school_address']) }}" maxlength="1000" required @error('school_address') aria-invalid="true" aria-describedby="school-address-error" @enderror>
                @error('school_address')<p class="field-error" id="school-address-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="librarian_name">Librarian name</label>
                <input id="librarian_name" name="librarian_name" type="text" value="{{ old('librarian_name', $settings['librarian_name']) }}" maxlength="255" required @error('librarian_name') aria-invalid="true" aria-describedby="librarian-name-error" @enderror>
                @error('librarian_name')<p class="field-error" id="librarian-name-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="school_email">School email</label>
                <input id="school_email" name="school_email" type="text" inputmode="email" value="{{ old('school_email', $settings['school_email']) }}" maxlength="255" required @error('school_email') aria-invalid="true" aria-describedby="school-email-error" @enderror>
                @error('school_email')<p class="field-error" id="school-email-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="school_phone">School phone</label>
                <input id="school_phone" name="school_phone" type="text" value="{{ old('school_phone', $settings['school_phone']) }}" maxlength="255" required @error('school_phone') aria-invalid="true" aria-describedby="school-phone-error" @enderror>
                @error('school_phone')<p class="field-error" id="school-phone-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="library_hours">Library hours</label>
                <input id="library_hours" name="library_hours" type="text" value="{{ old('library_hours', $settings['library_hours']) }}" maxlength="500" required @error('library_hours') aria-invalid="true" aria-describedby="library-hours-error" @enderror>
                @error('library_hours')<p class="field-error" id="library-hours-error">{{ $message }}</p>@enderror
            </div>

            <h2>Circulation rules</h2>
            <div class="settings-grid">
                <div class="form-field">
                    <label for="max_books_student">Maximum books per student</label>
                    <input id="max_books_student" name="max_books_student" type="number" min="1" max="20" value="{{ old('max_books_student', $settings['max_books_student']) }}" required @error('max_books_student') aria-invalid="true" aria-describedby="max-books-student-error" @enderror>
                    @error('max_books_student')<p class="field-error" id="max-books-student-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="max_books_teacher">Maximum books per teacher</label>
                    <input id="max_books_teacher" name="max_books_teacher" type="number" min="1" max="20" value="{{ old('max_books_teacher', $settings['max_books_teacher']) }}" required @error('max_books_teacher') aria-invalid="true" aria-describedby="max-books-teacher-error" @enderror>
                    @error('max_books_teacher')<p class="field-error" id="max-books-teacher-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="loan_days_student">Student loan days</label>
                    <input id="loan_days_student" name="loan_days_student" type="number" min="1" max="90" value="{{ old('loan_days_student', $settings['loan_days_student']) }}" required @error('loan_days_student') aria-invalid="true" aria-describedby="loan-days-student-error" @enderror>
                    @error('loan_days_student')<p class="field-error" id="loan-days-student-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="loan_days_teacher">Teacher loan days</label>
                    <input id="loan_days_teacher" name="loan_days_teacher" type="number" min="1" max="90" value="{{ old('loan_days_teacher', $settings['loan_days_teacher']) }}" required @error('loan_days_teacher') aria-invalid="true" aria-describedby="loan-days-teacher-error" @enderror>
                    @error('loan_days_teacher')<p class="field-error" id="loan-days-teacher-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="max_renewals">Maximum renewals</label>
                    <input id="max_renewals" name="max_renewals" type="number" min="0" max="10" value="{{ old('max_renewals', $settings['max_renewals']) }}" required @error('max_renewals') aria-invalid="true" aria-describedby="max-renewals-error" @enderror>
                    @error('max_renewals')<p class="field-error" id="max-renewals-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-field">
                    <label for="fine_per_overdue_day">Fine per overdue day</label>
                    <input id="fine_per_overdue_day" name="fine_per_overdue_day" type="number" min="0" max="999999.99" step="0.01" value="{{ old('fine_per_overdue_day', $settings['fine_per_overdue_day']) }}" required @error('fine_per_overdue_day') aria-invalid="true" aria-describedby="fine-per-overdue-day-error" @enderror>
                    @error('fine_per_overdue_day')<p class="field-error" id="fine-per-overdue-day-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="form-field checkbox-field">
                <input type="hidden" name="block_overdue_loans" value="0">
                <input id="block_overdue_loans" name="block_overdue_loans" type="checkbox" value="1" @checked(old('block_overdue_loans', $settings['block_overdue_loans']) === '1') @error('block_overdue_loans') aria-invalid="true" aria-describedby="block-overdue-error" @enderror>
                <label for="block_overdue_loans">Block new loans when a borrower has an overdue book</label>
            </div>
            @error('block_overdue_loans')<p class="field-error" id="block-overdue-error">{{ $message }}</p>@enderror
            <p class="field-hint">Fine collection is off when the daily rate is 0.00. Confirm school policy before enabling fines.</p>
            <div class="action-row">
                <button class="button" type="submit">Save settings</button>
                <a class="button button-secondary" href="{{ route('dashboard') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
