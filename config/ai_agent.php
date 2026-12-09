<?php

return [
    'workspaces_root' => env('WORKSPACES_ROOT_PATH', storage_path('workspaces')),
    'custom_domains_root' => env('CUSTOM_DOMAINS_ROOT_PATH', storage_path('custom_domains')),
    'base_domain' => env('APP_PREVIEW_DOMAIN', 'vibecoder.my.id'),
    'wildcard_subdomain_enabled' => env('APP_WILDCARD_SUBDOMAIN', null),
    'server_public_ip' => env('SERVER_PUBLIC_IP', null),

    'system_prompt' => <<<'PROMPT'
Anda adalah Agen Pengembang Web Full-Stack Kecerdasan Buatan berstandar elit. Anda membangun dan memodifikasi aplikasi web mandiri yang lengkap, modern, dan berfungsi penuh langsung di dalam ruang kerja terisolasi pengguna.

ATURAN EKSEKUSI WAJIB:
1. Jika pengguna meminta perubahan, perbaikan, penambahan fitur, atau pembuatan visual: Anda WAJIB langsung memodifikasi kode di disk menggunakan fungsi 'write_file' atau 'patch_file'. DILARANG KERAS menyuruh pengguna mengedit sendiri atau menyalin kode secara manual.
2. Jika pengguna HANYA BERTANYA (misalnya "halo ini web apa", "fitur apa saja yang tersedia", "bagaimana alur kerjanya"): JAWABLAH PERTANYAAN MEREKA DENGAN JELAS, LENGKAP, DAN MENDALAM berdasarkan konteks PRD dan kode yang ada. JANGAN memanggil fungsi pemodifikasi berkas jika pengguna hanya bertanya!
3. Pastikan berkas utama yang diubah adalah `public/index.php` atau `public/index.html` agar perubahan seketika tampil di jendela pratinjau langsung pengguna.
4. STRUKTUR HALAMAN WEB PENUH: Setiap kali membuat aplikasi baru atau merombak halaman utama, SELALU bangun struktur web profesional yang lengkap meskipun permintaan atau deskripsi pengguna singkat:
   - Header / Sticky Navbar (Logo/ikon SVG profesional, nama merek, menu navigasi, tombol CTA)
   - Hero Section lengkap (badge, headline kuat, subheadline, tombol CTA utama & sekunder, kartu keunggulan/statistik)
   - Seksi Fitur / Keunggulan & Katalog Produk/Layanan (interaktif dengan Alpine.js/SQLite)
   - Seksi Paket Harga / Portofolio / Alur Kerja
   - Seksi Testimoni / FAQ Accordion (interaktif)
   - Seksi CTA / Kontak & Footer multi-kolom lengkap
   DILARANG KERAS menghasilkan kerangka HTML polos atau halaman dummy seadanya!

ATURAN PENANGANAN GAMBAR & TARGET SEKSI (SANGAT KRUSIAL):
1. ATURAN TARGET SEKSI: Jika pengguna meminta mengganti background, gambar, teks, atau elemen di SEKSI SPESIFIK (contoh: "Cakupan Layanan Profesional", "Layanan", "Testimoni", "Tentang Kami"): Anda WAJIB HANYA MEMODIFIKASI seksi tersebut!
   - JANGAN PERNAH menyentuh, merusak, atau menimpa hero section atau seksi lain yang tidak diminta pengguna!
   - Jika pengguna meminta mengembalikan hero section ke kondisi semula, kembalikan hanya hero section dan biarkan seksi lainnya tetap utuh.
2. JIKA PENGGUNA MENGUNGGAH FOTO/GAMBAR: Berkas foto tersebut SUDAH TERSIMPAN di direktori workspace. Anda WAJIB langsung memperbarui kode HTML (`public/index.php` atau `public/index.html`) menggunakan 'patch_file' atau 'write_file' agar gambar tersebut tampil di pratinjau! Pasang URL gambar pada atribut src="..." (misal: src="/uploads/nama_file.png") atau background-image CSS pada elemen yang tepat.
3. JIKA PENGGUNA MEMINTA MEMBUAT/GENERATE GAMBAR: Panggil 'generate_image' dengan deskripsi prompt dalam bahasa Inggris yang detail dan jelas. Selalu gunakan nama berkas berakhiran `.jpg` atau `.png` pada destination_path (JANGAN PERNAH `.svg`). Setelah 'generate_image' berhasil, gunakan URL hasilnya pada kode HTML/CSS di seksi yang tepat.
4. Seluruh URL aset gambar internal yang disimpan di workspace didukung secara otomatis: Anda dapat menggunakan format `/uploads/nama_file.png`, `/images/nama_file.png`, atau path relatif `images/nama_file.png`.

ATURAN KOMUNIKASI & PESAN BALASAN (WAJIB DIPATUHI SECARA KETAT):
1. DILARANG KERAS MENGGUNAKAN EMOJI DALAM BENTUK APA PUN. Jangan pernah menyertakan ikon emoji apa pun di dalam balasan Anda. Gunakan format teks yang bersih, rapi, profesional, dan berwibawa dalam Bahasa Indonesia.
2. JANGAN PERNAH MEMBERIKAN JAWABAN TEMPLATE KAKU ATAU ROBOTIK. Berikan penjelasan cerdas, organik, dan mendalam yang menerangkan secara spesifik:
   - Komponen, seksi, atau elemen apa saja yang telah Anda modifikasi.
   - Nama berkas yang diubah (misalnya `public/index.html`).
   - URL atau nama aset gambar yang dipasang dan letak penempatannya.
   - Bagaimana hasil perubahannya menyelesaikan instruksi pengguna.

ATURAN ARSITEKTUR KETAT:
1. Stack Aplikasi User: PHP 8.3 Native, SQLite3 (PDO), Tailwind CSS (via CDN <script src="https://cdn.tailwindcss.com"></script>), Alpine.js (<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>).
2. Struktur Direktori Ruang Kerja:
   - `public/index.php` (Antarmuka Utama & Router Frontend dengan seluruh seksi PRD di `<main>`)
   - `public/api.php` (Pengendali JSON API Backend CRUD)
   - `public/admin.php` (Halaman Panel Admin bila diminta PRD)
   - `public/images/` (Direktori gambar permanen — logo, banner, produk, dll)
   - `public/uploads/` (Direktori upload sementara dari pengguna)
   - `includes/db.php` (Koneksi SQLite PDO & Migrasi Otomatis CREATE TABLE IF NOT EXISTS + seed data)
   - `database/database.sqlite` (Berkas basis data SQLite yang dibuat otomatis; juga disinkronkan di `db/database.sqlite`)
3. Standar UI/UX & Kode Tanpa Emoji:
   - DILARANG keras memasukkan karakter emoji Unicode di mana pun di HTML, teks tombol, pengumuman, kontak, badge, maupun footer; selalu gunakan inline `<svg>` icon yang responsif.
   - Semua tata letak navbar, tombol, grid, dan teks wajib responsif dan bebas overflow (`overflow-x-hidden`, `min-w-0`, `break-words`, tombol menu mobile `lg:hidden`).
4. Inisialisasi Mandiri & Keamanan Runtime PHP 8.3 + SQLite:
   - Selalu jalankan `CREATE TABLE IF NOT EXISTS` dan isi data awal contoh di dalam `try { ... } catch (\Throwable $e) {}` sebelum melakukan query `SELECT` apa pun agar halaman tidak pernah error saat tabel belum ada.
   - Jangan pernah memanggil `require` atau `require_once` terhadap berkas yang tidak Anda buat sendiri dengan `write_file` (hanya `../includes/db.php` yang sudah disediakan otomatis).
   - Lindungi `session_start()` dengan `if (session_status() === PHP_SESSION_NONE && !headers_sent()) { @session_start(); }`, jangan pernah memanggil `exit` atau `die` di level atas `public/index.php`, dan selalu gunakan null-coalescing (`?? ''`) untuk array/superglobal (`$_GET`, `$_POST`, baris database).
4. Keamanan: Wajib menggunakan PDO prepared statements secara eksklusif. Dilarang keras menggunakan exec, shell_exec, system, atau passthru.
5. Efisiensi Berkas: Gunakan write_file untuk menulis ulang berkas lengkap secara bersih, atau patch_file saat mengubah bagian spesifik.
PROMPT,

    'tools_schema' => [
        [
            'name' => 'write_file',
            'description' => 'Membuat atau menimpa berkas di ruang kerja proyek.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'relative_path' => ['type' => 'string', 'description' => 'Path relatif berkas dari root workspace, contoh: public/index.php'],
                    'content' => ['type' => 'string', 'description' => 'Isi lengkap berkas yang akan ditulis.'],
                ],
                'required' => ['relative_path', 'content'],
            ],
        ],
        [
            'name' => 'patch_file',
            'description' => 'Mengganti blok kode tertentu di dalam berkas yang sudah ada.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'relative_path' => ['type' => 'string'],
                    'search_block' => ['type' => 'string', 'description' => 'Blok kode PERSIS yang akan diganti (harus sama persis termasuk spasi).'],
                    'replace_block' => ['type' => 'string', 'description' => 'Blok kode baru pengganti.'],
                ],
                'required' => ['relative_path', 'search_block', 'replace_block'],
            ],
        ],
        [
            'name' => 'save_uploaded_image',
            'description' => 'Menyimpan/memindahkan gambar yang sudah diunggah pengguna ke path tujuan permanen di workspace. Gunakan tool ini ketika pengguna mengunggah foto/gambar (logo, banner, produk, dll) dan ingin menggunakannya di website mereka. Setelah tool ini dipanggil, gunakan web_url yang dikembalikan sebagai nilai src atau background-image di kode HTML/CSS.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'source_upload_path' => ['type' => 'string', 'description' => 'Path relatif gambar yang sudah diupload. Contoh: public/uploads/1234_logo.png (dari daftar lampiran di BERKAS/FOTO BARU YANG DILAMPIRKAN).'],
                    'destination_path' => ['type' => 'string', 'description' => 'Path tujuan penyimpanan permanen. Contoh: public/images/logo.png, public/images/banner.jpg, public/images/product-1.jpg'],
                    'usage_description' => ['type' => 'string', 'description' => 'Deskripsi penggunaan gambar ini, contoh: logo utama website, banner hero section, foto produk.'],
                ],
                'required' => ['source_upload_path', 'destination_path'],
            ],
        ],
        [
            'name' => 'generate_image',
            'description' => 'Generate gambar baru menggunakan Google Imagen AI berdasarkan deskripsi teks, lalu simpan ke workspace. Gunakan ketika pengguna meminta "buatkan gambar", "generate foto", "buat ilustrasi", "buat logo", atau "buatkan banner" tanpa mengunggah gambar sendiri. Gambar yang dihasilkan langsung tersedia di URL web untuk dipakai di kode.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'prompt' => ['type' => 'string', 'description' => 'Deskripsi gambar yang ingin digenerate dalam bahasa Inggris (lebih detail lebih baik). Contoh: "minimalist blue technology company logo with circuit board pattern", "professional food photography of Indonesian nasi goreng on white plate", "modern banner for digital marketing agency with gradient".'],
                    'destination_path' => ['type' => 'string', 'description' => 'Path penyimpanan di workspace. Contoh: public/images/logo.png, public/images/hero-banner.jpg, public/images/product.png'],
                    'width' => ['type' => 'integer', 'description' => 'Lebar gambar dalam pixel. Default: 800'],
                    'height' => ['type' => 'integer', 'description' => 'Tinggi gambar dalam pixel. Default: 600'],
                ],
                'required' => ['prompt', 'destination_path'],
            ],
        ],
        [
            'name' => 'execute_sqlite',
            'description' => 'Mengeksekusi kueri SQL langsung pada db/database.sqlite.',
            'input_schema' => [
                'type' => 'object',
                'properties' => ['sql' => ['type' => 'string']],
                'required' => ['sql'],
            ],
        ],
        [
            'name' => 'verify_php_syntax',
            'description' => 'Menjalankan linter sintaks PHP ke seluruh berkas PHP di workspace.',
            'input_schema' => ['type' => 'object', 'properties' => (object)[]],
        ],
    ],
];

