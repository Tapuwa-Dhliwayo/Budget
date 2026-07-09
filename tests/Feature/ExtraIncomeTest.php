<?php

use App\Livewire\MiniBudget\ExtraIncome;
use App\Models\Debt;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Enums\ExtraIncomeType;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\ExtraIncome as ExtraIncomeModel;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\DebtPayment;
use App\Models\UserProfile;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the extra income page', function () {
    $response = $this->get(route('extra-income.index'));

    $response->assertOk()
        ->assertSee('Track extra income')
        ->assertSee('Log income');
});

test('extra income can be logged with a linked debt allocation', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $debt = Debt::query()->create([
        'name' => 'Credit card',
        'debt_type' => DebtType::CreditCard,
        'starting_balance_cents' => 200000,
        'current_balance_cents' => 150000,
        'interest_rate_basis_points' => 2400,
        'minimum_payment_cents' => 10000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-06-01',
    ]);

    Livewire::test(ExtraIncome::class)
        ->call('openCreateModal')
        ->set('source', 'Weekend freelance')
        ->set('incomeType', ExtraIncomeType::Freelance->value)
        ->set('amount', '750.25')
        ->set('dateReceived', '2026-06-05')
        ->set('allocationType', ExtraIncomeAllocationType::DebtPayment->value)
        ->set('linkedDebtId', $debt->id)
        ->set('notes', 'Client paid early')
        ->call('saveIncome')
        ->assertSet('showIncomeEditor', false);

    $income = ExtraIncomeModel::query()->first();

    expect($income)
        ->not->toBeNull()
        ->and($income?->source)->toBe('Weekend freelance')
        ->and($income?->income_type)->toBe(ExtraIncomeType::Freelance)
        ->and($income?->amount_cents)->toBe(75025)
        ->and($income?->allocation_type)->toBe(ExtraIncomeAllocationType::DebtPayment)
        ->and($income?->linked_debt_id)->toBe($debt->id)
        ->and($income?->notes)->toBe('Client paid early');

    expect($debt->fresh()->current_balance_cents)->toBe(74975)
        ->and(DebtPayment::query()->count())->toBe(1)
        ->and($income?->allocations()->sum('amount_cents'))->toBe(75025);
});

test('extra income can create a real linked goal contribution', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');
    $goal = Goal::query()->create([
        'name' => 'Emergency reserve',
        'goal_type' => GoalType::EmergencyFund,
        'target_amount_cents' => 100000,
        'current_amount_cents' => 20000,
        'target_date' => '2026-12-31',
        'monthly_contribution_target_cents' => 10000,
        'priority' => GoalPriority::Critical,
        'health_classification' => GoalHealthClassification::Healthy,
        'status' => GoalStatus::Active,
        'notes' => '',
    ]);

    Livewire::test(ExtraIncome::class)
        ->call('openCreateModal')
        ->set('source', 'Bonus')
        ->set('incomeType', ExtraIncomeType::Bonus->value)
        ->set('amount', '500')
        ->set('dateReceived', '2026-06-05')
        ->set('allocationType', ExtraIncomeAllocationType::GoalContribution->value)
        ->set('linkedGoalId', $goal->id)
        ->call('saveIncome');

    $income = ExtraIncomeModel::query()->first();

    expect($goal->fresh()->current_amount_cents)->toBe(70000)
        ->and(GoalContribution::query()->first()?->linked_extra_income_id)->toBe($income?->id)
        ->and($income?->allocations()->first()?->linked_goal_id)->toBe($goal->id);
});

