<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('design_templates', function (Blueprint $table) {
            $table->longText('tailwind_v4')->nullable()->after('design_md');
            $table->longText('css_variables')->nullable()->after('tailwind_v4');
            $table->longText('design_tokens')->nullable()->after('css_variables');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('design_templates', function (Blueprint $table) {
            $table->dropColumn(['tailwind_v4', 'css_variables', 'design_tokens']);
        });
    }
};
