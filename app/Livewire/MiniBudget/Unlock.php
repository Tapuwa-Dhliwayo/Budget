<?php

namespace App\Livewire\MiniBudget;

use App\Support\AppLock;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use MiniBudget\AppLock\Events\AuthenticationCompleted;
use MiniBudget\AppLock\Facades\AppLock as NativeAppLock;
use Native\Mobile\Attributes\OnNative;

#[Layout('layouts.app-lock')]
#[Title('Unlock Mini Budget')]
class Unlock extends Component
{
    public string $pin = '';

    public bool $nativeUnlockAvailable = false;

    public ?string $nativeRequestId = null;

    public function mount(AppLock $appLock): void
    {
        if (request()->boolean('lock')) {
            $appLock->lock();
        }

        if (! $appLock->profile()->app_lock_enabled) {
            $this->redirectRoute('dashboard', navigate: true);

            return;
        }

        $this->nativeUnlockAvailable = $appLock->profile()->biometric_unlock_enabled
            && NativeAppLock::isAvailable();
    }

    public function unlockWithPin(AppLock $appLock): void
    {
        $this->validate([
            'pin' => ['required', 'digits_between:4,8'],
        ]);

        $key = 'app-lock:'.session()->getId();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('pin', __('Too many attempts. Try again in :seconds seconds.', [
                'seconds' => RateLimiter::availableIn($key),
            ]));

            return;
        }

        if (! Hash::check($this->pin, (string) $appLock->profile()->app_lock_pin_hash)) {
            RateLimiter::hit($key, 60);
            $this->reset('pin');
            $this->addError('pin', __('The PIN is incorrect.'));

            return;
        }

        RateLimiter::clear($key);
        $this->completeUnlock($appLock);
    }

    public function unlockWithDevice(): void
    {
        if (! $this->nativeUnlockAvailable) {
            return;
        }

        $this->nativeRequestId = (string) str()->uuid();
        NativeAppLock::authenticate($this->nativeRequestId);
    }

    #[OnNative(AuthenticationCompleted::class)]
    public function handleNativeUnlock(bool $success, ?string $id = null): void
    {
        if (! $success || $id !== $this->nativeRequestId) {
            return;
        }

        $this->completeUnlock(app(AppLock::class));
    }

    public function render()
    {
        return view('livewire.mini-budget.unlock', [
            'subtitle' => 'Your financial data stays on this device.',
        ]);
    }

    private function completeUnlock(AppLock $appLock): void
    {
        $appLock->unlock();

        $destination = session()->pull('url.intended', route('dashboard'));

        $this->redirect($destination, navigate: true);
    }
}
