<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildDebtBossSummary;
use App\Actions\MiniBudget\Money;
use App\Actions\MiniBudget\RecordDebtPayment;
use App\Models\Debt;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Debt Bosses')]
class Debts extends Component
{
    public bool $showDebtEditor = false;

    public bool $showPaymentEditor = false;

    public ?int $editingDebtId = null;

    public string $name = '';

    public string $debtType = 'CREDIT_CARD';

    public string $startingBalance = '';

    public string $interestRate = '';

    public string $minimumPayment = '';

    public string $committedPayment = '';

    public int $paymentDueDay = 1;

    public bool $isUnderDebtReview = false;

    public bool $interestStillApplies = true;

    public string $strategy = 'HYBRID';

    public string $notes = '';

    public ?int $paymentDebtId = null;

    public int $paymentDebtMinimumCents = 0;

    public string $paymentAmount = '';

    public string $paymentType = 'MINIMUM';

    public string $paidOn = '';

    public string $paymentNotes = '';

    public function mount(): void
    {
        $this->paidOn = CarbonImmutable::today()->toDateString();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->resetDebtForm();
        $this->showDebtEditor = true;
    }

    public function openEditModal(int $debtId): void
    {
        $this->resetValidation();
        $this->resetDebtForm();

        $debt = Debt::query()->findOrFail($debtId);

        $this->editingDebtId = $debt->id;
        $this->name = $debt->name;
        $this->debtType = $debt->debt_type->value;
        $this->startingBalance = $this->formatAmountForInput((int) $debt->starting_balance_cents);
        $this->interestRate = rtrim(rtrim(number_format($debt->interest_rate_basis_points / 100, 2, '.', ''), '0'), '.');
        $this->minimumPayment = $this->formatAmountForInput((int) $debt->minimum_payment_cents);
        $this->committedPayment = $debt->committed_payment_cents !== null
            ? $this->formatAmountForInput((int) $debt->committed_payment_cents)
            : '';
        $this->paymentDueDay = (int) $debt->payment_due_day;
        $this->isUnderDebtReview = (bool) $debt->is_under_debt_review;
        $this->interestStillApplies = (bool) $debt->interest_still_applies;
        $this->strategy = $debt->strategy->value;
        $this->notes = (string) $debt->notes;
        $this->showDebtEditor = true;
    }

    public function saveDebt(): void
    {
        $this->interestRate = trim($this->interestRate) === '' ? '0' : trim($this->interestRate);
        $this->minimumPayment = trim($this->minimumPayment) === '' ? '0' : trim($this->minimumPayment);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'debtType' => ['required', Rule::in(array_column(DebtType::cases(), 'value'))],
            'startingBalance' => ['required', 'numeric', 'min:0'],
            'interestRate' => ['required', 'numeric', 'min:0', 'max:200'],
            'minimumPayment' => ['required', 'numeric', 'min:0'],
            'committedPayment' => ['nullable', 'numeric', 'min:0'],
            'paymentDueDay' => ['required', 'integer', 'min:1', 'max:31'],
            'isUnderDebtReview' => ['bool'],
            'interestStillApplies' => ['bool'],
            'strategy' => ['required', Rule::in(array_column(DebtStrategy::cases(), 'value'))],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $startingBalanceCents = app(Money::class)->toCents($validated['startingBalance']);
        $interestRateBasisPoints = (int) round(((float) $validated['interestRate']) * 100);
        $minimumPaymentCents = app(Money::class)->toCents($validated['minimumPayment']);
        $committedPaymentCents = filled($validated['committedPayment'])
            ? app(Money::class)->toCents($validated['committedPayment'])
            : null;

        $sharedFields = [
            'name' => trim($validated['name']),
            'debt_type' => $validated['debtType'],
            'starting_balance_cents' => $startingBalanceCents,
            'interest_rate_basis_points' => $interestRateBasisPoints,
            'minimum_payment_cents' => $minimumPaymentCents,
            'committed_payment_cents' => $committedPaymentCents,
            'payment_due_day' => $validated['paymentDueDay'],
            'is_under_debt_review' => $validated['isUnderDebtReview'],
            'interest_still_applies' => $validated['interestStillApplies'],
            'strategy' => $validated['strategy'],
            'notes' => trim((string) ($validated['notes'] ?? '')),
        ];

        if ($this->editingDebtId !== null) {
            Debt::query()->findOrFail($this->editingDebtId)->update($sharedFields);
            Flux::toast(variant: 'success', text: 'Debt boss updated.');
        } else {
            Debt::query()->create(array_merge($sharedFields, [
                'current_balance_cents' => $startingBalanceCents,
                'created_date' => CarbonImmutable::today()->toDateString(),
            ]));
            Flux::toast(variant: 'success', text: 'Debt boss added.');
        }

        $this->showDebtEditor = false;
        $this->resetDebtForm();
    }

