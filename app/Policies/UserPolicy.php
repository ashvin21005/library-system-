<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin || $user->id === $target->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $target): bool
    {
        if ($user->role !== UserRole::Admin) {
            return false;
        }

        return ! $target->is_active
            || $target->role !== UserRole::Admin
            || User::query()->where('role', UserRole::Admin)->where('is_active', true)->count() > 1;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $target): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }

    public function deactivate(User $user, User $target): bool
    {
        if ($user->role !== UserRole::Admin || ! $target->is_active) {
            return false;
        }

        return $target->role !== UserRole::Admin
            || User::query()->where('role', UserRole::Admin)->where('is_active', true)->count() > 1;
    }

    public function demote(User $user, User $target): bool
    {
        if ($user->role !== UserRole::Admin || $target->role !== UserRole::Admin || ! $target->is_active) {
            return false;
        }

        return User::query()->where('role', UserRole::Admin)->where('is_active', true)->count() > 1;
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function updateStaff(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin && $target->role === UserRole::Staff;
    }

    public function activateStaff(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin
            && $target->role === UserRole::Staff
            && ! $target->is_active;
    }

    public function deactivateStaff(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin
            && $user->id !== $target->id
            && $target->role === UserRole::Staff
            && $target->is_active;
    }

    public function resetStaffPassword(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin && $target->role === UserRole::Staff;
    }
}
