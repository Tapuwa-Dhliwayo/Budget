<?php

namespace Octoplus\Passkey;

use Illuminate\Support\ServiceProvider;

class PasskeyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Passkey::class, fn (): Passkey => new Passkey);
    }
}
