<?php

use App\Models\Enums\Badge;
use App\Models\Enums\RecoveryXpEventType;
use App\Models\GamificationEvent;
use App\Models\GamificationProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('visitors can view recovery progress and default profile is created', function () {
    $response = $this->get(route('recovery-progress.index'));

    $response->assertOk()
        ->assertSee('Recovery progress')
        ->assertSee('No recovery XP events yet.');

    $profile = GamificationProfile::query()->find(1);

    expect($profile)
        ->not->toBeNull()
        ->and($profile?->total_xp)->toBe(0)
        ->and($profile?->current_streak)->toBe(0);
});

test('progress page shows level badges and event feed', function () {
    GamificationProfile::query()->create([
        'id' => 1,
        'current_streak' => 7,
        'longest_streak' => 9,
        'last_logged_date' => '2026-06-05',
        'badge_ids' => [Badge::FirstEntry->value, Badge::WeekWarrior->value],
        'total_expenses_logged' => 12,
        'total_xp' => 145,
    ]);

    GamificationEvent::query()->create([
        'event_type' => RecoveryXpEventType::LogExpense,
        'xp_earned' => 5,
        'occurred_on' => '2026-06-05',
        'message' => 'You logged honestly. Recovery XP earned.',
        'related_id' => 10,
    ]);

    $this->get(route('recovery-progress.index'))
        ->assertOk()
        ->assertSee('Level')
        ->assertSee('145')
        ->assertSee('7 days')
        ->assertSee('First Entry')
        ->assertSee('Week Warrior')
        ->assertSee('You logged honestly. Recovery XP earned.')
        ->assertSee('+5 XP');
});
