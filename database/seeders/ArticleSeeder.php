<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Article;
use App\Models\User;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::where('role', 'admin')->value('id');

        $articles = [
            [
                'title' => 'Cara Membangun Aplikasi Web Full-Stack dengan AI Builder dalam Hitungan Menit',
                'slug' => 'cara-membangun-aplikasi-web-full-stack-dengan-ai-builder',
                'category' => 'Tutorial',
                'excerpt' => 'Pelajari langkah praktis merancang aplikasi web modern lengkap dengan basis data SQLite dan pratinjau langsung hanya bermodalkan instruksi bahasa Indonesia.',
                'meta_keywords' => 'ai web builder, tutorial laravel, aplikasi web instan, sqlite',
                'meta_description' => 'Panduan lengkap membuat aplikasi web full-stack otomatis menggunakan platform AI builder modern tanpa menulis kode rumit.',
                'social_title' => 'Bangun Web Full-Stack Cepat dengan AI Builder',
                'social_description' => 'Ubah ide bisnis menjadi aplikasi web aktif lengkap dengan subdomain dan basis data mandiri.',
                'is_published' => true,
                'published_at' => now()->subDays(3),
                'views_count' => 148,
                'content' => <<<HTML
<p>Membangun aplikasi web profesional kini tidak lagi membutuhkan waktu berminggu-minggu untuk menyiapkan kerangka proyek, koneksi basis data, dan antarmuka responsif. Dengan asisten rekayasa AI yang terintegrasi langsung pada ruang kerja sandbox, seluruh siklus pengembangan dapat dilakukan secara interaktif.</p>

<h2>1. Tentukan Tujuan dan Alur Bisnis Aplikasi</h2>
<p>Mulailah dengan menuliskan deskripsi aplikasi secara spesifik. Jelaskan siapa penggunanya, fitur utama yang dibutuhkan, serta jenis data yang harus disimpan. Semakin jelas instruksi Anda, semakin akurat struktur kode dan skema tabel yang dihasilkan.</p>

<h2>2. Manfaatkan Template Desain Terkurasi</h2>
<p>Agar tampilan antarmuka langsung terlihat profesional dan konsisten, pilih template sistem desain sebelum membuat proyek atau unggah panduan desain kustom Anda sendiri.</p>

<blockquote>
<p>Tips Praktis: Gunakan kalimat instruksi yang fokus pada satu fitur per iterasi percakapan agar Anda dapat memverifikasi hasilnya langsung pada panel pratinjau.</p>
</blockquote>

<h2>3. Uji Coba Langsung dan Publikasikan</h2>
<p>Setiap perubahan kode langsung tersimpan ke ruang kerja terisolasi dan dapat dilihat pada jendela pratinjau desktop, tablet, maupun ponsel. Setelah siap, hubungkan domain kustom atau ekspor seluruh kode sumber dalam bentuk arsip ZIP.</p>
HTML,
            ],
            [
                'title' => 'Panduan Konversi Aplikasi Web Menjadi Berkas Android APK & AAB Siap Rilis',
                'slug' => 'panduan-konversi-aplikasi-web-menjadi-android-apk-aab',
                'category' => 'Panduan Android',
                'excerpt' => 'Ketahui cara mengubah proyek aplikasi web responsif menjadi paket aplikasi Android native dengan nama paket kustom siap unggah ke Google Play Store.',
                'meta_keywords' => 'kompilasi apk, android webview, capacitor, google play aab',
                'meta_description' => 'Langkah mudah mengubah web app menjadi APK dan AAB Android siap pasang menggunakan pipeline otomatis.',
                'social_title' => 'Konversi Web ke Android APK & AAB Otomatis',
                'social_description' => 'Pelajari proses kompilasi aplikasi Android langsung dari ruang kerja Studio.',
                'is_published' => true,
                'published_at' => now()->subDays(2),
                'views_count' => 94,
                'content' => <<<HTML
<p>Menghadirkan aplikasi dalam bentuk instalasi Android memberi pengalaman pengguna yang jauh lebih cepat dan mudah diakses melalui layar beranda ponsel. Melalui modul kompilator terintegrasi, Anda tidak perlu menginstal Android Studio secara manual di komputer lokal.</p>

<h2>Persiapan Identitas Paket Aplikasi</h2>
<ul>
    <li><strong>Format Package Name:</strong> Gunakan pola domain terbalik seperti <code>com.perusahaan.namaaplikasi</code> tanpa spasi atau karakter khusus.</li>
    <li><strong>Responsivitas Antarmuka:</strong> Pastikan seluruh menu dan tombol navigasi nyaman disentuh pada layar berukuran 390px melalui mode pratinjau ponsel di Studio.</li>
</ul>

<h2>Memilih Output APK atau AAB</h2>
<p>Berkas <strong>APK Debug</strong> cocok untuk uji coba langsung di perangkat Android atau distribusi internal, sedangkan bundel <strong>AAB (Android App Bundle)</strong> merupakan format resmi yang diwajibkan untuk publikasi pada Google Play Console.</p>
HTML,
            ],
            [
                'title' => 'Strategi Optimasi SEO dan Custom Domain untuk Aplikasi Bisnis Digital',
                'slug' => 'strategi-optimasi-seo-dan-custom-domain-bisnis-digital',
                'category' => 'Bisnis Digital',
                'excerpt' => 'Tingkatkan kredibilitas merek serta jangkauan mesin pencari dengan menghubungkan domain mandiri bersertifikat SSL otomatis dan konfigurasi meta SEO yang tepat.',
                'meta_keywords' => 'custom domain, seo global, on-demand tls, indexing google',
                'meta_description' => 'Cara menghubungkan domain bisnis sendiri dan mengoptimalkan visibilitas website di mesin pencari.',
                'social_title' => 'Optimasi SEO & Custom Domain untuk Bisnis Digital',
                'social_description' => 'Maksimalkan trafik organik dan kepercayaan pelanggan dengan domain mandiri ber-SSL.',
                'is_published' => true,
                'published_at' => now()->subDay(),
                'views_count' => 76,
                'content' => <<<HTML
<p>Memiliki alamat domain sendiri seperti <code>tokoanda.com</code> merupakan langkah fundamental dalam membangun kepercayaan pelanggan. Dengan dukungan On-Demand TLS, sertifikat keamanan HTTPS diterbitkan secara otomatis tanpa konfigurasi server yang rumit.</p>

<h3>Langkah Menghubungkan Domain Mandiri</h3>
<ol>
    <li>Tambahkan catatan <strong>A Record</strong> atau <strong>CNAME</strong> pada panel DNS penyedia domain Anda.</li>
    <li>Masukkan nama domain di panel pengaturan Domain Kustom ruang kerja Anda.</li>
    <li>Lakukan verifikasi status DNS langsung dari modal studio untuk memastikan propagasi telah mengarah ke server tujuan.</li>
</ol>

<p>Lengkapi pula pengaturan SEO Global, meta deskripsi setiap artikel, serta gunakan fitur Submit URL agar pembaruan konten lebih cepat terindeks oleh mesin pencari.</p>
HTML,
            ],
        ];

        foreach ($articles as $art) {
            Article::updateOrCreate(['slug' => $art['slug']], array_merge($art, [
                'author_id' => $authorId,
            ]));
        }
    }
}
