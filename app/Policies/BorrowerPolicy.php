<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Borrower;
use App\Models\User;

class BorrowerPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessDashboard();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Borrower $borrower): bool
    {
        return $user->role->canAccessDashboard()
            || ($user->role === UserRole::Borrower && $borrower->user_id === $user->id);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role->canAccessDashboard();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Borrower $borrower): bool
    {
        return $user->role->canAccessDashboard();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Borrower $borrower): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Borrower $borrower): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Borrower $borrower): bool
    {
        return false;
    }

    public function deactivate(User $user, Borrower $borrower): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function createLogin(User $user, Borrower $borrower): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function resetLogin(User $user, Borrower $borrower): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function activate(User $user, Borrower $borrower): bool
    {
        return $user->role === UserRole::Admin;
    }
}
