<?php

namespace App\Enums;

enum CopyStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Withdrawn = 'withdrawn';
}
