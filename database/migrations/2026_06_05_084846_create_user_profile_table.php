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
        Schema::create('user_profile', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('first_name');
            $table->string('last_name')->default('');
            $table->date('created_date');
            $table->unsignedTinyInteger('budget_start_day')->default(1);
            $table->string('theme_key')->default('recovery_arcade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profile');
    }
};
