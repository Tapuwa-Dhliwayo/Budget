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
        Schema::create('goal_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount_cents');
            $table->date('contribution_date');
            $table->string('source_type');
            $table->foreignId('linked_extra_income_id')->nullable()->constrained('extra_incomes')->nullOnDelete();
            $table->text('notes')->default('');
            $table->timestamps();

            $table->index('contribution_date');
            $table->index(['goal_id', 'contribution_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goal_contributions');
    }
};
