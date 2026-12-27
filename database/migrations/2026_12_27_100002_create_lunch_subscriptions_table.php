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
        Schema::create('lunch_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('weekdays');
            $table->string('slot', 5);
            $table->unsignedTinyInteger('portions')->default(1);
            $table->string('street');
            $table->string('apartment', 32)->nullable();
            $table->string('entrance', 32)->nullable();
            $table->string('floor', 32)->nullable();
            $table->string('intercom', 32)->nullable();
            $table->string('instructions', 500)->nullable();
            $table->date('starts_on');
            $table->timestamp('paused_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lunch_subscriptions');
    }
};
