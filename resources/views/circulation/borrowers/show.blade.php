@extends('layouts.dashboard')

@section('title', $borrower->fullName())

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Circulation</p>
        <h1>{{ $borrower->fullName() }}</h1>
        <p>{{ $borrower->borrower_no }} · {{ ucfirst($borrower->type->value) }}</p>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <div>
                @if ($borrower->is_active)
                    <span class="status-badge status-active">Active borrower</span>
                @else
                    <span class="status-badge status-inactive">Inactive borrower</span>
                @endif
                <p>{{ $borrower->open_loans_count }} open loan(s)</p>
            </div>
            <div class="action-row">
                @can('update', $borrower)
                    <a class="button button-secondary" href="{{ route('borrowers.edit', $borrower) }}">Edit details</a>
                @endcan
                @can('deactivate', $borrower)
                    @if ($borrower->is_active)
                        <button class="button button-danger" type="button" data-open-dialog="deactivate-borrower-dialog">Deactivate</button>
                    @else
                        <form method="POST" action="{{ route('borrowers.active', $borrower) }}" data-disable-submit>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="active" value="1">
                            <button class="button" type="submit">Reactivate</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
        <dl class="borrower-details">
            <dt>Grade</dt><dd>{{ $borrower->grade_level ?: 'Not applicable' }}</dd>
            <dt>Section</dt><dd>{{ $borrower->section ?: 'Not provided' }}</dd>
            <dt>Department</dt><dd>{{ $borrower->department ?: 'Not applicable' }}</dd>
            <dt>Contact</dt><dd>{{ $borrower->contact_info ?: 'Not provided' }}</dd>
            <dt>Login username</dt><dd>{{ $borrower->user?->username ?: 'No login account' }}</dd>
        </dl>
        @can('deactivate', $borrower)
            @if ($borrower->is_active)
                <dialog class="confirm-dialog" id="deactivate-borrower-dialog" aria-labelledby="deactivate-borrower-title">
                    <h2 id="deactivate-borrower-title">Deactivate borrower?</h2>
                    <p>This borrower will not be able to borrow books or sign in. Loan history will be kept.</p>
                    <div class="action-row">
                        <form method="POST" action="{{ route('borrowers.active', $borrower) }}" data-disable-submit>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="active" value="0">
                            <button class="button button-danger" type="submit">Confirm deactivation</button>
                        </form>
                        <form method="dialog"><button class="button button-secondary" type="submit">Cancel</button></form>
                    </div>
                </dialog>
            @endif
        @endcan
    </section>

    @can('createLogin', $borrower)
        <section class="content-panel">
            <h2>Borrower login</h2>
            @if ($borrower->user)
                <p>Login account: <strong>{{ $borrower->user->username }}</strong>.</p>
                <form class="inventory-form" method="POST" action="{{ route('borrowers.login.reset', $borrower) }}" data-disable-submit>
                    @csrf
                    @method('PUT')
                    <div class="form-field">
                        <label for="password">New temporary password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">Confirm temporary password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                    </div>
                    <button class="button" type="submit">Reset login password</button>
                </form>
            @else
                <p>This borrower does not have a login account.</p>
                <form class="inventory-form" method="POST" action="{{ route('borrowers.login.create', $borrower) }}" data-disable-submit>
                    @csrf
                    <div class="form-field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" autocomplete="off" minlength="3" maxlength="64" required @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                        @error('username')<p class="field-error" id="username-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="password">Temporary password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">Confirm temporary password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                    </div>
                    <button class="button" type="submit">Create borrower login</button>
                </form>
            @endif
            @error('login')<p class="field-error">{{ $message }}</p>@enderror
        </section>
    @endcan

    <section class="content-panel">
        <h2>Loan history</h2>
        <div class="table-scroll" role="region" aria-label="Borrower loan history" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Book</th>
                        <th scope="col">Borrowed</th>
                        <th scope="col">Due</th>
                        <th scope="col">Returned</th>
                        <th scope="col">Status</th>
                        @if ($finesEnabled)
                            <th scope="col">Fine</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($borrower->transactions as $loan)
                        <tr>
                            <td>{{ $loan->copy->book->title }}<br><span class="field-hint">{{ $loan->copy->accession_number }}</span></td>
                            <td>{{ $loan->borrow_date->format('M j, Y') }}</td>
                            <td>{{ $loan->due_date->format('M j, Y') }}</td>
                            <td>{{ $loan->return_date?->format('M j, Y') ?: '—' }}</td>
                            <td>
                                @if ($loan->status === \App\Enums\LoanStatus::Open && $loan->due_date->isBefore(today()))
                                    <span class="status-badge status-overdue">Overdue</span>
                                @else
                                    <span class="status-badge status-{{ $loan->status->value }}">{{ ucfirst($loan->status->value) }}</span>
                                @endif
                            </td>
                            @if ($finesEnabled)
                                <td>{{ (float) $loan->fine_amount > 0 ? number_format((float) $loan->fine_amount, 2) : '—' }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $finesEnabled ? 6 : 5 }}">No loans recorded for this borrower.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
