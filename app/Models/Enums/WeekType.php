<?php

namespace App\Models\Enums;

enum WeekType: string
{
    case Standard = 'STANDARD';
    case Heavy = 'HEAVY';
    case Exempt = 'EXEMPT';
}
