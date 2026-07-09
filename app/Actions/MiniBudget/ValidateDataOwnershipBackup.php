<?php

namespace App\Actions\MiniBudget;

use App\Models\Enums\AssetType;
use App\Models\Enums\DebtPaymentType;
use App\Models\Enums\DebtStrategy;
use App\Models\Enums\DebtType;
use App\Models\Enums\ExtraIncomeAllocationType;
use App\Models\Enums\ExtraIncomeType;
use App\Models\Enums\GoalContributionSourceType;
use App\Models\Enums\GoalHealthClassification;
use App\Models\Enums\GoalPriority;
use App\Models\Enums\GoalStatus;
use App\Models\Enums\GoalType;
use App\Models\Enums\RecoveryXpEventType;
use InvalidArgumentException;

class ValidateDataOwnershipBackup
{
    /**
     * @var list<string>
     */
    public const TABLES = [
        'user_profile',
        'budget_cycles',
        'categories',
        'debts',
        'goals',
        'assets',
        'weekly_allowances',
        'weekly_category_allowances',
        'weekly_recovery_actions',
        'weekly_reviews',
        'expenses',
        'debt_payments',
        'extra_incomes',
        'goal_contributions',
        'extra_income_allocations',
        'net_worth_snapshots',
        'net_worth_snapshot_items',
        'gamification_events',
        'gamification_profiles',
    ];

    public function __construct(
        public BuildDataOwnershipExport $buildDataOwnershipExport,
    ) {
    }

