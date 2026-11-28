<?php

namespace Database\Seeders;

use App\Models\DesignTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;

class DesignTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $adminId = $admin ? $admin->id : null;

        $templates = [
            [
                'name' => 'Modern E-Commerce Store',
                'category' => 'e-commerce',
                'description' => 'Desain etalase toko online modern dengan grid katalog produk responsif, drawer keranjang belanja, badge promo, dan alur checkout instan.',
                'screenshot_path' => null,
                'design_md' => <<<MD
# Desain Sistem: Modern E-Commerce Store
- **Warna Utama**: Deep Sapphire (#008fff), Aksen Emas (#ffe400), Slate Dark (#0f172a), Slate Card (#f8fafc)
- **Tipografi**: Plus Jakarta Sans / Inter, Heading Font-Weight: 800, Body: 400/500
- **Komponen Utama**:
  1. Header Sticky dengan Search Bar pintar dan Floating Cart Drawer
  2. Hero Banner Promosi dengan Tombol Aksi CTA Bergradasi
  3. Grid Produk (2 kolom mobile, 4 kolom desktop) lengkap dengan foto, badge stok, harga coret, rating bintang, dan tombol 'Tambah ke Keranjang'
  4. Filter Kategori Tab Horizontal
  5. Panel Rangkuman Belanja dan Formulir Kasir Cepat
- **Gaya Visual**: Sudut membulat 16px (rounded-2xl), soft drop shadows, transisi hover smooth.
MD,
                'is_active' => true,
                'created_by' => $adminId,
            ],
            [
                'name' => 'SaaS Dashboard Minimalis',
                'category' => 'dashboard',
                'description' => 'Tata letak dasbor analitik dan manajemen operasional dengan kartu KPI, tabel data interaktif, dan sidebar navigasi modular.',
                'screenshot_path' => null,
                'design_md' => <<<MD
# Desain Sistem: SaaS Dashboard Minimalis
- **Warna Utama**: Slate 900 (#0f172a), Primary Brand (#008fff), Sukses Emerald (#10b981), Latar Belakang (#f1f5f9)
- **Tipografi**: Plus Jakarta Sans, Monospace untuk angka metrik
- **Komponen Utama**:
  1. Sidebar Navigasi Kiri dengan Ikon Rapi dan Status Indikator
  2. Bilah Atas Sticky dengan Notifikasi dan Menu Profil
  3. Grid 4 Kartu Metrik Ringkasan Utama (Pendapatan, Pengguna Aktif, Transaksi, Pertumbuhan)
  4. Area Grafik Analitik Visual Interaktif
  5. Tabel Data Pengguna / Transaksi dengan Pagination dan Filter Status Badge
- **Gaya Visual**: Border tipis slate-200, padding lega, badge warna status kontras.
MD,
                'is_active' => true,
                'created_by' => $adminId,
            ],
            [
                'name' => 'Portal Berita & Publikasi Konten',
                'category' => 'portal',
                'description' => 'Tata letak media portal editorial dengan fokus keterbacaan artikel tinggi, headline visual hero, dan feed berita multikategori.',
                'screenshot_path' => null,
                'design_md' => <<<MD
# Desain Sistem: Portal Berita & Publikasi
- **Warna Utama**: Crimson Red (#dc2626), Midnight Black (#111827), Pure White (#ffffff), Warm Gray (#f3f4f6)
- **Tipografi**: Merriweather / Georgia untuk Headline Artikel, Sans-Serif untuk Navigasi
- **Komponen Utama**:
  1. Ticker Running Text Berita Terkini di Bagian Teratas
  2. Hero Headline Berita Utama dengan Gambar Besar dan Ringkasan Berita
  3. Grid 3 Kolom Berita Terpopuler dan Rekomendasi Redaksi
  4. Kolom Samping Opini, Jadwal Acara, dan Polling Pembaca
  5. Layout Halaman Artikel Nyaman Dibaca dengan Indikator Waktu Membaca
- **Gaya Visual**: Kontras tinggi, spasi baris 1.7, tipografi editorial elegan.
MD,
                'is_active' => true,
                'created_by' => $adminId,
            ],
            [
                'name' => 'Landing Page Korporat & Portofolio',
                'category' => 'landing-page',
                'description' => 'Desain landing page berkonversi tinggi untuk agensi, korporasi, atau produk digital dengan testimoni dan tabel harga.',
                'screenshot_path' => null,
                'design_md' => <<<MD
# Desain Sistem: Landing Page Korporat
- **Warna Utama**: Royal Blue (#1d4ed8), Electric Cyan (#06b6d4), Slate 50 (#f8fafc)
- **Tipografi**: Plus Jakarta Sans, Heading 800 ekstra tebal
- **Komponen Utama**:
  1. Hero Section dengan Headline Persuasif, Video / Ilustrasi Pratinjau, dan Dua Tombol CTA
  2. Baris Logo Mitra dan Klien Terpercaya
  3. 3 Kartu Keunggulan Fitur Layanan dengan Ikon Menonjol
  4. Grid Portofolio Proyek Terpilih dengan Efek Zoom
  5. Tabel Perbandingan Paket Harga dengan Highlight 'Paling Populer'
  6. Formulir Kontak Pertanyaan Cepat dan Footer Lengkap
- **Gaya Visual**: Gradient halus, kartu mengambang dengan shadow-elevated.
MD,
                'is_active' => true,
                'created_by' => $adminId,
            ],
        ];

        foreach ($templates as $t) {
            DesignTemplate::updateOrCreate(['name' => $t['name']], $t);
        }
    }
}
