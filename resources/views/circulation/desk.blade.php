@extends('layouts.dashboard')

@section('title', 'Circulation desk')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Circulation</p>
        <h1>Circulation desk</h1>
        <p>Find a borrower and scan or enter the copy's accession number.</p>
    </div>
    <section class="content-panel">
        <form class="inventory-form" method="GET" action="{{ route('circulation.desk') }}" role="search">
            <div class="form-field">
                <label for="borrower_search">Borrower number or name</label>
                <input id="borrower_search" name="borrower_search" type="search" value="{{ $borrowerSearch }}" maxlength="100" autocomplete="off">
            </div>
            <div class="form-field">
                <label for="accession_number">Copy accession number</label>
                <input id="accession_number" name="accession_number" type="text" value="{{ $accessionNumber }}" maxlength="100" autocomplete="off" autofocus>
            </div>
            <button class="button" type="submit">Find borrower and copy</button>
        </form>
    </section>

    @if ($borrowerSearch !== '')
        <section class="content-panel">
            <h2>Borrower matches</h2>
            @if ($borrowers->isEmpty())
                <p>No borrower matches that number or name.</p>
            @else
                <div class="table-scroll" role="region" aria-label="Borrower matches" tabindex="0">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th scope="col">Borrower</th>
                                <th scope="col">Status</th>
                                <th scope="col">Open loans</th>
                                <th scope="col">Issue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($borrowers as $borrower)
                                <tr>
                                    <td>{{ $borrower->fullName() }}<br><span class="field-hint">{{ $borrower->borrower_no }} · {{ ucfirst($borrower->type->value) }}</span></td>
                                    <td>{{ $borrower->is_active ? 'Active' : 'Inactive' }}</td>
                                    <td>{{ $borrower->open_loans_count }}</td>
                                    <td>
                                        @if ($copy && $copy->status === \App\Enums\CopyStatus::Available && $copy->book->archived_at === null)
                                            <form method="POST" action="{{ route('circulation.issue') }}" data-disable-submit>
                                                @csrf
                                                <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                                                <input type="hidden" name="accession_number" value="{{ $copy->accession_number }}">
                                                <button class="button" type="submit">Issue this copy</button>
                                            </form>
                                        @else
                                            <span class="field-hint">Find an available copy to issue.</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    @if ($accessionNumber !== '')
        <section class="content-panel">
            <h2>Copy match</h2>
            @if ($copy)
                <p><strong>{{ $copy->book->title }}</strong> · {{ $copy->accession_number }}</p>
                <p>Status: {{ ucfirst($copy->status->value) }} · Shelf: {{ $copy->shelf?->code ?: 'Unassigned' }}</p>
                @if ($copy->book->archived_at)
                    <p class="field-error">This title is archived and cannot be issued.</p>
                @elseif ($copy->status !== \App\Enums\CopyStatus::Available)
                    <p class="field-error">This copy is not available for issue.</p>
                @endif
            @else
                <p>No copy matches that accession number.</p>
            @endif
        </section>
    @endif
@endsection
