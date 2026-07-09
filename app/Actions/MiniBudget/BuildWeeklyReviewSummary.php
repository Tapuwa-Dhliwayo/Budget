<?php

namespace App\Actions\MiniBudget;

use App\Models\Category;
use App\Models\Enums\WeekType;
use App\Models\Expense;
use App\Models\WeeklyAllowance;
use App\Models\WeeklyCategoryAllowance;
use App\Models\WeeklyRecoveryAction;
use App\Models\WeeklyReview;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BuildWeeklyReviewSummary
{
    /**
     * @return array<string, mixed>
     */
    public function handle(CarbonImmutable $weekStart, ?CarbonImmutable $today = null): array
    {
        $weekStart = $weekStart->startOfDay();
        $weekEnd = $weekStart->addDays(6);
        $today ??= CarbonImmutable::today();
        $summaryDate = $today->lessThan($weekStart)
            ? $weekStart
            : ($today->greaterThan($weekEnd) ? $weekEnd : $today);
        $allowance = WeeklyAllowance::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->first();
        $review = WeeklyReview::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->first();
        $weekType = $allowance?->week_type ?? WeekType::Standard;
        $expenses = Expense::query()
            ->with('category')
            ->whereBetween('spent_on', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->where('is_recurring', false)
            ->get();
        $spentCents = (int) $expenses->sum('amount_cents');
        $allowanceCents = (int) ($allowance?->allowance_amount_cents ?? 0);
        $remainingCents = $allowanceCents - $spentCents;
        $daysElapsed = (int) $weekStart->diffInDays($summaryDate) + 1;
        $daysRemaining = (int) $summaryDate->diffInDays($weekEnd) + 1;
        $expectedSpendCents = $allowanceCents > 0
            ? (int) round($allowanceCents * ($daysElapsed / 7))
            : 0;
        $safeDailySpendCents = $remainingCents > 0
            ? (int) floor($remainingCents / max(1, $daysRemaining))
            : 0;
        $statusLabel = $this->statusLabel(
            allowanceSet: $allowance !== null,
            allowanceCents: $allowanceCents,
            spentCents: $spentCents,
            expectedSpendCents: $expectedSpendCents,
            remainingCents: $remainingCents,
            weekType: $weekType,
        );
        $categoryPressures = $this->categoryPressures($weekStart, $weekEnd, $expenses, $spentCents);
        $usesReviewSnapshot = $today->greaterThan($weekEnd)
            && $review?->spent_cents !== null
            && $review?->allowance_amount_cents !== null;

        if ($usesReviewSnapshot) {
            $allowanceCents = (int) $review->allowance_amount_cents;
            $spentCents = (int) $review->spent_cents;
            $remainingCents = (int) $review->remaining_cents;
            $safeDailySpendCents = (int) $review->safe_daily_spend_cents;
            $expectedSpendCents = $allowanceCents;
            $statusLabel = (string) $review->status_label;
        }
        $completedActions = WeeklyRecoveryAction::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->where('is_completed', true)
            ->count();
        $totalActions = WeeklyRecoveryAction::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->count();

        return [
            'week_start' => $weekStart,
            'week_end' => $weekEnd,
            'allowance' => $allowance,
            'review' => $review,
            'uses_review_snapshot' => $usesReviewSnapshot,
            'allowance_set' => $allowance !== null,
            'spent_cents' => $spentCents,
            'allowance_cents' => $allowanceCents,
            'remaining_cents' => $remainingCents,
            'expected_spend_cents' => $expectedSpendCents,
            'safe_daily_spend_cents' => $safeDailySpendCents,
            'days_elapsed' => $daysElapsed,
            'days_remaining' => $daysRemaining,
            'status_label' => $statusLabel,
            'status_tone' => $this->statusTone($statusLabel),
            'guidance' => $this->guidance($statusLabel, $weekType),
            'category_pressures' => $categoryPressures,
            'suggested_actions' => $this->suggestedActions($statusLabel, $categoryPressures, $weekType),
            'week_type' => $weekType->value,
            'completed_actions' => $completedActions,
            'total_actions' => $totalActions,
            'completion_percent' => $totalActions > 0 ? (int) round(($completedActions / $totalActions) * 100) : 0,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(int $limit = 4, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();

        return WeeklyAllowance::query()
            ->orderByDesc('week_start_date')
            ->limit($limit)
            ->get()
            ->map(function (WeeklyAllowance $allowance) use ($today): array {
                $weekStart = CarbonImmutable::parse($allowance->week_start_date);
                $weekEnd = CarbonImmutable::parse($allowance->week_end_date);
                $summary = $this->handle($weekStart, $today);

                return [
                    'week_start' => $weekStart->toDateString(),
                    'week_end' => $weekEnd->toDateString(),
                    'allowance_cents' => $summary['allowance_cents'],
                    'spent_cents' => $summary['spent_cents'],
                    'remaining_cents' => $summary['remaining_cents'],
                    'status_label' => $summary['status_label'],
                    'week_type' => $summary['week_type'],
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     * @return list<array<string, mixed>>
     */
    private function categoryPressures(
        CarbonImmutable $weekStart,
        CarbonImmutable $weekEnd,
        Collection $expenses,
        int $totalSpentCents,
    ): array {
        $limits = WeeklyCategoryAllowance::query()
            ->with('category')
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->get()
            ->keyBy('category_id');
        $spentByCategory = $expenses
            ->groupBy('category_id')
            ->map(fn (Collection $rows): int => (int) $rows->sum('amount_cents'));
        $categoryIds = $spentByCategory->keys()
            ->merge($limits->keys())
            ->unique()
            ->values();
        $categories = Category::query()
            ->whereIn('id', $categoryIds)
            ->get()
            ->keyBy('id');

        return $categoryIds
            ->map(function (int $categoryId) use ($categories, $limits, $spentByCategory, $totalSpentCents, $weekStart, $weekEnd): ?array {
                $category = $categories->get($categoryId);

                if ($category === null) {
                    return null;
                }

                $spentCents = (int) $spentByCategory->get($categoryId, 0);
                $limitCents = $limits->has($categoryId)
                    ? (int) $limits->get($categoryId)->limit_amount_cents
                    : null;

                return [
                    'category_id' => $categoryId,
                    'category_name' => $category->name,
                    'category_icon' => $category->icon,
                    'week_start' => $weekStart->toDateString(),
                    'week_end' => $weekEnd->toDateString(),
                    'spent_cents' => $spentCents,
                    'percentage_of_week_spend' => $totalSpentCents > 0
                        ? round(($spentCents / $totalSpentCents) * 100, 1)
                        : 0.0,
                    'limit_cents' => $limitCents,
                    'limit_remaining_cents' => $limitCents === null ? null : $limitCents - $spentCents,
                    'limit_percentage_used' => $limitCents !== null && $limitCents > 0
                        ? round(($spentCents / $limitCents) * 100, 1)
                        : 0.0,
                    'is_over_limit' => $limitCents !== null && $spentCents > $limitCents,
                ];
            })
            ->filter()
            ->sortBy([
                ['is_over_limit', 'desc'],
                ['spent_cents', 'desc'],
            ])
            ->values()
            ->all();
    }

    private function statusLabel(
        bool $allowanceSet,
        int $allowanceCents,
        int $spentCents,
        int $expectedSpendCents,
        int $remainingCents,
        WeekType $weekType = WeekType::Standard,
    ): string {
        if (! $allowanceSet) {
            return 'Not set';
        }

        if ($weekType === WeekType::Exempt) {
            return 'Planned';
        }

        if ($allowanceCents <= 0) {
            return $spentCents > 0 ? 'Over plan' : 'Stable';
        }

        if ($spentCents > $allowanceCents) {
            return 'Over plan';
        }

        $paceRatio = $expectedSpendCents > 0 ? $spentCents / $expectedSpendCents : 0;
        $remainingRatio = $remainingCents / $allowanceCents;

        if ($weekType === WeekType::Heavy) {
            return match (true) {
                $remainingRatio <= 0.05 => 'Critical',
                $paceRatio > 1.80 => 'Pressured',
                $paceRatio > 1.40 => 'Watchful',
                default => 'Stable',
            };
        }

        return match (true) {
            $remainingRatio <= 0.10 => 'Critical',
            $paceRatio > 1.35 => 'Pressured',
            $paceRatio > 1.10 => 'Watchful',
            default => 'Stable',
        };
    }

    private function statusTone(string $statusLabel): string
    {
        return match ($statusLabel) {
            'Over plan', 'Critical' => 'danger',
            'Pressured', 'Watchful' => 'warning',
            'Stable' => 'success',
            default => 'muted',
        };
    }

    private function guidance(string $statusLabel, WeekType $weekType = WeekType::Standard): string
    {
        if ($weekType === WeekType::Exempt) {
            return 'Planned heavy spend week. Pressure tracking is paused — just log what you spend.';
        }

        if ($weekType === WeekType::Heavy) {
            return match ($statusLabel) {
                'Not set' => 'Set a weekly allowance to see spending pressure early.',
                'Stable' => 'Heavy week on track. Bills and large expected spends are accounted for.',
                'Watchful' => 'Heavy week running slightly over pace. Still within expected range — keep an eye on flexible spend.',
                'Pressured' => 'Heavy week under pressure. Even accounting for expected costs, focus on essentials for the rest of the week.',
                'Critical' => 'Heavy week with very little room left. Slow non-essential spending now.',
                default => 'Heavy week is over plan. Log the week fully — the data still helps next week.',
            };
        }

        return match ($statusLabel) {
            'Not set' => 'Set a weekly allowance to see spending pressure early.',
            'Stable' => 'You are on track for the week. Keep logging honestly.',
            'Watchful' => 'Spending is slightly ahead of pace. A small adjustment can protect the week.',
            'Pressured' => 'This week is under pressure. Focus on essentials and the main spending category.',
            'Critical' => 'Very little room remains. Slow spending now and protect essentials.',
            default => 'The week is over plan, but honest records still make the next recovery step clear.',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $categoryPressures
     * @return list<string>
     */
    private function suggestedActions(string $statusLabel, array $categoryPressures, WeekType $weekType = WeekType::Standard): array
    {
        $mainPressure = collect($categoryPressures)->first(
            fn (array $pressure): bool => $pressure['spent_cents'] > 0,
        );
        $categoryName = $mainPressure['category_name'] ?? null;

        if ($weekType === WeekType::Exempt) {
            return [
                'Log all spending honestly — this week is for tracking, not restricting.',
                'Note any unexpected costs in the weekly review.',
            ];
        }

        if ($weekType === WeekType::Heavy) {
            return match ($statusLabel) {
                'Not set' => ['Set this week\'s allowance so spending has a clear target.'],
                'Stable' => [
                    'Keep logging expenses honestly.',
                    'Check the allowance before any flexible (non-bill) purchases.',
                ],
                'Watchful' => array_values(array_filter([
                    'Slow flexible spending for the next day or two.',
                    $categoryName === null ? null : "Review {$categoryName} for any non-essential items.",
                ])),
                'Pressured', 'Critical' => array_values(array_filter([
                    'Bills and expected costs are tracked. Pause any flexible spending.',
                    $categoryName === null ? null : "Check {$categoryName} for anything that can wait.",
                    'Move one non-essential purchase to next week.',
                ])),
                default => array_values(array_filter([
                    'Heavy week is over plan. Keep logging and start next week fresh.',
                    $categoryName === null ? null : "Review {$categoryName} as the main pressure point.",
                ])),
            };
        }

        return match ($statusLabel) {
            'Not set' => ['Set this week\'s allowance so spending has a clear target.'],
            'Stable' => [
                'Keep logging expenses honestly.',
                'Check the allowance before the next large purchase.',
            ],
            'Watchful' => array_values(array_filter([
                'Slow non-essential spending for the next day or two.',
                $categoryName === null ? null : "Review {$categoryName}; it is the main pressure point this week.",
            ])),
            'Pressured' => array_values(array_filter([
                'Pause flexible spending until the safe daily amount improves.',
                $categoryName === null ? null : "Reduce {$categoryName} first for the quickest relief.",
                'Move one non-essential planned purchase to next week.',
            ])),
            'Critical' => array_values(array_filter([
                'Focus on essentials only for the rest of the week.',
                $categoryName === null ? null : "Check {$categoryName}; it is using the largest share of weekly spend.",
                'Write a short review note for next week.',
            ])),
            default => array_values(array_filter([
                'Keep logging honestly; the week still provides useful information.',
                $categoryName === null ? null : "Use {$categoryName} as the first category to adjust next week.",
                'Complete the weekly review and choose one small adjustment.',
            ])),
        };
    }
}
