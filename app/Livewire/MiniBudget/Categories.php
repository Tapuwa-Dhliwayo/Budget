<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BudgetCycleResolver;
use App\Actions\MiniBudget\Money;
use App\Models\Category;
use App\Models\Expense;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Categories')]
class Categories extends Component
{
    public bool $showCategoryEditor = false;

    public bool $showArchiveModal = false;

    public ?int $editingCategoryId = null;

    public ?int $archivingCategoryId = null;

    public string $name = '';

    public string $icon = '📦';

    public string $color = '#38bdf8';

    public string $budgetLimit = '';

    #[Computed]
    public function activeCategories(): Collection
    {
        [$cycleStart, $cycleEnd] = $this->currentCycleRange();

        /** @var Collection<int, int> $spendByCategory */
        $spendByCategory = Expense::query()
            ->selectRaw('category_id, SUM(amount_cents) as total_spent_cents')
            ->whereBetween('spent_on', [$cycleStart, $cycleEnd])
            ->groupBy('category_id')
            ->pluck('total_spent_cents', 'category_id')
            ->map(fn (int|string $amount): int => (int) $amount);

        $categories = Category::query()
            ->where('is_active', true)
            ->orderByDesc('budget_limit_cents')
            ->orderBy('name')
            ->get();
        $strongestShieldCents = max(1, (int) ($categories->max('budget_limit_cents') ?? 0));

        return $categories->map(function (Category $category, int $index) use ($spendByCategory, $strongestShieldCents): array {
            $spentCents = $spendByCategory->get($category->id, 0);
            $budgetLimitCents = (int) $category->budget_limit_cents;

            return [
                'id' => $category->id,
                'rank' => $index + 1,
                'name' => $category->name,
                'icon' => $category->icon,
                'color' => $category->color,
                'budget_limit_cents' => $budgetLimitCents,
                'spent_cents' => $spentCents,
                'shield_percent' => (int) round(($budgetLimitCents / $strongestShieldCents) * 100),
                'status_label' => $this->shieldStatusLabel($budgetLimitCents),
                'status_tone' => $this->shieldTone($budgetLimitCents),
                'advice' => $this->loadoutAdvice($budgetLimitCents),
            ];
        });
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingCategoryId = null;
        $this->name = '';
        $this->icon = '📦';
        $this->color = '#38bdf8';
        $this->budgetLimit = '';
        $this->showCategoryEditor = true;
    }

    public function openEditModal(int $categoryId): void
    {
        $category = Category::query()->findOrFail($categoryId);

        $this->resetValidation();
        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->icon = $category->icon;
        $this->color = $category->color;
        $this->budgetLimit = $this->formatAmountForInput((int) $category->budget_limit_cents);
        $this->showCategoryEditor = true;
    }

    public function saveCategory(): void
    {
        $this->budgetLimit = trim($this->budgetLimit) === '' ? '0' : trim($this->budgetLimit);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'icon' => ['required', 'string', Rule::in(array_keys($this->iconOptions()))],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'budgetLimit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'icon' => trim($validated['icon']),
            'color' => strtoupper($validated['color']),
            'budget_limit_cents' => app(Money::class)->toCents($validated['budgetLimit'] === '' ? 0 : $validated['budgetLimit']),
            'is_active' => true,
        ];

        if ($this->editingCategoryId !== null) {
            Category::query()->findOrFail($this->editingCategoryId)->update($payload);
            $message = 'Category updated.';
        } else {
            Category::query()->create($payload);
            $message = 'Category added.';
        }

        $this->showCategoryEditor = false;
        $this->resetCategoryForm();

