<?php

namespace MiniBudget\AppLock;

use Illuminate\Support\ServiceProvider;

class AppLockServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AppLock::class, fn (): AppLock => new AppLock);
    }
}
