<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('price_monthly')->default(0); // minor units (paise / cents)
            $table->unsignedInteger('price_yearly')->default(0);
            $table->string('currency', 3)->default('INR');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->json('features')->nullable(); // list of feature keys
            $table->json('limits')->nullable();   // map limit key => int (-1 = unlimited)
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false); // assigned to new signups
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
