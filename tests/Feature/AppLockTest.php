<?php

use App\Livewire\MiniBudget\More;
use App\Livewire\MiniBudget\Unlock;
use App\Models\UserProfile;
use App\Support\AppLock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('budget routes remain open when app lock is disabled', function () {
    $this->get(route('dashboard'))->assertOk();
});

test('locked sessions are redirected to the unlock screen', function () {
    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => today(),
        'budget_start_day' => 1,
        'theme_key' => 'recovery_arcade',
        'app_lock_enabled' => true,
        'app_lock_pin_hash' => Hash::make('2468'),
    ]);

    $this->get(route('dashboard'))
        ->assertRedirect(route('app-lock.unlock'));
});

test('a valid PIN unlocks the current session', function () {
    $profile = UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => today(),
        'budget_start_day' => 1,
        'theme_key' => 'recovery_arcade',
        'app_lock_enabled' => true,
        'app_lock_pin_hash' => Hash::make('2468'),
    ]);

    Livewire::test(Unlock::class)
        ->set('pin', '2468')
        ->call('unlockWithPin')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    expect($profile->fresh()->app_lock_enabled)->toBeTrue();
    $this->get(route('dashboard'))->assertOk();
});

test('an incorrect PIN does not unlock the session', function () {
    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => today(),
        'budget_start_day' => 1,
        'theme_key' => 'recovery_arcade',
        'app_lock_enabled' => true,
        'app_lock_pin_hash' => Hash::make('2468'),
    ]);

    Livewire::test(Unlock::class)
        ->set('pin', '1111')
        ->call('unlockWithPin')
        ->assertHasErrors(['pin']);
});

test('an unlocked session locks again after the configured timeout', function () {
    CarbonImmutable::setTestNow('2026-06-15 10:10:00');

    UserProfile::query()->create([
        'id' => 1,
        'first_name' => 'User',
        'last_name' => '',
        'created_date' => today(),
        'budget_start_day' => 1,
        'theme_key' => 'recovery_arcade',
        'app_lock_enabled' => true,
        'app_lock_pin_hash' => Hash::make('2468'),
        'app_lock_timeout_seconds' => 300,
    ]);

    $this->withSession([
        'app_lock.unlocked' => true,
        'app_lock.last_activity' => CarbonImmutable::parse('2026-06-15 10:00:00')->timestamp,
    ])->get(route('dashboard'))
        ->assertRedirect(route('app-lock.unlock'));
});

test('app lock settings save a hashed PIN', function () {
    Livewire::test(More::class)
        ->set('appLockEnabled', true)
        ->set('biometricUnlockEnabled', true)
        ->set('appLockTimeoutSeconds', 300)
        ->set('appLockPin', '2468')
        ->set('appLockPinConfirmation', '2468')
        ->call('saveAppLock')
        ->assertHasNoErrors();

    $profile = app(AppLock::class)->profile()->fresh();

    expect($profile->app_lock_enabled)->toBeTrue()
        ->and(Hash::check('2468', $profile->app_lock_pin_hash))->toBeTrue()
        ->and($profile->app_lock_pin_hash)->not->toBe('2468');
});
