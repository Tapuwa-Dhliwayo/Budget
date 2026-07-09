<?php

use App\Actions\MiniBudget\RecordExpenseGamification;
use App\Models\GamificationEvent;
use App\Models\GamificationProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('recording an expense updates the streak, badges, and event history', function () {
    $action = app(RecordExpenseGamification::class);

    $action->handle('2026-06-01');
    $action->handle('2026-06-02');

    $profile = GamificationProfile::query()->find(1);

    expect($profile)
        ->not->toBeNull()
        ->and($profile?->current_streak)->toBe(2)
        ->and($profile?->longest_streak)->toBe(2)
        ->and($profile?->total_expenses_logged)->toBe(2)
        ->and($profile?->total_xp)->toBe(10)
        ->and($profile?->badge_ids)->toContain('first_entry')
        ->and(GamificationEvent::query()->count())->toBe(2);
});

test('recording another expense on the same day does not increase the streak counter', function () {
    $action = app(RecordExpenseGamification::class);
    $action->handle('2026-06-05', 1);
    $action->handle('2026-06-05', 2);

    $profile = GamificationProfile::query()->find(1);

    expect($profile?->current_streak)->toBe(1)
        ->and($profile?->total_expenses_logged)->toBe(2)
        ->and($profile?->total_xp)->toBe(10)
        ->and(GamificationEvent::query()->count())->toBe(2);
});

test('editing an expense event is idempotent and backdated entries do not move the latest date backwards', function () {
    $action = app(RecordExpenseGamification::class);
    $action->handle('2026-06-05', 10);
    $action->handle('2026-06-03', 11);
    $action->handle('2026-06-04', 10);

    $profile = GamificationProfile::query()->find(1);

    expect(GamificationEvent::query()->count())->toBe(2)
        ->and($profile?->last_logged_date->toDateString())->toBe('2026-06-04')
        ->and($profile?->current_streak)->toBe(2)
        ->and($profile?->total_xp)->toBe(10);
});

test('forgetting an expense removes its xp and rebuilds streaks', function () {
    $action = app(RecordExpenseGamification::class);
    $action->handle('2026-06-01', 1);
    $action->handle('2026-06-02', 2);
    $action->forget(2);

    $profile = GamificationProfile::query()->find(1);

    expect(GamificationEvent::query()->count())->toBe(1)
        ->and($profile?->total_expenses_logged)->toBe(1)
        ->and($profile?->total_xp)->toBe(5)
        ->and($profile?->current_streak)->toBe(1);
});
