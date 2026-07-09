<?php

namespace App\Actions\MiniBudget;

use App\Models\Asset;
use App\Models\Debt;
use App\Models\NetWorthSnapshot;

class BuildNetWorthSummary
{
    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $totalAssetsCents = (int) Asset::query()
            ->where('is_active', true)
            ->sum('current_value_cents');
        $totalDebtsCents = (int) Debt::query()
            ->whereNull('closed_date')
            ->sum('current_balance_cents');
        $latestSnapshot = NetWorthSnapshot::query()
            ->with('items')
            ->orderByDesc('snapshot_date')
            ->orderByDesc('id')
            ->first();
        $previousSnapshot = $latestSnapshot === null
            ? null
            : NetWorthSnapshot::query()
                ->with('items')
                ->where(function ($query) use ($latestSnapshot): void {
                    $query
                        ->where('snapshot_date', '<', $latestSnapshot->snapshot_date)
                        ->orWhere(function ($query) use ($latestSnapshot): void {
                            $query
                                ->whereDate('snapshot_date', $latestSnapshot->snapshot_date)
                                ->where('id', '<', $latestSnapshot->id);
                        });
                })
                ->orderByDesc('snapshot_date')
                ->orderByDesc('id')
                ->first();
        $movementCents = $latestSnapshot !== null && $previousSnapshot !== null
            ? (int) $latestSnapshot->net_worth_cents - (int) $previousSnapshot->net_worth_cents
            : null;
        $assetMovementCents = $latestSnapshot !== null && $previousSnapshot !== null
            ? (int) $latestSnapshot->total_assets_cents - (int) $previousSnapshot->total_assets_cents
            : null;
        $debtMovementCents = $latestSnapshot !== null && $previousSnapshot !== null
            ? (int) $previousSnapshot->total_debts_cents - (int) $latestSnapshot->total_debts_cents
            : null;

        return [
            'total_assets_cents' => $totalAssetsCents,
            'total_debts_cents' => $totalDebtsCents,
            'net_worth_cents' => $totalAssetsCents - $totalDebtsCents,
            'asset_count' => Asset::query()->where('is_active', true)->count(),
            'snapshot_count' => NetWorthSnapshot::query()->count(),
            'latest_snapshot' => $latestSnapshot,
            'previous_snapshot' => $previousSnapshot,
            'movement_cents' => $movementCents,
            'asset_movement_cents' => $assetMovementCents,
            'debt_movement_cents' => $debtMovementCents,
            'guidance' => $this->guidance(
                $totalAssetsCents,
                $totalDebtsCents,
                $latestSnapshot,
                $previousSnapshot,
                $movementCents,
            ),
        ];
    }

    private function guidance(
        int $totalAssetsCents,
        int $totalDebtsCents,
        ?NetWorthSnapshot $latestSnapshot,
        ?NetWorthSnapshot $previousSnapshot,
        ?int $movementCents,
    ): string {
        return match (true) {
            $totalAssetsCents === 0 && $totalDebtsCents === 0 => 'Add an asset or debt to see the complete recovery picture.',
            $latestSnapshot === null => 'Create the first snapshot to start measuring long-term movement.',
            $previousSnapshot === null => 'The first snapshot is saved. The next one will reveal movement.',
            $movementCents > 0 => 'Your position improved since the previous snapshot. That is real recovery movement.',
            $movementCents < 0 => 'Your position moved backward. The snapshot gives you a clear recovery baseline.',
            default => 'Your position stayed level. Small asset growth or debt reduction can move it forward.',
        };
    }
}
