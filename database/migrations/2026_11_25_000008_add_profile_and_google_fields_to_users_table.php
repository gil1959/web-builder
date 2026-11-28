<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id')->nullable()->after('plan');
            $table->string('avatar_path')->nullable()->after('email');
            $table->string('phone', 40)->nullable()->after('avatar_path');
            $table->text('address')->nullable()->after('phone');
            $table->string('city', 120)->nullable()->after('address');
            $table->text('bio')->nullable()->after('city');
            $table->string('google_id', 100)->nullable()->index()->after('bio');
            $table->string('google_avatar')->nullable()->after('google_id');
            $table->string('pending_email')->nullable()->after('email_otp_expires_at');
            $table->string('profile_otp', 10)->nullable()->after('pending_email');
            $table->timestamp('profile_otp_expires_at')->nullable()->after('profile_otp');
            $table->string('profile_otp_action', 30)->nullable()->after('profile_otp_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'plan_id',
                'avatar_path',
                'phone',
                'address',
                'city',
                'bio',
                'google_id',
                'google_avatar',
                'pending_email',
                'profile_otp',
                'profile_otp_expires_at',
                'profile_otp_action',
            ]);
        });
    }
};
