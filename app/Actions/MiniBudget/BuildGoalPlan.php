<?php

namespace App\Actions\MiniBudget;

use App\Models\Debt;
use App\Models\Enums\GoalFeasibilityStatus;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\Goal;
use Carbon\CarbonImmutable;

class BuildGoalPlan
{
    /**
     * @return array<string, mixed>
     */
    public function handle(
        Goal $goal,
        ?CarbonImmutable $asOfDate = null,
        ?int $targetAmountCents = null,
        ?CarbonImmutable $targetDate = null,
        ?int $monthlyContributionTargetCents = null,
        int $additionalContributionCents = 0,
    ): array {
        $asOfDate ??= CarbonImmutable::today();
        $targetAmountCents ??= (int) $goal->target_amount_cents;
        $targetDate ??= $goal->target_date;
        $monthlyContributionTargetCents ??= (int) $goal->monthly_contribution_target_cents;
        $currentAmountCents = min(
            $targetAmountCents,
            (int) $goal->current_amount_cents + max(0, $additionalContributionCents),
        );
        $remainingAmountCents = max(0, $targetAmountCents - $currentAmountCents);
        $progressPercentage = $targetAmountCents > 0
            ? round(($currentAmountCents / $targetAmountCents) * 100, 1)
            : 100.0;
        $monthsRemaining = $targetDate === null
            ? null
            : max(1, (int) $asOfDate->startOfMonth()->diffInMonths($targetDate->startOfMonth(), false));
        $requiredMonthlyContributionCents = $monthsRemaining === null
            ? null
            : (int) ceil($remainingAmountCents / $monthsRemaining);
        $feasibility = $this->feasibility(
            goal: $goal,
            asOfDate: $asOfDate,
            targetDate: $targetDate,
            remainingAmountCents: $remainingAmountCents,
            requiredMonthlyContributionCents: $requiredMonthlyContributionCents,
            monthlyContributionTargetCents: $monthlyContributionTargetCents,
        );
        $health = $this->health($goal->goal_type);

        return [
            'goal_id' => $goal->id,
            'target_amount_cents' => $targetAmountCents,
            'current_amount_cents' => $currentAmountCents,
            'remaining_amount_cents' => $remainingAmountCents,
            'progress_percentage' => min(100, max(0, $progressPercentage)),
            'target_date' => $targetDate?->toDateString(),
            'months_remaining' => $monthsRemaining,
            'required_monthly_contribution_cents' => $requiredMonthlyContributionCents,
            'monthly_contribution_target_cents' => $monthlyContributionTargetCents,
            'health_classification' => $health,
            'feasibility_status' => $feasibility,
            'guidance' => $this->guidance(
                remainingAmountCents: $remainingAmountCents,
                targetDate: $targetDate,
                requiredMonthlyContributionCents: $requiredMonthlyContributionCents,
                monthlyContributionTargetCents: $monthlyContributionTargetCents,
                feasibility: $feasibility,
            ),
        ];
    }

    public function health(GoalType $goalType): GoalHealthClassification
    {
        $healthyTypes = [
            GoalType::EmergencyFund,
            GoalType::DebtPayoff,
            GoalType::EssentialItem,
            GoalType::RentDeposit,
            GoalType::SchoolFees,
            GoalType::Investment,
        ];
        $discretionaryTypes = [
            GoalType::HolidayTravel,
            GoalType::HomeImprovement,
            GoalType::Custom,
        ];
        $hasDebtPressure = Debt::query()
            ->whereNull('closed_date')
            ->where(function ($query): void {
                $query
                    ->where('is_under_debt_review', true)
                    ->orWhere('interest_rate_basis_points', '>=', 2000);
            })
            ->exists();

        return match (true) {
            in_array($goalType, $healthyTypes, true) => GoalHealthClassification::Healthy,
            $hasDebtPressure && in_array($goalType, $discretionaryTypes, true) => GoalHealthClassification::Risky,
            default => GoalHealthClassification::Neutral,
        };
    }

    private function feasibility(
        Goal $goal,
        CarbonImmutable $asOfDate,
        ?CarbonImmutable $targetDate,
        int $remainingAmountCents,
        ?int $requiredMonthlyContributionCents,
        int $monthlyContributionTargetCents,
    ): GoalFeasibilityStatus {
        if ($goal->status === GoalStatus::Completed || $remainingAmountCents === 0) {
            return GoalFeasibilityStatus::Feasible;
        }

        if ($targetDate === null || $targetDate->lessThan($asOfDate)) {
            return GoalFeasibilityStatus::NotFeasible;
        }

        if ($requiredMonthlyContributionCents === null) {
            return GoalFeasibilityStatus::NotFeasible;
        }

        if ($monthlyContributionTargetCents <= 0) {
            return GoalFeasibilityStatus::Risky;
        }

        return match (true) {
            $requiredMonthlyContributionCents <= $monthlyContributionTargetCents => GoalFeasibilityStatus::Feasible,
            $requiredMonthlyContributionCents <= $monthlyContributionTargetCents * 1.25 => GoalFeasibilityStatus::Tight,
            $requiredMonthlyContributionCents <= $monthlyContributionTargetCents * 2 => GoalFeasibilityStatus::Risky,
            default => GoalFeasibilityStatus::NotFeasible,
        };
    }

    private function guidance(
        int $remainingAmountCents,
        ?CarbonImmutable $targetDate,
        ?int $requiredMonthlyContributionCents,
        int $monthlyContributionTargetCents,
        GoalFeasibilityStatus $feasibility,
    ): string {
        if ($remainingAmountCents === 0) {
            return 'This goal is complete. That is real progress.';
        }

        if ($targetDate === null) {
            return 'Add a target date to calculate the monthly contribution needed.';
        }

        $required = $requiredMonthlyContributionCents === null
            ? 'Set a target date to calculate the monthly requirement.'
            : 'You need about R'.number_format($requiredMonthlyContributionCents / 100, 2, '.', ',').' per month.';

        return match ($feasibility) {
            GoalFeasibilityStatus::Feasible => "This goal fits the current monthly target. {$required}",
            GoalFeasibilityStatus::Tight => "This goal is possible, but tight. {$required}",
            GoalFeasibilityStatus::Risky => $monthlyContributionTargetCents <= 0
                ? 'Set a monthly contribution target so feasibility can be judged clearly.'
                : "This goal may add pressure. {$required} Consider lowering the target or delaying the date.",
            GoalFeasibilityStatus::NotFeasible => "This goal does not fit the current plan yet. {$required} Adjust the amount, date, or monthly target.",
        };
    }
}
