<?php

use App\Actions\MiniBudget\BuildDashboardSummary;
use App\Livewire\MiniBudget\More;
use App\Models\BudgetCycle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('changing budget start day immediately changes the cycle range on the dashboard', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    BudgetCycle::query()->create([
        'month_id' => '2026-06',
        'start_date' => '2026-06-01',
        'starting_funds_cents' => 50000,
    ]);

    Livewire::test(More::class)
        ->set('firstName', 'Tapuwa')
        ->set('budgetStartDay', 26)
        ->call('saveProfile')
        ->assertHasNoErrors();

    $summary = app(BuildDashboardSummary::class)->build();

    expect($summary['budget_cycle']['start_date'])->toBe('2026-06-26')
        ->and($summary['budget_cycle']['end_date'])->toBe('2026-07-25')
        ->and($summary['budget_cycle']['starting_funds_cents'])->toBe(50000);
});

test('past cycle ranges also reflect the new start day', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    BudgetCycle::query()->create([
        'month_id' => '2026-05',
        'start_date' => '2026-05-01',
        'starting_funds_cents' => 30000,
    ]);

    Livewire::test(More::class)
        ->set('firstName', 'Tapuwa')
        ->set('budgetStartDay', 26)
        ->call('saveProfile')
        ->assertHasNoErrors();

    $resolver = app(\App\Actions\MiniBudget\BudgetCycleResolver::class);
    [$start, $end] = $resolver->resolveCycleRange('2026-05', 26);

    expect($start->toDateString())->toBe('2026-05-26')
        ->and($end->toDateString())->toBe('2026-06-25');
});
