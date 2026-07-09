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
        Schema::create('gamification_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');
            $table->unsignedInteger('xp_earned');
            $table->date('occurred_on');
            $table->text('message');
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamps();

            $table->index('event_type');
            $table->index('occurred_on');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gamification_events');
    }
};
