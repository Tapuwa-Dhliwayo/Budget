<?php

namespace App\Actions\MiniBudget;

use App\Models\AppBackupMetadata;
use App\Models\Asset;
use App\Models\BudgetCycle;
use App\Models\Category;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Expense;
use App\Models\ExtraIncome;
use App\Models\ExtraIncomeAllocation;
use App\Models\GamificationEvent;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\NetWorthSnapshot;
use App\Models\NetWorthSnapshotItem;
use App\Models\WeeklyAllowance;
use App\Models\WeeklyRecoveryAction;
use App\Models\WeeklyReview;

class BuildDataOwnershipSummary
{
    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $counts = [
            'budget_cycles' => BudgetCycle::query()->count(),
            'categories' => Category::query()->count(),
            'expenses' => Expense::query()->count(),
            'weekly_allowances' => WeeklyAllowance::query()->count(),
            'weekly_recovery_actions' => WeeklyRecoveryAction::query()->count(),
            'weekly_reviews' => WeeklyReview::query()->count(),
            'debts' => Debt::query()->count(),
            'debt_payments' => DebtPayment::query()->count(),
            'assets' => Asset::query()->count(),
            'net_worth_snapshots' => NetWorthSnapshot::query()->count(),
            'net_worth_snapshot_items' => NetWorthSnapshotItem::query()->count(),
            'extra_incomes' => ExtraIncome::query()->count(),
            'extra_income_allocations' => ExtraIncomeAllocation::query()->count(),
            'goals' => Goal::query()->count(),
            'goal_contributions' => GoalContribution::query()->count(),
            'gamification_events' => GamificationEvent::query()->count(),
        ];

        return [
            'counts' => $counts,
            'total_records' => array_sum($counts),
            'metadata' => AppBackupMetadata::query()->firstOrCreate(['id' => 1]),
        ];
    }
}
