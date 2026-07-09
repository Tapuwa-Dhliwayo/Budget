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
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('goal_type');
            $table->bigInteger('target_amount_cents');
            $table->bigInteger('current_amount_cents');
            $table->date('target_date')->nullable();
            $table->bigInteger('monthly_contribution_target_cents')->default(0);
            $table->string('priority');
            $table->string('health_classification');
            $table->string('status');
            $table->text('notes')->default('');
            $table->date('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('goal_type');
            $table->index('target_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
