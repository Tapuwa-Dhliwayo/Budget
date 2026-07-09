<?php

use App\Livewire\MiniBudget\Debts;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\UserProfile;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the debts page', function () {
    $response = $this->get(route('debts.index'));

    $response->assertOk()
        ->assertSee('Track debt balances and payments.')
        ->assertSee('Add boss');
});

test('a debt boss can be added', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(Debts::class)
        ->call('openCreateModal')
        ->set('name', 'Credit card')
        ->set('debtType', DebtType::CreditCard->value)
        ->set('startingBalance', '12500.75')
        ->set('interestRate', '24.5')
        ->set('minimumPayment', '800')
        ->set('paymentDueDay', 25)
        ->set('isUnderDebtReview', true)
        ->set('interestStillApplies', true)
        ->set('strategy', DebtStrategy::Avalanche->value)
        ->set('notes', 'Highest interest first')
        ->call('saveDebt')
        ->assertSet('showDebtEditor', false);

    $debt = Debt::query()->first();

    expect($debt)
        ->not->toBeNull()
        ->and($debt?->name)->toBe('Credit card')
        ->and($debt?->debt_type)->toBe(DebtType::CreditCard)
        ->and($debt?->starting_balance_cents)->toBe(1250075)
        ->and($debt?->current_balance_cents)->toBe(1250075)
        ->and($debt?->interest_rate_basis_points)->toBe(2450)
        ->and($debt?->minimum_payment_cents)->toBe(80000)
        ->and($debt?->payment_due_day)->toBe(25)
        ->and($debt?->is_under_debt_review)->toBeTrue()
        ->and($debt?->strategy)->toBe(DebtStrategy::Avalanche)
        ->and($debt?->created_date->toDateString())->toBe('2026-06-05');
});

test('debt actions reduce and regenerate boss hp', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $debt = Debt::query()->create([
        'name' => 'Personal loan',
        'debt_type' => DebtType::PersonalLoan,
        'starting_balance_cents' => 100000,
        'current_balance_cents' => 100000,
        'interest_rate_basis_points' => 1800,
        'minimum_payment_cents' => 10000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-06-01',
    ]);

    Livewire::test(Debts::class)
        ->call('openPaymentModal', $debt->id, DebtPaymentType::Minimum->value)
        ->assertSet('paymentAmount', '100')
        ->set('paidOn', '2026-06-05')
        ->call('recordPayment')
        ->assertSet('showPaymentEditor', false);

    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(90000)
        ->and(DebtPayment::query()->count())->toBe(1)
        ->and(DebtPayment::query()->first()?->payment_type)->toBe(DebtPaymentType::Minimum);

    Livewire::test(Debts::class)
        ->call('openPaymentModal', $debt->id, DebtPaymentType::Interest->value)
        ->set('paymentAmount', '25.50')
        ->set('paidOn', '2026-06-05')
        ->call('recordPayment');

    $debt->refresh();

    expect($debt->current_balance_cents)->toBe(92550);
});

test('a debt boss can be saved with a committed payment', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(Debts::class)
        ->call('openCreateModal')
        ->set('name', 'Credit card')
        ->set('debtType', DebtType::CreditCard->value)
        ->set('startingBalance', '10000')
        ->set('minimumPayment', '3969')
        ->set('committedPayment', '4500')
        ->set('paymentDueDay', 25)
        ->call('saveDebt')
        ->assertHasNoErrors();

    $debt = Debt::query()->first();

    expect($debt?->minimum_payment_cents)->toBe(396900)
        ->and($debt?->committed_payment_cents)->toBe(450000);
});

test('paying more than minimum auto-splits into minimum and extra records', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $debt = Debt::query()->create([
        'name' => 'Personal loan',
        'debt_type' => DebtType::PersonalLoan,
        'starting_balance_cents' => 1000000,
        'current_balance_cents' => 1000000,
        'interest_rate_basis_points' => 1800,
        'minimum_payment_cents' => 396900,
        'committed_payment_cents' => 450000,
        'payment_due_day' => 25,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-06-01',
    ]);

    Livewire::test(Debts::class)
        ->call('openPaymentModal', $debt->id, 'MINIMUM')
        ->assertSet('paymentAmount', '4500')
        ->set('paymentAmount', '4500')
        ->call('recordPayment')
        ->assertHasNoErrors()
        ->assertSet('showPaymentEditor', false);

    $debt->refresh();

    $payments = DebtPayment::query()->where('debt_id', $debt->id)->orderBy('id')->get();

    expect($payments)->toHaveCount(2)
        ->and($payments[0]->payment_type)->toBe(DebtPaymentType::Minimum)
        ->and($payments[0]->amount_cents)->toBe(396900)
        ->and($payments[1]->payment_type)->toBe(DebtPaymentType::Extra)
        ->and($payments[1]->amount_cents)->toBe(53100)
        ->and($debt->current_balance_cents)->toBe(550000);
});

