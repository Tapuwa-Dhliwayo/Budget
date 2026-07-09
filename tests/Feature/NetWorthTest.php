<?php

use App\Livewire\MiniBudget\NetWorth;
use App\Models\Asset;
use App\Models\Debt;
use App\Models\Enums\AssetType;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\NetWorthSnapshot;
use App\Actions\MiniBudget\BuildNetWorthSummary;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the net worth page', function () {
    $response = $this->get(route('net-worth.index'));

    $response->assertOk()
        ->assertSee('Assets minus open debt')
        ->assertSee('Add asset');
});

test('assets can be added edited and archived', function () {
    Livewire::test(NetWorth::class)
        ->call('openCreateModal')
        ->set('name', 'Emergency fund')
        ->set('assetType', AssetType::EmergencyFund->value)
        ->set('currentValue', '2500.50')
        ->set('notes', 'Separate account')
        ->call('saveAsset')
        ->assertSet('showAssetEditor', false);

    $asset = Asset::query()->first();

    expect($asset)
        ->not->toBeNull()
        ->and($asset?->name)->toBe('Emergency fund')
        ->and($asset?->asset_type)->toBe(AssetType::EmergencyFund)
        ->and($asset?->current_value_cents)->toBe(250050)
        ->and($asset?->is_active)->toBeTrue();

    Livewire::test(NetWorth::class)
        ->call('openEditModal', $asset->id)
        ->set('currentValue', '3000')
        ->call('saveAsset');

    expect($asset->refresh()->current_value_cents)->toBe(300000);

    Livewire::test(NetWorth::class)
        ->call('archiveAsset', $asset->id);

    expect($asset->refresh()->is_active)->toBeFalse();
});

test('snapshots capture assets minus open debts', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Asset::query()->create([
        'name' => 'Savings',
        'asset_type' => AssetType::BankAccount,
        'current_value_cents' => 500000,
        'notes' => '',
        'is_active' => true,
    ]);

    Debt::query()->create([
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

    Livewire::test(NetWorth::class)
        ->set('snapshotDate', '2026-06-05')
        ->set('snapshotNotes', 'First checkpoint')
        ->call('captureSnapshot')
        ->assertHasNoErrors();

    $snapshot = NetWorthSnapshot::query()->first();

    expect($snapshot?->total_assets_cents)->toBe(500000)
        ->and($snapshot?->total_debts_cents)->toBe(150000)
        ->and($snapshot?->net_worth_cents)->toBe(350000)
        ->and($snapshot?->notes)->toBe('First checkpoint')
        ->and($snapshot?->items()->count())->toBe(2)
        ->and($snapshot?->items()->where('item_type', 'ASSET')->first()?->name)->toBe('Savings')
        ->and($snapshot?->items()->where('item_type', 'DEBT')->first()?->name)->toBe('Credit card');
});

test('snapshot movement explains asset growth and debt reduction', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');
    $asset = Asset::query()->create([
        'name' => 'Savings',
        'asset_type' => AssetType::BankAccount,
        'current_value_cents' => 100000,
        'notes' => '',
        'is_active' => true,
    ]);
    $debt = Debt::query()->create([
        'name' => 'Loan',
        'debt_type' => DebtType::PersonalLoan,
        'starting_balance_cents' => 100000,
        'current_balance_cents' => 80000,
        'interest_rate_basis_points' => 1000,
        'minimum_payment_cents' => 5000,
        'payment_due_day' => 1,
        'is_under_debt_review' => false,
        'interest_still_applies' => true,
        'strategy' => DebtStrategy::Hybrid,
        'notes' => '',
        'created_date' => '2026-01-01',
    ]);

    Livewire::test(NetWorth::class)->call('captureSnapshot');

    $asset->update(['current_value_cents' => 130000]);
    $debt->update(['current_balance_cents' => 60000]);

    Livewire::test(NetWorth::class)->call('captureSnapshot');

    $summary = app(BuildNetWorthSummary::class)->handle();

    expect($summary['movement_cents'])->toBe(50000)
        ->and($summary['asset_movement_cents'])->toBe(30000)
        ->and($summary['debt_movement_cents'])->toBe(20000)
        ->and($summary['guidance'])->toContain('improved');
});

test('snapshots reject historical dates because they capture current values', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(NetWorth::class)
        ->set('snapshotDate', '2026-05-01')
        ->call('captureSnapshot')
        ->assertHasErrors(['snapshotDate']);

    expect(NetWorthSnapshot::query()->count())->toBe(0);
});
