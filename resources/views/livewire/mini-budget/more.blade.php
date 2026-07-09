<section class="space-y-4">
    <flux:card class="p-5">
        <div class="text-center">
            <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Profile</p>
            <p class="mt-1 font-display text-base font-semibold text-ra-text">Local settings</p>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-3">
            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Profile</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">{{ $profile->first_name }} {{ $profile->last_name }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Budget starts</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">Day {{ $profile->budget_start_day }}</p>
            </flux:card>

            <flux:card size="sm" class="min-w-0 p-4">
                <p class="font-body text-xs uppercase tracking-wider text-ra-text-subtle">Theme key</p>
                <p class="mt-2 font-display min-w-0 break-words text-base font-semibold text-ra-text">{{ $this->themeOptions()[$profile->theme_key] ?? $profile->theme_key }}</p>
            </flux:card>
        </div>
    </flux:card>

    <flux:card class="p-5">
        <div class="text-center">
            <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Privacy</p>
            <p class="mt-1 font-display text-base font-semibold text-ra-text">Local app lock</p>
        </div>

        @if (session('app-lock-saved'))
            <flux:callout class="mt-4" variant="success" icon="check-circle" heading="{{ session('app-lock-saved') }}" />
        @endif

        <form wire:submit="saveAppLock" class="mt-5 space-y-5">
            <flux:switch
                wire:model.live="appLockEnabled"
                label="Require unlock"
                description="Protect Mini Budget after it has been in the background."
            />

            @if ($appLockEnabled)
                <flux:switch
                    wire:model.live="biometricUnlockEnabled"
                    label="Use device unlock"
                    description="Use fingerprint, face, or the device screen lock when available."
                />

                <flux:select wire:model="appLockTimeoutSeconds" label="Auto-lock after">
                    <flux:select.option value="60">1 minute</flux:select.option>
                    <flux:select.option value="300">5 minutes</flux:select.option>
                    <flux:select.option value="900">15 minutes</flux:select.option>
                    <flux:select.option value="1800">30 minutes</flux:select.option>
                </flux:select>

                <div class="grid gap-4 md:grid-cols-2">
                    <flux:input wire:model="appLockPin" type="password" inputmode="numeric" maxlength="8" label="New PIN" />
                    <flux:input wire:model="appLockPinConfirmation" type="password" inputmode="numeric" maxlength="8" label="Confirm PIN" />
                </div>

            @endif

            @if ($profile->app_lock_pin_hash)
                <flux:input
                    wire:model="currentAppLockPin"
                    type="password"
                    inputmode="numeric"
                    maxlength="8"
                    label="Current PIN"
                    description="Required only when changing the PIN or disabling app lock."
                />
            @endif

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Save app lock
                </flux:button>
            </div>
        </form>
    </flux:card>

    <flux:card class="p-5">
        <div class="text-center">
            <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-primary-soft">Local profile</p>
            <p class="mt-1 font-display text-base font-semibold text-ra-text">Personalise your budget</p>
        </div>

        @if (session('profile-saved'))
            <flux:callout class="mt-4" variant="success" icon="check-circle" heading="{{ session('profile-saved') }}" />
        @endif

        <form wire:submit="saveProfile" class="mt-5 space-y-5">
            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>First name</flux:label>
                    <flux:input wire:model="firstName" maxlength="50" />
                    <flux:error name="firstName" />
                </flux:field>

                <flux:field>
                    <flux:label>Last name</flux:label>
                    <flux:input wire:model="lastName" maxlength="50" />
                    <flux:error name="lastName" />
                </flux:field>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:field>
                    <flux:label>Budget start day</flux:label>
                    <flux:input type="number" wire:model="budgetStartDay" min="1" max="28" />
                    <flux:error name="budgetStartDay" />
                </flux:field>

                <flux:radio.group wire:model="themeKey" label="Theme" variant="cards" class="flex-col">
                    <flux:radio value="recovery_arcade" label="Recovery Arcade" description="Dark blue palette" icon="moon" />
                    <flux:radio value="soft_recovery" label="Soft Recovery" description="Warm light palette" icon="sun" />
                    <flux:error name="themeKey" />
                </flux:radio.group>
            </div>

            <flux:callout icon="information-circle" text="Choose days 1–28 so every month has a valid cycle start." />

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    Save profile
                </flux:button>
            </div>
        </form>
    </flux:card>

    <flux:card class="p-5">
        <div class="text-center">
            <p class="font-body text-xs font-semibold uppercase tracking-wide text-ra-accent">Tools</p>
            <p class="mt-1 font-display text-base font-semibold text-ra-text">Budget features</p>
        </div>
        <div class="mt-5 grid grid-cols-2 gap-3">
            @foreach ($this->featureCards() as $feature)
                <a
                    href="{{ match ($feature['title']) {
                        'Weekly Review' => route('weekly-review.index'),
                        'Net Worth' => route('net-worth.index'),
                        'Extra Income' => route('extra-income.index'),
                        'Goals' => route('goals.index'),
                        'Recovery Progress' => route('recovery-progress.index'),
                        'Data Ownership' => route('data-ownership.index'),
                        default => '#',
                    } }}"
                    wire:navigate
                    wire:key="more-feature-{{ $feature['title'] }}"
                    class="mb-panel block min-w-0 p-4 text-center transition hover:border-ra-primary/40"
                >
                    <p class="font-display text-sm font-semibold text-ra-text">{{ $feature['title'] }}</p>
                    <flux:badge class="mt-2" size="sm" color="sky">{{ $feature['status'] }}</flux:badge>
                    <p class="mt-2 font-body text-xs text-ra-text-muted">{{ $feature['body'] }}</p>
                </a>
            @endforeach
        </div>
    </flux:card>
</section>
