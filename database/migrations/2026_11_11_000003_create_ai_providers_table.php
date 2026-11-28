<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('model_id', 100);
            $table->string('base_url', 255);
            $table->text('api_key');
            $table->integer('priority')->default(1);
            $table->enum('status', ['active', 'exhausted', 'rate_limited', 'down'])->default('active');
            $table->timestamp('cooldown_until')->nullable();
            $table->bigInteger('total_tokens_used')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};