        Flux::toast(variant: 'success', text: $message);
    }

    public function confirmArchive(int $categoryId): void
    {
        $this->archivingCategoryId = $categoryId;
        $this->showArchiveModal = true;
    }

    public function archiveCategory(): void
    {
        if ($this->archivingCategoryId !== null) {
            Category::query()->findOrFail($this->archivingCategoryId)->update([
                'is_active' => false,
            ]);
        }

        $this->showArchiveModal = false;
        $this->archivingCategoryId = null;

        Flux::toast(variant: 'success', text: 'Category archived.');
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
    public function iconOptions(): array
    {
        return [
            '🛒' => 'Groceries',
            '🥦' => 'Fresh food',
            '🍞' => 'Bakery',
            '🍽️' => 'Dining',
            '☕' => 'Coffee',
            '🚗' => 'Car',
            '⛽' => 'Fuel',
            '🚌' => 'Bus',
            '🚕' => 'Taxi',
            '🛫' => 'Travel',
            '🏠' => 'Housing',
            '💡' => 'Utilities',
            '📄' => 'Bills',
            '📱' => 'Phone',
            '🌐' => 'Internet',
            '🏥' => 'Healthcare',
            '💊' => 'Medicine',
            '🧘' => 'Wellness',
            '🎬' => 'Entertainment',
            '🎮' => 'Gaming',
            '🎵' => 'Music',
            '🛍️' => 'Shopping',
            '👕' => 'Clothing',
            '🎁' => 'Gifts',
            '🐾' => 'Pets',
            '🎓' => 'Education',
            '📚' => 'Books',
            '🏋️' => 'Fitness',
            '🧾' => 'Admin',
            '💳' => 'Card payment',
            '🏦' => 'Banking',
            '💰' => 'Savings',
            '🧰' => 'Repairs',
            '🧼' => 'Household',
            '👶' => 'Children',
            '🧑‍💼' => 'Work',
            '📦' => 'Other',
        ];
    }

    public function render()
    {
        $activeCategories = $this->activeCategories;

        return view('livewire.mini-budget.categories', [
            'subtitle' => 'Manage spending categories and limits.',
            'activeCategories' => $activeCategories,
            'activeCount' => $activeCategories->count(),
            'archivedCount' => Category::query()->where('is_active', false)->count(),
            'totalShieldCents' => (int) $activeCategories->sum('budget_limit_cents'),
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function currentCycleRange(): array
    {
        $profile = UserProfile::query()->firstOrCreate(
            ['id' => 1],
            [
                'first_name' => 'User',
                'last_name' => '',
                'created_date' => CarbonImmutable::today()->toDateString(),
                'budget_start_day' => 1,
                'theme_key' => 'recovery_arcade',
            ],
        );
        $monthId = app(BudgetCycleResolver::class)->resolveCurrentMonthId(
            today: CarbonImmutable::today(),
            startDay: (int) $profile->budget_start_day,
        );
        [$startDate, $endDate] = app(BudgetCycleResolver::class)->resolveRange($monthId, (int) $profile->budget_start_day);

        return [$startDate->toDateString(), $endDate->toDateString()];
    }

    private function shieldStatusLabel(int $budgetLimitCents): string
    {
        return match (true) {
            $budgetLimitCents <= 0 => 'No shield',
            $budgetLimitCents >= 300000 => 'Heavy shield',
            $budgetLimitCents >= 100000 => 'Ready',
            default => 'Light shield',
        };
    }

    private function shieldTone(int $budgetLimitCents): string
    {
        return match (true) {
            $budgetLimitCents <= 0 => 'danger',
            $budgetLimitCents >= 300000 => 'primary',
            $budgetLimitCents >= 100000 => 'success',
            default => 'warning',
        };
    }

    private function loadoutAdvice(int $budgetLimitCents): string
    {
        return match (true) {
            $budgetLimitCents <= 0 => 'set a cap to activate this defense',
            $budgetLimitCents >= 300000 => 'high-cap category',
            $budgetLimitCents >= 100000 => 'active defense',
            default => 'tight cap, watch closely',
        };
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->name = '';
        $this->icon = '📦';
        $this->color = '#38bdf8';
        $this->budgetLimit = '';
    }
}
