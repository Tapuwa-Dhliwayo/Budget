<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildGoalsSummary;
use App\Actions\MiniBudget\BuildGoalPlan;
use App\Actions\MiniBudget\Money;
use App\Actions\MiniBudget\RecordGoalContribution;
use App\Actions\MiniBudget\RecordRecoveryXpEvent;
use App\Models\Goal;
use App\Models\Enums\GoalContributionSourceType;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\Enums\RecoveryXpEventType;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Goals')]
class Goals extends Component
{
    public bool $showGoalEditor = false;

    public bool $showContributionEditor = false;

    public ?int $editingGoalId = null;

    public ?int $contributionGoalId = null;

    public int $editingCurrentAmountCents = 0;

    public string $name = '';

    public string $goalType = 'CUSTOM';

    public string $targetAmount = '';

    public string $currentAmount = '';

    public string $targetDate = '';

    public string $monthlyContributionTarget = '';

    public string $priority = 'MEDIUM';

    public string $notes = '';

    public string $contributionAmount = '';

    public string $contributionDate = '';

    public string $sourceType = 'REGULAR_SAVING';

    public string $contributionNotes = '';

    public function mount(): void
    {
        $this->contributionDate = CarbonImmutable::today()->toDateString();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->resetGoalForm();
        $this->showGoalEditor = true;
    }

    public function openEditModal(int $goalId): void
    {
        $goal = Goal::query()->findOrFail($goalId);

        $this->resetValidation();
        $this->editingGoalId = $goal->id;
        $this->name = $goal->name;
        $this->goalType = $goal->goal_type->value;
        $this->targetAmount = $this->formatAmountForInput((int) $goal->target_amount_cents);
        $this->currentAmount = $this->formatAmountForInput((int) $goal->current_amount_cents);
        $this->editingCurrentAmountCents = (int) $goal->current_amount_cents;
        $this->targetDate = $goal->target_date?->toDateString() ?? '';
        $this->monthlyContributionTarget = $this->formatAmountForInput((int) $goal->monthly_contribution_target_cents);
        $this->priority = $goal->priority->value;
        $this->notes = $goal->notes;
        $this->showGoalEditor = true;
    }

