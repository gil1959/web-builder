<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_indexing_logs', function (Blueprint $table) {
            $table->id();
            $table->string('url', 1024);
            $table->string('action_type', 32)->default('URL_UPDATED');
            $table->string('auth_mode', 20)->default('json');
            $table->unsignedSmallInteger('status_code')->default(0);
            $table->boolean('is_success')->default(false);
            $table->text('response_message')->nullable();
            $table->text('response_body')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
            $table->index('is_success');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_indexing_logs');
    }
};
