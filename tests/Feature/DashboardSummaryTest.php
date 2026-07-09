<?php

use App\Actions\MiniBudget\BuildDashboardSummary;
use App\Models\BudgetCycle;
use App\Models\Category;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\ExtraIncome;
use App\Models\Expense;
use App\Models\UserProfile;
use App\Models\WeeklyAllowance;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dashboard summary creates the current cycle and default profile when missing', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $summary = app(BuildDashboardSummary::class)->build(CarbonImmutable::parse('2026-06-05'));

    expect($summary['month_id'])->toBe('2026-06')
        ->and($summary['budget_cycle']['start_date'])->toBe('2026-06-01')
        ->and($summary['budget_cycle']['end_date'])->toBe('2026-06-30')
        ->and($summary['budget_cycle']['starting_funds_cents'])->toBe(0)
        ->and(UserProfile::query()->find(1)?->first_name)->toBe('User')
        ->and(BudgetCycle::query()->find('2026-06'))
        ->not->toBeNull();
});

test('dashboard summary calculates the recovery plan, comparison, and top categories', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'Tapiwa',
        'last_name' => 'D',
        'created_date' => '2026-01-01',
        'budget_start_day' => 1,
        'theme_key' => 'recovery_arcade',
    ]);

    Category::query()->create([
        'name' => 'Groceries',
        'color' => '#4CAF50',
        'icon' => '🛒',
        'budget_limit_cents' => 200000,
        'is_active' => true,
    ]);

    Category::query()->create([
        'name' => 'Transport',
        'color' => '#2196F3',
        'icon' => '🚗',
        'budget_limit_cents' => 100000,
        'is_active' => true,
    ]);

    BudgetCycle::query()->create([
        'month_id' => '2026-06',
        'start_date' => '2026-06-01',
        'starting_funds_cents' => 500000,
    ]);
    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-01',
        'week_end_date' => '2026-06-07',
        'allowance_amount_cents' => 200000,
    ]);

    BudgetCycle::query()->create([
        'month_id' => '2026-05',
        'start_date' => '2026-05-01',
        'starting_funds_cents' => 400000,
    ]);

    Expense::query()->create([
        'category_id' => 1,
        'amount_cents' => 125000,
        'description' => 'Groceries',
        'spent_on' => '2026-06-02',
        'is_recurring' => false,
    ]);

    Expense::query()->create([
        'category_id' => 2,
        'amount_cents' => 50000,
        'description' => 'Taxi',
        'spent_on' => '2026-06-05',
        'is_recurring' => false,
    ]);

    Expense::query()->create([
        'category_id' => 1,
        'amount_cents' => 150000,
        'description' => 'May groceries',
        'spent_on' => '2026-05-10',
        'is_recurring' => false,
    ]);

    Debt::query()->create([
        'name' => 'Store card',
        'debt_type' => 'STORE_ACCOUNT',
        'starting_balance_cents' => 120000,
        'current_balance_cents' => 90000,
        'interest_rate_basis_points' => 1850,
        'minimum_payment_cents' => 30000,
        'payment_due_day' => 28,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => 'SNOWBALL',
        'notes' => '',
        'created_date' => '2026-01-01',
    ]);

    DebtPayment::query()->create([
        'debt_id' => 1,
        'amount_cents' => 25000,
        'paid_on' => '2026-06-03',
        'payment_type' => DebtPaymentType::Minimum,
        'notes' => '',
    ]);

    DebtPayment::query()->create([
        'debt_id' => 1,
        'amount_cents' => 20000,
        'paid_on' => '2026-06-04',
        'payment_type' => DebtPaymentType::Extra,
        'notes' => '',
    ]);

    DebtPayment::query()->create([
        'debt_id' => 1,
        'amount_cents' => 70000,
        'paid_on' => '2026-06-04',
        'payment_type' => DebtPaymentType::Settlement,
        'notes' => '',
    ]);

    ExtraIncome::query()->create([
        'source' => 'Bonus',
        'income_type' => 'BONUS',
        'amount_cents' => 100000,
        'date_received' => '2026-06-03',
        'allocation_type' => ExtraIncomeAllocationType::DebtPayment,
        'linked_debt_id' => 1,
        'notes' => '',
    ]);

    ExtraIncome::query()->create([
        'source' => 'Refund',
        'income_type' => 'REFUND',
        'amount_cents' => 25000,
        'date_received' => '2026-06-03',
        'allocation_type' => ExtraIncomeAllocationType::EmergencyFund,
        'notes' => '',
    ]);

    ExtraIncome::query()->create([
        'source' => 'Side job',
        'income_type' => 'SIDE_PROJECT',
        'amount_cents' => 15000,
        'date_received' => '2026-06-04',
        'allocation_type' => ExtraIncomeAllocationType::Unallocated,
        'notes' => '',
    ]);

    $summary = app(BuildDashboardSummary::class)->build(CarbonImmutable::parse('2026-06-05'));

    expect($summary['user_name'])->toBe('Tapiwa')
        ->and($summary['overview']['total_budget_cents'])->toBe(500000)
        ->and($summary['overview']['total_spent_cents'])->toBe(175000)
        ->and($summary['comparison']['previous_month_id'])->toBe('2026-05')
        ->and($summary['comparison']['difference_cents'])->toBe(25000)
        ->and($summary['comparison']['percentage_change'])->toBe(16.7)
        ->and($summary['recovery_plan']['extra_income_cents'])->toBe(140000)
        ->and($summary['recovery_plan']['actual_debt_payments_cents'])->toBe(115000)
        ->and($summary['recovery_plan']['debt_commitment_cents'])->toBe(115000)
        ->and($summary['recovery_plan']['savings_and_goals_commitment_cents'])->toBe(25000)
        ->and($summary['recovery_plan']['spendable_after_commitments_cents'])->toBe(500000)
        ->and($summary['recovery_plan']['remaining_after_expenses_cents'])->toBe(325000)
        ->and($summary['recovery_plan']['guidance'])->toContain('still unassigned')
        ->and($summary['weekly_allowance']['spent_cents'])->toBe(175000)
        ->and($summary['weekly_allowance']['status_label'])->toBe('Watchful')
        ->and($summary['top_categories'][0]['name'])->toBe('Groceries')
        ->and($summary['top_categories'][0]['spent_cents'])->toBe(125000)
        ->and($summary['top_categories'][1]['name'])->toBe('Transport')
        ->and($summary['daily_trend'])->toHaveCount(5)
        ->and($summary['daily_trend'][1])->toBe([
            'date' => '2026-06-02',
            'amount_cents' => 125000,
        ])
        ->and($summary['daily_trend'][4])->toBe([
            'date' => '2026-06-05',
            'amount_cents' => 50000,
        ]);
});
