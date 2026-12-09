<?php

namespace App\Http\Controllers\Circulation;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\IssueLoanRequest;
use App\Http\Requests\Circulation\SearchCirculationDeskRequest;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Services\CirculationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CirculationDeskController extends Controller
{
    public function index(SearchCirculationDeskRequest $request): View
    {
        Gate::authorize('viewAny', BorrowTransaction::class);
        $validated = $request->validated();
        $borrowerSearch = $validated['borrower_search'] ?? '';
        $accessionNumber = $validated['accession_number'] ?? '';
        $borrowers = collect();
        $copy = null;

        if ($borrowerSearch !== '') {
            $pattern = '%'.addcslashes($borrowerSearch, '\\%_').'%';
            $borrowers = Borrower::query()
                ->withCount([
                    'transactions as open_loans_count' => static fn (Builder $query) => $query
                        ->where('status', LoanStatus::Open),
                ])
                ->where(function (Builder $query) use ($borrowerSearch, $pattern): void {
                    $query->where('borrower_no', $borrowerSearch)
                        ->orWhere('first_name', 'like', $pattern)
                        ->orWhere('last_name', 'like', $pattern);
                })
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->limit(10)
                ->get();
        }

        if ($accessionNumber !== '') {
            $copy = BookCopy::query()
                ->with('book.category', 'shelf')
                ->where('accession_number', $accessionNumber)
                ->first();
        }

        return view('circulation.desk', compact('borrowerSearch', 'accessionNumber', 'borrowers', 'copy'));
    }

    public function issue(IssueLoanRequest $request, CirculationService $circulation): RedirectResponse
    {
        $loan = $circulation->issue(
            Borrower::query()->findOrFail($request->integer('borrower_id')),
            $request->string('accession_number')->toString(),
            $request->user(),
            $request->validated('remarks'),
        );

        return redirect()
            ->route('circulation.loans.index')
            ->with('status', "Copy issued. Due date: {$loan->due_date->format('M j, Y')}.");
    }
}
