<?php

namespace App\Services;

use App\Models\PageSection;

class PageConfigService
{
    public function __construct(
        protected SiteSettingService $settings
    ) {}

    public function getDefaults(): array
    {
        return [
            'home' => [
                'bg_color' => '#f4f8ff',
                'hero_bg_color' => '#0b3b75',
                'hero_text_color' => '#ffffff',
                'hero_title' => 'Platform Pembangun Aplikasi Web',
                'hero_highlight' => 'Cerdas',
                'hero_title_suffix' => 'Berbasis Kecerdasan Buatan',
                'hero_subtitle' => 'Kembangkan aplikasi web terintegrasi skala produksi langsung melalui instruksi percakapan Bahasa Indonesia. Dilengkapi kompilator berkas Android APK AAB, basis data SQLite PDO mandiri, serta penyediaan subdomain instan.',
                'hero_cta_primary_text' => 'Mulai Membangun Aplikasi',
                'hero_cta_primary_url' => '/register',
                'hero_cta_secondary_text' => 'Lihat Pilihan Paket',
                'hero_cta_secondary_url' => '#harga',
                'hero_image_path' => '',
                'section_order' => ['hero', 'features', 'arch', 'pricing', 'testimonials', 'faq'],
                'hero_bullets' => [
                    'Tanpa Menulis Kode Rumit',
                    'Subdomain On Demand TLS',
                    'Kompilasi APK dan AAB Android',
                ],
                'features_bg_color' => '#ffffff',
                'features_text_color' => '#0f172a',
                'features_title' => 'Arsitektur Komprehensif Berstandar Industri',
                'features_subtitle' => 'Setiap aplikasi yang dibangun langsung aktif pada infrastruktur terisolasi dengan performa tinggi dan dukungan penuh untuk ekspor mandiri.',
                'features_items' => [
                    [
                        'title' => 'Multi AI Failover Pool',
                        'description' => 'Perutean terpadu dengan failover otomatis dari DeepSeek V3 ke Google Gemini 2.5 Flash hingga OpenAI GPT 4o mini. Pengembang tidak perlu khawatir terhadap batasan kuota API.',
                        'footer' => 'Dukungan Kunci API Mandiri dari Dasbor Admin',
                    ],
                    [
                        'title' => 'Workspace PHP Native dan SQLite PDO',
                        'description' => 'Setiap pengguna mendapatkan ruang kerja terisolasi berbasis PHP 8.3 Native dan SQLite PDO lengkap dengan Alpine.js dan Tailwind CSS yang langsung berfungsi saat pertama kali dimuat.',
                        'footer' => 'Eksekusi Cepat Tanpa Menunggu Waktu Build Berat',
                    ],
                    [
                        'title' => 'Kompilator Android APK dan AAB',
                        'description' => 'Modul eksklusif Paket PRO untuk mengonversi aplikasi web menjadi berkas APK Debug dan AAB Google Play Bundle menggunakan pipeline otomatis Capacitor dan Gradle Daemon.',
                        'footer' => 'Kustomisasi Nama Paket Identitas Aplikasi',
                    ],
                    [
                        'title' => 'Wildcard Subdomain dan Domain Kustom',
                        'description' => 'Setiap proyek memperoleh subdomain resmi aktif secara instan. Pelanggan Paket PRO dapat menghubungkan domain sendiri dengan penerbitan sertifikat SSL otomatis melalui Caddy On Demand TLS.',
                        'footer' => 'Enkripsi HTTPS Penuh Tanpa Konfigurasi Manual',
                    ],
                    [
                        'title' => 'Unduh Berkas ZIP Sumber Kode',
                        'description' => 'Dapatkan seluruh berkas kode sumber beserta basis data SQLite dalam satu paket arsip ZIP yang siap diunggah ke layanan hosting cPanel, DirectAdmin, atau VPS mandiri.',
                        'footer' => 'Kepemilikan Penuh Berkas Tanpa Terkunci Vendor',
                    ],
                    [
                        'title' => 'Integrasi Pembayaran Ganda',
                        'description' => 'Mendukung sistem gerbang pembayaran otomatis TriPay (QRIS dan Virtual Account) serta Transfer Bank Manual dengan 3 digit kode unik dan persetujuan dari dasbor administrator.',
                        'footer' => 'Verifikasi Transaksi Cepat dan Transparan',
                    ],
                ],
                'arch_bg_color' => '#0d2d59',
                'arch_text_color' => '#ffffff',
                'arch_title' => 'Alur Rekayasa Perangkat Lunak Terotomatisasi',
                'arch_subtitle' => 'Tiga tahapan sederhana untuk mewujudkan aplikasi siap guna dalam hitungan detik.',
                'arch_steps' => [
                    [
                        'step' => '1',
                        'title' => 'Instruksi Percakapan',
                        'description' => 'Tuliskan kebutuhan fitur aplikasi dalam Bahasa Indonesia. Sistem Multi AI Router memilih model terbaik untuk menghasilkan kode terstruktur.',
                    ],
                    [
                        'step' => '2',
                        'title' => 'Eksekusi Ruang Kerja Sandbox',
                        'description' => 'Tool Executor memanipulasi berkas PHP dan skema SQLite secara langsung pada wadah terisolasi dengan pratinjau seketika.',
                    ],
                    [
                        'step' => '3',
                        'title' => 'Publikasi dan Kompilasi APK',
                        'description' => 'Subdomain aktif seketika dengan SSL Caddy. Kompilasi aplikasi menjadi berkas APK Android siap pasang ke ponsel pengguna.',
                    ],
                ],
                'pricing_bg_color' => '#0077e6',
                'pricing_text_color' => '#ffffff',
                'pricing_title' => 'Pilihan Paket Investasi Pengembangan',
                'pricing_subtitle' => 'Mulai secara gratis dengan Paket Pemula atau tingkatkan ke Paket Profesional untuk menikmati kompilator Android APK dan kebebasan domain mandiri.',
                'testimonials_bg_color' => '#f4f8ff',
                'testimonials_text_color' => '#0f172a',
                'testimonials_title' => 'Testimoni Pengguna',
                'testimonials_subtitle' => 'Kepercayaan dari para pendiri startup, agensi digital, dan pengembang web di seluruh Indonesia.',
                'testimonials_items' => [
                    [
                        'name' => 'Budi Santoso',
                        'role' => 'Pemilik Usaha Retail',
                        'rating' => 5,
                        'text' => 'Aplikasi kasir dan stok toko kami selesai dibuat hanya dalam 15 menit. Fitur ekspor ZIP dan subdomain instannya sangat membantu operasional harian.',
                        'avatar_path' => '',
                    ],
                    [
                        'name' => 'Rina Kusuma',
                        'role' => 'Freelance Web Developer',
                        'rating' => 5,
                        'text' => 'Multi AI Failover memastikan proses generate kode tidak pernah berhenti di tengah jalan meskipun trafik sedang tinggi. Kode PHP dan SQLite-nya sangat rapi.',
                        'avatar_path' => '',
                    ],
                    [
                        'name' => 'Dimas Pratama',
                        'role' => 'Founder Agensi Digital',
                        'rating' => 5,
                        'text' => 'Klien kami puas karena selain web app langsung live dengan HTTPS otomatis, kami juga bisa mengompilasi aplikasi menjadi APK Android dari panel yang sama.',
                        'avatar_path' => '',
                    ],
                    [
                        'name' => 'Siti Aminah',
                        'role' => 'Manajer Operasional UMKM',
                        'rating' => 5,
                        'text' => 'Instruksi cukup ditulis dalam Bahasa Indonesia biasa tanpa perlu paham sintaks rumit. Dukungan domain kustomnya benar-benar memudahkan branding bisnis.',
                        'avatar_path' => '',
                    ],
                ],
                'faq_bg_color' => '#ffffff',
                'faq_text_color' => '#0f172a',
                'faq_title' => 'Pertanyaan yang Sering Diajukan',
                'faq_subtitle' => 'Informasi penting mengenai cara kerja platform, lisensi, dan metode ekspor aplikasi.',
                'faq_items' => [
                    [
                        'question' => 'Apakah aplikasi yang dibuat dapat diunduh dan dipasang di hosting sendiri?',
                        'answer' => 'Ya. Pengguna Paket Pro dapat mengunduh seluruh berkas aplikasi beserta berkas basis data SQLite dalam satu arsip ZIP, yang siap diunggah ke cPanel atau server VPS mana pun yang mendukung PHP 8.3.',
                    ],
                    [
                        'question' => 'Bagaimana cara kerja kompilator Android APK dan AAB?',
                        'answer' => 'Sistem kami menggunakan pipeline Capacitor dan Gradle yang secara otomatis membungkus aplikasi web Anda ke dalam WebView Android berperforma tinggi dengan nama paket kustom yang Anda tentukan sendiri.',
                    ],
                    [
                        'question' => 'Apa yang terjadi jika salah satu provider AI mengalami gangguan atau kuota habis?',
                        'answer' => 'Platform dilengkapi modul Multi AI Failover Pool otomatis yang langsung mengalihkan antrean dari DeepSeek V3 ke Google Gemini Flash atau OpenAI tanpa mengganggu proses pembuatan aplikasi Anda.',
                    ],
                ],
            ],
            'articles' => [
                'bg_color' => '#f4f8ff',
                'hero_bg_color' => '#0b3b75',
                'hero_text_color' => '#ffffff',
                'hero_title' => 'Artikel & Wawasan Teknologi',
                'hero_subtitle' => 'Panduan praktis pengembangan aplikasi web, optimasi AI builder, dan strategi transformasi digital bisnis.',
                'hero_image_path' => '',
                'section_order' => ['hero', 'articles_list'],
            ],
            'login' => [
                'bg_color' => '#0b3b75',
                'card_bg_color' => '#ffffff',
                'title' => 'Masuk ke Akun',
                'subtitle' => 'Sistem mendeteksi peran akun secara otomatis untuk mengarahkan ke dasbor yang sesuai.',
                'banner_image_path' => '',
                'section_order' => ['auth_card'],
            ],
            'register' => [
                'bg_color' => '#0b3b75',
                'card_bg_color' => '#ffffff',
                'title' => 'Pendaftaran Akun Baru',
                'subtitle' => 'Mulai kembangkan aplikasi web cerdas Anda dengan kuota awal 50.000 kredit token kecerdasan buatan.',
                'banner_image_path' => '',
                'section_order' => ['auth_card'],
            ],
            'privacy' => [
                'bg_color' => '#f4f8ff',
                'hero_bg_color' => '#0b3b75',
                'hero_text_color' => '#ffffff',
                'subtitle' => 'Komitmen kami dalam melindungi data pribadi dan privasi pengguna platform.',
                'banner_image_path' => '',
                'section_order' => ['hero', 'legal_content'],
            ],
            'terms' => [
                'bg_color' => '#f4f8ff',
                'hero_bg_color' => '#0b3b75',
                'hero_text_color' => '#ffffff',
                'subtitle' => 'Ketentuan penggunaan layanan, hak kekayaan intelektual, dan kebijakan berlangganan.',
                'banner_image_path' => '',
                'section_order' => ['hero', 'legal_content'],
            ],
        ];
    }

