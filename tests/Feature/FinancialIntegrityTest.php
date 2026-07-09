<?php

use App\Models\Category;
use App\Models\Debt;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\Expense;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the database rejects non-positive expense amounts', function () {
    $category = Category::query()->create([
        'name' => 'Food',
        'color' => '#4CAF50',
        'icon' => 'F',
        'budget_limit_cents' => 10000,
        'is_active' => true,
    ]);

    expect(fn () => Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 0,
        'description' => 'Invalid',
        'spent_on' => '2026-06-07',
        'is_recurring' => false,
    ]))->toThrow(QueryException::class);
});

test('the database rejects positive balances on closed debts', function () {
    expect(fn () => Debt::query()->create([
        'name' => 'Invalid closed debt',
        'debt_type' => DebtType::CreditCard,
        'starting_balance_cents' => 10000,
        'current_balance_cents' => 5000,
        'interest_rate_basis_points' => 1000,
        'minimum_payment_cents' => 500,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-01-01',
        'closed_date' => '2026-06-07',
    ]))->toThrow(QueryException::class);
});
