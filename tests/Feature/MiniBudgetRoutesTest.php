<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('home redirects to the mini budget dashboard', function () {
    $this->get(route('home'))->assertRedirect(route('dashboard'));
});

test('the primary mini budget routes are publicly reachable', function (string $routeName, string $expectedText) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee($expectedText);
})->with([
    'dashboard' => ['dashboard', 'Spendable'],
    'expenses' => ['expenses.index', 'Damage log'],
    'categories' => ['categories.index', 'Loadout control'],
    'debts' => ['debts.index', 'Track debt balances and payments.'],
    'more' => ['more.index', 'Local settings'],
]);

test('the secondary mini budget routes are publicly reachable', function (string $routeName, string $expectedText) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee($expectedText);
})->with([
    'weekly review' => ['weekly-review.index', 'Weekly spending check'],
    'net worth' => ['net-worth.index', 'Assets minus open debt'],
    'extra income' => ['extra-income.index', 'Track extra income'],
    'goals' => ['goals.index', 'Turn recovery intentions into visible targets.'],
    'recovery progress' => ['recovery-progress.index', 'Recovery progress'],
    'data ownership' => ['data-ownership.index', 'Local backup and restore'],
]);

test('the nativephp start url points at the dashboard', function () {
    expect(config('nativephp.start_url'))->toBe('/dashboard');
});

test('nativephp mobile packaging identity is configured for mini budget', function () {
    expect(config('nativephp.version'))->not->toBe('DEBUG')
        ->and(config('nativephp.app_id'))->toBe('com.dhilitech.minibudget')
        ->and(config('nativephp.deeplink_scheme'))->toBe('minibudget')
        ->and(config('nativephp.server.service_name'))->toBe('Mini Budget')
        ->and(config('nativephp.orientation.android.portrait'))->toBeTrue();
});