    public function getPageConfig(string $pageKey): array
    {
        $defaults = $this->getDefaults()[$pageKey] ?? [];
        $stored = $this->settings->getJson('page_configs', $pageKey, []);
        $merged = array_replace_recursive($defaults, $stored);

        // Pastikan list array yang diedit user menggantikan default secara utuh, bukan ter-merge per indeks
        foreach (['hero_bullets', 'features_items', 'arch_steps', 'faq_items', 'testimonials_items', 'section_order'] as $arrKey) {
            if (array_key_exists($arrKey, $stored) && is_array($stored[$arrKey])) {
                $merged[$arrKey] = $stored[$arrKey];
            }
        }

        if (!empty($merged['testimonials_items']) && is_array($merged['testimonials_items'])) {
            $merged['testimonials_items'] = array_map(function ($item) {
                if (!is_array($item)) {
                    return $item;
                }
                $avatarPath = (string) ($item['avatar_path'] ?? '');
                $item['avatar_url'] = $avatarPath !== ''
                    ? $this->settings->resolveAssetUrl($avatarPath)
                    : null;
                $item['rating'] = max(1, min(5, (int) ($item['rating'] ?? 5)));
                return $item;
            }, array_values($merged['testimonials_items']));
        }

        // Resolve image URLs
        foreach (['hero_image_path', 'banner_image_path'] as $imgKey) {
            if (!empty($merged[$imgKey])) {
                $merged[$imgKey . '_url'] = $this->settings->resolveAssetUrl($merged[$imgKey]);
            } else {
                $merged[$imgKey . '_url'] = null;
            }
        }

        return $merged;
    }

    public function getAllPageConfigs(): array
    {
        $result = [];
        foreach (array_keys($this->getDefaults()) as $key) {
            $result[$key] = $this->getPageConfig($key);
        }
        return $result;
    }

    public function savePageConfig(string $pageKey, array $config): void
    {
        $this->settings->set('page_configs', $pageKey, $config);
    }

    public function getVisibleSections(string $pageKey): array
    {
        try {
            return PageSection::where('page_key', $pageKey)
                ->where('is_visible', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
