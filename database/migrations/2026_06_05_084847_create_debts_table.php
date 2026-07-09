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
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('debt_type');
            $table->bigInteger('starting_balance_cents');
            $table->bigInteger('current_balance_cents');
            $table->unsignedInteger('interest_rate_basis_points')->default(0);
            $table->bigInteger('minimum_payment_cents')->default(0);
            $table->unsignedTinyInteger('payment_due_day')->default(1);
            $table->boolean('is_under_debt_review')->default(false);
            $table->boolean('interest_still_applies')->default(true);
            $table->string('strategy')->default('HYBRID');
            $table->text('notes')->default('');
            $table->date('created_date');
            $table->date('closed_date')->nullable();
            $table->timestamps();

            $table->index('closed_date');
            $table->index('strategy');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
