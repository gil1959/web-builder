<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteSettingService
{
    private const CACHE_KEY = 'site_settings_all_map';

    protected ?array $localMap = null;

    public function getAllMap(): array
    {
        if ($this->localMap !== null) {
            return $this->localMap;
        }

        try {
            if (!Schema::hasTable('site_settings')) {
                return [];
            }

            $this->localMap = Cache::remember(self::CACHE_KEY, 300, function () {
                $map = [];
                foreach (SiteSetting::all() as $row) {
                    $map[$row->group][$row->key] = $row->value;
                }
                return $map;
            });

            return $this->localMap;
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function clearCache(): void
    {
        $this->localMap = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
        }
    }

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $map = $this->getAllMap();
        if (array_key_exists($group, $map) && array_key_exists($key, $map[$group])) {
            $val = $map[$group][$key];
            return $val !== null ? $val : $default;
        }

        return $default;
    }

    public function getJson(string $group, string $key, array $default = []): array
    {
        $raw = $this->get($group, $key);
        if (empty($raw)) {
            return $default;
        }
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : $default;
    }

    public function getBool(string $group, string $key, bool $default = false): bool
    {
        $val = $this->get($group, $key);
        if ($val === null || $val === '') {
            return $default;
        }
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function getInt(string $group, string $key, int $default = 0): int
    {
        $val = $this->get($group, $key);
        if ($val === null || $val === '') {
            return $default;
        }
        return (int) $val;
    }

    public function set(string $group, string $key, mixed $value): void
    {
        if (is_array($value)) {
            $stored = json_encode($value, JSON_UNESCAPED_UNICODE);
        } elseif (is_bool($value)) {
            $stored = $value ? '1' : '0';
        } else {
            $stored = $value !== null ? (string) $value : null;
        }

        SiteSetting::updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $stored]
        );

        $this->clearCache();
    }

    public function getGroup(string $group, array $defaults = []): array
    {
        $map = $this->getAllMap();
        $groupData = $map[$group] ?? [];

        return array_merge($defaults, $groupData);
    }

    public function setGroup(string $group, array $data): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $stored = json_encode($value, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $stored = $value ? '1' : '0';
            } else {
                $stored = $value !== null ? (string) $value : null;
            }

            SiteSetting::updateOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => $stored]
            );
        }

        $this->clearCache();
    }

    public function applyRuntimeConfigs(): void
    {
        $map = $this->getAllMap();
        if (empty($map)) {
            return;
        }

        // 1. Terapkan Identitas Nama Aplikasi
        $siteName = $map['identity']['site_name'] ?? null;
        if (!empty($siteName)) {
            config(['app.name' => $siteName]);
        }

        // 2. Terapkan SMTP dari database jika tersedia
        $smtp = $map['integration_smtp'] ?? [];
        $smtpHost = trim((string) ($smtp['host'] ?? ''), " \t\n\r\0\x0B\"'");
        if ($smtpHost !== '') {
            $enc = trim((string) ($smtp['encryption'] ?? 'tls'));
            $scheme = $enc === 'ssl' ? 'smtps' : 'smtp';

            config([
                'mail.default' => trim((string) ($smtp['mailer'] ?? config('mail.default', 'smtp'))),
                'mail.mailers.smtp.scheme' => $scheme,
                'mail.mailers.smtp.host' => $smtpHost,
                'mail.mailers.smtp.port' => (int) ($smtp['port'] ?? 587),
                'mail.mailers.smtp.username' => trim((string) ($smtp['username'] ?? ''), " \t\n\r\0\x0B\"'"),
                'mail.mailers.smtp.encryption' => $enc === 'none' ? null : $enc,
                'mail.mailers.smtp.timeout' => 15,
                'mail.from.address' => trim((string) ($smtp['from_address'] ?? config('mail.from.address')), " \t\n\r\0\x0B\"'"),
                'mail.from.name' => trim((string) ($smtp['from_name'] ?? config('mail.from.name'))),
            ]);
            if (!empty($smtp['password'])) {
                $smtpPassword = trim((string) $smtp['password'], " \t\n\r\0\x0B\"'");
                if (str_contains(strtolower($smtpHost), 'gmail')) {
                    $smtpPassword = str_replace(' ', '', $smtpPassword);
                }
                config(['mail.mailers.smtp.password' => $smtpPassword]);
            }
            try {
                \Illuminate\Support\Facades\Mail::purge('smtp');
            } catch (\Throwable $e) {
            }
        }

        // 3. Terapkan Konfigurasi TriPay dari database jika tersedia
        $tripay = $map['payment_tripay'] ?? [];
        if (!empty($tripay)) {
            $isProd = filter_var($tripay['is_production'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (!empty($tripay['merchant_code'])) {
                config(['tripay.merchant_code' => $tripay['merchant_code']]);
            }
            if (array_key_exists('api_key', $tripay) && $tripay['api_key'] !== '') {
                config(['tripay.api_key' => $tripay['api_key']]);
            }
            if (array_key_exists('private_key', $tripay) && $tripay['private_key'] !== '') {
                config(['tripay.private_key' => $tripay['private_key']]);
            }
            config([
                'tripay.is_production' => $isProd,
                'tripay.api_url' => $isProd ? 'https://tripay.co.id/api/' : 'https://tripay.co.id/api-sandbox/',
            ]);
        }
    }

    public function getDefaultFooterColumns(): array
    {
        return [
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
        ];
    }

    public function getContactWithFooter(): array
    {
        $footerDefaults = $this->getDefaultFooterColumns();
        $contact = $this->getGroup('contact', [
            'email' => 'support@vibecoder.my.id',
            'phone' => '+62 812-0000-0000',
            'whatsapp' => '6281200000000',
            'address' => 'Jakarta Selatan, Indonesia',
            'footer_description' => 'Platform otomasi rekayasa aplikasi web cerdas berbasis kecerdasan buatan terpadu dengan failover multi provider, kompilasi berkas Android APK AAB, serta infrastruktur runtime PHP 8.3 SQLite mandiri.',
            'footer_copyright' => '© 2026 VibeCoder AI Platform. Seluruh hak cipta dilindungi undang undang.',
            'footer_badge' => 'Infrastruktur Terisolasi dengan Enkripsi SSL TLS Penuh',
            'footer_col1_title' => $footerDefaults['footer_col1_title'],
            'footer_col2_title' => $footerDefaults['footer_col2_title'],
            'footer_col3_title' => $footerDefaults['footer_col3_title'],
            'footer_bottom_right_1' => $footerDefaults['footer_bottom_right_1'],
            'footer_bottom_right_2' => $footerDefaults['footer_bottom_right_2'],
        ]);

        foreach (['footer_col1_items', 'footer_col2_items', 'footer_col3_items'] as $colKey) {
            $raw = $this->get('contact', $colKey);
            if ($raw === null || $raw === '') {
                $contact[$colKey] = $footerDefaults[$colKey];
            } elseif (is_array($raw)) {
                $contact[$colKey] = $raw;
            } else {
                $decoded = json_decode((string) $raw, true);
                $contact[$colKey] = is_array($decoded) ? $decoded : $footerDefaults[$colKey];
            }
        }

        return $contact;
    }

    public function getPublicData(): array
    {
        $identity = $this->getGroup('identity', [
            'site_name' => 'VibeCoder PaaS',
            'site_badge' => 'PaaS',
            'site_tagline' => 'Platform Pembangun Aplikasi Web Cerdas',
            'logo_path' => '',
            'favicon_path' => '',
        ]);

        $seo = $this->getGroup('seo', [
            'meta_title' => 'VibeCoder AI | Platform Pembangun Aplikasi Web Cerdas',
            'meta_description' => 'Platform otomasi rekayasa aplikasi web cerdas berbasis kecerdasan buatan dengan kompilasi Android APK AAB dan hosting instan.',
            'meta_keywords' => 'web builder, ai builder, laravel, android apk, paas indonesia',
            'og_image' => '',
            'meta_robots' => 'index, follow',
        ]);

        $contact = $this->getContactWithFooter();

        $tracking = $this->getGroup('tracking', [
            'google_analytics_id' => '',
            'google_tag_manager_id' => '',
            'facebook_pixel_id' => '',
            'tiktok_pixel_id' => '',
            'custom_head_script' => '',
            'custom_body_script' => '',
        ]);

        $googleAuthEnabled = $this->getBool('integration_google', 'is_enabled', false)
            && !empty($this->get('integration_google', 'client_id'))
            && !empty($this->get('integration_google', 'client_secret'));

        $pushWidget = [
            'is_enabled' => $this->getBool('push_widget', 'is_enabled', true),
            'position' => $this->get('push_widget', 'position', 'bottom-right'),
            'title' => $this->get('push_widget', 'title', 'Pembaruan & Pengumuman'),
            'prompt_text' => $this->get('push_widget', 'prompt_text', 'Aktifkan notifikasi browser untuk mendapatkan info pembaruan fitur, promo paket, dan pengumuman penting secara langsung.'),
            'accent_color' => $this->get('push_widget', 'accent_color', '#008fff'),
            'vapid_public_key' => $this->get('push_widget', 'vapid_public_key', ''),
        ];

        $paymentConfig = [
            'offline_enabled' => $this->getBool('payment_offline', 'is_enabled', true),
            'unique_code_min' => $this->getInt('payment_offline', 'unique_code_min', 101),
            'unique_code_max' => $this->getInt('payment_offline', 'unique_code_max', 999),
            'tripay_enabled' => $this->getBool('payment_tripay', 'is_enabled', true),
        ];

        $popupWidget = null;
        try {
            if (Schema::hasTable('popup_widgets')) {
                $pw = \App\Models\PopupWidget::first();
                if ($pw && $pw->is_enabled) {
                    $popupWidget = [
                        'id' => $pw->id,
                        'is_enabled' => (bool) $pw->is_enabled,
                        'name' => $pw->name,
                        'title' => $pw->title,
                        'body_format' => $pw->body_format ?: 'html',
                        'body_html' => $pw->body_html,
                        'body_text' => $pw->body_text,
                        'image_url' => $pw->image_url,
                        'primary_button_text' => $pw->primary_button_text,
                        'primary_button_link' => $pw->primary_button_link,
                        'secondary_button_text' => $pw->secondary_button_text,
                        'secondary_button_link' => $pw->secondary_button_link,
                        'include_paths' => $pw->include_paths ?? [],
                        'exclude_paths' => $pw->exclude_paths ?? [],
                        'show_on_mobile' => (bool) $pw->show_on_mobile,
                        'show_on_desktop' => (bool) $pw->show_on_desktop,
                        'delay_seconds' => (int) ($pw->delay_seconds ?? 0),
                        'frequency' => $pw->frequency ?: 'once_per_day',
                        'start_at' => $pw->start_at?->toIso8601String(),
                        'end_at' => $pw->end_at?->toIso8601String(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            $popupWidget = null;
        }

        return [
            'identity' => array_merge($identity, [
                'logo_url' => $this->resolveAssetUrl($identity['logo_path'] ?? ''),
                'favicon_url' => $this->resolveAssetUrl($identity['favicon_path'] ?? ''),
            ]),
            'seo' => array_merge($seo, [
                'og_image_url' => $this->resolveAssetUrl($seo['og_image'] ?? ''),
            ]),
            'contact' => $contact,
            'tracking' => $tracking,
            'google_login_enabled' => $googleAuthEnabled,
            'push_widget' => $pushWidget,
            'popup_widget' => $popupWidget,
            'payment' => $paymentConfig,
        ];
    }

    public function resolveAssetUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return $path;
        }
        return '/storage/' . ltrim($path, '/');
    }
}
