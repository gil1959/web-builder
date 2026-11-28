<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->integer('max_projects')->default(1)->after('duration_days');
            $table->boolean('allow_studio')->default(true)->after('max_projects');
            $table->json('features')->nullable()->after('allow_android_build');
            $table->json('features_json')->nullable()->after('features');
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->string('badge_text', 50)->nullable()->after('is_featured');
            $table->string('badge_color', 30)->nullable()->after('badge_text');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'max_projects',
                'allow_studio',
                'features',
                'features_json',
                'is_featured',
                'badge_text',
                'badge_color',
            ]);
        });
    }
};
