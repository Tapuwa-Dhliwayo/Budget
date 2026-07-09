<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildDashboardSummary;
use App\Actions\MiniBudget\Money;
use App\Models\BudgetCycle;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public bool $showBudgetEditor = false;

    public string $startingFunds = '';

    public function mount(BuildDashboardSummary $buildDashboardSummary): void
    {
        $summary = $buildDashboardSummary->build();

        $this->startingFunds = $this->formatAmountForInput($summary['budget_cycle']['starting_funds_cents']);
    }

    #[Computed]
    public function summary(): array
    {
        return app(BuildDashboardSummary::class)->build();
    }

    public function openBudgetEditor(): void
    {
        $this->startingFunds = $this->formatAmountForInput($this->summary['budget_cycle']['starting_funds_cents']);
        $this->showBudgetEditor = true;
    }

    public function saveBudget(): void
    {
        $validated = $this->validate([
            'startingFunds' => ['required', 'numeric', 'min:0'],
        ]);
        $startingFundsCents = app(Money::class)->toCents($validated['startingFunds']);

        BudgetCycle::query()->updateOrCreate(
            ['month_id' => $this->summary['budget_cycle']['month_id']],
            [
                'start_date' => $this->summary['budget_cycle']['start_date'],
                'starting_funds_cents' => $startingFundsCents,
            ],
        );

        $this->showBudgetEditor = false;
        $this->startingFunds = $this->formatAmountForInput($startingFundsCents);

        Flux::toast(variant: 'success', text: 'Cycle budget updated.');
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    public function formatSignedMoney(int $amountCents): string
    {
        if ($amountCents > 0) {
            return '+'.$this->formatMoney($amountCents);
        }

        return $this->formatMoney($amountCents);
    }

    public function formatPercent(float $value): string
    {
        return number_format($value, 1).'%';
    }

    public function render()
    {
        return view('livewire.mini-budget.dashboard', [
            'subtitle' => 'Face the truth, protect the week, and keep recovery moving.',
        ]);
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }
}
