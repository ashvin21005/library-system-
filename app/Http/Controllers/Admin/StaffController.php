<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetStaffPasswordRequest;
use App\Http\Requests\Admin\SaveStaffAccountRequest;
use App\Http\Requests\Admin\SetStaffActiveRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.staff.index', [
            'staffMembers' => User::query()
                ->where('role', UserRole::Staff)
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.staff.form', ['staff' => new User]);
    }

    public function store(SaveStaffAccountRequest $request, ActivityLogService $activityLog): RedirectResponse
    {
        $values = $request->validated();
        $staff = DB::transaction(function () use ($values, $request, $activityLog): User {
            $staff = User::query()->forceCreate([
                'name' => $values['name'],
                'username' => $values['username'],
                'email' => $values['email'] ?? null,
                'password' => $values['password'],
                'role' => UserRole::Staff,
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $activityLog->record($request->user(), 'staff_created', $staff, 'Created a staff account.');

            return $staff;
        });

        return redirect()->route('admin.staff.index')
            ->with('status', "Staff account for {$staff->name} was created.");
    }

    public function edit(User $staff): View
    {
        Gate::authorize('updateStaff', $staff);

        return view('admin.staff.form', ['staff' => $staff]);
    }

    public function update(
        SaveStaffAccountRequest $request,
        User $staff,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $staff, $activityLog): void {
            $staff->forceFill($request->safe()->only(['name', 'username', 'email']))->save();
            $activityLog->record($request->user(), 'staff_updated', $staff, 'Updated a staff account.');
        });

        return redirect()->route('admin.staff.index')
            ->with('status', "Staff account for {$staff->name} was updated.");
    }

    public function setActive(
        SetStaffActiveRequest $request,
        User $staff,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $active = $request->boolean('active');
        DB::transaction(function () use ($staff, $active, $request, $activityLog): void {
            $staff->forceFill(['is_active' => $active])->save();
            $action = $active ? 'staff_activated' : 'staff_deactivated';
            $description = $active ? 'Activated a staff account.' : 'Deactivated a staff account.';
            $activityLog->record($request->user(), $action, $staff, $description);
        });
        $status = $staff->is_active ? 'activated' : 'deactivated';

        return redirect()->route('admin.staff.index')
            ->with('status', "Staff account for {$staff->name} was {$status}.");
    }

    public function resetPassword(
        ResetStaffPasswordRequest $request,
        User $staff,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $staff, $activityLog): void {
            $staff->forceFill([
                'password' => $request->validated('password'),
                'must_change_password' => true,
            ])->save();
            $activityLog->record($request->user(), 'staff_password_reset', $staff, 'Reset a staff account password.');
        });

        return redirect()->route('admin.staff.edit', $staff)
            ->with('status', "A temporary password was set for {$staff->name}.");
    }
}
