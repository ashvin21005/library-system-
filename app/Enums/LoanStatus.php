<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Open = 'open';
    case Returned = 'returned';
    case Lost = 'lost';
}
