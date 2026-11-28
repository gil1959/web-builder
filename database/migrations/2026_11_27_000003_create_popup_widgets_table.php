<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('popup_widgets', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->string('name', 120);
            $table->string('title', 160)->nullable();
            $table->string('body_format', 20)->default('html');
            $table->text('body_html')->nullable();
            $table->text('body_text')->nullable();
            $table->string('image_path')->nullable();
            $table->string('primary_button_text', 60)->nullable();
            $table->string('primary_button_link', 255)->nullable();
            $table->string('secondary_button_text', 60)->nullable();
            $table->string('secondary_button_link', 255)->nullable();
            $table->json('include_paths')->nullable();
            $table->json('exclude_paths')->nullable();
            $table->boolean('show_on_mobile')->default(true);
            $table->boolean('show_on_desktop')->default(true);
            $table->integer('delay_seconds')->default(2);
            $table->string('frequency', 30)->default('once_per_day');
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('popup_widgets');
    }
};
