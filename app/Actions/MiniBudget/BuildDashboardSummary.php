<?php

namespace App\Actions\MiniBudget;

use App\Models\BudgetCycle;
use App\Models\Category;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Expense;
use App\Models\ExtraIncome;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BuildDashboardSummary
{
    public function __construct(
        public BudgetCycleResolver $budgetCycleResolver,
    ) {
    }

    /**
     * @return array{
     *     month_id: string,
     *     user_name: string,
     *     budget_cycle: array{month_id: string, start_date: string, end_date: string, starting_funds_cents: int},
     *     overview: array{total_budget_cents: int, total_spent_cents: int, remaining_cents: int, percentage_used: float, is_over_budget: bool},
     *     recovery_plan: array{
     *         base_income_cents: int,
     *         extra_income_cents: int,
     *         total_income_cents: int,
     *         required_debt_minimums_cents: int,
     *         actual_debt_payments_cents: int,
     *         debt_commitment_cents: int,
     *         savings_and_goals_commitment_cents: int,
     *         total_commitments_cents: int,
     *         spendable_after_commitments_cents: int,
     *         spent_from_spendable_cents: int,
     *         remaining_after_expenses_cents: int,
     *         percentage_used: float,
     *         is_over_plan: bool,
     *         guidance: string
     *     },
     *     comparison: array{previous_month_id: ?string, difference_cents: int, percentage_change: float},
     *     weekly_allowance: array<string, mixed>,
     *     top_categories: list<array{name: string, icon: string, color: string, spent_cents: int, budget_limit_cents: int, remaining_cents: int, percentage_used: float, is_over_budget: bool}>,
     *     category_breakdown: list<array{name: string, icon: string, color: string, spent_cents: int, budget_limit_cents: int, remaining_cents: int, percentage_used: float, is_over_budget: bool}>,
     *     daily_trend: list<array{date: string, amount_cents: int}>
     * }
     */
    public function build(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();

        $profile = $this->ensureProfile($today);
        $currentCycle = $this->budgetCycleResolver->resolveCurrentCycle($today, $profile->budget_start_day);
        $monthId = $currentCycle['month_id'];
        $cycleStart = $currentCycle['start'];
        $cycleEnd = $currentCycle['end'];

        $budgetCycle = BudgetCycle::query()->firstOrCreate(
            ['month_id' => $monthId],
            [
                'start_date' => $cycleStart->toDateString(),
                'starting_funds_cents' => 0,
            ],
        );

        $overview = $this->buildMonthlyOverview($monthId, $profile->budget_start_day, true);
        $comparison = $this->buildComparison($monthId, $profile->budget_start_day, $overview['total_spent_cents']);
        $recoveryPlan = $this->buildRecoveryPlan($monthId, $cycleStart, $cycleEnd, $overview['total_budget_cents'], $overview['total_spent_cents']);
        $categoryBreakdown = $this->buildCategoryBreakdown($cycleStart, $cycleEnd);

        return [
            'month_id' => $monthId,
            'user_name' => $profile->first_name ?: 'User',
            'budget_cycle' => [
                'month_id' => $budgetCycle->month_id,
                'start_date' => $cycleStart->toDateString(),
                'end_date' => $cycleEnd->toDateString(),
                'starting_funds_cents' => (int) $budgetCycle->starting_funds_cents,
            ],
            'overview' => $overview,
            'recovery_plan' => $recoveryPlan,
            'comparison' => $comparison,
            'weekly_allowance' => app(BuildWeeklyReviewSummary::class)->handle(
                $today->startOfWeek(CarbonImmutable::MONDAY),
                $today,
            ),
            'top_categories' => array_slice($categoryBreakdown, 0, 3),
            'category_breakdown' => $categoryBreakdown,
            'daily_trend' => $this->buildDailyTrend($cycleStart, $cycleEnd, $today),
        ];
    }

    private function ensureProfile(CarbonImmutable $today): UserProfile
    {
        return UserProfile::query()->firstOrCreate(
            ['id' => 1],
            [
                'first_name' => 'User',
                'last_name' => '',
                'created_date' => $today->toDateString(),
                'budget_start_day' => 1,
                'theme_key' => 'recovery_arcade',
            ],
        );
    }

    /**
     * @return array{total_budget_cents: int, total_spent_cents: int, remaining_cents: int, percentage_used: float, is_over_budget: bool}
     */
    private function buildMonthlyOverview(string $monthId, int $startDay, bool $ensureBudgetCycle = false): array
    {
        [$cycleStart, $cycleEnd] = $this->budgetCycleResolver->resolveCycleRange($monthId, $startDay);
        $budgetCycleQuery = BudgetCycle::query()->whereKey($monthId);

        if ($ensureBudgetCycle) {
            $budgetCycle = $budgetCycleQuery->firstOrCreate(
                ['month_id' => $monthId],
                [
                    'start_date' => $cycleStart->toDateString(),
                    'starting_funds_cents' => 0,
                ],
            );
        } else {
            $budgetCycle = $budgetCycleQuery->first();
        }

        $totalBudgetCents = (int) ($budgetCycle?->starting_funds_cents ?? 0);
        $totalSpentCents = (int) Expense::query()
            ->whereBetween('spent_on', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
            ->sum('amount_cents');
        $remainingCents = $totalBudgetCents - $totalSpentCents;
        $percentageUsed = $totalBudgetCents > 0
            ? round(($totalSpentCents / $totalBudgetCents) * 100, 1)
            : 0.0;

        return [
            'total_budget_cents' => $totalBudgetCents,
            'total_spent_cents' => $totalSpentCents,
            'remaining_cents' => $remainingCents,
            'percentage_used' => $percentageUsed,
            'is_over_budget' => $totalSpentCents > $totalBudgetCents,
        ];
    }

    /**
     * @return array{previous_month_id: ?string, difference_cents: int, percentage_change: float}
     */
    private function buildComparison(string $monthId, int $startDay, int $currentSpentCents): array
    {
        $previousMonthId = CarbonImmutable::createFromFormat('Y-m', $monthId)
            ->subMonth()
            ->format('Y-m');
        $previousOverview = $this->buildMonthlyOverview($previousMonthId, $startDay);
        $previousSpentCents = $previousOverview['total_spent_cents'];

        if ($previousSpentCents === 0) {
            return [
                'previous_month_id' => null,
                'difference_cents' => 0,
                'percentage_change' => 0.0,
            ];
        }

        return [
            'previous_month_id' => $previousMonthId,
            'difference_cents' => $currentSpentCents - $previousSpentCents,
            'percentage_change' => round((($currentSpentCents - $previousSpentCents) / $previousSpentCents) * 100, 1),
        ];
    }

    /**
     * @return array{
     *     base_income_cents: int,
     *     extra_income_cents: int,
     *     total_income_cents: int,
     *     required_debt_minimums_cents: int,
     *     actual_debt_payments_cents: int,
     *     debt_commitment_cents: int,
     *     savings_and_goals_commitment_cents: int,
     *     total_commitments_cents: int,
     *     spendable_after_commitments_cents: int,
     *     spent_from_spendable_cents: int,
     *     remaining_after_expenses_cents: int,
     *     percentage_used: float,
     *     is_over_plan: bool,
     *     guidance: string
     * }
     */
    private function buildRecoveryPlan(
        string $monthId,
        CarbonImmutable $cycleStart,
        CarbonImmutable $cycleEnd,
        int $baseIncomeCents,
        int $totalSpentCents,
    ): array {
        $extraIncomeRows = ExtraIncome::query()
            ->whereBetween('date_received', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
            ->get();
        $extraIncomeCents = (int) $extraIncomeRows->sum('amount_cents');
        $debtRecoveryAmountCents = (int) $extraIncomeRows
            ->filter(fn (ExtraIncome $income): bool => $income->allocation_type === ExtraIncomeAllocationType::DebtPayment)
            ->sum('amount_cents');
        $savingsAndGoalsCommitmentCents = (int) $extraIncomeRows
            ->filter(fn (ExtraIncome $income): bool => in_array($income->allocation_type, [
                ExtraIncomeAllocationType::EmergencyFund,
                ExtraIncomeAllocationType::GoalContribution,
                ExtraIncomeAllocationType::Buffer,
            ], true))
            ->sum('amount_cents');
        $unallocatedExtraIncomeCents = (int) $extraIncomeRows
            ->filter(fn (ExtraIncome $income): bool => $income->allocation_type === ExtraIncomeAllocationType::Unallocated)
            ->sum('amount_cents');

        $requiredDebtMinimumsCents = (int) Debt::query()
            ->whereNull('closed_date')
            ->sum('minimum_payment_cents');
        $actualDebtPaymentsCents = (int) DebtPayment::query()
            ->whereBetween('paid_on', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
            ->whereIn('payment_type', [
                DebtPaymentType::Minimum,
                DebtPaymentType::Extra,
                DebtPaymentType::Settlement,
            ])
            ->sum('amount_cents');
        $debtCommitmentCents = max(
            $requiredDebtMinimumsCents,
            $actualDebtPaymentsCents,
            $debtRecoveryAmountCents,
        );
        $totalIncomeCents = $baseIncomeCents + $extraIncomeCents;
        $totalCommitmentsCents = $debtCommitmentCents + $savingsAndGoalsCommitmentCents;
        $spendableAfterCommitmentsCents = $totalIncomeCents - $totalCommitmentsCents;
        $remainingAfterExpensesCents = $spendableAfterCommitmentsCents - $totalSpentCents;
        $percentageUsed = $spendableAfterCommitmentsCents > 0
            ? round(($totalSpentCents / $spendableAfterCommitmentsCents) * 100, 1)
            : ($totalSpentCents > 0 ? 100.0 : 0.0);

        return [
            'base_income_cents' => $baseIncomeCents,
            'extra_income_cents' => $extraIncomeCents,
            'total_income_cents' => $totalIncomeCents,
            'required_debt_minimums_cents' => $requiredDebtMinimumsCents,
            'actual_debt_payments_cents' => $actualDebtPaymentsCents,
            'debt_commitment_cents' => $debtCommitmentCents,
            'savings_and_goals_commitment_cents' => $savingsAndGoalsCommitmentCents,
            'total_commitments_cents' => $totalCommitmentsCents,
            'spendable_after_commitments_cents' => $spendableAfterCommitmentsCents,
            'spent_from_spendable_cents' => $totalSpentCents,
            'remaining_after_expenses_cents' => $remainingAfterExpensesCents,
            'percentage_used' => $percentageUsed,
            'is_over_plan' => $remainingAfterExpensesCents < 0,
            'guidance' => $this->recoveryPlanGuidance(
                monthId: $monthId,
                totalIncomeCents: $totalIncomeCents,
                spendableAfterCommitmentsCents: $spendableAfterCommitmentsCents,
                remainingAfterExpensesCents: $remainingAfterExpensesCents,
                unallocatedExtraIncomeCents: $unallocatedExtraIncomeCents,
            ),
        ];
    }

    /**
     * @return list<array{name: string, icon: string, color: string, spent_cents: int, budget_limit_cents: int, remaining_cents: int, percentage_used: float, is_over_budget: bool}>
     */
    private function buildCategoryBreakdown(CarbonImmutable $cycleStart, CarbonImmutable $cycleEnd): array
    {
        /** @var Collection<int, int> $spendByCategory */
        $spendByCategory = Expense::query()
            ->selectRaw('category_id, SUM(amount_cents) as total_spent_cents')
            ->whereBetween('spent_on', [$cycleStart->toDateString(), $cycleEnd->toDateString()])
            ->groupBy('category_id')
            ->pluck('total_spent_cents', 'category_id')
            ->map(fn (int|string $amount): int => (int) $amount);

        return Category::query()
            ->orderBy('name')
            ->get()
            ->map(function (Category $category) use ($spendByCategory): array {
                $spentCents = $spendByCategory->get($category->id, 0);
                $budgetLimitCents = (int) $category->budget_limit_cents;
                $percentageUsed = $budgetLimitCents > 0
                    ? round(($spentCents / $budgetLimitCents) * 100, 1)
                    : 0.0;

                return [
                    'name' => $category->name,
                    'icon' => $category->icon,
                    'color' => $category->color,
                    'spent_cents' => $spentCents,
                    'budget_limit_cents' => $budgetLimitCents,
                    'remaining_cents' => $budgetLimitCents - $spentCents,
                    'percentage_used' => $percentageUsed,
                    'is_over_budget' => $spentCents > $budgetLimitCents,
                ];
            })
            ->filter(fn (array $category): bool => $category['spent_cents'] > 0)
            ->sortByDesc('spent_cents')
            ->values()
            ->all();
    }

    /**
     * @return list<array{date: string, amount_cents: int}>
     */
    private function buildDailyTrend(
        CarbonImmutable $cycleStart,
        CarbonImmutable $cycleEnd,
        CarbonImmutable $today,
    ): array {
        $trendEnd = $today->greaterThan($cycleEnd)
            ? $cycleEnd
            : ($today->lessThan($cycleStart) ? $cycleStart : $today);
        $daysInWindow = $cycleStart->diffInDays($trendEnd) + 1;
        $window = min(7, $daysInWindow);
        $trendStart = $trendEnd->subDays($window - 1);

        /** @var Collection<string, int> $trendByDate */
        $trendByDate = Expense::query()
            ->selectRaw('date(spent_on) as spent_day, SUM(amount_cents) as total_spent_cents')
            ->whereRaw('date(spent_on) between ? and ?', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->groupByRaw('date(spent_on)')
            ->pluck('total_spent_cents', 'spent_day')
            ->map(fn (int|string $amount): int => (int) $amount);

        $trend = [];

        for ($offset = 0; $offset < $window; $offset++) {
            $date = $trendStart->addDays($offset)->toDateString();
            $trend[] = [
                'date' => $date,
                'amount_cents' => $trendByDate->get($date, 0),
            ];
        }

        return $trend;
    }

    private function recoveryPlanGuidance(
        string $monthId,
        int $totalIncomeCents,
        int $spendableAfterCommitmentsCents,
        int $remainingAfterExpensesCents,
        int $unallocatedExtraIncomeCents,
    ): string {
        return match (true) {
            $totalIncomeCents <= 0 => "Set the cycle budget for {$monthId} so Mini Budget can calculate real spending room.",
            $spendableAfterCommitmentsCents < 0 => 'Debt and recovery commitments are higher than income this cycle. Reduce commitments, add income, or reset the plan.',
            $remainingAfterExpensesCents < 0 => 'Expenses are above the money left after debt and recovery commitments. Logging this honestly gives you the next recovery action.',
            $unallocatedExtraIncomeCents > 0 => 'Some extra income is still unassigned. Giving it a job will make the remaining budget more accurate.',
            default => 'Expenses are now tracking against income after debt and recovery commitments.',
        };
    }
}