test('paying exactly the minimum does not split', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $debt = Debt::query()->create([
        'name' => 'Personal loan',
        'debt_type' => DebtType::PersonalLoan,
        'starting_balance_cents' => 1000000,
        'current_balance_cents' => 1000000,
        'interest_rate_basis_points' => 1800,
        'minimum_payment_cents' => 396900,
        'committed_payment_cents' => null,
        'payment_due_day' => 25,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-06-01',
    ]);

    Livewire::test(Debts::class)
        ->call('openPaymentModal', $debt->id, 'MINIMUM')
        ->set('paymentAmount', '3969')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect(DebtPayment::query()->count())->toBe(1)
        ->and(DebtPayment::query()->first()?->payment_type)->toBe(DebtPaymentType::Minimum);
});

test('a debt boss can be edited without affecting recorded payments or current balance', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $debt = Debt::query()->create([
        'name' => 'Old name',
        'debt_type' => DebtType::CreditCard,
        'starting_balance_cents' => 100000,
        'current_balance_cents' => 85000,
        'interest_rate_basis_points' => 2000,
        'minimum_payment_cents' => 5000,
        'payment_due_day' => 15,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Snowball,
        'notes' => '',
        'created_date' => '2026-05-01',
    ]);

    Livewire::test(Debts::class)
        ->call('openEditModal', $debt->id)
        ->assertSet('editingDebtId', $debt->id)
        ->assertSet('name', 'Old name')
        ->assertSet('paymentDueDay', 15)
        ->set('name', 'Renamed credit card')
        ->set('minimumPayment', '600')
        ->set('interestRate', '18.5')
        ->set('paymentDueDay', 25)
        ->set('strategy', DebtStrategy::Avalanche->value)
        ->call('saveDebt')
        ->assertHasNoErrors()
        ->assertSet('showDebtEditor', false)
        ->assertSet('editingDebtId', null);

    $debt->refresh();

    expect($debt->name)->toBe('Renamed credit card')
        ->and($debt->minimum_payment_cents)->toBe(60000)
        ->and($debt->interest_rate_basis_points)->toBe(1850)
        ->and($debt->payment_due_day)->toBe(25)
        ->and($debt->strategy)->toBe(DebtStrategy::Avalanche)
        ->and($debt->current_balance_cents)->toBe(85000)
        ->and($debt->created_date->toDateString())->toBe('2026-05-01');
});

test('debt battle summary uses the configured budget cycle instead of the calendar month', function () {
    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => '2026-01-01',
        'budget_start_day' => 28,
        'theme_key' => 'recovery_arcade',
    ]);
    $debt = Debt::query()->create([
        'name' => 'Cycle debt',
        'debt_type' => DebtType::PersonalLoan,
        'starting_balance_cents' => 100000,
        'current_balance_cents' => 80000,
        'interest_rate_basis_points' => 1000,
        'minimum_payment_cents' => 10000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-01-01',
    ]);
    DebtPayment::query()->create([
        'debt_id' => $debt->id,
        'amount_cents' => 12000,
        'paid_on' => '2026-05-30',
        'payment_type' => DebtPaymentType::Minimum,
        'notes' => '',
    ]);
    DebtPayment::query()->create([
        'debt_id' => $debt->id,
        'amount_cents' => 8000,
        'paid_on' => '2026-05-20',
        'payment_type' => DebtPaymentType::Minimum,
        'notes' => '',
    ]);

    $summary = app(\App\Actions\MiniBudget\BuildDebtBossSummary::class)
        ->handle(CarbonImmutable::parse('2026-06-05'))['summary'];

    expect($summary['month_id'])->toBe('2026-05')
        ->and($summary['cycle_start'])->toBe('2026-05-28')
        ->and($summary['cycle_end'])->toBe('2026-06-27')
        ->and($summary['minimum_payments_cents'])->toBe(12000);
});
