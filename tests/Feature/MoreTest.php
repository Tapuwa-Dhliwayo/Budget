<?php

use App\Livewire\MiniBudget\More;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('visitors can view the more page and default profile is created', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    $response = $this->get(route('more.index'));

    $response->assertOk()
        ->assertSee('Profile')
        ->assertSee('Save profile');

    $profile = UserProfile::query()->find(1);

    expect($profile)
        ->not->toBeNull()
        ->and($profile?->first_name)->toBe('User')
        ->and($profile?->budget_start_day)->toBe(1)
        ->and($profile?->theme_key)->toBe('recovery_arcade');
});

test('profile settings can be updated', function () {
    Carbon::setTestNow('2026-06-05 10:00:00');

    Livewire::test(More::class)
        ->set('firstName', 'Tapuwa')
        ->set('lastName', 'Dhliwayo')
        ->set('budgetStartDay', 15)
        ->set('themeKey', 'soft_recovery')
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertRedirect(route('more.index'));

    $profile = UserProfile::query()->find(1);

    expect($profile?->first_name)->toBe('Tapuwa')
        ->and($profile?->last_name)->toBe('Dhliwayo')
        ->and($profile?->budget_start_day)->toBe(15)
        ->and($profile?->theme_key)->toBe('soft_recovery');
});

test('profile only accepts themes provided by the android app', function () {
    Livewire::test(More::class)
        ->set('themeKey', 'quiet_focus')
        ->call('saveProfile')
        ->assertHasErrors(['themeKey']);
});

test('budget start day stays in the safe android parity range', function () {
    Livewire::test(More::class)
        ->set('budgetStartDay', 31)
        ->call('saveProfile')
        ->assertHasErrors(['budgetStartDay']);
});
