<?php

namespace App\Http\Controllers\Circulation;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\ListLoansRequest;
use App\Http\Requests\Circulation\MarkLoanLostRequest;
use App\Http\Requests\Circulation\OverrideFineRequest;
use App\Http\Requests\Circulation\RenewLoanRequest;
use App\Http\Requests\Circulation\ReturnLoanRequest;
use App\Models\BorrowTransaction;
use App\Services\CirculationService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(ListLoansRequest $request, SettingsService $settings): View
    {
        Gate::authorize('viewAny', BorrowTransaction::class);
        $filter = $request->validated('filter') ?? 'open';
        $loans = BorrowTransaction::query()
            ->with(['borrower', 'copy.book'])
            ->orderByDesc('borrow_date')
            ->orderByDesc('id');

        match ($filter) {
            'open' => $loans->open(),
            'overdue' => $loans->overdue(),
            'due_today' => $loans->dueToday(),
            'returned' => $loans->where('status', LoanStatus::Returned),
            'lost' => $loans->where('status', LoanStatus::Lost),
            'all' => $loans,
        };

        return view('circulation.loans.index', [
            'loans' => $loans->paginate(20)->withQueryString(),
            'filter' => $filter,
            'finesEnabled' => $settings->decimal('fine_per_overdue_day') > 0,
            'maxRenewals' => $settings->integer('max_renewals'),
        ]);
    }

    public function recordReturn(ReturnLoanRequest $request, BorrowTransaction $transaction, CirculationService $circulation): RedirectResponse
    {
        $circulation->returnBook(
            $transaction,
            $request->user(),
            $request->string('condition')->toString(),
            $request->validated('condition_notes'),
        );

        return back()->with('status', 'Book return recorded.');
    }

    public function renew(RenewLoanRequest $request, BorrowTransaction $transaction, CirculationService $circulation): RedirectResponse
    {
        $loan = $circulation->renew($transaction, $request->user());

        return back()->with('status', "Loan renewed. New due date: {$loan->due_date->format('M j, Y')}.");
    }

    public function markLost(MarkLoanLostRequest $request, BorrowTransaction $transaction, CirculationService $circulation): RedirectResponse
    {
        $circulation->markLost(
            $transaction,
            $request->user(),
            $request->validated('remarks'),
        );

        return back()->with('status', 'Loan marked as lost.');
    }

    public function overrideFine(OverrideFineRequest $request, BorrowTransaction $transaction, CirculationService $circulation): RedirectResponse
    {
        $circulation->overrideFine(
            $transaction,
            $request->user(),
            (string) $request->validated('fine_amount'),
            $request->string('reason')->toString(),
        );

        return back()->with('status', 'Fine adjustment recorded.');
    }
}
