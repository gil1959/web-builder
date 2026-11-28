<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\SiteSettingService;
use App\Services\PageConfigService;
use App\Services\PushNotificationService;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = app(SiteSettingService::class);
        $pageConfig = app(PageConfigService::class);

        $defaults = [
            'identity' => [
                'site_name' => 'VibeCoder PaaS',
                'site_badge' => 'PaaS',
                'site_tagline' => 'Platform Pembangun Aplikasi Web Cerdas',
                'logo_path' => '',
                'favicon_path' => '',
            ],
            'seo' => [
                'meta_title' => 'VibeCoder AI | Platform Pembangun Aplikasi Web Cerdas',
                'meta_description' => 'Platform otomasi rekayasa aplikasi web cerdas berbasis kecerdasan buatan dengan kompilasi Android APK AAB dan hosting instan.',
                'meta_keywords' => 'web builder, ai builder, laravel, android apk, paas indonesia',
                'og_image' => '',
                'meta_robots' => 'index, follow',
            ],
            'contact' => [
                'email' => 'support@vibecoder.my.id',
                'phone' => '+62 812-0000-0000',
                'whatsapp' => '6281200000000',
                'address' => 'Jakarta Selatan, Indonesia',
                'footer_description' => 'Platform otomasi rekayasa aplikasi web cerdas berbasis kecerdasan buatan terpadu dengan failover multi provider, kompilasi berkas Android APK AAB, serta infrastruktur runtime PHP 8.3 SQLite mandiri.',
                'footer_copyright' => '© 2026 VibeCoder AI Platform. Seluruh hak cipta dilindungi undang undang.',
                'footer_badge' => 'Infrastruktur Terisolasi dengan Enkripsi SSL TLS Penuh',
                'footer_col1_title' => 'Fitur Inti',
                'footer_col1_items' => [
                    ['label' => 'Multi AI Router Failover', 'url' => ''],
                    ['label' => 'Ruang Kerja PHP 8.3 SQLite', 'url' => ''],
                    ['label' => 'Kompilator Android APK AAB', 'url' => ''],
                    ['label' => 'Wildcard Subdomain Caddy', 'url' => ''],
                    ['label' => 'Ekspor Arsip ZIP Sumber Kode', 'url' => ''],
                ],
                'footer_col2_title' => 'Informasi & Legal',
                'footer_col2_items' => [
                    ['label' => 'Artikel & Panduan', 'url' => '/artikel'],
                    ['label' => 'Kebijakan Privasi', 'url' => '/kebijakan-privasi'],
                    ['label' => 'Syarat & Ketentuan', 'url' => '/syarat-ketentuan'],
                ],
                'footer_col3_title' => 'Akses Portal',
                'footer_col3_items' => [
                    ['label' => 'Masuk ke Akun', 'url' => '/login'],
                    ['label' => 'Registrasi Pengguna Baru', 'url' => '/register'],
                    ['label' => 'Portal Administrator', 'url' => '/login'],
                ],
                'footer_bottom_right_1' => 'Standar Rekayasa Perangkat Lunak Indonesia',
                'footer_bottom_right_2' => 'Server Wilayah Indonesia',
            ],
            'payment_offline' => [
                'is_enabled' => '1',
                'unique_code_min' => '101',
                'unique_code_max' => '999',
            ],
            'payment_tripay' => [
                'is_enabled' => '1',
                'merchant_code' => config('tripay.merchant_code', 'TP18928'),
                'api_key' => config('tripay.api_key', ''),
                'private_key' => config('tripay.private_key', ''),
                'is_production' => config('tripay.is_production', false) ? '1' : '0',
            ],
            'tracking' => [
                'google_analytics_id' => '',
                'google_tag_manager_id' => '',
                'facebook_pixel_id' => '',
                'tiktok_pixel_id' => '',
                'custom_head_script' => '',
                'custom_body_script' => '',
            ],
            'submit_url' => [
                'indexnow_key' => bin2hex(random_bytes(16)),
                'google_service_account_json' => '',
                'auto_submit_enabled' => '0',
            ],
            'integration_smtp' => [
                'mailer' => config('mail.default', 'log'),
                'host' => config('mail.mailers.smtp.host', '127.0.0.1'),
                'port' => (string) config('mail.mailers.smtp.port', 2525),
                'username' => (string) (config('mail.mailers.smtp.username') ?? ''),
                'password' => (string) (config('mail.mailers.smtp.password') ?? ''),
                'encryption' => (string) (config('mail.mailers.smtp.encryption') ?? 'tls'),
                'from_address' => config('mail.from.address', 'noreply@vibecoder.my.id'),
                'from_name' => config('mail.from.name', 'VibeCoder PaaS'),
            ],
            'integration_google' => [
                'is_enabled' => '0',
                'client_id' => '',
                'client_secret' => '',
            ],
            'push_widget' => [
                'is_enabled' => '1',
                'position' => 'bottom-right',
                'title' => 'Pembaruan & Pengumuman',
                'prompt_text' => 'Aktifkan notifikasi browser untuk mendapatkan info pembaruan fitur, promo paket, dan pengumuman penting secara langsung.',
                'accent_color' => '#008fff',
            ],
        ];

        foreach ($defaults as $group => $items) {
            foreach ($items as $key => $val) {
                $existing = $settings->get($group, $key);
                if ($existing === null) {
                    $settings->set($group, $key, $val);
                }
            }
        }

        // Seed default Page Configs if missing
        foreach ($pageConfig->getDefaults() as $pageKey => $cfg) {
            $existing = $settings->get('page_configs', $pageKey);
            if ($existing === null) {
                $settings->set('page_configs', $pageKey, $cfg);
            }
        }

        // Pastikan VAPID keys tersedia
        try {
            app(PushNotificationService::class)->ensureVapidKeys();
        } catch (\Throwable $e) {
        }
    }
}
