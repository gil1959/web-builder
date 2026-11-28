<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Plan;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(['slug' => 'starter_lifetime'], [
            'name' => 'Paket Pemula',
            'description' => 'Cocok untuk uji coba eksplorasi membangun aplikasi web pertama dengan subdomain instan.',
            'type' => 'one_time',
            'price' => 0,
            'ai_credits_bonus' => 50000,
            'duration_days' => null,
            'max_projects' => 1,
            'allow_studio' => true,
            'allow_custom_domain' => false,
            'allow_source_export' => false,
            'allow_android_build' => false,
            'features' => [
                '1 Ruang Kerja Aplikasi Aktif',
                'Akses Studio AI Web Builder',
                'Subdomain Otomatis vibecoder.my.id',
                'Basis Data SQLite PDO Terisolasi',
                '50.000 Kredit Token Awal',
            ],
            'features_json' => [
                'create_project' => true,
                'max_projects' => 1,
                'allow_studio' => true,
                'allow_source_export' => false,
                'allow_custom_domain' => false,
                'allow_android_build' => false,
            ],
            'is_active' => true,
            'is_featured' => false,
        ]);

        Plan::updateOrCreate(['slug' => 'pro_monthly'], [
            'name' => 'Paket Profesional',
            'description' => 'Solusi lengkap skala produksi dengan kompilasi APK Android, custom domain, dan ekspor ZIP penuh.',
            'type' => 'subscription',
            'price' => 150000,
            'ai_credits_bonus' => 250000,
            'duration_days' => 30,
            'max_projects' => 10,
            'allow_studio' => true,
            'allow_custom_domain' => true,
            'allow_source_export' => true,
            'allow_android_build' => true,
            'features' => [
                'Hingga 10 Ruang Kerja Aplikasi Aktif',
                'Akses Penuh Studio AI Engineering',
                'Kompilasi Berkas Android APK dan AAB',
                'Dukungan Custom Domain On-Demand TLS',
                'Unduh Seluruh Berkas ZIP Sumber Kode',
                '250.000 Kredit Token Bulanan',
            ],
            'features_json' => [
                'create_project' => true,
                'max_projects' => 10,
                'allow_studio' => true,
                'allow_source_export' => true,
                'allow_custom_domain' => true,
                'allow_android_build' => true,
            ],
            'is_active' => true,
            'is_featured' => true,
            'badge_text' => 'Pilihan Utama',
            'badge_color' => '#008fff',
        ]);

        Plan::updateOrCreate(['slug' => 'topup_credits_100k'], [
            'name' => 'Isi Ulang Kredit Token',
            'description' => 'Tambahan kuota kredit token AI instan tanpa mengubah masa aktif paket utama Anda.',
            'type' => 'credit_topup',
            'price' => 50000,
            'ai_credits_bonus' => 100000,
            'duration_days' => null,
            'max_projects' => 0,
            'allow_studio' => true,
            'allow_custom_domain' => false,
            'allow_source_export' => false,
            'allow_android_build' => false,
            'features' => [
                '100.000 Tambahan Kredit Token AI',
                'Masa Berlaku Mengikuti Akun Utama',
                'Dukungan Penuh Semua Model AI',
                'Dapat Dibeli Kapan Saja Sesuai Kebutuhan',
            ],
            'features_json' => [
                'create_project' => false,
                'max_projects' => 0,
                'allow_studio' => true,
                'allow_source_export' => false,
                'allow_custom_domain' => false,
                'allow_android_build' => false,
            ],
            'is_active' => true,
            'is_featured' => false,
        ]);
    }
}
