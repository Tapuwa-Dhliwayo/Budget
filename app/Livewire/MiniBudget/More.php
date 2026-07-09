<?php

namespace App\Livewire\MiniBudget;

use App\Models\UserProfile;
use App\Support\AppLock;
use App\Support\MiniBudgetTheme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('More')]
class More extends Component
{
    public string $firstName = '';

    public string $lastName = '';

    public int $budgetStartDay = 1;

    public string $themeKey = MiniBudgetTheme::DEFAULT;

    public bool $appLockEnabled = false;

    public bool $biometricUnlockEnabled = true;

    public int $appLockTimeoutSeconds = 300;

    public string $appLockPin = '';

    public string $appLockPinConfirmation = '';

    public string $currentAppLockPin = '';

    public function mount(): void
    {
        $profile = $this->profile();

        $this->firstName = $profile->first_name;
        $this->lastName = $profile->last_name;
        $this->budgetStartDay = (int) $profile->budget_start_day;
        $this->themeKey = $profile->theme_key;
        $this->appLockEnabled = (bool) $profile->app_lock_enabled;
        $this->biometricUnlockEnabled = (bool) ($profile->biometric_unlock_enabled ?? true);
        $this->appLockTimeoutSeconds = (int) ($profile->app_lock_timeout_seconds ?? 300);
    }

    public function saveProfile(): void
    {
        $validated = $this->validate([
            'firstName' => ['required', 'string', 'min:1', 'max:50'],
            'lastName' => ['nullable', 'string', 'max:50'],
            'budgetStartDay' => ['required', 'integer', 'min:1', 'max:28'],
            'themeKey' => ['required', Rule::in(array_keys($this->themeOptions()))],
        ]);

        $this->profile()->update([
            'first_name' => trim($validated['firstName']),
            'last_name' => trim((string) ($validated['lastName'] ?? '')),
            'budget_start_day' => (int) $validated['budgetStartDay'],
            'theme_key' => $validated['themeKey'],
        ]);

        session()->flash('profile-saved', 'Profile saved.');

        $this->redirectRoute('more.index');
    }

    /**
     * @return array<string, string>
     */
    public function themeOptions(): array
    {
        return MiniBudgetTheme::options();
    }

    public function saveAppLock(): void
    {
        $profile = $this->profile();
        $hasPin = filled($profile->app_lock_pin_hash);

        $validated = $this->validate([
            'appLockEnabled' => ['required', 'boolean'],
            'biometricUnlockEnabled' => ['required', 'boolean'],
            'appLockTimeoutSeconds' => ['required', Rule::in([60, 300, 900, 1800])],
            'appLockPin' => [$hasPin ? 'nullable' : 'required_if:appLockEnabled,true', 'nullable', 'digits_between:4,8', 'same:appLockPinConfirmation'],
            'appLockPinConfirmation' => ['nullable', 'digits_between:4,8'],
            'currentAppLockPin' => ['nullable', 'digits_between:4,8'],
        ]);

        $isDisabling = $profile->app_lock_enabled && ! $validated['appLockEnabled'];
        $isChangingPin = $hasPin && filled($validated['appLockPin']);

        if (($isDisabling || $isChangingPin)
            && ! Hash::check($validated['currentAppLockPin'], (string) $profile->app_lock_pin_hash)) {
            $this->addError('currentAppLockPin', __('Enter the current PIN to make this change.'));

            return;
        }

        $profile->update([
            'app_lock_enabled' => $validated['appLockEnabled'],
            'biometric_unlock_enabled' => $validated['biometricUnlockEnabled'],
            'app_lock_timeout_seconds' => $validated['appLockTimeoutSeconds'],
            'app_lock_pin_hash' => filled($validated['appLockPin'])
                ? Hash::make($validated['appLockPin'])
                : $profile->app_lock_pin_hash,
        ]);

        app(AppLock::class)->unlock();
        $this->reset('appLockPin', 'appLockPinConfirmation', 'currentAppLockPin');
        session()->flash('app-lock-saved', 'App lock settings saved.');
    }

    /**
     * @return array<int, array{title: string, status: string, body: string}>
     */
    public function featureCards(): array
    {
        return [
            [
                'title' => 'Weekly Review',
                'status' => 'Ready',
                'body' => 'Review weekly spending and adjust.',
            ],
            [
                'title' => 'Net Worth',
                'status' => 'Ready',
                'body' => 'Track assets, debt, and snapshots.',
            ],
            [
                'title' => 'Extra Income',
                'status' => 'Ready',
                'body' => 'Allocate extra money with intent.',
            ],
            [
                'title' => 'Goals',
                'status' => 'Ready',
                'body' => 'Plan targets and record progress.',
            ],
            [
                'title' => 'Recovery Progress',
                'status' => 'Ready',
                'body' => 'See XP, streaks, and milestones.',
            ],
            [
                'title' => 'Data Ownership',
                'status' => 'Ready',
                'body' => 'Export, verify, and restore data.',
            ],
        ];
    }

    public function render()
    {
        return view('livewire.mini-budget.more', [
            'subtitle' => 'Profile, themes, and tools.',
            'profile' => $this->profile(),
        ]);
    }

    private function profile(): UserProfile
    {
        return UserProfile::query()->firstOrCreate(
            ['id' => 1],
            [
                'first_name' => 'User',
                'last_name' => '',
                'created_date' => CarbonImmutable::today()->toDateString(),
                'budget_start_day' => 1,
                'theme_key' => MiniBudgetTheme::DEFAULT,
            ],
        );
    }
}
