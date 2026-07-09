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
        Schema::create('app_backup_metadata', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->date('last_backup_date')->nullable();
            $table->string('last_backup_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_backup_metadata');
    }
};
