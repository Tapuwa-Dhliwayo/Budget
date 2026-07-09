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
use App\Models\GamificationProfile;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\NetWorthSnapshot;
use App\Models\NetWorthSnapshotItem;
use App\Models\UserProfile;
use App\Models\WeeklyAllowance;
use App\Models\WeeklyCategoryAllowance;
use App\Models\WeeklyRecoveryAction;
use App\Models\WeeklyReview;
use Carbon\CarbonImmutable;

class BuildDataOwnershipExport
{
    public const FORMAT_NAME = 'mini_budget_nativephp_backup';

    public const FORMAT_VERSION = 2;

    /**
     * @return array<string, mixed>
     */
    public function handle(?CarbonImmutable $exportedAt = null): array
    {
        $exportedAt ??= CarbonImmutable::now();

        $tables = [
            'user_profile' => $this->rows(UserProfile::query()->orderBy('id')->get()),
            'budget_cycles' => $this->rows(BudgetCycle::query()->orderBy('month_id')->get()),
            'categories' => $this->rows(Category::query()->orderBy('id')->get()),
            'expenses' => $this->rows(Expense::query()->orderBy('id')->get()),
            'weekly_allowances' => $this->rows(WeeklyAllowance::query()->orderBy('id')->get()),
            'weekly_category_allowances' => $this->rows(WeeklyCategoryAllowance::query()->orderBy('id')->get()),
            'weekly_recovery_actions' => $this->rows(WeeklyRecoveryAction::query()->orderBy('id')->get()),
            'weekly_reviews' => $this->rows(WeeklyReview::query()->orderBy('id')->get()),
            'debts' => $this->rows(Debt::query()->orderBy('id')->get()),
            'debt_payments' => $this->rows(DebtPayment::query()->orderBy('id')->get()),
            'assets' => $this->rows(Asset::query()->orderBy('id')->get()),
            'net_worth_snapshots' => $this->rows(NetWorthSnapshot::query()->orderBy('id')->get()),
            'net_worth_snapshot_items' => $this->rows(NetWorthSnapshotItem::query()->orderBy('id')->get()),
            'extra_incomes' => $this->rows(ExtraIncome::query()->orderBy('id')->get()),
            'extra_income_allocations' => $this->rows(ExtraIncomeAllocation::query()->orderBy('id')->get()),
            'goals' => $this->rows(Goal::query()->orderBy('id')->get()),
            'goal_contributions' => $this->rows(GoalContribution::query()->orderBy('id')->get()),
            'gamification_profiles' => $this->rows(GamificationProfile::query()->orderBy('id')->get()),
            'gamification_events' => $this->rows(GamificationEvent::query()->orderBy('id')->get()),
        ];
        $manifest = collect($tables)
            ->map(fn (array $rows): int => count($rows))
            ->all();

        return [
            'schema' => [
                'name' => self::FORMAT_NAME,
                'version' => self::FORMAT_VERSION,
                'app_version' => config('nativephp.version', '1.0.0'),
                'exported_at' => $exportedAt->toIso8601String(),
                'currency' => 'ZAR',
            ],
            'manifest' => [
                'row_counts' => $manifest,
                'total_records' => array_sum($manifest),
            ],
            'tables' => $tables,
            'checksum' => hash('sha256', $this->canonicalTablesJson($tables)),
        ];
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    public function canonicalTablesJson(array $tables): string
    {
        return json_encode($tables, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  iterable<int, object>  $models
     * @return array<int, array<string, mixed>>
     */
    private function rows(iterable $models): array
    {
        $rows = [];

        foreach ($models as $model) {
            $rows[] = $model->attributesToArray();
        }

        return $rows;
    }
}
