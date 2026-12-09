@extends('layouts.dashboard')

@section('title', 'My books and loan history')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Borrower account</p>
        <h1>My books and loan history</h1>
    </div>
    <section class="content-panel">
        <nav class="action-row loan-filters" aria-label="My loan filters">
            @foreach (['open' => 'Current books', 'overdue' => 'Overdue', 'history' => 'History', 'all' => 'All'] as $value => $label)
                <a class="button {{ $filter === $value ? '' : 'button-secondary' }}" href="{{ route('portal.loans.index', ['filter' => $value]) }}" @if ($filter === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="table-scroll" role="region" aria-label="My library loans" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Book</th>
                        <th scope="col">Borrowed</th>
                        <th scope="col">Due</th>
                        <th scope="col">Returned</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td>{{ $loan->copy->book->title }}</td>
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
                        </tr>
                    @empty
                        <tr><td colspan="5">No loans in this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Loan pages">{{ $loans->links() }}</nav>
    </section>
@endsection
