<section class="flex min-h-dvh items-center justify-center p-4">
    <flux:card class="w-full max-w-sm p-6">
        <div class="space-y-2 text-center">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-sky-500/10">
                <flux:icon.lock-closed class="size-7 text-sky-500" />
            </div>
            <flux:heading size="xl">{{ __('Unlock Mini Budget') }}</flux:heading>
            <flux:text>{{ __('Your financial data stays on this device.') }}</flux:text>
        </div>

        <div class="mt-6 space-y-4">
            @if ($nativeUnlockAvailable)
                <flux:button
                    variant="primary"
                    icon="finger-print"
                    class="w-full"
                    wire:click="unlockWithDevice"
                    wire:loading.attr="disabled"
                >
                    {{ __('Use device unlock') }}
                </flux:button>

                <flux:separator text="{{ __('or use PIN') }}" />
            @endif

            <form wire:submit="unlockWithPin" class="space-y-4">
                <flux:input
                    wire:model="pin"
                    type="password"
                    inputmode="numeric"
                    autocomplete="off"
                    maxlength="8"
                    label="{{ __('PIN') }}"
                    viewable
                    autofocus
                />

                <flux:button variant="primary" type="submit" class="w-full" wire:loading.attr="disabled">
                    {{ __('Unlock') }}
                </flux:button>
            </form>
        </div>
    </flux:card>
</section>
