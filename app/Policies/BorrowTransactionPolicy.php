<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BorrowTransaction;
use App\Models\User;

class BorrowTransactionPolicy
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
    public function view(User $user, BorrowTransaction $transaction): bool
    {
        return $user->role->canAccessDashboard()
            || ($user->role === UserRole::Borrower && $transaction->borrower->user_id === $user->id);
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
    public function update(User $user, BorrowTransaction $borrowTransaction): bool
    {
        return $user->role->canAccessDashboard();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, BorrowTransaction $borrowTransaction): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, BorrowTransaction $borrowTransaction): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, BorrowTransaction $borrowTransaction): bool
    {
        return false;
    }

    public function renew(User $user, BorrowTransaction $transaction): bool
    {
        return $user->role->canAccessDashboard();
    }

    public function markLost(User $user, BorrowTransaction $transaction): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function overrideFine(User $user, BorrowTransaction $transaction): bool
    {
        return $user->role === UserRole::Admin;
    }
}
