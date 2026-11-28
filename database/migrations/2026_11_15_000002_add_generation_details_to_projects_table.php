<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->text('requirements')->nullable()->after('description');
            $table->string('prd_file_path', 255)->nullable()->after('requirements');
            $table->string('tech_stack', 50)->default('laravel')->after('prd_file_path');
            $table->foreignId('design_template_id')->nullable()->after('tech_stack')->constrained('design_templates')->nullOnDelete();
            $table->longText('custom_design_md')->nullable()->after('design_template_id');
            $table->string('custom_design_screenshot_path', 255)->nullable()->after('custom_design_md');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['design_template_id']);
            $table->dropColumn([
                'description',
                'requirements',
                'prd_file_path',
                'tech_stack',
                'design_template_id',
                'custom_design_md',
                'custom_design_screenshot_path',
            ]);
        });
    }
};
