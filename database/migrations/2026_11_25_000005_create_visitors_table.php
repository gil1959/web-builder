<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45);
            $table->date('visit_date')->index();
            $table->string('user_agent', 500)->nullable();
            $table->string('first_page_url', 500)->nullable();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('visited_at')->nullable();
            $table->timestamps();

            $table->unique(['ip_address', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
