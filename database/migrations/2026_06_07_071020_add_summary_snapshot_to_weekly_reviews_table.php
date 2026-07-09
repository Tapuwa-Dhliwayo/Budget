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
        Schema::table('weekly_reviews', function (Blueprint $table) {
            $table->bigInteger('allowance_amount_cents')->nullable();
            $table->bigInteger('spent_cents')->nullable();
            $table->bigInteger('remaining_cents')->nullable();
            $table->bigInteger('safe_daily_spend_cents')->nullable();
            $table->string('status_label')->nullable();
            $table->string('main_pressure_category')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weekly_reviews', function (Blueprint $table) {
            $table->dropColumn([
                'allowance_amount_cents',
                'spent_cents',
                'remaining_cents',
                'safe_daily_spend_cents',
                'status_label',
                'main_pressure_category',
            ]);
        });
    }
};
