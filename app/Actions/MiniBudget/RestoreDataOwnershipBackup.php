<?php

namespace App\Actions\MiniBudget;

use App\Models\AppBackupMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RestoreDataOwnershipBackup
{
    public function __construct(
        public ValidateDataOwnershipBackup $validateDataOwnershipBackup,
        public RebuildGamificationProfile $rebuildGamificationProfile,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(string $json): array
    {
        $validated = $this->validateDataOwnershipBackup->handle($json);
        $tables = $validated['payload']['tables'];
        $deleteOrder = array_reverse(ValidateDataOwnershipBackup::TABLES);

        DB::transaction(function () use ($deleteOrder, $tables): void {
            foreach ($deleteOrder as $table) {
                DB::table($table)->delete();
            }

            foreach (ValidateDataOwnershipBackup::TABLES as $table) {
                if ($tables[$table] !== []) {
                    DB::table($table)->insert($tables[$table]);
                }
            }
        });

        $this->rebuildGamificationProfile->handle();
        AppBackupMetadata::query()->updateOrCreate(
            ['id' => 1],
            [
                'format_version' => $validated['preview']['format_version'],
                'checksum' => $validated['preview']['checksum'],
                'record_count' => $validated['preview']['total_records'],
                'verified_at' => CarbonImmutable::now(),
            ],
        );

        return $validated['preview'];
    }
}
