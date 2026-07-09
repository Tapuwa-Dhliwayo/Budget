<?php

namespace App\Actions\MiniBudget;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\RecoveryXpEventType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordDebtPayment
{
    public function __construct(
        public RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ) {
    }

    public function handle(
        Debt $debt,
        int $amountCents,
        CarbonImmutable|string $paidOn,
        DebtPaymentType $paymentType,
        string $notes = '',
    ): DebtPayment {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('Debt payment amount must be greater than zero.');
        }

        $paidOn = $paidOn instanceof CarbonImmutable
            ? $paidOn
            : CarbonImmutable::parse($paidOn);

        return DB::transaction(function () use ($debt, $amountCents, $paidOn, $paymentType, $notes): DebtPayment {
            $debt = Debt::query()->lockForUpdate()->findOrFail($debt->id);

            if ($debt->closed_date !== null || (int) $debt->current_balance_cents <= 0) {
                throw new InvalidArgumentException('Closed debts cannot receive new actions.');
            }

            $effectiveAmountCents = match ($paymentType) {
                DebtPaymentType::Minimum, DebtPaymentType::Extra, DebtPaymentType::Settlement => min(
                    $amountCents,
                    (int) $debt->current_balance_cents,
                ),
                default => $amountCents,
            };
            $balanceChangeCents = match ($paymentType) {
                DebtPaymentType::Interest, DebtPaymentType::Fee => $effectiveAmountCents,
                DebtPaymentType::Adjustment => 0,
                DebtPaymentType::Minimum, DebtPaymentType::Extra, DebtPaymentType::Settlement => -$effectiveAmountCents,
            };
            $updatedBalanceCents = max(0, (int) $debt->current_balance_cents + $balanceChangeCents);

            $payment = DebtPayment::query()->create([
                'debt_id' => $debt->id,
                'amount_cents' => $effectiveAmountCents,
                'paid_on' => $paidOn->toDateString(),
                'payment_type' => $paymentType,
                'notes' => trim($notes),
            ]);

            $debt->update([
                'current_balance_cents' => $updatedBalanceCents,
                'closed_date' => $updatedBalanceCents === 0 && $debt->closed_date === null
                    ? $paidOn->toDateString()
                    : $debt->closed_date,
            ]);

            if (in_array($paymentType, [
                DebtPaymentType::Minimum,
                DebtPaymentType::Extra,
                DebtPaymentType::Settlement,
            ], true)) {
                $this->recordRecoveryXpEvent->handle(
                    eventType: $paymentType === DebtPaymentType::Minimum
                        ? RecoveryXpEventType::DebtPayment
                        : RecoveryXpEventType::ExtraDebtPayment,
                    occurredOn: $paidOn,
                    sourceType: 'debt_payment',
                    sourceId: $payment->id,
                    message: 'Debt balance reduced. Recovery XP earned.',
                );
            }

            if ($updatedBalanceCents === 0) {
                $this->recordRecoveryXpEvent->handle(
                    eventType: RecoveryXpEventType::DebtDefeated,
                    occurredOn: $paidOn,
                    sourceType: 'debt',
                    sourceId: $debt->id,
                    message: 'Debt defeated. One less weight on your future.',
                );
            }

            return $payment;
        });
    }
}
