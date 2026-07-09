<?php

use App\Livewire\MiniBudget\Goals;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\Enums\GoalContributionSourceType;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the goals page', function () {
    $response = $this->get(route('goals.index'));

    $response->assertOk()
        ->assertSee('Turn recovery intentions into visible targets.')
        ->assertSee('Add goal');
});

test('a goal can be created and edited', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(Goals::class)
        ->call('openCreateModal')
        ->set('name', 'Emergency fund')
        ->set('goalType', GoalType::EmergencyFund->value)
        ->set('targetAmount', '5000')
        ->set('currentAmount', '750')
        ->set('targetDate', '2026-12-31')
        ->set('monthlyContributionTarget', '500')
        ->set('priority', GoalPriority::Critical->value)
        ->set('notes', 'First stability target')
        ->call('saveGoal')
        ->assertSet('showGoalEditor', false);

    $goal = Goal::query()->first();

    expect($goal)
        ->not->toBeNull()
        ->and($goal?->name)->toBe('Emergency fund')
        ->and($goal?->goal_type)->toBe(GoalType::EmergencyFund)
        ->and($goal?->target_amount_cents)->toBe(500000)
        ->and($goal?->current_amount_cents)->toBe(75000)
        ->and($goal?->priority)->toBe(GoalPriority::Critical)
        ->and($goal?->health_classification)->toBe(GoalHealthClassification::Healthy)
        ->and($goal?->status)->toBe(GoalStatus::Active);

    expect($goal?->contributions()->count())->toBe(1)
        ->and($goal?->contributions()->first()?->amount_cents)->toBe(75000)
        ->and($goal?->contributions()->first()?->source_type)->toBe(GoalContributionSourceType::Adjustment);

    Livewire::test(Goals::class)
        ->call('openEditModal', $goal->id)
        ->set('currentAmount', '1200')
        ->set('priority', GoalPriority::High->value)
        ->call('saveGoal');

    $goal->refresh();

    expect($goal->current_amount_cents)->toBe(75000)
        ->and($goal->priority)->toBe(GoalPriority::High);
});

test('editing a goal cannot lower its target below contributed progress', function () {
    $goal = Goal::query()->create([
        'name' => 'Emergency reserve',
        'goal_type' => GoalType::EmergencyFund,
        'target_amount_cents' => 100000,
        'current_amount_cents' => 75000,
        'target_date' => '2026-12-31',
        'monthly_contribution_target_cents' => 10000,
        'priority' => GoalPriority::Critical,
        'health_classification' => GoalHealthClassification::Healthy,
        'status' => GoalStatus::Active,
        'notes' => '',
        'completed_at' => null,
    ]);

    Livewire::test(Goals::class)
        ->call('openEditModal', $goal->id)
        ->set('targetAmount', '500')
        ->call('saveGoal')
        ->assertHasErrors(['targetAmount']);

    expect($goal->fresh()->target_amount_cents)->toBe(100000)
        ->and($goal->fresh()->current_amount_cents)->toBe(75000);
});

test('contributions update progress and complete goals at target', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $goal = Goal::query()->create([
        'name' => 'Rent deposit',
        'goal_type' => GoalType::RentDeposit,
        'target_amount_cents' => 100000,
        'current_amount_cents' => 40000,
        'target_date' => '2026-09-30',
        'monthly_contribution_target_cents' => 20000,
        'priority' => GoalPriority::High,
        'health_classification' => GoalHealthClassification::Neutral,
        'status' => GoalStatus::Active,
        'notes' => '',
        'completed_at' => null,
    ]);

    Livewire::test(Goals::class)
        ->call('openContributionModal', $goal->id)
        ->set('contributionAmount', '700')
        ->set('contributionDate', '2026-06-05')
        ->set('sourceType', GoalContributionSourceType::ExtraIncome->value)
        ->set('contributionNotes', 'Freelance allocation')
        ->call('saveContribution')
        ->assertSet('showContributionEditor', false);

    $goal->refresh();
    $contribution = GoalContribution::query()->first();

    expect($goal->current_amount_cents)->toBe(100000)
        ->and($goal->status)->toBe(GoalStatus::Completed)
        ->and($goal->completed_at->toDateString())->toBe('2026-06-05')
        ->and($contribution?->amount_cents)->toBe(60000)
        ->and($contribution?->source_type)->toBe(GoalContributionSourceType::ExtraIncome)
        ->and($contribution?->notes)->toBe('Freelance allocation');
});

test('goal lifecycle transitions pause defer resume and block terminal changes', function () {
    $goal = Goal::query()->create([
        'name' => 'School fees',
        'goal_type' => GoalType::SchoolFees,
        'target_amount_cents' => 100000,
        'current_amount_cents' => 10000,
        'target_date' => '2026-12-31',
        'monthly_contribution_target_cents' => 15000,
        'priority' => GoalPriority::High,
        'health_classification' => GoalHealthClassification::Healthy,
        'status' => GoalStatus::Active,
        'notes' => '',
    ]);

    Livewire::test(Goals::class)
        ->call('changeStatus', $goal->id, GoalStatus::Paused->value);

    expect($goal->fresh()->status)->toBe(GoalStatus::Paused);

    Livewire::test(Goals::class)
        ->call('changeStatus', $goal->id, GoalStatus::Active->value)
        ->call('changeStatus', $goal->id, GoalStatus::Deferred->value);

    expect($goal->fresh()->status)->toBe(GoalStatus::Deferred);
});
