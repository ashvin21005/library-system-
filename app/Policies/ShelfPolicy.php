<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Shelf;
use App\Models\User;

class ShelfPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canAccessDashboard();
    }

    public function view(User $user, Shelf $shelf): bool
    {
        return $user->role->canAccessDashboard();
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Shelf $shelf): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, Shelf $shelf): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function restore(User $user, Shelf $shelf): bool
    {
        return false;
    }

    public function forceDelete(User $user, Shelf $shelf): bool
    {
        return false;
    }
}
