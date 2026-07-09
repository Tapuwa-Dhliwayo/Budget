<?php

namespace App\Actions\MiniBudget;

use App\Models\Enums\Badge;
use App\Models\Enums\RecoveryXpEventType;
use App\Models\GamificationEvent;
use App\Models\GamificationProfile;
use Carbon\CarbonImmutable;

class RebuildGamificationProfile
{
    public function handle(): GamificationProfile
    {
        $events = GamificationEvent::query()->orderBy('occurred_on')->orderBy('id')->get();
        $expenseEvents = $events->where('event_type', RecoveryXpEventType::LogExpense);
        $expenseDates = $expenseEvents
            ->pluck('occurred_on')
            ->map(fn (CarbonImmutable $date): string => $date->toDateString())
            ->unique()
            ->sort()
            ->values();
        $currentStreak = 0;
        $longestStreak = 0;
        $previousDate = null;

        foreach ($expenseDates as $dateValue) {
            $date = CarbonImmutable::parse($dateValue);
            $currentStreak = $previousDate !== null && $previousDate->addDay()->isSameDay($date)
                ? $currentStreak + 1
                : 1;
            $longestStreak = max($longestStreak, $currentStreak);
            $previousDate = $date;
        }

        $badgeIds = collect();

        if ($expenseEvents->isNotEmpty()) {
            $badgeIds->push(Badge::FirstEntry->value);
        }
        if ($longestStreak >= 7) {
            $badgeIds->push(Badge::WeekWarrior->value);
        }
        if ($longestStreak >= 30) {
            $badgeIds->push(Badge::StreakMaster->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::DebtPayment)) {
            $badgeIds->push(Badge::FirstDebtAttack->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::ExtraDebtPayment)) {
            $badgeIds->push(Badge::ExtraPaymentStrike->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::NetWorthSnapshot)) {
            $badgeIds->push(Badge::NetWorthTracker->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::AllocateExtraToRecovery)) {
            $badgeIds->push(Badge::ExtraIncomeMover->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::CreateGoal)) {
            $badgeIds->push(Badge::GoalStarted->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::CompleteGoal)) {
            $badgeIds->push(Badge::GoalFinished->value);
        }
        if ($events->contains('event_type', RecoveryXpEventType::CompleteWeeklyReview)) {
            $badgeIds->push(Badge::RecoveryReview->value);
        }

        return GamificationProfile::query()->updateOrCreate(
            ['id' => 1],
            [
                'current_streak' => $expenseDates->isEmpty() ? 0 : $currentStreak,
                'longest_streak' => $longestStreak,
                'last_logged_date' => $previousDate?->toDateString(),
                'badge_ids' => $badgeIds->unique()->values()->all(),
                'total_expenses_logged' => $expenseEvents->count(),
                'total_xp' => (int) $events->sum('xp_earned'),
            ],
        );
    }
}
