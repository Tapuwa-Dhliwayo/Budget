<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $rules = [
        'debts' => 'NEW.starting_balance_cents < 0 OR NEW.current_balance_cents < 0 OR NEW.minimum_payment_cents < 0 OR (NEW.closed_date IS NOT NULL AND NEW.current_balance_cents > 0)',
        'debt_payments' => 'NEW.amount_cents <= 0',
        'goals' => 'NEW.target_amount_cents <= 0 OR NEW.current_amount_cents < 0 OR NEW.current_amount_cents > NEW.target_amount_cents OR NEW.monthly_contribution_target_cents < 0',
        'goal_contributions' => 'NEW.amount_cents <= 0',
        'expenses' => 'NEW.amount_cents <= 0',
        'extra_incomes' => 'NEW.amount_cents <= 0',
        'extra_income_allocations' => 'NEW.amount_cents <= 0',
        'assets' => 'NEW.current_value_cents < 0',
        'weekly_allowances' => 'NEW.allowance_amount_cents < 0',
        'weekly_category_allowances' => 'NEW.limit_amount_cents < 0',
        'net_worth_snapshot_items' => 'NEW.value_cents < 0',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach ($this->rules as $table => $condition) {
            foreach (['insert', 'update'] as $operation) {
                $trigger = "{$table}_financial_integrity_{$operation}";
                DB::unprepared(
                    "CREATE TRIGGER {$trigger}
                    BEFORE ".strtoupper($operation)." ON {$table}
                    FOR EACH ROW
                    WHEN {$condition}
                    BEGIN
                        SELECT RAISE(ABORT, 'Financial integrity constraint failed for {$table}');
                    END",
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (array_keys($this->rules) as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_financial_integrity_insert");
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_financial_integrity_update");
        }
    }
};
