<?php

use App\Models\AppBackupMetadata;
use App\Models\Category;
use App\Models\GamificationProfile;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the mini budget seeder creates the singleton records and default categories', function () {
    $this->seed();

    expect(UserProfile::query()->find(1))
        ->not->toBeNull()
        ->and(UserProfile::query()->find(1)?->budget_start_day)->toBe(1)
        ->and(GamificationProfile::query()->find(1))
        ->not->toBeNull()
        ->and(GamificationProfile::query()->find(1)?->badge_ids)->toBe([])
        ->and(AppBackupMetadata::query()->find(1))
        ->not->toBeNull()
        ->and(Category::query()->count())->toBe(8);
});

test('the default categories include the expected recovery planning data', function () {
    $this->seed();

    $groceries = Category::query()->where('name', 'Groceries')->first();
    $other = Category::query()->where('name', 'Other')->first();

    expect($groceries)
        ->not->toBeNull()
        ->and($groceries?->color)->toBe('#4CAF50')
        ->and($groceries?->icon)->toBe('🛒')
        ->and($groceries?->budget_limit_cents)->toBe(60000)
        ->and($other)
        ->not->toBeNull()
        ->and($other?->budget_limit_cents)->toBe(30000);
});
