<?php

namespace App\Models\Enums;

enum Badge: string
{
    case FirstEntry = 'first_entry';
    case WeekWarrior = 'week_warrior';
    case BudgetHero = 'budget_hero';
    case StreakMaster = 'streak_master';
    case FirstDebtAttack = 'first_debt_attack';
    case ExtraPaymentStrike = 'extra_payment_strike';
    case NetWorthTracker = 'net_worth_tracker';
    case ExtraIncomeMover = 'extra_income_mover';
    case GoalStarted = 'goal_started';
    case GoalFinished = 'goal_finished';
    case RecoveryReview = 'recovery_review';
}
