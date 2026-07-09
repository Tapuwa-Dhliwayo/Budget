<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildExtraIncomeSummary;
use App\Actions\MiniBudget\Money;
use App\Actions\MiniBudget\RecordExtraIncome;
use App\Models\Debt;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Enums\ExtraIncomeType;
use App\Models\ExtraIncome as ExtraIncomeModel;
use App\Models\Goal;
use App\Models\Enums\GoalStatus;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Extra Income')]
class ExtraIncome extends Component
{
    public bool $showIncomeEditor = false;

    public ?int $editingIncomeId = null;

    public string $source = '';

    public string $incomeType = 'OTHER';

    public string $amount = '';

    public string $dateReceived = '';

    public string $allocationType = 'UNALLOCATED';

    public string $allocationAmount = '';

    public ?int $linkedDebtId = null;

    public ?int $linkedGoalId = null;

    /**
     * @var list<array{allocation_type: string, amount_cents: int, linked_debt_id: ?int, linked_goal_id: ?int}>
     */
    public array $allocationRows = [];

    public string $notes = '';

    public function mount(): void
    {
        $this->dateReceived = CarbonImmutable::today()->toDateString();
    }

    #[Computed]
    public function openDebts(): Collection
    {
        return Debt::query()
            ->whereNull('closed_date')
            ->orderByDesc('current_balance_cents')
            ->orderBy('name')
            ->get(['id', 'name', 'current_balance_cents']);
    }

    #[Computed]
    public function activeGoals(): Collection
    {
        return Goal::query()
            ->where('status', GoalStatus::Active)
            ->orderByDesc('priority')
            ->orderBy('target_date')
            ->get(['id', 'name', 'target_amount_cents', 'current_amount_cents']);
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->resetIncomeForm();
        $this->showIncomeEditor = true;
    }

    public function openEditModal(int $incomeId): void
    {
        $income = ExtraIncomeModel::query()->findOrFail($incomeId);

        $this->resetValidation();
        $this->editingIncomeId = $income->id;
        $this->source = $income->source;
        $this->incomeType = $income->income_type->value;
        $this->amount = $this->formatAmountForInput((int) $income->amount_cents);
        $this->dateReceived = $income->date_received->toDateString();
        $this->allocationType = $income->allocation_type->value;
        $this->linkedDebtId = $income->linked_debt_id;
        $this->linkedGoalId = $income->linked_goal_id;
        $this->notes = $income->notes;
        $this->showIncomeEditor = true;
    }

    public function saveIncome(RecordExtraIncome $recordExtraIncome): void
    {
        if ($this->allocationType !== ExtraIncomeAllocationType::DebtPayment->value) {
            $this->linkedDebtId = null;
        }
        if ($this->allocationType !== ExtraIncomeAllocationType::GoalContribution->value) {
            $this->linkedGoalId = null;
        }

        $validated = $this->validate([
            'source' => ['required', 'string', 'min:2', 'max:80'],
            'incomeType' => ['required', Rule::in(array_column(ExtraIncomeType::cases(), 'value'))],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'dateReceived' => ['required', 'date'],
            'allocationType' => ['required', Rule::in(array_column(ExtraIncomeAllocationType::cases(), 'value'))],
            'linkedDebtId' => ['nullable', 'required_if:allocationType,DEBT_PAYMENT', 'integer', 'exists:debts,id'],
            'linkedGoalId' => ['nullable', 'required_if:allocationType,GOAL_CONTRIBUTION', 'integer', 'exists:goals,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'source' => trim($validated['source']),
            'income_type' => $validated['incomeType'],
            'amount_cents' => app(Money::class)->toCents($validated['amount']),
            'date_received' => $validated['dateReceived'],
            'allocation_type' => $validated['allocationType'],
            'linked_debt_id' => $validated['allocationType'] === ExtraIncomeAllocationType::DebtPayment->value
                ? $validated['linkedDebtId']
                : null,
            'linked_goal_id' => null,
            'notes' => trim((string) ($validated['notes'] ?? '')),
        ];

        if ($this->editingIncomeId !== null) {
            $income = ExtraIncomeModel::query()->with('allocations')->findOrFail($this->editingIncomeId);

            if ($income->allocations->isNotEmpty()) {
                $payload = [
                    'source' => $payload['source'],
                    'notes' => $payload['notes'],
                ];
            }

            $income->update($payload);
            $message = 'Extra income updated.';
        } else {
            $allocationType = ExtraIncomeAllocationType::from($validated['allocationType']);
            $allocations = $this->allocationRows;

            if ($allocations === [] && $allocationType !== ExtraIncomeAllocationType::Unallocated) {
                $allocations[] = [
                    'allocation_type' => $allocationType,
                    'amount_cents' => $payload['amount_cents'],
                    'linked_debt_id' => $validated['linkedDebtId'] ?? null,
                    'linked_goal_id' => $validated['linkedGoalId'] ?? null,
                ];
            }
            $recordExtraIncome->handle(
                source: $payload['source'],
                incomeType: ExtraIncomeType::from($validated['incomeType']),
                amountCents: $payload['amount_cents'],
                dateReceived: $validated['dateReceived'],
                allocations: $allocations,
                notes: $payload['notes'],
            );
            $message = 'Extra income logged.';
        }

        $this->showIncomeEditor = false;
        $this->resetIncomeForm();

        Flux::toast(variant: 'success', text: $message);
    }

    public function addAllocationRow(): void
    {
        $validated = $this->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'allocationType' => ['required', Rule::in(array_column(ExtraIncomeAllocationType::cases(), 'value'))],
            'allocationAmount' => ['required', 'numeric', 'min:0.01'],
            'linkedDebtId' => ['nullable', 'required_if:allocationType,DEBT_PAYMENT', 'integer', 'exists:debts,id'],
            'linkedGoalId' => ['nullable', 'required_if:allocationType,GOAL_CONTRIBUTION', 'integer', 'exists:goals,id'],
        ]);
        $allocationType = ExtraIncomeAllocationType::from($validated['allocationType']);

        if ($allocationType === ExtraIncomeAllocationType::Unallocated) {
            $this->addError('allocationType', 'Leave money unallocated by not assigning the full income amount.');

            return;
        }

        $amountCents = app(Money::class)->toCents($validated['allocationAmount']);
        $incomeAmountCents = app(Money::class)->toCents($validated['amount']);
        $allocatedCents = (int) collect($this->allocationRows)->sum('amount_cents');

        if ($allocatedCents + $amountCents > $incomeAmountCents) {
            $this->addError('allocationAmount', 'Split allocations cannot exceed the income amount.');

            return;
        }

        $this->allocationRows[] = [
            'allocation_type' => $allocationType->value,
            'amount_cents' => $amountCents,
            'linked_debt_id' => $validated['linkedDebtId'] ?? null,
            'linked_goal_id' => $validated['linkedGoalId'] ?? null,
        ];
        $this->allocationType = ExtraIncomeAllocationType::Unallocated->value;
        $this->allocationAmount = '';
        $this->linkedDebtId = null;
        $this->linkedGoalId = null;
        $this->resetValidation(['allocationType', 'allocationAmount', 'linkedDebtId', 'linkedGoalId']);
    }

