<?php

namespace App\Providers;

use App\Models\UserProfile;
use App\Support\MiniBudgetTheme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View as ViewContract;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMiniBudgetTheme();
        Livewire::addPersistentMiddleware([
            \App\Http\Middleware\EnsureAppIsUnlocked::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    private function configureMiniBudgetTheme(): void
    {
        View::composer('layouts.mini-budget', function (ViewContract $view): void {
            $themeKey = Schema::hasTable('user_profile')
                ? UserProfile::query()->whereKey(1)->value('theme_key')
                : null;
            $profile = Schema::hasTable('user_profile')
                ? UserProfile::query()->find(1)
                : null;

            $resolvedThemeKey = array_key_exists((string) $themeKey, MiniBudgetTheme::all())
                ? (string) $themeKey
                : MiniBudgetTheme::DEFAULT;
            $theme = MiniBudgetTheme::resolve($resolvedThemeKey);

            $view->with([
                'themeKey' => $resolvedThemeKey,
                'theme' => $theme,
                'themeStyle' => MiniBudgetTheme::style($theme['web']),
                'appLockEnabled' => (bool) $profile?->app_lock_enabled,
                'appLockTimeoutSeconds' => (int) ($profile?->app_lock_timeout_seconds ?? 300),
            ]);
        });
    }
}
