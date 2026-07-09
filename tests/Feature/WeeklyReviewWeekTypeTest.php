<?php

use App\Actions\MiniBudget\BuildWeeklyReviewSummary;
use App\Livewire\MiniBudget\WeeklyReview;
use App\Models\Category;
use App\Models\Enums\WeekType;
use App\Models\Expense;
use App\Models\WeeklyAllowance;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('standard week uses default pace thresholds', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');
    $weekStart = CarbonImmutable::parse('2026-06-22');
    $category = Category::query()->create(['name' => 'Food', 'icon' => '🍔', 'color' => '#000000', 'is_active' => true]);

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-22',
        'week_end_date' => '2026-06-28',
        'allowance_amount_cents' => 100000,
        'week_type' => 'STANDARD',
    ]);

    // Day 1 spend R200 (expected R143): pace ratio ~1.40 → Watchful on Standard
    Expense::query()->create([
        'description' => 'Shop',
        'amount_cents' => 20000,
        'spent_on' => '2026-06-22',
        'is_recurring' => false,
        'category_id' => $category->id,
    ]);

    $summary = app(BuildWeeklyReviewSummary::class)->handle($weekStart);

    expect($summary['week_type'])->toBe('STANDARD')
        ->and($summary['status_label'])->toBeIn(['Watchful', 'Pressured']);
});

test('exempt week always returns Planned status regardless of spend', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');
    $weekStart = CarbonImmutable::parse('2026-06-22');
    $category = Category::query()->create(['name' => 'Bills', 'icon' => '💡', 'color' => '#000000', 'is_active' => true]);

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-22',
        'week_end_date' => '2026-06-28',
        'allowance_amount_cents' => 100000,
        'week_type' => 'EXEMPT',
    ]);

    Expense::query()->create([
        'description' => 'Big spend',
        'amount_cents' => 500000,
        'spent_on' => '2026-06-22',
        'is_recurring' => false,
        'category_id' => $category->id,
    ]);

    $summary = app(BuildWeeklyReviewSummary::class)->handle($weekStart);

    expect($summary['status_label'])->toBe('Planned')
        ->and($summary['status_tone'])->toBe('muted')
        ->and($summary['week_type'])->toBe('EXEMPT');
});

test('heavy week spend that would trigger Watchful on Standard stays Stable', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');
    $weekStart = CarbonImmutable::parse('2026-06-22');
    $category = Category::query()->create(['name' => 'Groceries', 'icon' => '🛒', 'color' => '#000000', 'is_active' => true]);

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-22',
        'week_end_date' => '2026-06-28',
        'allowance_amount_cents' => 100000,
        'week_type' => 'HEAVY',
    ]);

    // Day 1: expected R14,286 (1/7 of 100k). Spend R15,800 → pace ratio ≈ 1.11
    // Standard: >1.10 → Watchful. Heavy: threshold >1.40 → Stable
    Expense::query()->create([
        'description' => 'Bills',
        'amount_cents' => 15800,
        'spent_on' => '2026-06-22',
        'is_recurring' => false,
        'category_id' => $category->id,
    ]);

    $summary = app(BuildWeeklyReviewSummary::class)->handle($weekStart, CarbonImmutable::parse('2026-06-22'));

    expect($summary['week_type'])->toBe('HEAVY')
        ->and($summary['status_label'])->toBe('Stable');
});

test('saveAllowance stores week_type on the allowance row', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');

    Livewire::test(WeeklyReview::class)
        ->set('weekStart', '2026-06-22')
        ->set('allowanceAmount', '1500')
        ->set('weekType', 'HEAVY')
        ->call('saveAllowance')
        ->assertHasNoErrors();

    $allowance = WeeklyAllowance::query()
        ->whereDate('week_start_date', '2026-06-22')
        ->firstOrFail();

    expect($allowance->allowance_amount_cents)->toBe(150000)
        ->and($allowance->week_type)->toBe(WeekType::Heavy);
});

test('week type loads from stored allowance when the component mounts', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-22',
        'week_end_date' => '2026-06-28',
        'allowance_amount_cents' => 200000,
        'week_type' => 'EXEMPT',
    ]);

    Livewire::test(WeeklyReview::class)
        ->set('weekStart', '2026-06-22')
        ->assertSet('weekType', 'EXEMPT');
});

test('week type defaults to STANDARD when no allowance row exists', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');

    Livewire::test(WeeklyReview::class)
        ->set('weekStart', '2026-06-22')
        ->assertSet('weekType', 'STANDARD');
});

test('heavy week guidance references expected costs', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-22',
        'week_end_date' => '2026-06-28',
        'allowance_amount_cents' => 300000,
        'week_type' => 'HEAVY',
    ]);

    $summary = app(BuildWeeklyReviewSummary::class)->handle(CarbonImmutable::parse('2026-06-22'));

    expect($summary['guidance'])->toContain('Heavy week');
});

test('exempt week guidance says pressure tracking is paused', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-22',
        'week_end_date' => '2026-06-28',
        'allowance_amount_cents' => 300000,
        'week_type' => 'EXEMPT',
    ]);

    $summary = app(BuildWeeklyReviewSummary::class)->handle(CarbonImmutable::parse('2026-06-22'));

    expect($summary['guidance'])->toContain('Planned heavy spend week');
});

test('recent weeks includes week_type for each week', function () {
    Carbon::setTestNow('2026-06-22 10:00:00');

    WeeklyAllowance::query()->create([
        'week_start_date' => '2026-06-15',
        'week_end_date' => '2026-06-21',
        'allowance_amount_cents' => 200000,
        'week_type' => 'HEAVY',
    ]);

    $recent = app(BuildWeeklyReviewSummary::class)->recent();

    expect($recent)->toHaveCount(1)
        ->and($recent[0]['week_type'])->toBe('HEAVY');
});
