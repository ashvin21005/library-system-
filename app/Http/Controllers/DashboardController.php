<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        Gate::authorize('view-dashboard');

        return view('dashboard.index', [
            'totalTitles' => Book::query()->count(),
            'totalCopies' => BookCopy::query()->count(),
            'onLoanCount' => BorrowTransaction::query()->open()->count(),
            'overdueCount' => BorrowTransaction::query()->overdue()->count(),
            'dueTodayCount' => BorrowTransaction::query()->dueToday()->count(),
            'recentActivity' => ActivityLog::query()
                ->with('user')
                ->orderByDesc('created_at')
                ->limit(8)
                ->get(),
            'isAdmin' => auth()->user()?->role === UserRole::Admin,
        ]);
    }
}
