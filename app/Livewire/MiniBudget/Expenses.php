<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\Money;
use App\Actions\MiniBudget\RecordExpenseGamification;
use App\Models\Category;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.mini-budget')]
#[Title('Expenses')]
class Expenses extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public string $selectedDate = '';

    public bool $showExpenseEditor = false;

    public bool $showDeleteModal = false;

    public ?int $editingExpenseId = null;

    public ?int $deletingExpenseId = null;

    public string $amount = '';

    public string $description = '';

    public ?int $categoryId = null;

    public string $spentOn = '';

    public bool $isRecurring = false;

    public function mount(): void
    {
        $today = CarbonImmutable::today()->toDateString();

        $this->selectedDate = $today;
        $this->spentOn = $today;
        $this->categoryId = $this->activeCategories->first()?->id;
    }

    #[Computed]
    public function activeCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'icon']);
    }

    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'day', 'week', 'recurring'], true), 404);

        $this->filter = $filter;
        $this->resetPage();
    }

    public function previousPeriod(): void
    {
        $anchor = CarbonImmutable::parse($this->selectedDate);

        $this->selectedDate = match ($this->filter) {
            'week' => $anchor->subWeek()->toDateString(),
            default => $anchor->subDay()->toDateString(),
        };

        $this->resetPage();
    }

    public function nextPeriod(): void
    {
        $anchor = CarbonImmutable::parse($this->selectedDate);

        $this->selectedDate = match ($this->filter) {
            'week' => $anchor->addWeek()->toDateString(),
            default => $anchor->addDay()->toDateString(),
        };

        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        if ($this->activeCategories->isEmpty()) {
            Flux::toast(variant: 'danger', text: 'Create a category before logging an expense.');

            return;
        }

        $this->resetValidation();
        $this->editingExpenseId = null;
        $this->amount = '';
        $this->description = '';
        $this->categoryId = $this->activeCategories->first()?->id;
        $this->spentOn = CarbonImmutable::today()->toDateString();
        $this->isRecurring = false;
        $this->showExpenseEditor = true;
    }

    public function openEditModal(int $expenseId): void
    {
        $expense = Expense::query()->findOrFail($expenseId);

        $this->resetValidation();
        $this->editingExpenseId = $expense->id;
        $this->amount = $this->formatAmountForInput((int) $expense->amount_cents);
        $this->description = $expense->description;
        $this->categoryId = $expense->category_id;
        $this->spentOn = $expense->spent_on->toDateString();
        $this->isRecurring = (bool) $expense->is_recurring;
        $this->showExpenseEditor = true;
    }

    public function saveExpense(RecordExpenseGamification $recordExpenseGamification): void
    {
        $validated = $this->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'min:2', 'max:120'],
            'categoryId' => ['required', 'integer', 'exists:categories,id'],
            'spentOn' => ['required', 'date'],
            'isRecurring' => ['bool'],
        ]);

        $payload = [
            'amount_cents' => app(Money::class)->toCents($validated['amount']),
            'description' => trim($validated['description']),
            'category_id' => $validated['categoryId'],
            'spent_on' => $validated['spentOn'],
            'is_recurring' => $validated['isRecurring'],
        ];

        if ($this->editingExpenseId !== null) {
            $expense = Expense::query()->findOrFail($this->editingExpenseId);
            $expense->update($payload);
            $recordExpenseGamification->handle($expense->spent_on->toDateString(), $expense->id);
            $message = 'Expense updated.';
        } else {
            $expense = Expense::query()->create($payload);
            $recordExpenseGamification->handle($expense->spent_on->toDateString(), $expense->id);
            $message = 'Expense logged.';
        }

        $this->showExpenseEditor = false;
        $this->resetExpenseForm();
        $this->resetPage();

        Flux::toast(variant: 'success', text: $message);
    }

    public function confirmDelete(int $expenseId): void
    {
        $this->deletingExpenseId = $expenseId;
        $this->showDeleteModal = true;
    }

    public function deleteExpense(RecordExpenseGamification $recordExpenseGamification): void
    {
        if ($this->deletingExpenseId !== null) {
            $expenseId = $this->deletingExpenseId;
            Expense::query()->findOrFail($expenseId)->delete();
            $recordExpenseGamification->forget($expenseId);
        }

        $this->showDeleteModal = false;
        $this->deletingExpenseId = null;
        $this->resetPage();

        Flux::toast(variant: 'success', text: 'Expense deleted.');
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    public function formatExpenseDate(CarbonImmutable $date): string
    {
        if ($date->isToday()) {
            return 'Today';
        }

        if ($date->isYesterday()) {
            return 'Yesterday';
        }

        return $date->format('D, j M');
    }

    public function filterLabel(): string
    {
        return match ($this->filter) {
            'day' => CarbonImmutable::parse($this->selectedDate)->format('j M Y'),
            'week' => $this->weekRangeLabel(),
            'recurring' => 'Recurring commitments only',
            default => 'All logged damage',
        };
    }

    public function render()
    {
        $expenseQuery = $this->expenseQuery();
        $expenses = (clone $expenseQuery)->paginate(8);
        $totalLoggedCents = (int) (clone $expenseQuery)->sum('amount_cents');
        $entryCount = (int) (clone $expenseQuery)->count();
        $recurringTotalCents = (int) (clone $expenseQuery)
            ->where('is_recurring', true)
            ->sum('amount_cents');

        return view('livewire.mini-budget.expenses', [
            'subtitle' => 'Track spending as it happens.',
            'expenses' => $expenses,
            'totalLoggedCents' => $totalLoggedCents,
            'entryCount' => $entryCount,
            'recurringTotalCents' => $recurringTotalCents,
            'showPeriodControls' => in_array($this->filter, ['day', 'week'], true),
        ]);
    }

    private function expenseQuery(): Builder
    {
        $query = Expense::query()
            ->with('category:id,name,color,icon')
            ->orderByDesc('spent_on')
            ->orderByDesc('id');

        return match ($this->filter) {
            'day' => $query->whereDate('spent_on', $this->selectedDate),
            'week' => $query->whereBetween('spent_on', $this->currentWeekRange()),
            'recurring' => $query->where('is_recurring', true),
            default => $query,
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function currentWeekRange(): array
    {
        $anchor = CarbonImmutable::parse($this->selectedDate);
        $weekStart = $anchor->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $anchor->endOfWeek(CarbonImmutable::SUNDAY);

        return [$weekStart->toDateString(), $weekEnd->toDateString()];
    }

    private function weekRangeLabel(): string
    {
        [$weekStart, $weekEnd] = $this->currentWeekRange();

        return CarbonImmutable::parse($weekStart)->format('j M').' to '.CarbonImmutable::parse($weekEnd)->format('j M');
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function resetExpenseForm(): void
    {
        $this->editingExpenseId = null;
        $this->amount = '';
        $this->description = '';
        $this->categoryId = $this->activeCategories->first()?->id;
        $this->spentOn = CarbonImmutable::today()->toDateString();
        $this->isRecurring = false;
    }
}
