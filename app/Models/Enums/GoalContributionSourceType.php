<?php

namespace App\Models\Enums;

enum GoalContributionSourceType: string
{
    case RegularSaving = 'REGULAR_SAVING';
    case ExtraIncome = 'EXTRA_INCOME';
    case Transfer = 'TRANSFER';
    case Adjustment = 'ADJUSTMENT';
    case Other = 'OTHER';
}