test('the extra income form supports split allocations with an unallocated remainder', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');
    $debt = Debt::query()->create([
        'name' => 'Credit card',
        'debt_type' => DebtType::CreditCard,
        'starting_balance_cents' => 100000,
        'current_balance_cents' => 100000,
        'interest_rate_basis_points' => 2400,
        'minimum_payment_cents' => 10000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Avalanche,
        'notes' => '',
        'created_date' => '2026-01-01',
    ]);

    Livewire::test(ExtraIncome::class)
        ->call('openCreateModal')
        ->set('source', 'Freelance')
        ->set('incomeType', ExtraIncomeType::Freelance->value)
        ->set('amount', '1000')
        ->set('allocationType', ExtraIncomeAllocationType::DebtPayment->value)
        ->set('allocationAmount', '600')
        ->set('linkedDebtId', $debt->id)
        ->call('addAllocationRow')
        ->set('allocationType', ExtraIncomeAllocationType::Buffer->value)
        ->set('allocationAmount', '250')
        ->call('addAllocationRow')
        ->call('saveIncome');

    $income = ExtraIncomeModel::query()->first();

    expect($income?->allocations()->count())->toBe(3)
        ->and($income?->allocations()->sum('amount_cents'))->toBe(100000)
        ->and($income?->allocations()->where('allocation_type', ExtraIncomeAllocationType::Unallocated)->value('amount_cents'))->toBe(15000)
        ->and($debt->fresh()->current_balance_cents)->toBe(40000);
});

test('editing a non debt allocation clears the linked debt', function () {
    $debt = Debt::query()->create([
        'name' => 'Loan',
        'debt_type' => DebtType::PersonalLoan,
        'starting_balance_cents' => 300000,
        'current_balance_cents' => 300000,
        'interest_rate_basis_points' => 1000,
        'minimum_payment_cents' => 15000,
        'payment_due_day' => 10,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-06-01',
    ]);
    $income = ExtraIncomeModel::query()->create([
        'source' => 'Bonus',
        'income_type' => ExtraIncomeType::Bonus,
        'amount_cents' => 100000,
        'date_received' => '2026-06-05',
        'allocation_type' => ExtraIncomeAllocationType::DebtPayment,
        'linked_debt_id' => $debt->id,
        'linked_goal_id' => null,
        'notes' => '',
    ]);

    Livewire::test(ExtraIncome::class)
        ->call('openEditModal', $income->id)
        ->set('allocationType', ExtraIncomeAllocationType::Buffer->value)
        ->call('saveIncome');

    $income->refresh();

    expect($income->allocation_type)->toBe(ExtraIncomeAllocationType::Buffer)
        ->and($income->linked_debt_id)->toBeNull();
});

test('monthly summary separates recovery and unallocated income', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    ExtraIncomeModel::query()->create([
        'source' => 'Refund',
        'income_type' => ExtraIncomeType::Refund,
        'amount_cents' => 20000,
        'date_received' => '2026-06-01',
        'allocation_type' => ExtraIncomeAllocationType::Unallocated,
        'linked_debt_id' => null,
        'linked_goal_id' => null,
        'notes' => '',
    ]);
    ExtraIncomeModel::query()->create([
        'source' => 'Overtime',
        'income_type' => ExtraIncomeType::Overtime,
        'amount_cents' => 50000,
        'date_received' => '2026-06-04',
        'allocation_type' => ExtraIncomeAllocationType::EmergencyFund,
        'linked_debt_id' => null,
        'linked_goal_id' => null,
        'notes' => '',
    ]);

    Livewire::test(ExtraIncome::class)
        ->assertSee('R700.00')
        ->assertSee('R500.00')
        ->assertSee('R200.00');
});

test('extra income summary uses the configured budget cycle', function () {
    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => '2026-01-01',
        'budget_start_day' => 28,
        'theme_key' => 'recovery_arcade',
    ]);
    ExtraIncomeModel::query()->create([
        'source' => 'Cycle income',
        'income_type' => ExtraIncomeType::Bonus,
        'amount_cents' => 40000,
        'date_received' => '2026-05-30',
        'allocation_type' => ExtraIncomeAllocationType::Buffer,
        'notes' => '',
    ]);
    ExtraIncomeModel::query()->create([
        'source' => 'Outside cycle',
        'income_type' => ExtraIncomeType::Bonus,
        'amount_cents' => 90000,
        'date_received' => '2026-05-20',
        'allocation_type' => ExtraIncomeAllocationType::Buffer,
        'notes' => '',
    ]);

    $summary = app(\App\Actions\MiniBudget\BuildExtraIncomeSummary::class)
        ->handle(CarbonImmutable::parse('2026-06-05'));

    expect($summary['month_id'])->toBe('2026-05')
        ->and($summary['cycle_start'])->toBe('2026-05-28')
        ->and($summary['cycle_end'])->toBe('2026-06-27')
        ->and($summary['month_total_cents'])->toBe(40000);
});
