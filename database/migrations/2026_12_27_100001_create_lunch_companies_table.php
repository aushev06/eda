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
        Schema::create('lunch_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            $table->string('instructions', 500)->nullable();
            $table->string('manager_phone')->nullable()->index();
            $table->json('weekdays');
            $table->string('slot', 5);
            $table->string('invite_token', 32)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lunch_company_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lunch_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->date('reminded_for')->nullable();
            $table->timestamps();

            $table->unique(['lunch_company_id', 'customer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lunch_company_members');
        Schema::dropIfExists('lunch_companies');
    }
};
