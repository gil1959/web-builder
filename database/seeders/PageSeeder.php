<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Page;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::updateOrCreate(['slug' => 'privacy-policy'], [
            'title' => 'Kebijakan Privasi',
            'meta_description' => 'Kebijakan privasi mengenai pengumpulan, pengelolaan, dan perlindungan data pribadi pengguna pada platform VibeCoder PaaS.',
            'is_active' => true,
            'content' => <<<HTML
<h2>1. Pendahuluan</h2>
<p>Kebijakan Privasi ini menjelaskan bagaimana kami mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pribadi Anda saat mengakses maupun menggunakan layanan platform pembangun aplikasi web kami.</p>

<h2>2. Informasi yang Kami Kumpulkan</h2>
<ul>
    <li><strong>Data Identitas Akun:</strong> Nama lengkap, alamat email, nomor telepon, alamat domisili, serta foto profil yang Anda unggah secara sukarela.</li>
    <li><strong>Data Proyek &amp; Ruang Kerja:</strong> Berkas kode sumber, deskripsi proyek, konfigurasi domain kustom, dan riwayat percakapan bersama asisten kecerdasan buatan.</li>
    <li><strong>Data Transaksi &amp; Pembayaran:</strong> Nomor faktur, nominal pembayaran, metode transfer, serta bukti pembayaran yang diunggah untuk verifikasi paket langganan.</li>
    <li><strong>Data Teknis:</strong> Alamat IP pengunjung, jenis peramban web, waktu akses, dan token langganan notifikasi push apabila Anda mengaktifkannya.</li>
</ul>

<h2>3. Penggunaan Data</h2>
<p>Data yang terkumpul digunakan secara bertanggung jawab untuk menyediakan layanan penyusunan aplikasi web, memverifikasi keamanan akun melalui kode OTP, memproses aktivasi paket berlangganan, serta mengirimkan pembaruan penting terkait sistem.</p>

<h2>4. Keamanan &amp; Perlindungan Data</h2>
<p>Setiap ruang kerja pengguna diisolasi secara independen dengan basis data terpisah. Kredensial sensitif seperti kata sandi dan kunci API disimpan dalam bentuk terenkripsi sesuai standar keamanan industri.</p>

<h2>5. Hubungi Kami</h2>
<p>Apabila Anda memiliki pertanyaan mengenai kebijakan privasi atau ingin mengajukan permintaan penghapusan data akun, silakan hubungi tim dukungan resmi kami melalui kontak yang tertera pada bagian kaki halaman.</p>
HTML,
        ]);

        Page::updateOrCreate(['slug' => 'terms-conditions'], [
            'title' => 'Syarat & Ketentuan',
            'meta_description' => 'Syarat dan ketentuan penggunaan platform, aturan langganan, hak cipta hasil aplikasi, serta batasan tanggung jawab layanan.',
            'is_active' => true,
            'content' => <<<HTML
<h2>1. Persetujuan Pengguna</h2>
<p>Dengan mendaftarkan akun atau menggunakan layanan platform kami, Anda menyatakan telah membaca, memahami, dan menyetujui seluruh Syarat dan Ketentuan yang berlaku di bawah ini.</p>

<h2>2. Penggunaan Layanan &amp; Kredit Token AI</h2>
<ul>
    <li>Pengguna wajib memberikan informasi pendaftaran yang akurat dan menjaga kerahasiaan kata sandi maupun kode verifikasi OTP akun.</li>
    <li>Setiap paket memiliki batas kuota proyek, alokasi kredit token AI, serta hak akses fitur tertentu sesuai konfigurasi paket yang dipilih.</li>
    <li>Penggunaan platform dilarang keras untuk membangun situs penipuan, malware, phishing, atau konten yang melanggar hukum Republik Indonesia.</li>
</ul>

<h2>3. Kepemilikan Kode Sumber</h2>
<p>Seluruh kode sumber aplikasi web maupun berkas kompilasi Android yang dihasilkan melalui ruang kerja Anda sepenuhnya menjadi hak milik Anda untuk dijalankan pada hosting pribadi maupun dipublikasikan secara komersial sesuai ketentuan paket aktif.</p>

<h2>4. Pembayaran &amp; Kebijakan Langganan</h2>
<p>Pembayaran paket dilakukan melalui gerbang pembayaran resmi atau transfer bank manual sesuai nominal tagihan beserta kode unik yang tertera pada faktur. Aktivasi paket berlaku sesuai durasi masa aktif yang ditentukan.</p>

<h2>5. Perubahan Ketentuan</h2>
<p>Pengelola platform berhak memperbarui syarat dan ketentuan ini sewaktu-waktu guna menyesuaikan perkembangan fitur layanan dan peraturan perundang-undangan yang berlaku.</p>
HTML,
        ]);
    }
}
