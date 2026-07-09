<?php

use App\Livewire\MiniBudget\Expenses;
use App\Models\Category;
use App\Models\Expense;
use App\Models\GamificationEvent;
use App\Models\GamificationProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the expenses page', function () {
    $response = $this->get(route('expenses.index'));

    $response->assertOk()
        ->assertSee('Track each expense.')
        ->assertSee('Log expense');
});

test('logging an expense creates the row and awards recovery xp', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $category = Category::query()->create([
        'name' => 'Groceries',
        'color' => '#4CAF50',
        'icon' => '🛒',
        'budget_limit_cents' => 60000,
        'is_active' => true,
    ]);

    Livewire::test(Expenses::class)
        ->call('openCreateModal')
        ->set('amount', '125.50')
        ->set('description', 'Groceries run')
        ->set('categoryId', $category->id)
        ->set('spentOn', '2026-06-05')
        ->set('isRecurring', false)
        ->call('saveExpense')
        ->assertSet('showExpenseEditor', false);

    $expense = Expense::query()->first();
    $profile = GamificationProfile::query()->find(1);

    expect($expense)
        ->not->toBeNull()
        ->and($expense?->amount_cents)->toBe(12550)
        ->and($expense?->description)->toBe('Groceries run')
        ->and($profile)
        ->not->toBeNull()
        ->and($profile?->current_streak)->toBe(1)
        ->and($profile?->total_expenses_logged)->toBe(1)
        ->and($profile?->total_xp)->toBe(5)
        ->and($profile?->badge_ids)->toBe(['first_entry'])
        ->and(GamificationEvent::query()->count())->toBe(1)
        ->and(GamificationEvent::query()->first()?->message)->toBe('You logged honestly. Recovery XP earned.');
});

test('expenses can be edited and deleted', function () {
    $category = Category::query()->create([
        'name' => 'Transport',
        'color' => '#2196F3',
        'icon' => '🚗',
        'budget_limit_cents' => 40000,
        'is_active' => true,
    ]);

    $expense = Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 6500,
        'description' => 'Taxi',
        'spent_on' => '2026-06-04',
        'is_recurring' => false,
    ]);

    Livewire::test(Expenses::class)
        ->call('openEditModal', $expense->id)
        ->set('amount', '87.25')
        ->set('description', 'Taxi and snacks')
        ->set('isRecurring', true)
        ->call('saveExpense');

    $expense->refresh();

    expect($expense->amount_cents)->toBe(8725)
        ->and($expense->description)->toBe('Taxi and snacks')
        ->and($expense->is_recurring)->toBeTrue()
        ->and(GamificationEvent::query()->count())->toBe(1);

    Livewire::test(Expenses::class)
        ->call('confirmDelete', $expense->id)
        ->call('deleteExpense');

    expect(Expense::query()->count())->toBe(0)
        ->and(GamificationEvent::query()->count())->toBe(0)
        ->and(GamificationProfile::query()->find(1)?->total_xp)->toBe(0);
});

test('expenses can be filtered by day week and recurring marker', function () {
    $groceries = Category::query()->create([
        'name' => 'Groceries',
        'color' => '#4CAF50',
        'icon' => '🛒',
        'budget_limit_cents' => 60000,
        'is_active' => true,
    ]);

    Expense::query()->create([
        'category_id' => $groceries->id,
        'amount_cents' => 12000,
        'description' => 'Today groceries',
        'spent_on' => '2026-06-05',
        'is_recurring' => false,
    ]);

    Expense::query()->create([
        'category_id' => $groceries->id,
        'amount_cents' => 8000,
        'description' => 'Monday fuel',
        'spent_on' => '2026-06-02',
        'is_recurring' => false,
    ]);

    Expense::query()->create([
        'category_id' => $groceries->id,
        'amount_cents' => 25000,
        'description' => 'Streaming sub',
        'spent_on' => '2026-05-20',
        'is_recurring' => true,
    ]);

    Livewire::test(Expenses::class)
        ->set('selectedDate', '2026-06-05')
        ->call('setFilter', 'day')
        ->assertSee('Today groceries')
        ->assertDontSee('Monday fuel')
        ->assertDontSee('Streaming sub')
        ->call('setFilter', 'week')
        ->assertSee('Today groceries')
        ->assertSee('Monday fuel')
        ->assertDontSee('Streaming sub')
        ->call('setFilter', 'recurring')
        ->assertSee('Streaming sub')
        ->assertDontSee('Today groceries')
        ->assertDontSee('Monday fuel');
});
