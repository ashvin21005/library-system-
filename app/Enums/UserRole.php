<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Borrower = 'borrower';

    public function canAccessDashboard(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }
}
