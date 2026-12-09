@extends('layouts.dashboard')

@section('title', 'Loans')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Circulation</p>
        <h1>Loans</h1>
    </div>
    <section class="content-panel">
        <nav class="action-row loan-filters" aria-label="Loan filters">
            @foreach (['open' => 'Current loans', 'overdue' => 'Overdue', 'due_today' => 'Due today', 'returned' => 'Returned', 'lost' => 'Lost', 'all' => 'All loans'] as $value => $label)
                <a class="button {{ $filter === $value ? '' : 'button-secondary' }}" href="{{ route('circulation.loans.index', ['filter' => $value]) }}" @if ($filter === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="table-scroll" role="region" aria-label="Loan records" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Borrower</th>
                        <th scope="col">Book / copy</th>
                        <th scope="col">Borrowed</th>
                        <th scope="col">Due</th>
                        <th scope="col">Status</th>
                        @if ($finesEnabled)
                            <th scope="col">Fine</th>
                        @endif
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        @php($isOverdue = $loan->status === \App\Enums\LoanStatus::Open && $loan->due_date->isBefore(today()))
                        <tr>
                            <td><a href="{{ route('borrowers.show', $loan->borrower) }}">{{ $loan->borrower->fullName() }}</a><br><span class="field-hint">{{ $loan->borrower->borrower_no }}</span></td>
                            <td>{{ $loan->copy->book->title }}<br><span class="field-hint">{{ $loan->copy->accession_number }}</span></td>
                            <td>{{ $loan->borrow_date->format('M j, Y') }}</td>
                            <td>{{ $loan->due_date->format('M j, Y') }}</td>
                            <td>
                                @if ($isOverdue)
                                    <span class="status-badge status-overdue">Overdue</span>
                                @else
                                    <span class="status-badge status-{{ $loan->status->value }}">{{ ucfirst($loan->status->value) }}</span>
                                @endif
                            </td>
                            @if ($finesEnabled)
                                <td>{{ (float) $loan->fine_amount > 0 ? number_format((float) $loan->fine_amount, 2) : '—' }}</td>
                            @endif
                            <td>
                                <div class="loan-actions">
                                    @if ($loan->status === \App\Enums\LoanStatus::Open)
                                        <form method="POST" action="{{ route('circulation.loans.return', $loan) }}" data-disable-submit>
                                            @csrf
                                            <label for="condition-{{ $loan->id }}">Condition on return</label>
                                            <select id="condition-{{ $loan->id }}" name="condition" required>
                                                <option value="good">Good</option>
                                                <option value="damaged">Damaged</option>
                                            </select>
                                            <label for="condition-notes-{{ $loan->id }}">Condition notes</label>
                                            <input id="condition-notes-{{ $loan->id }}" name="condition_notes" type="text" maxlength="2000">
                                            <button class="button" type="submit">Record return</button>
                                        </form>
                                        @if (! $isOverdue && $loan->renewal_count < $maxRenewals)
                                            <form method="POST" action="{{ route('circulation.loans.renew', $loan) }}" data-disable-submit>
                                                @csrf
                                                <button class="button button-secondary" type="submit">Renew</button>
                                            </form>
                                        @endif
                                        @can('markLost', $loan)
                                            <button class="button button-danger" type="button" data-open-dialog="mark-lost-{{ $loan->id }}">Mark lost</button>
                                            <dialog class="confirm-dialog" id="mark-lost-{{ $loan->id }}" aria-labelledby="mark-lost-title-{{ $loan->id }}">
                                                <h2 id="mark-lost-title-{{ $loan->id }}">Mark this copy lost?</h2>
                                                <p>This closes the loan and marks the copy as lost.</p>
                                                <form method="POST" action="{{ route('circulation.loans.lost', $loan) }}" data-disable-submit>
                                                    @csrf
                                                    <div class="form-field">
                                                        <label for="lost-remarks-{{ $loan->id }}">Notes <span class="field-hint">(optional)</span></label>
                                                        <textarea id="lost-remarks-{{ $loan->id }}" name="remarks" rows="3"></textarea>
                                                    </div>
                                                    <div class="action-row">
                                                        <button class="button button-danger" type="submit">Confirm lost</button>
                                                        <button class="button button-secondary" type="button" data-close-dialog>Cancel</button>
                                                    </div>
                                                </form>
                                            </dialog>
                                        @endcan
                                    @elseif ($finesEnabled && $loan->status === \App\Enums\LoanStatus::Returned)
                                        @can('overrideFine', $loan)
                                            <form method="POST" action="{{ route('circulation.loans.fine', $loan) }}" data-disable-submit>
                                                @csrf
                                                @method('PATCH')
                                                <label for="fine-{{ $loan->id }}">Adjust fine amount</label>
                                                <input id="fine-{{ $loan->id }}" name="fine_amount" type="number" min="0" max="999999.99" step="0.01" value="{{ $loan->fine_amount }}" required>
                                                <label for="fine-reason-{{ $loan->id }}">Reason</label>
                                                <input id="fine-reason-{{ $loan->id }}" name="reason" type="text" maxlength="1000" required>
                                                <button class="button button-secondary" type="submit">Save adjustment</button>
                                            </form>
                                        @endcan
                                    @else
                                        <span class="field-hint">No actions available.</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $finesEnabled ? 7 : 6 }}">No loans in this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Loan pages">{{ $loans->links() }}</nav>
    </section>
@endsection
