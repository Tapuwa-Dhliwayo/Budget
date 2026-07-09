<?php

use App\Livewire\MiniBudget\WeeklyReview;
use App\Actions\MiniBudget\BuildWeeklyReviewSummary;
use App\Models\Category;
use App\Models\Expense;
use App\Models\WeeklyAllowance;
use App\Models\WeeklyCategoryAllowance;
use App\Models\WeeklyRecoveryAction;
use App\Models\WeeklyReview as WeeklyReviewModel;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the weekly review page', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $response = $this->get(route('weekly-review.index'));

    $response->assertOk()
        ->assertSee('Weekly spending check')
        ->assertSee('Save allowance');
});

test('weekly allowance spending status and recovery actions can be managed', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $category = Category::query()->create([
        'name' => 'Groceries',
        'color' => '#4CAF50',
        'icon' => 'G',
        'budget_limit_cents' => 60000,
        'is_active' => true,
    ]);

    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 12500,
        'description' => 'Weekly groceries',
        'spent_on' => '2026-06-03',
        'is_recurring' => false,
    ]);

    Livewire::test(WeeklyReview::class)
        ->set('allowanceAmount', '200')
        ->call('saveAllowance')
        ->set('actionText', 'Meal prep for Monday')
        ->call('addRecoveryAction')
        ->assertSee('Stable')
        ->assertSee('Meal prep for Monday');

    $allowance = WeeklyAllowance::query()->first();
    $action = WeeklyRecoveryAction::query()->first();

    expect($allowance?->week_start_date->toDateString())->toBe('2026-06-01')
        ->and($allowance?->allowance_amount_cents)->toBe(20000)
        ->and($action?->is_completed)->toBeFalse();

    Livewire::test(WeeklyReview::class)
        ->call('toggleRecoveryAction', $action->id);

    expect($action->refresh()->is_completed)->toBeTrue();
});

test('weekly reflection can be saved and reloaded', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(WeeklyReview::class)
        ->set('wentWell', 'Logged spending every day')
        ->set('challenge', 'Takeaways after long shifts')
        ->set('nextWeekAdjustment', 'Cook twice before the week starts')
        ->call('saveReview')
        ->assertHasNoErrors();

    $review = WeeklyReviewModel::query()->first();

    expect($review?->week_start_date->toDateString())->toBe('2026-06-01')
        ->and($review?->went_well)->toBe('Logged spending every day')
        ->and($review?->challenge)->toBe('Takeaways after long shifts')
        ->and($review?->next_week_adjustment)->toBe('Cook twice before the week starts')
        ->and($review?->spent_cents)->toBe(0)
        ->and($review?->status_label)->toBe('Not set');

    Livewire::test(WeeklyReview::class)
        ->assertSet('wentWell', 'Logged spending every day')
        ->assertSet('challenge', 'Takeaways after long shifts')
        ->assertSet('nextWeekAdjustment', 'Cook twice before the week starts');
});

test('completed historical reviews keep their saved spending outcome', function () {
    Carbon::setTestNow('2026-06-07 10:00:00');
    $category = Category::query()->create([
        'name' => 'Food',
        'color' => '#4CAF50',
        'icon' => 'F',
        'budget_limit_cents' => 50000,
        'is_active' => true,
    ]);
    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-01',
        'week_end_date' => '2026-06-07',
        'allowance_amount_cents' => 50000,
    ]);
    $expense = Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 30000,
        'description' => 'Food',
        'spent_on' => '2026-06-04',
        'is_recurring' => false,
    ]);

    Livewire::test(WeeklyReview::class)
        ->set('wentWell', 'Stayed aware')
        ->set('challenge', 'Food pressure')
        ->set('nextWeekAdjustment', 'Plan meals')
        ->call('saveReview');

    $expense->update(['amount_cents' => 45000]);
    $summary = app(BuildWeeklyReviewSummary::class)->handle(
        Carbon::parse('2026-06-01')->toImmutable(),
        Carbon::parse('2026-06-10')->toImmutable(),
    );

    expect($summary['uses_review_snapshot'])->toBeTrue()
        ->and($summary['spent_cents'])->toBe(30000)
        ->and($summary['remaining_cents'])->toBe(20000);
});

test('weekly summary excludes recurring expenses and calculates pace and safe daily spend', function () {
    Carbon::setTestNow('2026-06-02 10:00:00');
    $category = Category::query()->create([
        'name' => 'Food',
        'color' => '#4CAF50',
        'icon' => 'F',
        'budget_limit_cents' => 100000,
        'is_active' => true,
    ]);
    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-01',
        'week_end_date' => '2026-06-07',
        'allowance_amount_cents' => 70000,
    ]);
    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 30000,
        'description' => 'Flexible food',
        'spent_on' => '2026-06-02',
        'is_recurring' => false,
    ]);
    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 50000,
        'description' => 'Recurring commitment',
        'spent_on' => '2026-06-02',
        'is_recurring' => true,
    ]);

    $summary = app(BuildWeeklyReviewSummary::class)->handle(
        Carbon::parse('2026-06-01')->toImmutable(),
        Carbon::parse('2026-06-02')->toImmutable(),
    );

    expect($summary['spent_cents'])->toBe(30000)
        ->and($summary['expected_spend_cents'])->toBe(20000)
        ->and($summary['remaining_cents'])->toBe(40000)
        ->and($summary['days_remaining'])->toBe(6)
        ->and($summary['safe_daily_spend_cents'])->toBe(6666)
        ->and($summary['status_label'])->toBe('Pressured');
});

test('category limits expose pressure and suggested actions can be saved once', function () {
    Carbon::setTestNow('2026-06-03 10:00:00');
    $category = Category::query()->create([
        'name' => 'Takeaways',
        'color' => '#EF4444',
        'icon' => 'T',
        'budget_limit_cents' => 50000,
        'is_active' => true,
    ]);
    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-01',
        'week_end_date' => '2026-06-07',
        'allowance_amount_cents' => 100000,
    ]);
    Expense::query()->create([
        'category_id' => $category->id,
        'amount_cents' => 35000,
        'description' => 'Takeaway',
        'spent_on' => '2026-06-02',
        'is_recurring' => false,
    ]);

    Livewire::test(WeeklyReview::class)
        ->set('categoryLimitCategoryId', $category->id)
        ->set('categoryLimitAmount', '300')
        ->call('saveCategoryLimit')
        ->call('addSuggestedAction', 'Reduce Takeaways first for the quickest relief.')
        ->call('addSuggestedAction', 'Reduce Takeaways first for the quickest relief.');

    $summary = app(BuildWeeklyReviewSummary::class)->handle(
        Carbon::parse('2026-06-01')->toImmutable(),
        Carbon::parse('2026-06-03')->toImmutable(),
    );

    expect(WeeklyCategoryAllowance::query()->count())->toBe(1)
        ->and(WeeklyRecoveryAction::query()->count())->toBe(1)
        ->and($summary['category_pressures'][0]['category_name'])->toBe('Takeaways')
        ->and($summary['category_pressures'][0]['is_over_limit'])->toBeTrue()
        ->and($summary['category_pressures'][0]['limit_remaining_cents'])->toBe(-5000);
});
