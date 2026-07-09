<?php

namespace App\Actions\MiniBudget;

use App\Models\Asset;
use App\Models\Debt;
use App\Models\NetWorthSnapshot;
use App\Models\Enums\RecoveryXpEventType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordNetWorthSnapshot
{
    public function __construct(
        public RecordRecoveryXpEvent $recordRecoveryXpEvent,
    ) {
    }

    public function handle(
        CarbonImmutable|string $snapshotDate,
        string $notes = '',
        ?CarbonImmutable $today = null,
    ): NetWorthSnapshot {
        $snapshotDate = $snapshotDate instanceof CarbonImmutable
            ? $snapshotDate
            : CarbonImmutable::parse($snapshotDate);
        $today ??= CarbonImmutable::today();

        if (! $snapshotDate->isSameDay($today)) {
            throw new InvalidArgumentException('Net worth snapshots must use today\'s date.');
        }

        return DB::transaction(function () use ($snapshotDate, $notes): NetWorthSnapshot {
            $assets = Asset::query()->where('is_active', true)->orderBy('id')->lockForUpdate()->get();
            $debts = Debt::query()->whereNull('closed_date')->orderBy('id')->lockForUpdate()->get();
            $totalAssetsCents = (int) $assets->sum('current_value_cents');
            $totalDebtsCents = (int) $debts->sum('current_balance_cents');
            $snapshot = NetWorthSnapshot::query()->create([
                'snapshot_date' => $snapshotDate->toDateString(),
                'total_assets_cents' => $totalAssetsCents,
                'total_debts_cents' => $totalDebtsCents,
                'net_worth_cents' => $totalAssetsCents - $totalDebtsCents,
                'notes' => trim($notes),
            ]);

            $assetItems = $assets->map(fn (Asset $asset): array => [
                'item_type' => 'ASSET',
                'source_id' => $asset->id,
                'name' => $asset->name,
                'value_cents' => (int) $asset->current_value_cents,
            ]);
            $debtItems = $debts->map(fn (Debt $debt): array => [
                'item_type' => 'DEBT',
                'source_id' => $debt->id,
                'name' => $debt->name,
                'value_cents' => (int) $debt->current_balance_cents,
            ]);

            $snapshot->items()->createMany($assetItems->merge($debtItems)->all());

            $this->recordRecoveryXpEvent->handle(
                eventType: RecoveryXpEventType::NetWorthSnapshot,
                occurredOn: $snapshotDate,
                sourceType: 'net_worth_snapshot',
                sourceId: $snapshot->id,
                message: 'Net worth checkpoint saved. Recovery XP earned.',
            );
            $previousSnapshot = NetWorthSnapshot::query()
                ->whereKeyNot($snapshot->id)
                ->orderByDesc('snapshot_date')
                ->orderByDesc('id')
                ->first();

            if ($previousSnapshot !== null && (int) $snapshot->net_worth_cents > (int) $previousSnapshot->net_worth_cents) {
                $this->recordRecoveryXpEvent->handle(
                    eventType: RecoveryXpEventType::NetWorthImproved,
                    occurredOn: $snapshotDate,
                    sourceType: 'net_worth_snapshot',
                    sourceId: $snapshot->id,
                    message: 'Net worth improved. Recovery XP earned.',
                );
            }

            return $snapshot->load('items');
        });
    }
}
