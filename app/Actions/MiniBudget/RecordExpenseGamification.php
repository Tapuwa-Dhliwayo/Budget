<?php

namespace App\Actions\MiniBudget;

use App\Models\Enums\RecoveryXpEventType;

class RecordExpenseGamification
{
    public function __construct(
        public RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ) {
    }

    public function handle(string $expenseDate, ?int $relatedId = null): void
    {
        $this->recordRecoveryXpEvent->handle(
            eventType: RecoveryXpEventType::LogExpense,
            occurredOn: $expenseDate,
            sourceType: 'expense',
            sourceId: $relatedId,
            message: 'You logged honestly. Recovery XP earned.',
        );
    }

    public function forget(int $expenseId): void
    {
        $this->recordRecoveryXpEvent->forget(
            RecoveryXpEventType::LogExpense,
            'expense',
            $expenseId,
        );
    }
}
