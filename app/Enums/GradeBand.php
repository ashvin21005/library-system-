<?php

namespace App\Enums;

enum GradeBand: string
{
    case Grades1To3 = 'grades_1_3';
    case Grades4To6 = 'grades_4_6';
    case AllLevels = 'all_levels';
}
