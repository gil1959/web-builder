<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('project_messages', 'attachments')) {
            Schema::table('project_messages', function (Blueprint $table) {
                $table->json('attachments')->nullable()->after('tool_calls');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('project_messages', 'attachments')) {
            Schema::table('project_messages', function (Blueprint $table) {
                $table->dropColumn('attachments');
            });
        }
    }
};
