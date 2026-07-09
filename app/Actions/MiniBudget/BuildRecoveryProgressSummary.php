<?php

namespace App\Actions\MiniBudget;

use App\Models\Enums\Badge;
use App\Models\GamificationEvent;
use App\Models\GamificationProfile;

class BuildRecoveryProgressSummary
{
    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $profile = GamificationProfile::query()->firstOrCreate(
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
        $totalXp = (int) $profile->total_xp;
        $level = intdiv($totalXp, 100) + 1;
        $levelProgress = $totalXp % 100;
        $badgeIds = collect($profile->badge_ids ?? [])
            ->filter(fn (mixed $badgeId): bool => is_string($badgeId))
            ->values();

        return [
            'profile' => $profile,
            'level' => $level,
            'level_progress' => $levelProgress,
            'xp_to_next_level' => 100 - $levelProgress,
            'earned_badges' => $badgeIds->map(fn (string $badgeId): array => [
                'id' => $badgeId,
                'label' => $this->badgeLabel($badgeId),
            ])->all(),
            'available_badges' => collect(Badge::cases())->map(fn (Badge $badge): array => [
                'id' => $badge->value,
                'label' => $this->badgeLabel($badge->value),
                'earned' => $badgeIds->contains($badge->value),
            ])->all(),
            'events' => GamificationEvent::query()
                ->orderByDesc('occurred_on')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ];
    }

    private function badgeLabel(string $badgeId): string
    {
        return match ($badgeId) {
            Badge::FirstEntry->value => 'First Entry',
            Badge::WeekWarrior->value => 'Week Warrior',
            Badge::BudgetHero->value => 'Budget Hero',
            Badge::StreakMaster->value => 'Streak Master',
            Badge::FirstDebtAttack->value => 'First Debt Attack',
            Badge::ExtraPaymentStrike->value => 'Extra Payment Strike',
            Badge::NetWorthTracker->value => 'Net Worth Tracker',
            Badge::ExtraIncomeMover->value => 'Extra Income Mover',
            Badge::GoalStarted->value => 'Goal Started',
            Badge::GoalFinished->value => 'Goal Finished',
            Badge::RecoveryReview->value => 'Recovery Review',
            default => str($badgeId)->replace('_', ' ')->title()->toString(),
        };
    }
}
