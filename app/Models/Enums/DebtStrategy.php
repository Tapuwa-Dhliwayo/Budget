<?php

namespace App\Models\Enums;

enum DebtStrategy: string
{
    case Snowball = 'SNOWBALL';
    case Avalanche = 'AVALANCHE';
    case Hybrid = 'HYBRID';
}
