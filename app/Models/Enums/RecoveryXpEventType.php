<?php

namespace App\Models\Enums;

enum RecoveryXpEventType: string
{
    case LogExpense = 'LOG_EXPENSE';
    case SetWeeklyAllowance = 'SET_WEEKLY_ALLOWANCE';
    case CompleteWeeklyReview = 'COMPLETE_WEEKLY_REVIEW';
    case RecoveryActionCompleted = 'RECOVERY_ACTION_COMPLETED';
    case DebtPayment = 'DEBT_PAYMENT';
    case ExtraDebtPayment = 'EXTRA_DEBT_PAYMENT';
    case DebtDefeated = 'DEBT_DEFEATED';
    case NetWorthSnapshot = 'NET_WORTH_SNAPSHOT';
    case NetWorthImproved = 'NET_WORTH_IMPROVED';
    case LogExtraIncome = 'LOG_EXTRA_INCOME';
    case AllocateExtraToRecovery = 'ALLOCATE_EXTRA_TO_RECOVERY';
    case CreateGoal = 'CREATE_GOAL';
    case GoalContribution = 'GOAL_CONTRIBUTION';
    case CompleteGoal = 'COMPLETE_GOAL';
    case BackupCreated = 'BACKUP_CREATED';

    public function xp(): int
    {
        return match ($this) {
            self::LogExpense => 5,
            self::SetWeeklyAllowance => 20,
            self::CompleteWeeklyReview => 35,
            self::RecoveryActionCompleted => 20,
            self::DebtPayment => 30,
            self::ExtraDebtPayment => 50,
            self::DebtDefeated => 150,
            self::NetWorthSnapshot => 40,
            self::NetWorthImproved => 75,
            self::LogExtraIncome => 25,
            self::AllocateExtraToRecovery => 45,
            self::CreateGoal => 25,
            self::GoalContribution => 30,
            self::CompleteGoal => 120,
            self::BackupCreated => 40,
        };
    }
}
