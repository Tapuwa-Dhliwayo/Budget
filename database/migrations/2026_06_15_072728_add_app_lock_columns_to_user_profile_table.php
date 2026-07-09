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
        Schema::table('user_profile', function (Blueprint $table) {
            $table->boolean('app_lock_enabled')->default(false);
            $table->boolean('biometric_unlock_enabled')->default(true);
            $table->string('app_lock_pin_hash')->nullable();
            $table->unsignedSmallInteger('app_lock_timeout_seconds')->default(300);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_profile', function (Blueprint $table) {
            $table->dropColumn([
                'app_lock_enabled',
                'biometric_unlock_enabled',
                'app_lock_pin_hash',
                'app_lock_timeout_seconds',
            ]);
        });
    }
};
