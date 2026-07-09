<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildWeeklyReviewSummary;
use App\Actions\MiniBudget\Money;
use App\Actions\MiniBudget\RecordRecoveryXpEvent;
use App\Models\Category;
use App\Models\Enums\RecoveryXpEventType;
use App\Models\Enums\WeekType;
use App\Models\WeeklyAllowance;
use App\Models\WeeklyCategoryAllowance;
use App\Models\WeeklyRecoveryAction;
use App\Models\WeeklyReview as WeeklyReviewModel;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Weekly Review')]
class WeeklyReview extends Component
{
    public string $weekStart = '';

    public string $allowanceAmount = '';

    public string $weekType = 'STANDARD';

    public string $actionText = '';

    public ?int $categoryLimitCategoryId = null;

    public string $categoryLimitAmount = '';

    public string $wentWell = '';

    public string $challenge = '';

    public string $nextWeekAdjustment = '';

    public function mount(): void
    {
        $this->weekStart = CarbonImmutable::today()
            ->startOfWeek(CarbonImmutable::MONDAY)
            ->toDateString();
        $this->loadWeekForms();
    }

    public function previousWeek(): void
    {
        $this->weekStart = $this->currentWeekStart()->subWeek()->toDateString();
        $this->loadWeekForms();
    }

    public function nextWeek(): void
    {
        $this->weekStart = $this->currentWeekStart()->addWeek()->toDateString();
        $this->loadWeekForms();
    }

    public function saveAllowance(RecordRecoveryXpEvent $recordRecoveryXpEvent): void
    {
        $validated = $this->validate([
            'allowanceAmount' => ['required', 'numeric', 'min:0'],
            'weekType' => ['required', Rule::in(array_column(WeekType::cases(), 'value'))],
        ]);
        $weekStart = $this->currentWeekStart();
        $weekEnd = $weekStart->addDays(6);
        $amountCents = app(Money::class)->toCents($validated['allowanceAmount']);

        // whereDate avoids mismatch caused by Eloquent's immutable_date cast
        // storing dates as '2026-06-22 00:00:00' while plain where() compares as '2026-06-22'
        $allowance = WeeklyAllowance::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->first();

        if ($allowance !== null) {
            $allowance->update([
                'allowance_amount_cents' => $amountCents,
                'week_type' => $validated['weekType'],
            ]);
        } else {
            $allowance = WeeklyAllowance::query()->create([
                'week_start_date' => $weekStart->toDateString(),
                'week_end_date' => $weekEnd->toDateString(),
                'allowance_amount_cents' => $amountCents,
                'week_type' => $validated['weekType'],
            ]);
        }

        $recordRecoveryXpEvent->handle(
            eventType: RecoveryXpEventType::SetWeeklyAllowance,
            occurredOn: $weekStart,
            sourceType: 'weekly_allowance',
            sourceId: $allowance->id,
            message: 'Weekly guardrail set. Recovery XP earned.',
        );

        Flux::toast(variant: 'success', text: 'Weekly allowance saved.');
    }

    public function addRecoveryAction(): void
    {
        $validated = $this->validate([
            'actionText' => ['required', 'string', 'min:3', 'max:140'],
        ]);
        $weekStart = $this->currentWeekStart();

        $this->storeRecoveryAction(
            $weekStart,
            trim($validated['actionText']),
        );

        $this->actionText = '';

        Flux::toast(variant: 'success', text: 'Recovery action added.');
    }

    public function addSuggestedAction(string $actionText): void
    {
        $actionText = trim($actionText);

        if ($actionText === '' || mb_strlen($actionText) > 140) {
            return;
        }

        $weekStart = $this->currentWeekStart();

        $this->storeRecoveryAction($weekStart, $actionText);
    }

    public function saveCategoryLimit(): void
    {
        $validated = $this->validate([
            'categoryLimitCategoryId' => ['required', 'integer', 'exists:categories,id'],
            'categoryLimitAmount' => ['required', 'numeric', 'min:0'],
        ]);
        $weekStart = $this->currentWeekStart();
        $categoryId = (int) $validated['categoryLimitCategoryId'];
        $limitCents = app(Money::class)->toCents($validated['categoryLimitAmount']);

        $existing = WeeklyCategoryAllowance::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->where('category_id', $categoryId)
            ->first();

        if ($existing !== null) {
            $existing->update(['limit_amount_cents' => $limitCents]);
        } else {
            WeeklyCategoryAllowance::query()->create([
                'week_start_date' => $weekStart->toDateString(),
                'week_end_date' => $weekStart->addDays(6)->toDateString(),
                'category_id' => $categoryId,
                'limit_amount_cents' => $limitCents,
            ]);
        }

        $this->categoryLimitAmount = '';

        Flux::toast(variant: 'success', text: 'Weekly category limit saved.');
    }

