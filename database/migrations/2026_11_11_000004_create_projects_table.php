<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('subdomain', 100)->unique();
            $table->string('custom_domain', 255)->unique()->nullable();
            $table->boolean('custom_domain_verified')->default(false);
            $table->string('storage_path', 255);
            $table->enum('status', ['building', 'active', 'suspended'])->default('building');

            // Android WebView Exporter columns
            $table->string('android_package_name', 150)->default('com.vibecoder.app');
            $table->string('android_app_name', 100)->nullable();
            $table->string('apk_file_path', 255)->nullable();
            $table->string('aab_file_path', 255)->nullable();
            $table->enum('build_status', ['idle', 'building', 'success', 'failed'])->default('idle');
            $table->json('build_logs')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};

