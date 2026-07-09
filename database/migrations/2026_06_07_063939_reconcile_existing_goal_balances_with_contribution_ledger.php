<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('goals')
            ->orderBy('id')
            ->each(function (object $goal): void {
                $recordedCents = (int) DB::table('goal_contributions')
                    ->where('goal_id', $goal->id)
                    ->sum('amount_cents');
                $unrecordedCents = max(0, (int) $goal->current_amount_cents - $recordedCents);

                if ($unrecordedCents === 0) {
                    return;
                }

                $createdAt = $goal->created_at !== null
                    ? CarbonImmutable::parse($goal->created_at)
                    : CarbonImmutable::now();

                DB::table('goal_contributions')->insert([
                    'goal_id' => $goal->id,
                    'amount_cents' => $unrecordedCents,
                    'contribution_date' => $createdAt->toDateString(),
                    'source_type' => 'ADJUSTMENT',
                    'linked_extra_income_id' => null,
                    'notes' => 'Opening balance migrated into the contribution ledger.',
                    'created_at' => $createdAt,
                    'updated_at' => CarbonImmutable::now(),
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('goal_contributions')
            ->where('source_type', 'ADJUSTMENT')
            ->where('notes', 'Opening balance migrated into the contribution ledger.')
            ->delete();
    }
};
