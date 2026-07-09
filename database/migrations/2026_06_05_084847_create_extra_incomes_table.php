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
        Schema::create('extra_incomes', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('income_type');
            $table->bigInteger('amount_cents');
            $table->date('date_received');
            $table->string('allocation_type');
            $table->foreignId('linked_debt_id')->nullable()->constrained('debts')->nullOnDelete();
            $table->unsignedBigInteger('linked_goal_id')->nullable();
            $table->text('notes')->default('');
            $table->timestamps();

            $table->index('date_received');
            $table->index('allocation_type');
            $table->index('linked_goal_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('extra_incomes');
    }
};
