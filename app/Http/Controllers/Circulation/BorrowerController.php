<?php

namespace App\Http\Controllers\Circulation;

use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\CreateBorrowerLoginRequest;
use App\Http\Requests\Circulation\ResetBorrowerLoginRequest;
use App\Http\Requests\Circulation\SaveBorrowerRequest;
use App\Http\Requests\Circulation\SearchBorrowersRequest;
use App\Http\Requests\Circulation\SetBorrowerActiveRequest;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BorrowerController extends Controller
{
    public function index(SearchBorrowersRequest $request): View
    {
        Gate::authorize('viewAny', Borrower::class);
        $borrowers = Borrower::query()
            ->with('user')
            ->withCount([
                'transactions as open_loans_count' => static fn (Builder $query) => $query
                    ->where('status', LoanStatus::Open),
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id');
        $search = $request->validated('search');

        if (is_string($search) && $search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $borrowers->where(function (Builder $query) use ($pattern): void {
                $query->where('borrower_no', 'like', $pattern)
                    ->orWhere('first_name', 'like', $pattern)
                    ->orWhere('last_name', 'like', $pattern);
            });
        }

        return view('circulation.borrowers.index', [
            'borrowers' => $borrowers->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Borrower::class);

        return view('circulation.borrowers.form', ['borrower' => new Borrower]);
    }

    public function store(SaveBorrowerRequest $request): RedirectResponse
    {
        $borrower = Borrower::query()->create($request->validated());

        return redirect()
            ->route('borrowers.show', $borrower)
            ->with('status', "Borrower {$borrower->borrower_no} registered.");
    }

    public function show(Borrower $borrower, SettingsService $settings): View
    {
        Gate::authorize('view', $borrower);

        $borrower->load([
            'user',
            'transactions' => static fn (HasMany $query) => $query
                ->with(['copy.book', 'issuedBy', 'receivedBy'])
                ->orderByDesc('borrow_date')
                ->orderByDesc('id'),
        ])->loadCount([
            'transactions as open_loans_count' => static fn (Builder $query) => $query->where('status', LoanStatus::Open),
        ]);

        return view('circulation.borrowers.show', [
            'borrower' => $borrower,
            'finesEnabled' => $settings->decimal('fine_per_overdue_day') > 0,
        ]);
    }

    public function edit(Borrower $borrower): View
    {
        Gate::authorize('update', $borrower);

        return view('circulation.borrowers.form', compact('borrower'));
    }

    public function update(SaveBorrowerRequest $request, Borrower $borrower): RedirectResponse
    {
        $data = $request->validated();
        if ($data['type'] === 'student') {
            $data['department'] = null;
        } else {
            $data['grade_level'] = null;
            $data['section'] = null;
        }

        DB::transaction(function () use ($data, $borrower): void {
            $borrower->update($data);

            if ($borrower->user !== null) {
                $borrower->user->update(['name' => $borrower->fullName()]);
            }
        });

        return redirect()
            ->route('borrowers.show', $borrower)
            ->with('status', "Borrower {$borrower->borrower_no} updated.");
    }

    public function setActive(SetBorrowerActiveRequest $request, Borrower $borrower): RedirectResponse
    {
        $active = $request->boolean('active');

        DB::transaction(function () use ($borrower, $active, $request): void {
            $lockedBorrower = Borrower::query()
                ->whereKey($borrower->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBorrower->forceFill(['is_active' => $active])->save();
            $lockedBorrower->user?->forceFill(['is_active' => $active])->save();

            ActivityLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => $active ? 'borrower_activated' : 'borrower_deactivated',
                'subject_type' => Borrower::class,
                'subject_id' => $lockedBorrower->id,
                'description' => ($active ? 'Activated ' : 'Deactivated ').$lockedBorrower->borrower_no.'.',
            ]);
        });

        return redirect()
            ->route('borrowers.show', $borrower)
            ->with('status', $active ? 'Borrower activated.' : 'Borrower deactivated.');
    }

    public function createLogin(CreateBorrowerLoginRequest $request, Borrower $borrower): RedirectResponse
    {
        DB::transaction(function () use ($request, $borrower): void {
            $lockedBorrower = Borrower::query()
                ->whereKey($borrower->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrower->user_id !== null) {
                throw ValidationException::withMessages([
                    'login' => 'This borrower already has a login account.',
                ]);
            }

            $user = User::query()->forceCreate([
                'name' => $lockedBorrower->fullName(),
                'username' => $request->validated('username'),
                'email' => null,
                'password' => $request->validated('password'),
                'role' => UserRole::Borrower,
                'is_active' => $lockedBorrower->is_active,
                'must_change_password' => true,
            ]);
            $lockedBorrower->forceFill(['user_id' => $user->id])->save();
            $this->logLoginChange($request->user(), $lockedBorrower, 'borrower_login_created');
        });

        return redirect()
            ->route('borrowers.show', $borrower)
            ->with('status', 'Borrower login created. Give the borrower the temporary password directly.');
    }

    public function resetLogin(ResetBorrowerLoginRequest $request, Borrower $borrower): RedirectResponse
    {
        DB::transaction(function () use ($request, $borrower): void {
            $lockedBorrower = Borrower::query()
                ->whereKey($borrower->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBorrower->user === null) {
                throw ValidationException::withMessages([
                    'login' => 'This borrower does not have a login account.',
                ]);
            }

            $lockedBorrower->user->forceFill([
                'password' => $request->validated('password'),
                'must_change_password' => true,
            ])->save();
            $this->logLoginChange($request->user(), $lockedBorrower, 'borrower_login_reset');
        });

        return redirect()
            ->route('borrowers.show', $borrower)
            ->with('status', 'Temporary password set. Give it to the borrower directly.');
    }

    private function logLoginChange(User $actor, Borrower $borrower, string $action): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => Borrower::class,
            'subject_id' => $borrower->id,
            'description' => "Updated login access for {$borrower->borrower_no}.",
        ]);
    }
}
