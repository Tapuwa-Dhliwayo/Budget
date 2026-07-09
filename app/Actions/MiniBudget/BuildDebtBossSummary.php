<?php

namespace App\Actions\MiniBudget;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BuildDebtBossSummary
{
    public function __construct(
        public BudgetCycleResolver $budgetCycleResolver,
    ) {
    }

    /**
     * @return array{
     *     debts: Collection<int, array<string, mixed>>,
     *     summary: array<string, mixed>
     * }
     */
    public function handle(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $startDay = (int) (UserProfile::query()->find(1)?->budget_start_day ?? 1);
        $cycle = $this->budgetCycleResolver->resolveCurrentCycle($today, $startDay);
        $cycleStart = $cycle['start']->toDateString();
        $cycleEnd = $cycle['end']->toDateString();

        $debts = Debt::query()
            ->withCount('payments')
            ->orderByRaw('closed_date IS NOT NULL')
            ->orderByDesc('current_balance_cents')
            ->orderBy('name')
            ->get();

        $monthlyPayments = DebtPayment::query()
            ->whereBetween('paid_on', [$cycleStart, $cycleEnd])
            ->get();

        $strongestAttack = DebtPayment::query()
            ->with('debt:id,name')
            ->whereBetween('paid_on', [$cycleStart, $cycleEnd])
            ->whereIn('payment_type', [DebtPaymentType::Extra->value, DebtPaymentType::Settlement->value])
            ->orderByDesc('amount_cents')
            ->first();

        return [
            'debts' => $debts->map(fn (Debt $debt): array => $this->toBoss($debt)),
            'summary' => [
                'month_id' => $cycle['month_id'],
                'cycle_start' => $cycleStart,
                'cycle_end' => $cycleEnd,
                'total_starting_balance_cents' => (int) $debts->sum('starting_balance_cents'),
                'total_current_balance_cents' => (int) $debts->sum('current_balance_cents'),
                'total_damage_dealt_cents' => (int) $debts->sum(fn (Debt $debt): int => max(0, (int) $debt->starting_balance_cents - (int) $debt->current_balance_cents)),
                'minimum_payments_cents' => $this->sumPayments($monthlyPayments, [DebtPaymentType::Minimum]),
                'extra_payments_cents' => $this->sumPayments($monthlyPayments, [DebtPaymentType::Extra, DebtPaymentType::Settlement]),
                'interest_and_fees_cents' => $this->sumPayments($monthlyPayments, [DebtPaymentType::Interest, DebtPaymentType::Fee]),
                'net_damage_cents' => $this->sumPayments($monthlyPayments, [DebtPaymentType::Minimum, DebtPaymentType::Extra, DebtPaymentType::Settlement])
                    - $this->sumPayments($monthlyPayments, [DebtPaymentType::Interest, DebtPaymentType::Fee]),
                'strongest_attack' => $strongestAttack === null ? null : [
                    'debt_name' => $strongestAttack->debt?->name ?? 'Unknown debt',
                    'amount_cents' => (int) $strongestAttack->amount_cents,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toBoss(Debt $debt): array
    {
        $startingBalanceCents = (int) $debt->starting_balance_cents;
        $currentBalanceCents = (int) $debt->current_balance_cents;
        $damageDealtCents = max(0, $startingBalanceCents - $currentBalanceCents);
        $progressPercentage = $startingBalanceCents > 0
            ? min(100, max(0, round(($damageDealtCents / $startingBalanceCents) * 100, 1)))
            : 100.0;

        return [
            'id' => $debt->id,
            'name' => $debt->name,
            'debt_type_label' => $this->debtTypeLabel($debt->debt_type),
            'strategy_label' => $this->strategyLabel($debt->strategy),
            'starting_balance_cents' => $startingBalanceCents,
            'current_balance_cents' => $currentBalanceCents,
            'damage_dealt_cents' => $damageDealtCents,
            'progress_percentage' => $progressPercentage,
            'minimum_payment_cents' => (int) $debt->minimum_payment_cents,
            'committed_payment_cents' => $debt->committed_payment_cents !== null ? (int) $debt->committed_payment_cents : null,
            'payment_due_day' => (int) $debt->payment_due_day,
            'interest_rate_basis_points' => (int) $debt->interest_rate_basis_points,
            'payments_count' => (int) $debt->payments_count,
            'projection_label' => $this->projectionLabel($debt),
            'warning_label' => $this->warningLabel($debt),
            'status_label' => $this->statusLabel($debt),
            'status_tone' => $this->statusTone($debt),
            'closed_date' => $debt->closed_date,
        ];
    }

    /**
     * @param  Collection<int, DebtPayment>  $payments
     * @param  array<int, DebtPaymentType>  $types
     */
    private function sumPayments(Collection $payments, array $types): int
    {
        return (int) $payments
            ->filter(fn (DebtPayment $payment): bool => in_array($payment->payment_type, $types, true))
            ->sum('amount_cents');
    }

    private function projectionLabel(Debt $debt): string
    {
        $currentBalanceCents = (int) $debt->current_balance_cents;
        $committedCents = $debt->committed_payment_cents !== null ? (int) $debt->committed_payment_cents : 0;
        $effectiveCents = $committedCents > 0 ? $committedCents : (int) $debt->minimum_payment_cents;

        if ($effectiveCents <= 0 || $currentBalanceCents <= 0) {
            return $currentBalanceCents <= 0
                ? 'Boss defeated. Keep the record for history.'
                : 'Add a monthly payment to estimate defeat timing.';
        }

        $months = (int) ceil($currentBalanceCents / $effectiveCents);
        $prefix = $committedCents > 0 ? 'At your committed payment rate' : 'At this payment rate';

        if ($months <= 1) {
            return "{$prefix}, this debt may be defeated within a month.";
        }

        return "{$prefix}, this debt may be defeated in about {$months} months.";
    }

    private function warningLabel(Debt $debt): ?string
    {
        if ($debt->is_under_debt_review && $debt->interest_still_applies) {
            return 'Debt review is active. Check whether interest or fees are still being added.';
        }

        if ((int) $debt->minimum_payment_cents <= 0 && (int) $debt->current_balance_cents > 0) {
            return 'Add a minimum payment so Mini Budget can estimate defeat timing.';
        }

        if ((int) $debt->interest_rate_basis_points >= 2000) {
            return 'High interest is adding pressure. Consider making this boss a higher priority.';
        }

        return null;
    }

    private function statusLabel(Debt $debt): string
    {
        return match (true) {
            (int) $debt->current_balance_cents <= 0 => 'Defeated',
            $debt->is_under_debt_review => 'Review',
            (int) $debt->interest_rate_basis_points >= 2000 => 'High threat',
            default => 'Active',
        };
    }

    private function statusTone(Debt $debt): string
    {
        return match (true) {
            (int) $debt->current_balance_cents <= 0 => 'success',
            $debt->is_under_debt_review || (int) $debt->interest_rate_basis_points >= 2000 => 'danger',
            default => 'primary',
        };
    }

    private function debtTypeLabel(DebtType $type): string
    {
        return match ($type) {
            DebtType::CreditCard => 'Credit card',
            DebtType::PersonalLoan => 'Personal loan',
            DebtType::StoreAccount => 'Store account',
            DebtType::VehicleFinance => 'Vehicle finance',
            DebtType::Mortgage => 'Mortgage',
            DebtType::FamilyFriend => 'Family or friend',
            DebtType::DebtReview => 'Debt review',
            DebtType::Other => 'Other',
        };
    }

    private function strategyLabel(DebtStrategy $strategy): string
    {
        return match ($strategy) {
            DebtStrategy::Snowball => 'Snowball',
            DebtStrategy::Avalanche => 'Avalanche',
            DebtStrategy::Hybrid => 'Hybrid',
        };
    }
}
