<?php

namespace App\Actions\MiniBudget;

use App\Models\Debt;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Enums\ExtraIncomeType;
use App\Models\Enums\GoalContributionSourceType;
use App\Models\Enums\RecoveryXpEventType;
use App\Models\ExtraIncome;
use App\Models\Goal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordExtraIncome
{
    public function __construct(
        public RecordDebtPayment $recordDebtPayment,
        public RecordGoalContribution $recordGoalContribution,
        public RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ) {
    }

    /**
     * @param  list<array{allocation_type: ExtraIncomeAllocationType|string, amount_cents: int, linked_debt_id?: int|null, linked_goal_id?: int|null}>  $allocations
     */
    public function handle(
        string $source,
        ExtraIncomeType $incomeType,
        int $amountCents,
        CarbonImmutable|string $dateReceived,
        array $allocations,
        string $notes = '',
    ): ExtraIncome {
        if (trim($source) === '' || $amountCents <= 0) {
            throw new InvalidArgumentException('Extra income requires a source and positive amount.');
        }

        $dateReceived = $dateReceived instanceof CarbonImmutable
            ? $dateReceived
            : CarbonImmutable::parse($dateReceived);
        $requestedTotalCents = (int) collect($allocations)->sum('amount_cents');

        if ($requestedTotalCents > $amountCents) {
            throw new InvalidArgumentException('Extra income allocations cannot exceed the income amount.');
        }

        return DB::transaction(function () use ($source, $incomeType, $amountCents, $dateReceived, $allocations, $notes): ExtraIncome {
            $income = ExtraIncome::query()->create([
                'source' => trim($source),
                'income_type' => $incomeType,
                'amount_cents' => $amountCents,
                'date_received' => $dateReceived->toDateString(),
                'allocation_type' => ExtraIncomeAllocationType::Unallocated,
                'linked_debt_id' => null,
                'linked_goal_id' => null,
                'notes' => trim($notes),
            ]);
            $allocatedCents = 0;
            $effectiveAllocations = [];

            foreach ($allocations as $allocation) {
                $allocationType = $allocation['allocation_type'] instanceof ExtraIncomeAllocationType
                    ? $allocation['allocation_type']
                    : ExtraIncomeAllocationType::from($allocation['allocation_type']);
                $requestedAmountCents = (int) $allocation['amount_cents'];

                if ($requestedAmountCents <= 0 || $allocationType === ExtraIncomeAllocationType::Unallocated) {
                    continue;
                }

                $effectiveAllocations[] = $this->applyAllocation(
                    income: $income,
                    allocationType: $allocationType,
                    amountCents: $requestedAmountCents,
                    dateReceived: $dateReceived,
                    linkedDebtId: $allocation['linked_debt_id'] ?? null,
                    linkedGoalId: $allocation['linked_goal_id'] ?? null,
                );
                $allocatedCents += $effectiveAllocations[array_key_last($effectiveAllocations)]['amount_cents'];
            }

            if ($allocatedCents < $amountCents) {
                $effectiveAllocations[] = [
                    'allocation_type' => ExtraIncomeAllocationType::Unallocated,
                    'amount_cents' => $amountCents - $allocatedCents,
                    'linked_debt_id' => null,
                    'linked_goal_id' => null,
                    'debt_payment_id' => null,
                    'goal_contribution_id' => null,
                ];
            }

            $income->allocations()->createMany($effectiveAllocations);
            $primary = count($effectiveAllocations) === 1 ? $effectiveAllocations[0] : null;
            $income->update([
                'allocation_type' => $primary['allocation_type'] ?? ExtraIncomeAllocationType::Other,
                'linked_debt_id' => $primary['linked_debt_id'] ?? null,
                'linked_goal_id' => $primary['linked_goal_id'] ?? null,
            ]);
            $this->recordRecoveryXpEvent->handle(
                eventType: RecoveryXpEventType::LogExtraIncome,
                occurredOn: $dateReceived,
                sourceType: 'extra_income',
                sourceId: $income->id,
                message: 'Extra income logged before it disappeared into pressure.',
            );

            if (collect($effectiveAllocations)->contains(
                fn (array $allocation): bool => $allocation['allocation_type']->isRecovery()
                    && $allocation['amount_cents'] > 0,
            )) {
                $this->recordRecoveryXpEvent->handle(
                    eventType: RecoveryXpEventType::AllocateExtraToRecovery,
                    occurredOn: $dateReceived,
                    sourceType: 'extra_income',
                    sourceId: $income->id,
                    message: 'Extra income created real recovery movement.',
                );
            }

            return $income->load('allocations', 'allocations.debt', 'allocations.goal');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function applyAllocation(
        ExtraIncome $income,
        ExtraIncomeAllocationType $allocationType,
        int $amountCents,
        CarbonImmutable $dateReceived,
        ?int $linkedDebtId,
        ?int $linkedGoalId,
    ): array {
        $debtPayment = null;
        $goalContribution = null;

        if ($allocationType === ExtraIncomeAllocationType::DebtPayment) {
            if ($linkedDebtId === null) {
                throw new InvalidArgumentException('Debt allocations require an open debt.');
            }

            $debtPayment = $this->recordDebtPayment->handle(
                debt: Debt::query()->findOrFail($linkedDebtId),
                amountCents: $amountCents,
                paidOn: $dateReceived,
                paymentType: DebtPaymentType::Extra,
                notes: "Allocated from extra income: {$income->source}",
            );
            $amountCents = (int) $debtPayment->amount_cents;
        }

        if ($allocationType === ExtraIncomeAllocationType::GoalContribution) {
            if ($linkedGoalId === null) {
                throw new InvalidArgumentException('Goal allocations require an active goal.');
            }

            $goalContribution = $this->recordGoalContribution->handle(
                goal: Goal::query()->findOrFail($linkedGoalId),
                amountCents: $amountCents,
                contributionDate: $dateReceived,
                sourceType: GoalContributionSourceType::ExtraIncome,
                notes: "Allocated from extra income: {$income->source}",
                linkedExtraIncomeId: $income->id,
            );
            $amountCents = (int) $goalContribution->amount_cents;
        }

        return [
            'allocation_type' => $allocationType,
            'amount_cents' => $amountCents,
            'linked_debt_id' => $debtPayment?->debt_id,
            'linked_goal_id' => $goalContribution?->goal_id,
            'debt_payment_id' => $debtPayment?->id,
            'goal_contribution_id' => $goalContribution?->id,
        ];
    }
}