    public function toggleRecoveryAction(int $actionId, RecordRecoveryXpEvent $recordRecoveryXpEvent): void
    {
        $action = WeeklyRecoveryAction::query()
            ->whereDate('week_start_date', $this->weekStart)
            ->findOrFail($actionId);

        $action->update([
            'is_completed' => ! $action->is_completed,
        ]);

        if ($action->is_completed) {
            $recordRecoveryXpEvent->handle(
                eventType: RecoveryXpEventType::RecoveryActionCompleted,
                occurredOn: CarbonImmutable::today(),
                sourceType: 'weekly_recovery_action',
                sourceId: $action->id,
                message: 'Recovery action completed. Recovery XP earned.',
            );
        } else {
            $recordRecoveryXpEvent->forget(
                RecoveryXpEventType::RecoveryActionCompleted,
                'weekly_recovery_action',
                $action->id,
            );
        }
    }

    public function saveReview(
        RecordRecoveryXpEvent $recordRecoveryXpEvent,
        BuildWeeklyReviewSummary $buildWeeklyReviewSummary,
    ): void
    {
        $validated = $this->validate([
            'wentWell' => ['required', 'string', 'min:3', 'max:1000'],
            'challenge' => ['required', 'string', 'min:3', 'max:1000'],
            'nextWeekAdjustment' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $weekStart = $this->currentWeekStart();
        $weekEnd = $weekStart->addDays(6);
        $summary = $buildWeeklyReviewSummary->handle($weekStart);

        $reviewData = [
            'week_end_date' => $weekEnd->toDateString(),
            'went_well' => trim($validated['wentWell']),
            'challenge' => trim($validated['challenge']),
            'next_week_adjustment' => trim($validated['nextWeekAdjustment']),
            'allowance_amount_cents' => $summary['allowance_cents'],
            'spent_cents' => $summary['spent_cents'],
            'remaining_cents' => $summary['remaining_cents'],
            'safe_daily_spend_cents' => $summary['safe_daily_spend_cents'],
            'status_label' => $summary['status_label'],
            'main_pressure_category' => $summary['category_pressures'][0]['category_name'] ?? null,
        ];

        $review = WeeklyReviewModel::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->first();

        if ($review !== null) {
            $review->update($reviewData);
        } else {
            $review = WeeklyReviewModel::query()->create(
                array_merge(['week_start_date' => $weekStart->toDateString()], $reviewData),
            );
        }
        $recordRecoveryXpEvent->handle(
            eventType: RecoveryXpEventType::CompleteWeeklyReview,
            occurredOn: CarbonImmutable::today()->greaterThan($weekEnd)
                ? $weekEnd
                : CarbonImmutable::today(),
            sourceType: 'weekly_review',
            sourceId: $review->id,
            message: 'Weekly review completed. Recovery XP earned.',
        );

        Flux::toast(variant: 'success', text: 'Weekly review saved.');
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    public function weekLabel(): string
    {
        $weekStart = $this->currentWeekStart();

        return $weekStart->format('j M').' to '.$weekStart->addDays(6)->format('j M Y');
    }

    public function render()
    {
        $weekStart = $this->currentWeekStart();

        return view('livewire.mini-budget.weekly-review', [
            'subtitle' => 'Review weekly spending and adjust.',
            'summary' => app(BuildWeeklyReviewSummary::class)->handle($weekStart),
            'actions' => WeeklyRecoveryAction::query()
                ->whereDate('week_start_date', $weekStart->toDateString())
                ->orderBy('is_completed')
                ->orderBy('created_at')
                ->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'recentWeeks' => app(BuildWeeklyReviewSummary::class)->recent(),
        ]);
    }

    private function loadWeekForms(): void
    {
        $weekStart = $this->currentWeekStart();
        $allowance = WeeklyAllowance::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->first();
        $review = WeeklyReviewModel::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->first();

        $this->resetValidation();
        $this->allowanceAmount = $this->formatAmountForInput((int) ($allowance?->allowance_amount_cents ?? 0));
        $this->weekType = $allowance?->week_type?->value ?? WeekType::Standard->value;
        $this->actionText = '';
        $this->categoryLimitCategoryId = null;
        $this->categoryLimitAmount = '';
        $this->wentWell = $review?->went_well ?? '';
        $this->challenge = $review?->challenge ?? '';
        $this->nextWeekAdjustment = $review?->next_week_adjustment ?? '';
    }

    private function currentWeekStart(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->weekStart)->startOfWeek(CarbonImmutable::MONDAY);
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function storeRecoveryAction(CarbonImmutable $weekStart, string $actionText): void
    {
        $exists = WeeklyRecoveryAction::query()
            ->whereDate('week_start_date', $weekStart->toDateString())
            ->where('action_text', $actionText)
            ->exists();

        if ($exists) {
            return;
        }

        WeeklyRecoveryAction::query()->create([
            'week_start_date' => $weekStart->toDateString(),
            'week_end_date' => $weekStart->addDays(6)->toDateString(),
            'action_text' => $actionText,
            'is_completed' => false,
        ]);
    }
}