    public function openPaymentModal(int $debtId, string $defaultType = 'MINIMUM'): void
    {
        $debt = Debt::query()->findOrFail($debtId);
        $paymentType = DebtPaymentType::tryFrom($defaultType) ?? DebtPaymentType::Minimum;

        $minimumCents = (int) $debt->minimum_payment_cents;
        $committedCents = (int) ($debt->committed_payment_cents ?? 0);
        $prefillCents = $committedCents > 0 ? $committedCents : $minimumCents;

        $this->resetValidation();
        $this->paymentDebtId = $debt->id;
        $this->paymentDebtMinimumCents = $minimumCents;
        $this->paymentType = $paymentType->value;
        $this->paymentAmount = $paymentType === DebtPaymentType::Minimum && $prefillCents > 0
            ? $this->formatAmountForInput($prefillCents)
            : '';
        $this->paidOn = CarbonImmutable::today()->toDateString();
        $this->paymentNotes = '';
        $this->showPaymentEditor = true;
    }

    public function recordPayment(RecordDebtPayment $recordDebtPayment): void
    {
        $validated = $this->validate([
            'paymentDebtId' => ['required', 'integer', 'exists:debts,id'],
            'paymentAmount' => ['required', 'numeric', 'min:0.01'],
            'paymentType' => ['required', Rule::in(array_column(DebtPaymentType::cases(), 'value'))],
            'paidOn' => ['required', 'date'],
            'paymentNotes' => ['nullable', 'string', 'max:500'],
        ]);

        $debt = Debt::query()->findOrFail($validated['paymentDebtId']);
        $amountCents = app(Money::class)->toCents($validated['paymentAmount']);
        $paymentType = DebtPaymentType::from($validated['paymentType']);
        $minimumCents = (int) $debt->minimum_payment_cents;
        $notes = (string) ($validated['paymentNotes'] ?? '');
        $paidOn = $validated['paidOn'];

        if ($paymentType === DebtPaymentType::Minimum && $minimumCents > 0 && $amountCents > $minimumCents) {
            DB::transaction(function () use ($recordDebtPayment, $debt, $amountCents, $minimumCents, $paidOn, $notes): void {
                $recordDebtPayment->handle($debt, $minimumCents, $paidOn, DebtPaymentType::Minimum, $notes);
                $debt->refresh();
                if ((int) $debt->current_balance_cents > 0) {
                    $recordDebtPayment->handle($debt, $amountCents - $minimumCents, $paidOn, DebtPaymentType::Extra, $notes);
                }
            });
        } else {
            $recordDebtPayment->handle(
                debt: $debt,
                amountCents: $amountCents,
                paidOn: $paidOn,
                paymentType: $paymentType,
                notes: $notes,
            );
        }

        $this->showPaymentEditor = false;
        $this->resetPaymentForm();

        Flux::toast(variant: 'success', text: 'Debt action recorded.');
    }

    public function formatMoney(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);
        $prefix = $amount < 0 ? '-R' : 'R';

        return $prefix.number_format(abs($amount), 2, '.', ',');
    }

    public function formatPercentFromBasisPoints(int $basisPoints): string
    {
        $percent = $basisPoints / 100;

        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.').'%';
    }

    /**
     * @return array<string, string>
     */
    public function debtTypeOptions(): array
    {
        return [
            DebtType::CreditCard->value => 'Credit card',
            DebtType::PersonalLoan->value => 'Personal loan',
            DebtType::StoreAccount->value => 'Store account',
            DebtType::VehicleFinance->value => 'Vehicle finance',
            DebtType::Mortgage->value => 'Mortgage',
            DebtType::FamilyFriend->value => 'Family or friend',
            DebtType::DebtReview->value => 'Debt review',
            DebtType::Other->value => 'Other',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function strategyOptions(): array
    {
        return [
            DebtStrategy::Hybrid->value => 'Hybrid',
            DebtStrategy::Snowball->value => 'Snowball',
            DebtStrategy::Avalanche->value => 'Avalanche',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function paymentTypeOptions(): array
    {
        return [
            DebtPaymentType::Minimum->value => 'Minimum payment',
            DebtPaymentType::Extra->value => 'Extra attack',
            DebtPaymentType::Settlement->value => 'Settlement',
            DebtPaymentType::Interest->value => 'Interest regen',
            DebtPaymentType::Fee->value => 'Fee regen',
            DebtPaymentType::Adjustment->value => 'History adjustment',
        ];
    }

    public function render()
    {
        $battle = app(BuildDebtBossSummary::class)->handle();

        return view('livewire.mini-budget.debts', [
            'subtitle' => 'Track long fights clearly so each payment feels like real damage.',
            'debts' => $battle['debts'],
            'summary' => $battle['summary'],
        ]);
    }

    private function formatAmountForInput(int $amountCents): string
    {
        $amount = app(Money::class)->fromCents($amountCents);

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }

    private function resetDebtForm(): void
    {
        $this->editingDebtId = null;
        $this->name = '';
        $this->debtType = DebtType::CreditCard->value;
        $this->startingBalance = '';
        $this->interestRate = '';
        $this->minimumPayment = '';
        $this->committedPayment = '';
        $this->paymentDueDay = 1;
        $this->isUnderDebtReview = false;
        $this->interestStillApplies = true;
        $this->strategy = DebtStrategy::Hybrid->value;
        $this->notes = '';
    }

    private function resetPaymentForm(): void
    {
        $this->paymentDebtId = null;
        $this->paymentDebtMinimumCents = 0;
        $this->paymentAmount = '';
        $this->paymentType = DebtPaymentType::Minimum->value;
        $this->paidOn = CarbonImmutable::today()->toDateString();
        $this->paymentNotes = '';
    }
}
