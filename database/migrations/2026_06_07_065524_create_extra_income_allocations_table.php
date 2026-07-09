<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('extra_income_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('extra_income_id')->constrained('extra_incomes')->cascadeOnDelete();
            $table->string('allocation_type');
            $table->bigInteger('amount_cents');
            $table->foreignId('linked_debt_id')->nullable()->constrained('debts')->nullOnDelete();
            $table->foreignId('linked_goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->foreignId('debt_payment_id')->nullable()->constrained('debt_payments')->nullOnDelete();
            $table->foreignId('goal_contribution_id')->nullable()->constrained('goal_contributions')->nullOnDelete();
            $table->timestamps();

            $table->index(['extra_income_id', 'allocation_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('extra_income_allocations');
    }
};
