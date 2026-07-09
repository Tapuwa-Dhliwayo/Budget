<?php

use App\Actions\MiniBudget\RecordDebtPayment;
use App\Models\Debt;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('minimum extra and settlement actions damage debt boss hp without overstating the ledger', function () {
    $debt = createDebt(currentBalanceCents: 50000);
    $action = app(RecordDebtPayment::class);

    $action->handle($debt, 10000, '2026-06-05', DebtPaymentType::Minimum);
    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(40000)
        ->and($debt->closed_date)->toBeNull();

    $action->handle($debt, 15000, '2026-06-06', DebtPaymentType::Extra);
    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(25000);

    $payment = $action->handle($debt, 30000, '2026-06-07', DebtPaymentType::Settlement, 'Final call');
    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(0)
        ->and($debt->closed_date->toDateString())->toBe('2026-06-07')
        ->and($payment->amount_cents)->toBe(25000)
        ->and($payment->notes)->toBe('Final call');
});

test('interest and fees regenerate debt boss hp while adjustments are history only', function () {
    $debt = createDebt(currentBalanceCents: 50000);
    $action = app(RecordDebtPayment::class);

    $action->handle($debt, 2500, '2026-06-05', DebtPaymentType::Interest);
    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(52500);

    $action->handle($debt, 750, '2026-06-06', DebtPaymentType::Fee);
    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(53250);

    $action->handle($debt, 9999, '2026-06-07', DebtPaymentType::Adjustment);
    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(53250);
});

test('closed debts reject every new action', function (DebtPaymentType $paymentType) {
    $debt = createDebt(currentBalanceCents: 0, closedDate: '2026-06-04');

    expect(fn () => app(RecordDebtPayment::class)->handle(
        $debt,
        1000,
        '2026-06-05',
        $paymentType,
    ))->toThrow(InvalidArgumentException::class, 'Closed debts cannot receive new actions.');

    expect($debt->fresh()->current_balance_cents)->toBe(0)
        ->and($debt->fresh()->closed_date->toDateString())->toBe('2026-06-04')
        ->and($debt->payments()->count())->toBe(0);
})->with(DebtPaymentType::cases());

test('a zero balance debt without a closed date cannot be silently reopened', function () {
    $debt = createDebt(currentBalanceCents: 0);

    expect(fn () => app(RecordDebtPayment::class)->handle(
        $debt,
        1000,
        '2026-06-05',
        DebtPaymentType::Interest,
    ))->toThrow(InvalidArgumentException::class, 'Closed debts cannot receive new actions.');

    expect($debt->payments()->count())->toBe(0);
});

function createDebt(int $currentBalanceCents, ?string $closedDate = null): Debt
{
    return Debt::query()->create([
        'name' => 'Test boss',
        'debt_type' => DebtType::CreditCard,
        'starting_balance_cents' => 50000,
        'current_balance_cents' => $currentBalanceCents,
        'interest_rate_basis_points' => 2000,
        'minimum_payment_cents' => 5000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-06-01',
        'closed_date' => $closedDate,
    ]);
}
