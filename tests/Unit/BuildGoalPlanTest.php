<?php

use App\Actions\MiniBudget\BuildGoalPlan;
use App\Models\Debt;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\Enums\GoalFeasibilityStatus;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\Goal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('it calculates required monthly contribution and feasibility', function () {
    $goal = createPlanningGoal();

    $plan = app(BuildGoalPlan::class)->handle(
        $goal,
        CarbonImmutable::parse('2026-06-07'),
    );

    expect($plan['remaining_amount_cents'])->toBe(60000)
        ->and($plan['months_remaining'])->toBe(6)
        ->and($plan['required_monthly_contribution_cents'])->toBe(10000)
        ->and($plan['feasibility_status'])->toBe(GoalFeasibilityStatus::Feasible)
        ->and($plan['health_classification'])->toBe(GoalHealthClassification::Healthy);
});

test('what if values are calculated without mutating the goal', function () {
    $goal = createPlanningGoal();

    $plan = app(BuildGoalPlan::class)->handle(
        goal: $goal,
        asOfDate: CarbonImmutable::parse('2026-06-07'),
        targetDate: CarbonImmutable::parse('2026-09-30'),
        additionalContributionCents: 30000,
    );

    expect($plan['remaining_amount_cents'])->toBe(30000)
        ->and($plan['months_remaining'])->toBe(3)
        ->and($plan['required_monthly_contribution_cents'])->toBe(10000)
        ->and($goal->fresh()->current_amount_cents)->toBe(40000);
});

test('discretionary goals become risky while high interest debt is active', function () {
    Debt::query()->create([
        'name' => 'Credit card',
        'debt_type' => DebtType::CreditCard,
        'starting_balance_cents' => 100000,
        'current_balance_cents' => 100000,
        'interest_rate_basis_points' => 2400,
        'minimum_payment_cents' => 5000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Avalanche,
        'notes' => '',
        'created_date' => '2026-01-01',
    ]);
    $goal = createPlanningGoal(goalType: GoalType::HolidayTravel);

    $plan = app(BuildGoalPlan::class)->handle($goal, CarbonImmutable::parse('2026-06-07'));

    expect($plan['health_classification'])->toBe(GoalHealthClassification::Risky);
});

function createPlanningGoal(GoalType $goalType = GoalType::EmergencyFund): Goal
{
    return Goal::query()->create([
        'name' => 'Planning goal',
        'goal_type' => $goalType,
        'target_amount_cents' => 100000,
        'current_amount_cents' => 40000,
        'target_date' => '2026-12-31',
        'monthly_contribution_target_cents' => 10000,
        'priority' => GoalPriority::High,
        'health_classification' => GoalHealthClassification::Neutral,
        'status' => GoalStatus::Active,
        'notes' => '',
    ]);
}
