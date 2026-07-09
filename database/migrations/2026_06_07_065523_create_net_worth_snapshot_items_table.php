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
        Schema::create('net_worth_snapshot_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('net_worth_snapshot_id')->constrained()->cascadeOnDelete();
            $table->string('item_type');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('name');
            $table->bigInteger('value_cents');
            $table->timestamps();

            $table->index(['net_worth_snapshot_id', 'item_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('net_worth_snapshot_items');
    }
};
