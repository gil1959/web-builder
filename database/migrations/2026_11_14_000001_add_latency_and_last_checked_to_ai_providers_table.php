<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_providers', function (Blueprint $table) {
            $table->integer('latency_ms')->nullable()->after('total_tokens_used');
            $table->timestamp('last_checked_at')->nullable()->after('latency_ms');
        });
    }

    public function down(): void
    {
        Schema::table('ai_providers', function (Blueprint $table) {
            $table->dropColumn(['latency_ms', 'last_checked_at']);
        });
    }
};

