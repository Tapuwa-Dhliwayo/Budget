<?php

use App\Models\BudgetCycle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can visit the mini budget dashboard', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Mini Budget')
        ->assertSee('Spendable')
        ->assertSee('Set cycle budget');
});

test('the dashboard can update the current cycle budget', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(\App\Livewire\MiniBudget\Dashboard::class)
        ->call('openBudgetEditor')
        ->assertSet('showBudgetEditor', true)
        ->set('startingFunds', '2500.75')
        ->call('saveBudget')
        ->assertSet('showBudgetEditor', false);

    expect(BudgetCycle::query()->find('2026-06')?->starting_funds_cents)->toBe(250075);
});
