<?php

use App\Actions\MiniBudget\RecordExtraIncome;
use App\Models\Debt;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Enums\ExtraIncomeType;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\Goal;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('split allocations update debt and goal ledgers and preserve the unallocated remainder', function () {
    $debt = Debt::query()->create([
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
    $goal = Goal::query()->create([
        'name' => 'Emergency reserve',
        'goal_type' => GoalType::EmergencyFund,
        'target_amount_cents' => 100000,
        'current_amount_cents' => 10000,
        'target_date' => '2026-12-31',
        'monthly_contribution_target_cents' => 10000,
        'priority' => GoalPriority::Critical,
        'health_classification' => GoalHealthClassification::Healthy,
        'status' => GoalStatus::Active,
        'notes' => '',
    ]);

    $income = app(RecordExtraIncome::class)->handle(
        source: 'Contract work',
        incomeType: ExtraIncomeType::Freelance,
        amountCents: 100000,
        dateReceived: '2026-06-07',
        allocations: [
            [
                'allocation_type' => ExtraIncomeAllocationType::DebtPayment,
                'amount_cents' => 50000,
                'linked_debt_id' => $debt->id,
            ],
            [
                'allocation_type' => ExtraIncomeAllocationType::GoalContribution,
                'amount_cents' => 30000,
                'linked_goal_id' => $goal->id,
            ],
        ],
    );

    expect($debt->fresh()->current_balance_cents)->toBe(50000)
        ->and($goal->fresh()->current_amount_cents)->toBe(40000)
        ->and($income->allocations)->toHaveCount(3)
        ->and($income->allocations->sum('amount_cents'))->toBe(100000)
        ->and($income->allocations->where('allocation_type', ExtraIncomeAllocationType::Unallocated)->first()?->amount_cents)->toBe(20000);
});

test('allocations cannot exceed the income amount', function () {
    expect(fn () => app(RecordExtraIncome::class)->handle(
        source: 'Bonus',
        incomeType: ExtraIncomeType::Bonus,
        amountCents: 10000,
        dateReceived: '2026-06-07',
        allocations: [[
            'allocation_type' => ExtraIncomeAllocationType::Buffer,
            'amount_cents' => 15000,
        ]],
    ))->toThrow(InvalidArgumentException::class);
});
