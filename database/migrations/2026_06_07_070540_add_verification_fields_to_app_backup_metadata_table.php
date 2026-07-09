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
        Schema::table('app_backup_metadata', function (Blueprint $table) {
            $table->string('backup_note')->nullable();
            $table->unsignedInteger('format_version')->nullable();
            $table->string('checksum')->nullable();
            $table->unsignedInteger('record_count')->nullable();
            $table->timestamp('verified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('app_backup_metadata', function (Blueprint $table) {
            $table->dropColumn([
                'backup_note',
                'format_version',
                'checksum',
                'record_count',
                'verified_at',
            ]);
        });
    }
};
