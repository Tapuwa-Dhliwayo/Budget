<?php

namespace Database\Seeders;

use App\Models\AppBackupMetadata;
use App\Models\Category;
use App\Models\GamificationProfile;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;

class MiniBudgetSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Groceries', 'color' => '#4CAF50', 'icon' => '🛒', 'budget_limit_cents' => 60000],
            ['name' => 'Entertainment', 'color' => '#E91E63', 'icon' => '🎬', 'budget_limit_cents' => 30000],
            ['name' => 'Transport', 'color' => '#2196F3', 'icon' => '🚗', 'budget_limit_cents' => 40000],
            ['name' => 'Bills', 'color' => '#FF9800', 'icon' => '📄', 'budget_limit_cents' => 80000],
            ['name' => 'Healthcare', 'color' => '#F44336', 'icon' => '🏥', 'budget_limit_cents' => 20000],
            ['name' => 'Dining', 'color' => '#9C27B0', 'icon' => '🍽️', 'budget_limit_cents' => 40000],
            ['name' => 'Shopping', 'color' => '#00BCD4', 'icon' => '🛍️', 'budget_limit_cents' => 50000],
            ['name' => 'Other', 'color' => '#9E9E9E', 'icon' => '📦', 'budget_limit_cents' => 30000],
        ];

        foreach ($categories as $category) {
            Category::query()->firstOrCreate(
                ['name' => $category['name']],
                $category,
            );
        }

        UserProfile::query()->updateOrCreate(
            ['id' => 1],
            [
                'first_name' => 'User',
                'last_name' => '',
                'created_date' => now()->toDateString(),
                'budget_start_day' => 1,
                'theme_key' => 'recovery_arcade',
            ],
        );

        GamificationProfile::query()->updateOrCreate(
            ['id' => 1],
            [
                'current_streak' => 0,
                'longest_streak' => 0,
                'last_logged_date' => null,
                'badge_ids' => [],
                'total_expenses_logged' => 0,
                'total_xp' => 0,
            ],
        );

        AppBackupMetadata::query()->updateOrCreate(
            ['id' => 1],
            [
                'last_backup_date' => null,
                'last_backup_path' => null,
            ],
        );
    }
}
