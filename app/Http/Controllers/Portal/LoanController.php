<?php

namespace App\Http\Controllers\Portal;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'filter' => ['nullable', Rule::in(['open', 'overdue', 'history', 'all'])],
        ])['filter'] ?? 'open';
        $borrower = Borrower::query()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
        Gate::authorize('view', $borrower);

        $loans = BorrowTransaction::query()
            ->where('borrower_id', $borrower->id)
            ->with('copy.book')
            ->orderByDesc('borrow_date')
            ->orderByDesc('id');

        if ($filter === 'open') {
            $loans->open();
        } elseif ($filter === 'overdue') {
            $loans->overdue();
        } elseif ($filter === 'history') {
            $loans->whereIn('status', [LoanStatus::Returned, LoanStatus::Lost]);
        }

        return view('portal.loans', [
            'borrower' => $borrower,
            'loans' => $loans->paginate(15)->withQueryString(),
            'filter' => $filter,
        ]);
    }
}