    /**
     * @return array{payload: array<string, mixed>, preview: array<string, mixed>}
     */
    public function handle(string $json): array
    {
        try {
            $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException('The backup file is not valid JSON.', previous: $exception);
        }

        if (! is_array($payload)) {
            throw new InvalidArgumentException('The backup payload must be a JSON object.');
        }

        if (($payload['schema']['name'] ?? null) !== BuildDataOwnershipExport::FORMAT_NAME) {
            throw new InvalidArgumentException('This file is not a Mini Budget backup.');
        }

        if (($payload['schema']['version'] ?? null) !== BuildDataOwnershipExport::FORMAT_VERSION) {
            throw new InvalidArgumentException('This backup version is not supported.');
        }

        $tables = $payload['tables'] ?? null;
        $rowCounts = $payload['manifest']['row_counts'] ?? null;

        if (! is_array($tables) || ! is_array($rowCounts)) {
            throw new InvalidArgumentException('The backup table manifest is missing.');
        }

        foreach (self::TABLES as $table) {
            if (! array_key_exists($table, $tables) || ! is_array($tables[$table])) {
                throw new InvalidArgumentException("The backup is missing the {$table} table.");
            }

            if (($rowCounts[$table] ?? null) !== count($tables[$table])) {
                throw new InvalidArgumentException("The {$table} row count does not match the manifest.");
            }

            foreach ($tables[$table] as $row) {
                if (! is_array($row)) {
                    throw new InvalidArgumentException("The {$table} table contains an invalid row.");
                }
            }
        }

        $expectedChecksum = hash(
            'sha256',
            $this->buildDataOwnershipExport->canonicalTablesJson($tables),
        );

        if (! hash_equals($expectedChecksum, (string) ($payload['checksum'] ?? ''))) {
            throw new InvalidArgumentException('The backup checksum is invalid.');
        }

        $this->validateReferences($tables);
        $this->validateEnums($tables);
        $totalRecords = array_sum(array_map('count', $tables));

        if (($payload['manifest']['total_records'] ?? null) !== $totalRecords) {
            throw new InvalidArgumentException('The backup total record count is invalid.');
        }

        return [
            'payload' => $payload,
            'preview' => [
                'format_version' => BuildDataOwnershipExport::FORMAT_VERSION,
                'exported_at' => (string) ($payload['schema']['exported_at'] ?? ''),
                'checksum' => $expectedChecksum,
                'total_records' => $totalRecords,
                'row_counts' => $rowCounts,
            ],
        ];
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    private function validateReferences(array $tables): void
    {
        $this->assertReferences($tables['expenses'], 'category_id', $tables['categories'], 'id', 'expense category');
        $this->assertReferences($tables['weekly_category_allowances'], 'category_id', $tables['categories'], 'id', 'weekly category');
        $this->assertReferences($tables['debt_payments'], 'debt_id', $tables['debts'], 'id', 'debt payment');
        $this->assertReferences($tables['goal_contributions'], 'goal_id', $tables['goals'], 'id', 'goal contribution');
        $this->assertReferences($tables['net_worth_snapshot_items'], 'net_worth_snapshot_id', $tables['net_worth_snapshots'], 'id', 'snapshot item');
        $this->assertReferences($tables['extra_income_allocations'], 'extra_income_id', $tables['extra_incomes'], 'id', 'extra-income allocation');
        $this->assertReferences($tables['extra_income_allocations'], 'linked_debt_id', $tables['debts'], 'id', 'allocation debt', true);
        $this->assertReferences($tables['extra_income_allocations'], 'linked_goal_id', $tables['goals'], 'id', 'allocation goal', true);
        $this->assertReferences($tables['extra_incomes'], 'linked_debt_id', $tables['debts'], 'id', 'extra-income debt', true);
        $this->assertReferences($tables['extra_incomes'], 'linked_goal_id', $tables['goals'], 'id', 'extra-income goal', true);
        $this->assertReferences($tables['goal_contributions'], 'linked_extra_income_id', $tables['extra_incomes'], 'id', 'goal contribution income', true);
        $this->assertReferences($tables['extra_income_allocations'], 'debt_payment_id', $tables['debt_payments'], 'id', 'allocation payment', true);
        $this->assertReferences($tables['extra_income_allocations'], 'goal_contribution_id', $tables['goal_contributions'], 'id', 'allocation contribution', true);
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    private function validateEnums(array $tables): void
    {
        $this->assertEnum($tables['assets'], 'asset_type', AssetType::cases(), 'asset type');
        $this->assertEnum($tables['debts'], 'debt_type', DebtType::cases(), 'debt type');
        $this->assertEnum($tables['debts'], 'strategy', DebtStrategy::cases(), 'debt strategy');
        $this->assertEnum($tables['debt_payments'], 'payment_type', DebtPaymentType::cases(), 'debt payment type');
        $this->assertEnum($tables['extra_incomes'], 'income_type', ExtraIncomeType::cases(), 'extra-income type');
        $this->assertEnum($tables['extra_incomes'], 'allocation_type', ExtraIncomeAllocationType::cases(), 'extra-income allocation');
        $this->assertEnum($tables['extra_income_allocations'], 'allocation_type', ExtraIncomeAllocationType::cases(), 'split allocation');
        $this->assertEnum($tables['goals'], 'goal_type', GoalType::cases(), 'goal type');
        $this->assertEnum($tables['goals'], 'priority', GoalPriority::cases(), 'goal priority');
        $this->assertEnum($tables['goals'], 'health_classification', GoalHealthClassification::cases(), 'goal health');
        $this->assertEnum($tables['goals'], 'status', GoalStatus::cases(), 'goal status');
        $this->assertEnum($tables['goal_contributions'], 'source_type', GoalContributionSourceType::cases(), 'goal contribution source');
        $this->assertEnum($tables['gamification_events'], 'event_type', RecoveryXpEventType::cases(), 'recovery XP event');
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, \BackedEnum>  $cases
     */
    private function assertEnum(array $rows, string $column, array $cases, string $label): void
    {
        $allowed = array_map(fn (\BackedEnum $case): string => (string) $case->value, $cases);

        foreach ($rows as $row) {
            if (! in_array((string) ($row[$column] ?? ''), $allowed, true)) {
                throw new InvalidArgumentException("The backup contains an invalid {$label}.");
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $children
     * @param  array<int, array<string, mixed>>  $parents
     */
    private function assertReferences(
        array $children,
        string $foreignKey,
        array $parents,
        string $parentKey,
        string $label,
        bool $nullable = false,
    ): void {
        $parentIds = collect($parents)->pluck($parentKey)->map(fn ($id): string => (string) $id)->all();

        foreach ($children as $row) {
            $foreignId = $row[$foreignKey] ?? null;

            if ($nullable && $foreignId === null) {
                continue;
            }

            if ($foreignId === null || ! in_array((string) $foreignId, $parentIds, true)) {
                throw new InvalidArgumentException("The backup contains an invalid {$label} reference.");
            }
        }
    }
}
