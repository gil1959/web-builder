<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('max_ai_credits')->nullable()->after('ai_credits');
        });

        // Inisialisasi max_ai_credits untuk pengguna yang sudah ada
        DB::table('users')->update([
            'max_ai_credits' => DB::raw("CASE WHEN ai_credits > 50000 THEN ai_credits ELSE 50000 END"),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('max_ai_credits');
        });
    }
};