    public function removeAllocationRow(int $index): void
    {
        if (! array_key_exists($index, $this->allocationRows)) {
            return;
        }

        unset($this->allocationRows[$index]);
        $this->allocationRows = array_values($this->allocationRows);
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    /**
     * @return array<string, string>
     */
    public function incomeTypeOptions(): array
    {
        return [
            ExtraIncomeType::Overtime->value => 'Overtime',
            ExtraIncomeType::Freelance->value => 'Freelance',
            ExtraIncomeType::Bonus->value => 'Bonus',
            ExtraIncomeType::SideProject->value => 'Side project',
            ExtraIncomeType::OnceOff->value => 'Once off',
            ExtraIncomeType::Reimbursement->value => 'Reimbursement',
            ExtraIncomeType::CashGift->value => 'Cash gift',
            ExtraIncomeType::SaleOfItem->value => 'Sale of item',
            ExtraIncomeType::Refund->value => 'Refund',
            ExtraIncomeType::Other->value => 'Other',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function allocationTypeOptions(): array
    {
        return [
            ExtraIncomeAllocationType::Unallocated->value => 'Unallocated',
            ExtraIncomeAllocationType::DebtPayment->value => 'Debt payment',
            ExtraIncomeAllocationType::EmergencyFund->value => 'Emergency fund',
            ExtraIncomeAllocationType::GoalContribution->value => 'Goal contribution',
            ExtraIncomeAllocationType::LivingExpenses->value => 'Living expenses',
            ExtraIncomeAllocationType::PersonalReward->value => 'Personal reward',
            ExtraIncomeAllocationType::Buffer->value => 'Buffer',
            ExtraIncomeAllocationType::Other->value => 'Other',
        ];
    }

    public function render()
    {
        return view('livewire.mini-budget.extra-income', [
            'subtitle' => 'Allocate extra income clearly.',
            'summary' => app(BuildExtraIncomeSummary::class)->handle(),
            'entries' => ExtraIncomeModel::query()
                ->with(['debt:id,name', 'goal:id,name', 'allocations.debt:id,name', 'allocations.goal:id,name'])
                ->orderByDesc('date_received')
                ->orderByDesc('id')
                ->limit(12)
                ->get(),
        ]);
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function resetIncomeForm(): void
    {
        $this->editingIncomeId = null;
        $this->source = '';
        $this->incomeType = ExtraIncomeType::Other->value;
        $this->amount = '';
        $this->dateReceived = CarbonImmutable::today()->toDateString();
        $this->allocationType = ExtraIncomeAllocationType::Unallocated->value;
        $this->allocationAmount = '';
        $this->linkedDebtId = null;
        $this->linkedGoalId = null;
        $this->allocationRows = [];
        $this->notes = '';
    }
}
