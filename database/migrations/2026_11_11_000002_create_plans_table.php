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
            $table->string('slug', 50)->unique();
            $table->string('name', 100);
            $table->enum('type', ['subscription', 'one_time', 'credit_topup']);
            $table->bigInteger('price');
            $table->bigInteger('ai_credits_bonus')->default(0);
            $table->integer('duration_days')->nullable();
            $table->boolean('allow_custom_domain')->default(false);
            $table->boolean('allow_source_export')->default(false);
            $table->boolean('allow_android_build')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};

