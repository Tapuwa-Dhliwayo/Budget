<?php

namespace App\Support;

use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AppLock
{
    private const SESSION_UNLOCKED = 'app_lock.unlocked';

    private const SESSION_LAST_ACTIVITY = 'app_lock.last_activity';

    public function profile(): UserProfile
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

    public function requiresUnlock(Request $request): bool
    {
        if (! Schema::hasTable('user_profile')) {
            return false;
        }

        $profile = $this->profile();

        if (! $profile->app_lock_enabled) {
            return false;
        }

        $lastActivity = (int) $request->session()->get(self::SESSION_LAST_ACTIVITY, 0);
        $hasTimedOut = $lastActivity > 0
            && now()->timestamp - $lastActivity >= $profile->app_lock_timeout_seconds;

        if ($hasTimedOut) {
            $this->lock();
        }

        return ! (bool) $request->session()->get(self::SESSION_UNLOCKED, false);
    }

    public function unlock(): void
    {
        session()->put(self::SESSION_UNLOCKED, true);
        $this->touch();
    }

    public function lock(): void
    {
        session()->forget([
            self::SESSION_UNLOCKED,
            self::SESSION_LAST_ACTIVITY,
        ]);
    }

    public function touch(): void
    {
        session()->put(self::SESSION_LAST_ACTIVITY, now()->timestamp);
    }
}
