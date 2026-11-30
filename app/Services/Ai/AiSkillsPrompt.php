<?php

namespace App\Services\Ai;

class AiSkillsPrompt
{
    public const RAW_EMOJI_PATTERN = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{231A}-\x{23FF}\x{FE0F}]/u';

    /**
     * Aturan Skills UI/UX & Engineering wajib yang otomatis disuntikkan ke SEMUA template (Admin & User).
     */
    public static function universalUiAndEngineeringSkills(): string
    {
        return <<<'PROMPT'
## UNIVERSAL AI UI/UX & ENGINEERING SKILLS (WAJIB UNTUK SEMUA TEMPLATE & PROYEK)
Aturan di bawah ini WAJIB dipatuhi 100% di seluruh berkas frontend, backend, maupun template desain mana pun (template admin, Design.md kustom user, atau tema default):

1. LARANGAN TOTAL EMOJI UNICODE — WAJIB INLINE SVG ICON:
   - DILARANG KERAS menulis karakter emoji Unicode di mana pun (pengumuman atas/marquee, navbar, tombol, badge, kartu fitur, alamat/telepon/email/jam operasional, daftar checklist, alert, footer, tombol WA melayang).
   - Setiap ikon visual WAJIB memakai inline `<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">` bergaya Lucide/Heroicons yang bersih dan konsisten dengan warna tema.

2. RESPONSIVITAS KETAT & ZERO OVERFLOW (DESKTOP, TABLET, MOBILE):
   - Tag `html, body` WAJIB memiliki `overflow-x-hidden max-w-full`.
   - Navbar responsif WAJIB memakai pembungkus `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`; link navigasi desktop (`hidden lg:flex items-center gap-2 flex-wrap`) tidak boleh saling bertumpuk atau keluar garis/border; sediakan tombol hamburger mobile (`lg:hidden`) lengkap dengan menu drawer interaktif Alpine.js (`x-data="{ mobileMenuOpen: false }"`).
   - Semua tombol & badge WAJIB menggunakan `inline-flex items-center justify-center gap-2 max-w-full text-center` agar teks & ikon SVG rapi di tengah tombol, tidak terpotong, dan tidak keluar border di layar 360px maupun 1440px.
   - Semua kolom `flex` dan `grid` WAJIB menerapkan `min-w-0`, dan paragraf/judul/tautan panjang wajib `break-words` supaya tidak melebar keluar kartu.
   - Jika memakai tombol CTA/WhatsApp melayang (`fixed bottom-5 right-5`), beri `pb-24` pada `<footer>` agar tombol melayang tidak menutupi teks footer.

3. IMPLEMENTASI 100% DESKRIPSI & PRD DALAM `<main>` YANG LANGSUNG TERLIHAT:
   - WAJIB membaca dan mewujudkan SELURUH seksi, halaman, alur pengguna, fitur interaktif, serta detail dari Deskripsi dan PRD ke dalam elemen `<main>` dan berkas terkait.
   - DILARANG KERAS hanya menghasilkan header/navbar dan footer dengan isi tengah kosong atau pendek! Wajib ada Hero section lengkap, katalog/fitur utama sesuai PRD, formulir/aksi interaktif, testimoni/FAQ, serta seluruh bagian spesifik yang diminta di PRD.
   - DILARANG menyembunyikan `<main>` dengan `x-cloak` atau `hidden` tanpa fallback terlihat agar halaman selalu langsung tampil utuh saat dibuka.

4. ARSITEKTUR FULL-STACK LENGKAP DI GENERATE AWAL (FRONTEND + BACKEND + DATABASE):
   - JANGAN PERNAH hanya menulis `public/index.php` atau `public/index.html` saja!
   - Untuk stack `laravel` / `php`: WAJIB membuat seluruh lapisan sekaligus:
     a. `includes/db.php` — koneksi PDO ke `__DIR__ . '/../database/database.sqlite'` + inisialisasi seluruh skema tabel `CREATE TABLE IF NOT EXISTS` dan seeder data awal realistis sesuai topik PRD di dalam blok `try { ... } catch (\Throwable $e) {}`.
     b. `public/api.php` — pengendali JSON API backend (`header('Content-Type: application/json; charset=UTF-8')`) untuk seluruh endpoint CRUD/pemesanan/pencarian/auth sesuai PRD memakai PDO prepared statements.
     c. `public/index.php` — antarmuka web lengkap responsif yang membaca data langsung dari `includes/db.php` serta terhubung dengan `api.php` (via Fetch API / Alpine.js / form PHP).
     d. Halaman tambahan jika diminta di PRD atau ditautkan di navigasi (contoh: `public/admin.php` bila PRD menyebut Login Admin / Panel Pengelola / CRUD admin, atau berkas halaman lain sesuai tautan navbar).
   - Untuk stack `nextjs` / `vitejs`: WAJIB membuat `public/index.html` antarmuka penuh + `includes/db.php` & `public/api.php` bila ada fitur dinamis/database, serta kode sumber stack (`app/page.tsx` untuk nextjs, `src/App.jsx` untuk vitejs) dan `package.json`.
PROMPT;
    }

    public static function containsRawEmoji(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        return (bool) preg_match(self::RAW_EMOJI_PATTERN, $text);
    }

    public static function stripRawEmojis(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $cleaned = preg_replace(self::RAW_EMOJI_PATTERN, '', $text) ?? $text;
        $cleaned = preg_replace('/ {2,}/', ' ', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }
}
