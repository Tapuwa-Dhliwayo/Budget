<?php

namespace App\Actions\MiniBudget;

use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\ExtraIncome;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;

class BuildExtraIncomeSummary
{
    public function __construct(
        public BudgetCycleResolver $budgetCycleResolver,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $startDay = (int) (UserProfile::query()->find(1)?->budget_start_day ?? 1);
        $cycle = $this->budgetCycleResolver->resolveCurrentCycle($today, $startDay);
        $monthlyEntries = ExtraIncome::query()
            ->with('allocations')
            ->whereBetween('date_received', [
                $cycle['start']->toDateString(),
                $cycle['end']->toDateString(),
            ])
            ->get();
        $allocations = $monthlyEntries->flatMap(function (ExtraIncome $income): array {
            if ($income->allocations->isNotEmpty()) {
                return $income->allocations->all();
            }

            return [[
                'allocation_type' => $income->allocation_type,
                'amount_cents' => (int) $income->amount_cents,
            ]];
        });
        $amountFor = fn (array $types): int => (int) $allocations
            ->filter(function ($allocation) use ($types): bool {
                $type = is_array($allocation)
                    ? $allocation['allocation_type']
                    : $allocation->allocation_type;

                return in_array($type, $types, true);
            })
            ->sum(fn ($allocation): int => (int) (is_array($allocation) ? $allocation['amount_cents'] : $allocation->amount_cents));
        $debtRecoveryCents = $amountFor([ExtraIncomeAllocationType::DebtPayment]);
        $savingsAndGoalsCents = $amountFor([
            ExtraIncomeAllocationType::EmergencyFund,
            ExtraIncomeAllocationType::GoalContribution,
            ExtraIncomeAllocationType::Buffer,
        ]);
        $spendingPersonalCents = $amountFor([
            ExtraIncomeAllocationType::LivingExpenses,
            ExtraIncomeAllocationType::PersonalReward,
            ExtraIncomeAllocationType::Other,
        ]);
        $unallocatedCents = $amountFor([ExtraIncomeAllocationType::Unallocated]);
        $recoveryCents = $debtRecoveryCents + $savingsAndGoalsCents;
        $totalCents = (int) $monthlyEntries->sum('amount_cents');

        return [
            'month_id' => $cycle['month_id'],
            'cycle_start' => $cycle['start']->toDateString(),
            'cycle_end' => $cycle['end']->toDateString(),
            'month_total_cents' => $totalCents,
            'recovery_total_cents' => $recoveryCents,
            'debt_recovery_cents' => $debtRecoveryCents,
            'savings_and_goals_cents' => $savingsAndGoalsCents,
            'spending_personal_cents' => $spendingPersonalCents,
            'unallocated_total_cents' => $unallocatedCents,
            'recovery_percentage' => $totalCents > 0 ? round(($recoveryCents / $totalCents) * 100, 1) : 0.0,
            'main_impact' => match (max($debtRecoveryCents, $savingsAndGoalsCents, $spendingPersonalCents, $unallocatedCents)) {
                0 => 'No extra income recorded in this budget cycle.',
                $debtRecoveryCents => 'Debt recovery received the largest share.',
                $savingsAndGoalsCents => 'Savings, goals, or buffer received the largest share.',
                $unallocatedCents => 'Some extra income still needs a clear job.',
                default => 'Extra income helped cover current living pressure.',
            },
            'entry_count' => $monthlyEntries->count(),
            'all_time_total_cents' => (int) ExtraIncome::query()->sum('amount_cents'),
        ];
    }
}
