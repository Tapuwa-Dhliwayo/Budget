<?php

namespace App\Actions\MiniBudget;

use App\Models\Goal;
use App\Models\Enums\GoalFeasibilityStatus;
use App\Models\Enums\GoalStatus;
use Carbon\CarbonImmutable;

class BuildGoalsSummary
{
    public function __construct(
        public BuildGoalPlan $buildGoalPlan,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(?CarbonImmutable $asOfDate = null): array
    {
        $asOfDate ??= CarbonImmutable::today();
        $activeGoals = Goal::query()->where('status', GoalStatus::Active->value)->get();
        $plans = $activeGoals
            ->mapWithKeys(fn (Goal $goal): array => [
                $goal->id => $this->buildGoalPlan->handle($goal, $asOfDate),
            ]);

        return [
            'active_count' => $activeGoals->count(),
            'completed_count' => Goal::query()->where('status', GoalStatus::Completed->value)->count(),
            'target_total_cents' => (int) $activeGoals->sum('target_amount_cents'),
            'saved_total_cents' => (int) $activeGoals->sum('current_amount_cents'),
            'remaining_total_cents' => (int) $activeGoals->sum(fn (Goal $goal): int => max(0, (int) $goal->target_amount_cents - (int) $goal->current_amount_cents)),
            'plans' => $plans->all(),
            'guidance' => match (true) {
                $activeGoals->isEmpty() => 'Create a goal when you are ready to plan the next useful step.',
                $plans->contains(fn (array $plan): bool => $plan['feasibility_status'] === GoalFeasibilityStatus::NotFeasible) => 'Some goals need adjustment before they fit the current plan.',
                $plans->contains(fn (array $plan): bool => $plan['feasibility_status'] === GoalFeasibilityStatus::Risky) => 'A goal is adding pressure. Adjusting its date or target can protect recovery.',
                default => 'Your active goals have a clear path. Keep contributions realistic and consistent.',
            },
        ];
    }
}
