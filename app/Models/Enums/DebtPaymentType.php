<?php

namespace App\Models\Enums;

enum DebtPaymentType: string
{
    case Minimum = 'MINIMUM';
    case Extra = 'EXTRA';
    case Settlement = 'SETTLEMENT';
    case Adjustment = 'ADJUSTMENT';
    case Interest = 'INTEREST';
    case Fee = 'FEE';
}
