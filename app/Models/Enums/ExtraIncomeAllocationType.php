<?php

namespace App\Models\Enums;

enum ExtraIncomeAllocationType: string
{
    case Unallocated = 'UNALLOCATED';
    case DebtPayment = 'DEBT_PAYMENT';
    case EmergencyFund = 'EMERGENCY_FUND';
    case GoalContribution = 'GOAL_CONTRIBUTION';
    case LivingExpenses = 'LIVING_EXPENSES';
    case PersonalReward = 'PERSONAL_REWARD';
    case Buffer = 'BUFFER';
    case Other = 'OTHER';

    public function isRecovery(): bool
    {
        return match ($this) {
            self::DebtPayment,
            self::EmergencyFund,
            self::GoalContribution,
            self::Buffer => true,
            default => false,
        };
    }
}
