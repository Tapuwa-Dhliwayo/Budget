<?php

use App\Actions\MiniBudget\RecordGoalContribution;
use App\Models\Enums\GoalContributionSourceType;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\Goal;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a contribution is capped to the amount remaining on the goal', function () {
    $goal = createContributionGoal();

    $contribution = app(RecordGoalContribution::class)->handle(
        $goal,
        75000,
        '2026-06-07',
        GoalContributionSourceType::RegularSaving,
        'Final contribution',
    );

    $goal->refresh();

    expect($contribution->amount_cents)->toBe(60000)
        ->and($goal->current_amount_cents)->toBe(100000)
        ->and($goal->status)->toBe(GoalStatus::Completed)
        ->and($goal->completed_at->toDateString())->toBe('2026-06-07')
        ->and($goal->contributions()->sum('amount_cents'))->toBe(60000);
});

test('inactive goals reject contributions without changing their ledgers', function (GoalStatus $status) {
    $goal = createContributionGoal(status: $status);

    expect(fn () => app(RecordGoalContribution::class)->handle(
        $goal,
        10000,
        '2026-06-07',
        GoalContributionSourceType::RegularSaving,
    ))->toThrow(InvalidArgumentException::class, 'Only active goals can receive contributions.');

    expect($goal->fresh()->current_amount_cents)->toBe(40000)
        ->and($goal->contributions()->count())->toBe(0);
})->with([
    GoalStatus::Paused,
    GoalStatus::Deferred,
    GoalStatus::Cancelled,
    GoalStatus::Completed,
]);

test('an active goal already at its target rejects contributions', function () {
    $goal = createContributionGoal(currentAmountCents: 100000);

    expect(fn () => app(RecordGoalContribution::class)->handle(
        $goal,
        10000,
        '2026-06-07',
        GoalContributionSourceType::RegularSaving,
    ))->toThrow(InvalidArgumentException::class, 'Completed goals cannot receive contributions.');

    expect($goal->contributions()->count())->toBe(0);
});

function createContributionGoal(
    int $currentAmountCents = 40000,
    GoalStatus $status = GoalStatus::Active,
): Goal {
    return Goal::query()->create([
        'name' => 'Emergency reserve',
        'goal_type' => GoalType::EmergencyFund,
        'target_amount_cents' => 100000,
        'current_amount_cents' => $currentAmountCents,
        'target_date' => '2026-12-31',
        'monthly_contribution_target_cents' => 10000,
        'priority' => GoalPriority::Critical,
        'health_classification' => GoalHealthClassification::Healthy,
        'status' => $status,
        'notes' => '',
        'completed_at' => $status === GoalStatus::Completed ? '2026-06-06' : null,
    ]);
}
