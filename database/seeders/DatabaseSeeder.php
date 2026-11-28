<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Project;
use App\Models\Plan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seeders Referensi
        $this->call([
            PlanSeeder::class,
            AiProviderSeeder::class,
            BankAccountSeeder::class,
            SiteSettingSeeder::class,
            PageSeeder::class,
        ]);

        $proPlanId = Plan::where('slug', 'pro_monthly')->value('id');

        // 2. Akun Super Admin
        $admin = User::updateOrCreate(['email' => 'admin@vibecoder.id'], [
            'name' => 'Administrator Utama',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'plan' => 'pro',
            'plan_id' => $proPlanId,
            'pro_expires_at' => now()->addYear(),
            'ai_credits' => 500000,
            'email_verified_at' => now(),
        ]);

        // 3. Akun Pengguna Biasa
        $user = User::updateOrCreate(['email' => 'user@vibecoder.id'], [
            'name' => 'Ahmad Fauzi',
            'password' => Hash::make('user123'),
            'role' => 'user',
            'plan' => 'pro',
            'plan_id' => $proPlanId,
            'pro_expires_at' => now()->addMonth(),
            'ai_credits' => 85400,
            'email_verified_at' => now(),
        ]);

        $this->call([
            ArticleSeeder::class,
        ]);

        // 4. Proyek Contoh Awal
        $project = Project::updateOrCreate(['subdomain' => 'kasirbudi'], [
            'user_id' => $user->id,
            'name' => 'Kasir Budi Retail POS',
            'custom_domain' => 'kasirbudi.com',
            'custom_domain_verified' => true,
            'storage_path' => config('ai_agent.workspaces_root') . '/kasirbudi',
            'status' => 'active',
            'android_package_name' => 'com.vibecoder.kasirbudi',
            'android_app_name' => 'Kasir Budi Digital',
            'apk_file_path' => 'builds/1/app-release.apk',
            'aab_file_path' => 'builds/1/app-release.aab',
            'build_status' => 'success',
            'build_logs' => [
                '[Capacitor] Inisialisasi direktori android_build selesai',
                '[Capacitor] Target URL terhubung https://kasirbudi.vibecoder.my.id',
                '[Gradle] Mengompilasi berkas APK mode Debug selesai',
                '[Gradle] Mengompilasi bundel AAB mode Release selesai',
                '[Selesai] Paket Android siap diunduh'
            ],
        ]);

        $provisioner = new \App\Services\Hosting\WorkspaceProvisioner();
        $provisioner->provision($project);
    }
}
