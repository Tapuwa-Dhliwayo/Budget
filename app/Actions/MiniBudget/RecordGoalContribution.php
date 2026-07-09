<?php

namespace App\Actions\MiniBudget;

use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\Enums\GoalContributionSourceType;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\RecoveryXpEventType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordGoalContribution
{
    public function __construct(
        public RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ) {
    }

    public function handle(
        Goal $goal,
        int $amountCents,
        CarbonImmutable|string $contributionDate,
        GoalContributionSourceType $sourceType,
        string $notes = '',
        ?int $linkedExtraIncomeId = null,
    ): GoalContribution {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('Goal contribution amount must be greater than zero.');
        }

        $contributionDate = $contributionDate instanceof CarbonImmutable
            ? $contributionDate
            : CarbonImmutable::parse($contributionDate);

        return DB::transaction(function () use ($goal, $amountCents, $contributionDate, $sourceType, $notes, $linkedExtraIncomeId): GoalContribution {
            $goal = Goal::query()->lockForUpdate()->findOrFail($goal->id);

            if ($goal->status !== GoalStatus::Active) {
                throw new InvalidArgumentException('Only active goals can receive contributions.');
            }

            $remainingAmountCents = max(
                0,
                (int) $goal->target_amount_cents - (int) $goal->current_amount_cents,
            );

            if ($remainingAmountCents === 0) {
                throw new InvalidArgumentException('Completed goals cannot receive contributions.');
            }

            $effectiveAmountCents = min($amountCents, $remainingAmountCents);
            $updatedAmountCents = (int) $goal->current_amount_cents + $effectiveAmountCents;

            $contribution = GoalContribution::query()->create([
                'goal_id' => $goal->id,
                'amount_cents' => $effectiveAmountCents,
                'contribution_date' => $contributionDate->toDateString(),
                'source_type' => $sourceType,
                'linked_extra_income_id' => $linkedExtraIncomeId,
                'notes' => trim($notes),
            ]);

            $goal->update([
                'current_amount_cents' => $updatedAmountCents,
                'status' => $updatedAmountCents >= (int) $goal->target_amount_cents
                    ? GoalStatus::Completed
                    : $goal->status,
                'completed_at' => $updatedAmountCents >= (int) $goal->target_amount_cents && $goal->completed_at === null
                    ? $contributionDate->toDateString()
                    : $goal->completed_at,
            ]);

            $this->recordRecoveryXpEvent->handle(
                eventType: RecoveryXpEventType::GoalContribution,
                occurredOn: $contributionDate,
                sourceType: 'goal_contribution',
                sourceId: $contribution->id,
                message: 'A goal moved forward. Recovery XP earned.',
            );

            if ($updatedAmountCents >= (int) $goal->target_amount_cents) {
                $this->recordRecoveryXpEvent->handle(
                    eventType: RecoveryXpEventType::CompleteGoal,
                    occurredOn: $contributionDate,
                    sourceType: 'goal',
                    sourceId: $goal->id,
                    message: 'Goal completed. Recovery XP earned.',
                );
            }

            return $contribution;
        });
    }
}