    public function saveGoal(
        RecordGoalContribution $recordGoalContribution,
        RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ): void
    {
        $this->currentAmount = trim($this->currentAmount) === '' ? '0' : trim($this->currentAmount);
        $this->monthlyContributionTarget = trim($this->monthlyContributionTarget) === '' ? '0' : trim($this->monthlyContributionTarget);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'goalType' => ['required', Rule::in(array_column(GoalType::cases(), 'value'))],
            'targetAmount' => ['required', 'numeric', 'min:0.01'],
            'currentAmount' => ['required', 'numeric', 'min:0'],
            'targetDate' => ['nullable', 'date'],
            'monthlyContributionTarget' => ['required', 'numeric', 'min:0'],
            'priority' => ['required', Rule::in(array_column(GoalPriority::cases(), 'value'))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $targetAmountCents = app(Money::class)->toCents($validated['targetAmount']);
        $existingGoal = $this->editingGoalId !== null
            ? Goal::query()->findOrFail($this->editingGoalId)
            : null;
        $currentAmountCents = $existingGoal === null
            ? min($targetAmountCents, app(Money::class)->toCents($validated['currentAmount']))
            : (int) $existingGoal->current_amount_cents;

        if ($existingGoal !== null && $targetAmountCents < $currentAmountCents) {
            throw ValidationException::withMessages([
                'targetAmount' => 'The target amount cannot be lower than the amount already contributed.',
            ]);
        }

        $payload = [
            'name' => trim($validated['name']),
            'goal_type' => $validated['goalType'],
            'target_amount_cents' => $targetAmountCents,
            'target_date' => $validated['targetDate'] ?: null,
            'monthly_contribution_target_cents' => app(Money::class)->toCents($validated['monthlyContributionTarget']),
            'priority' => $validated['priority'],
            'health_classification' => app(BuildGoalPlan::class)->health(GoalType::from($validated['goalType'])),
            'notes' => trim((string) ($validated['notes'] ?? '')),
        ];

        if ($existingGoal !== null) {
            $existingGoal->update($payload);
            $message = 'Goal updated.';
        } else {
            $goal = DB::transaction(function () use ($payload, $currentAmountCents, $recordGoalContribution): Goal {
                $goal = Goal::query()->create([
                    ...$payload,
                    'current_amount_cents' => 0,
                    'status' => GoalStatus::Active,
                    'completed_at' => null,
                ]);

                if ($currentAmountCents > 0) {
                    $recordGoalContribution->handle(
                        goal: $goal,
                        amountCents: $currentAmountCents,
                        contributionDate: CarbonImmutable::today(),
                        sourceType: GoalContributionSourceType::Adjustment,
                        notes: 'Opening balance recorded when the goal was created.',
                    );
                }

                return $goal;
            });
            $recordRecoveryXpEvent->handle(
                eventType: RecoveryXpEventType::CreateGoal,
                occurredOn: CarbonImmutable::today(),
                sourceType: 'goal',
                sourceId: $goal->id,
                message: 'A recovery goal was created. Recovery XP earned.',
            );
            $message = 'Goal added.';
        }

        $this->showGoalEditor = false;
        $this->resetGoalForm();

        Flux::toast(variant: 'success', text: $message);
    }

    public function openContributionModal(int $goalId): void
    {
        Goal::query()->findOrFail($goalId);

        $this->resetValidation();
        $this->contributionGoalId = $goalId;
        $this->contributionAmount = '';
        $this->contributionDate = CarbonImmutable::today()->toDateString();
        $this->sourceType = GoalContributionSourceType::RegularSaving->value;
        $this->contributionNotes = '';
        $this->showContributionEditor = true;
    }

    public function saveContribution(RecordGoalContribution $recordGoalContribution): void
    {
        $validated = $this->validate([
            'contributionGoalId' => ['required', 'integer', 'exists:goals,id'],
            'contributionAmount' => ['required', 'numeric', 'min:0.01'],
            'contributionDate' => ['required', 'date'],
            'sourceType' => ['required', Rule::in(array_column(GoalContributionSourceType::cases(), 'value'))],
            'contributionNotes' => ['nullable', 'string', 'max:500'],
        ]);

        $recordGoalContribution->handle(
            goal: Goal::query()->findOrFail($validated['contributionGoalId']),
            amountCents: app(Money::class)->toCents($validated['contributionAmount']),
            contributionDate: $validated['contributionDate'],
            sourceType: GoalContributionSourceType::from($validated['sourceType']),
            notes: (string) ($validated['contributionNotes'] ?? ''),
        );

        $this->showContributionEditor = false;
        $this->resetContributionForm();

        Flux::toast(variant: 'success', text: 'Goal contribution saved.');
    }

    public function changeStatus(int $goalId, string $status): void
    {
        $goal = Goal::query()->findOrFail($goalId);
        $nextStatus = GoalStatus::from($status);
        $allowed = match ($goal->status) {
            GoalStatus::Active => [GoalStatus::Paused, GoalStatus::Deferred, GoalStatus::Cancelled],
            GoalStatus::Paused, GoalStatus::Deferred => [GoalStatus::Active, GoalStatus::Cancelled],
            GoalStatus::Completed, GoalStatus::Cancelled => [],
        };

        abort_unless(in_array($nextStatus, $allowed, true), 422);

        $goal->update([
            'status' => $nextStatus,
            'completed_at' => null,
        ]);
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    public function progressPercent(int $currentAmountCents, int $targetAmountCents): int
    {
        return $targetAmountCents > 0
            ? (int) min(100, round(($currentAmountCents / $targetAmountCents) * 100))
            : 0;
    }

    /**
     * @return array<string, string>
     */
    public function goalTypeOptions(): array
    {
        return [
            GoalType::EmergencyFund->value => 'Emergency fund',
            GoalType::DebtPayoff->value => 'Debt payoff',
            GoalType::EssentialItem->value => 'Essential item',
            GoalType::RentDeposit->value => 'Rent deposit',
            GoalType::HolidayTravel->value => 'Holiday travel',
            GoalType::SchoolFees->value => 'School fees',
            GoalType::HomeImprovement->value => 'Home improvement',
            GoalType::Investment->value => 'Investment',
            GoalType::Custom->value => 'Custom',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function priorityOptions(): array
    {
        return [
            GoalPriority::Critical->value => 'Critical',
            GoalPriority::High->value => 'High',
            GoalPriority::Medium->value => 'Medium',
            GoalPriority::Low->value => 'Low',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function sourceTypeOptions(): array
    {
        return [
            GoalContributionSourceType::RegularSaving->value => 'Regular saving',
            GoalContributionSourceType::ExtraIncome->value => 'Extra income',
            GoalContributionSourceType::Transfer->value => 'Transfer',
            GoalContributionSourceType::Adjustment->value => 'Adjustment',
            GoalContributionSourceType::Other->value => 'Other',
        ];
    }

    public function render()
    {
        $summary = app(BuildGoalsSummary::class)->handle();

        return view('livewire.mini-budget.goals', [
            'subtitle' => 'Turn recovery intentions into visible targets.',
            'summary' => $summary,
            'goals' => Goal::query()
                ->withCount('contributions')
                ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 0 WHEN 'PAUSED' THEN 1 WHEN 'COMPLETED' THEN 2 ELSE 3 END")
                ->orderByDesc('priority')
                ->orderBy('target_date')
                ->get(),
        ]);
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function resetGoalForm(): void
    {
        $this->editingGoalId = null;
        $this->editingCurrentAmountCents = 0;
        $this->name = '';
        $this->goalType = GoalType::Custom->value;
        $this->targetAmount = '';
        $this->currentAmount = '';
        $this->targetDate = '';
        $this->monthlyContributionTarget = '';
        $this->priority = GoalPriority::Medium->value;
        $this->notes = '';
    }

    private function resetContributionForm(): void
    {
        $this->contributionGoalId = null;
        $this->contributionAmount = '';
        $this->contributionDate = CarbonImmutable::today()->toDateString();
        $this->sourceType = GoalContributionSourceType::RegularSaving->value;
        $this->contributionNotes = '';
    }
}
