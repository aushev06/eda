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
        Schema::create('lunch_selections', function (Blueprint $table) {
            $table->id();
            $table->morphs('selectable');
            $table->date('date')->index();
            $table->foreignId('lunch_combo_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_skipped')->default(false);
            $table->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['selectable_type', 'selectable_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lunch_selections');
    }
};
