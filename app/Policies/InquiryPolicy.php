<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        return $user->role === UserRole::Admin;
    }
}
