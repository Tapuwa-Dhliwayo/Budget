<?php

use App\Actions\MiniBudget\BudgetCycleResolver;
use App\Models\BudgetCycle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('it resolves month ids using the configured budget start day contract', function () {
    $resolver = new BudgetCycleResolver();

    expect($resolver->resolveMonthId(CarbonImmutable::parse('2026-05-01'), 1))->toBe('2026-05')
        ->and($resolver->resolveMonthId(CarbonImmutable::parse('2026-05-01'), 28))->toBe('2026-04')
        ->and($resolver->resolveMonthId(CarbonImmutable::parse('2026-05-28'), 28))->toBe('2026-05')
        ->and($resolver->resolveMonthId(CarbonImmutable::parse('2026-01-01'), 28))->toBe('2025-12');
});

test('it resolves cycle ranges using clamped start days', function () {
    $resolver = new BudgetCycleResolver();

    [$startDate, $endDate] = $resolver->resolveRange('2026-05', 28);
    [$clampedStartDate, $clampedEndDate] = $resolver->resolveRange('2026-05', 31);

    expect($startDate->toDateString())->toBe('2026-05-28')
        ->and($endDate->toDateString())->toBe('2026-06-27')
        ->and($clampedStartDate->toDateString())->toBe('2026-05-28')
        ->and($clampedEndDate->toDateString())->toBe('2026-06-27');
});

test('cycle range always reflects the live start day regardless of any stored row', function () {
    BudgetCycle::query()->create([
        'month_id' => '2026-05',
        'start_date' => '2026-05-15',
        'starting_funds_cents' => 0,
    ]);

    [$startDate, $endDate] = app(BudgetCycleResolver::class)->resolveCycleRange('2026-05', 28);

    expect($startDate->toDateString())->toBe('2026-05-28')
        ->and($endDate->toDateString())->toBe('2026-06-27');
});

test('it resolves the current cycle as one canonical contract', function () {
    $cycle = app(BudgetCycleResolver::class)->resolveCurrentCycle(
        CarbonImmutable::parse('2026-06-05'),
        28,
    );

    expect($cycle['month_id'])->toBe('2026-05')
        ->and($cycle['start']->toDateString())->toBe('2026-05-28')
        ->and($cycle['end']->toDateString())->toBe('2026-06-27');
});
