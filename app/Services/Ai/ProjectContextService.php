<?php

namespace App\Services\Ai;

use App\Models\Project;
use Illuminate\Support\Facades\File;

class ProjectContextService
{
    /**
     * Dapatkan dan sinkronkan konteks permanen proyek (PROJECT_CONTEXT.md)
     */
    public function getOrInitializeContext(Project $project): string
    {
        $storagePath = $project->absolute_storage_path;
        $contextFile = "{$storagePath}/PROJECT_CONTEXT.md";

        if (!File::exists($contextFile)) {
            $this->initializeContextFile($project, $contextFile);
        }

        return File::get($contextFile);
    }

    /**
     * Catat direktif dan preferensi baru dari pengguna ke dalam memory proyek
     */
    public function recordUserDirective(Project $project, string $userPrompt, array $attachments = []): void
    {
        $storagePath = $project->absolute_storage_path;
        $contextFile = "{$storagePath}/PROJECT_CONTEXT.md";

        if (!File::exists($contextFile)) {
            $this->initializeContextFile($project, $contextFile);
        }

        $timestamp = now()->toDateTimeString();
        $entry = "\n### [{$timestamp}] Instruksi Pengguna:\n";
        $entry .= "- **Permintaan:** " . trim($userPrompt) . "\n";

        if (!empty($attachments)) {
            $entry .= "- **Aset/Berkas Terlampir (TERSEDIA DI WORKSPACE):**\n";
            foreach ($attachments as $att) {
                $name = $att['name'] ?? 'Berkas';
                $url  = $att['url'] ?? '';
                $path = $att['path'] ?? '';
                $mime = $att['mime_type'] ?? '';
                $isImg = str_starts_with($mime, 'image/');
                $typeLabel = $isImg ? '[GAMBAR]' : '[DOKUMEN]';
                $entry .= "  * {$typeLabel} `{$name}` — Path Upload: `{$path}` — URL Web: `{$url}` — MIME: {$mime}\n";
                if ($isImg) {
                    $entry .= "    -> AI WAJIB: Panggil save_uploaded_image(source_upload_path='{$path}', destination_path='public/images/{$name}') lalu pasang URL hasilnya di kode HTML!\n";
                } elseif (!empty($att['extracted_text'])) {
                    $excerpt = mb_substr((string) $att['extracted_text'], 0, 8000, 'UTF-8');
                    $entry .= "    -> Ringkasan Isi Dokumen:\n```\n{$excerpt}\n```\n";
                }
            }
        }

        File::append($contextFile, $entry);
    }

    /**
     * Inisialisasi berkas spesifikasi konteks awal proyek
     */
    private function initializeContextFile(Project $project, string $contextFile): void
    {
        $storagePath = $project->absolute_storage_path;
        File::ensureDirectoryExists($storagePath);

        $designMd = '';
        if (File::exists("{$storagePath}/DESIGN.md")) {
            $designMd = mb_substr(File::get("{$storagePath}/DESIGN.md"), 0, 35000, 'UTF-8');
        } else {
            $resolvedDesign = app(ProjectGeneratorService::class)->resolveDesignSpec($project);
            $designMd = mb_substr($resolvedDesign, 0, 35000, 'UTF-8');
        }

        $descText = trim((string) ($project->description ?? ''));
        $reqText = trim((string) ($project->requirements ?? ''));
        if ($reqText === '' && File::exists("{$storagePath}/PRD.md")) {
            $reqText = mb_substr((string) File::get("{$storagePath}/PRD.md"), 0, 60000, 'UTF-8');
        }

        $content = <<<MARKDOWN
# DOKUMEN SPESIFIKASI & KONTEKS PERMANEN PROYEK
Dokumen ini adalah acuan permanen (single source of truth) untuk seluruh agen AI yang merekayasa dan mengedit aplikasi ini.

## 1. Identitas Proyek
- **Nama Aplikasi:** {$project->name}
- **Subdomain:** {$project->subdomain}
- **Teknologi / Stack:** {$project->tech_stack}
- **Tanggal Dibuat:** {$project->created_at}

## 2. Deskripsi & PRD Asli Pengguna
### Deskripsi Aplikasi
{$descText}

### Persyaratan & Dokumen PRD Lengkap
{$reqText}

## 3. Spesifikasi Desain & Visual (DESIGN.md)
{$designMd}

## 4. Riwayat Direktif & Preferensi Kumulatif Pengguna
MARKDOWN;

        File::put($contextFile, trim($content));
    }

    /**
     * Bangun System Prompt komprehensif berisi seluruh konteks proyek nyata
     */
    public function buildFullSystemPrompt(Project $project, string $primaryFile, array $clientAttachments = []): string
    {
        $storagePath = $project->absolute_storage_path;
        $contextMd = $this->getOrInitializeContext($project);

        $activeCode = '';
        if (File::exists("{$storagePath}/{$primaryFile}")) {
            $activeCode = mb_substr(File::get("{$storagePath}/{$primaryFile}"), 0, 45000, 'UTF-8');
        }

        $prdSection = '';
        if (File::exists("{$storagePath}/PRD.md")) {
            $prdContent = mb_substr(File::get("{$storagePath}/PRD.md"), 0, 40000, 'UTF-8');
            $prdSection = "\nDOKUMEN PRD RESMI PROYEK (PRD.MD):\n{$prdContent}\n";
        }

        // Daftar aset publik (uploads + images)
        $assetsList = [];
        foreach (['public/uploads', 'public/images'] as $dir) {
            if (is_dir("{$storagePath}/{$dir}")) {
                foreach (File::files("{$storagePath}/{$dir}") as $f) {
                    $relDir = str_replace($storagePath . '/', '', dirname($f->getPathname()));
                    $assetsList[] = "/{$relDir}/" . $f->getFilename();
                }
            }
        }
        $assetsDoc = !empty($assetsList)
            ? implode(', ', $assetsList)
            : 'Belum ada aset khusus yang diunggah.';

        // Bagian lampiran baru dari chat ini — SANGAT PENTING untuk AI
        $uploadedDoc = '';
        $hasImages = false;
        $hasTextDocs = false;
        if (!empty($clientAttachments)) {
            $uploadedDoc = "TINDAKAN WAJIB - BERKAS ATAU FOTO BARU YANG DILAMPIRKAN PENGGUNA PADA CHAT INI:\n";
            foreach ($clientAttachments as $att) {
                $mime = $att['mime_type'] ?? '';
                $isImg = str_starts_with($mime, 'image/');
                $typeLabel = $isImg ? '[GAMBAR]' : '[DOKUMEN]';
                if ($isImg) {
                    $hasImages = true;
                }
                $uploadedDoc .= "  {$typeLabel} Nama: {$att['name']} | Path Upload: {$att['path']} | URL Web: {$att['url']}\n";
                if (!$isImg && !empty($att['extracted_text'])) {
                    $hasTextDocs = true;
                    $docBody = mb_substr((string) $att['extracted_text'], 0, 40000, 'UTF-8');
                    $uploadedDoc .= "\n--- ISI LENGKAP DOKUMEN LAMPIRAN: {$att['name']} ---\n{$docBody}\n--- AKHIR DOKUMEN ---\n";
                }
            }
            if ($hasImages) {
                $uploadedDoc .= "\nPANDUAN PENERAPAN FOTO/GAMBAR PENGGUNA:\n";
                $uploadedDoc .= "- Foto di atas SUDAH TERSIMPAN di disk workspace Anda!\n";
                $uploadedDoc .= "- Anda BISA LANGSUNG memanggil 'patch_file' atau 'write_file' untuk memasang foto tersebut ke kode HTML pada atribut src=\"...\" (misal src=\"/uploads/nama_file.png\" atau src=\"/workspaces/{$project->subdomain}/uploads/nama_file.png\").\n";
                $uploadedDoc .= "- Anda juga dapat memanggil 'save_uploaded_image' untuk menyalin foto ke public/images/logo.png, NAMUN Anda HARUS memastikan kode HTML pada {$primaryFile} juga diperbarui agar gambar langsung tampil di pratinjau!\n";
                $uploadedDoc .= "- JANGAN PERNAH hanya menyebut gambar ada tanpa memperbarui kode HTML. Kode berkas utama WAJIB diubah agar gambar langsung muncul di pratinjau!\n";
            }
            if ($hasTextDocs) {
                $uploadedDoc .= "\nPANDUAN PENERAPAN DOKUMEN LAMPIRAN (.MD / .TXT / .DOCX / .PDF):\n";
                $uploadedDoc .= "- Anda WAJIB membaca seluruh isi dokumen di atas dan langsung mengimplementasikan fitur/seksi/perubahan yang diminta ke kode proyek (`public/index.php`, `includes/db.php`, `public/api.php`, dll) menggunakan tool `write_file` atau `patch_file`.\n";
            }
        }

        $hasThemeCss = File::exists("{$storagePath}/public/design-theme.css");
        $themeCssNote = $hasThemeCss
            ? "- Stylesheet Tema Desain Resmi: `public/design-theme.css` (WAJIB tetap dimuat via `<link rel=\"stylesheet\" href=\"design-theme.css\">` dan jangan dihapus/ditimpa kecuali pengguna meminta ubah tema).\n"
            : '';

        $universalSkills = AiSkillsPrompt::universalUiAndEngineeringSkills();

        $systemPrompt = config('ai_agent.system_prompt') . "\n\n" .
            $universalSkills . "\n\n" .
            "====================================================================\n" .
            "SPESIFIKASI & MEMORI KONTEKS PERMANEN PROYEK (WAJIB DIPATUHI):\n" .
            "====================================================================\n" .
            $contextMd . "\n" . $prdSection . "\n" .
            "--------------------------------------------------------------------\n" .
            "STATUS RUANG KERJA AKTIF SAAT INI:\n" .
            "- Berkas Utama yang Sedang Berjalan: {$primaryFile}\n" .
            $themeCssNote .
            "- Seluruh Aset Tersedia di Workspace (/public/uploads dan /public/images): {$assetsDoc}\n" .
            ($uploadedDoc ? "\n{$uploadedDoc}\n" : "") .
            "--------------------------------------------------------------------\n\n" .
            "ISI KODE SUMBER LENGKAP SAAT INI ({$primaryFile}):\n" .
            "```\n{$activeCode}\n```\n\n" .
            "PANDUAN EKSEKUSI WAJIB:\n" .
            "1. JANGAN PERNAH MENGGANTI seluruh isi berkas dengan template dummy singkat! Anda wajib mempertahankan struktur HTML, teks, header, navigasi, dan seluruh komponen yang sudah ada, lalu terapkan perubahan yang diminta.\n" .
            "2. ATURAN SEKSI SPESIFIK: Jika pengguna meminta mengganti background/gambar pada seksi tertentu (misal: 'Cakupan Layanan Profesional' atau 'Layanan'), ubah HANYA seksi tersebut. JANGAN PERNAH merusak atau mengubah seksi lain seperti Hero section kecuali secara gamblang diminta!\n" .
            "3. Jika pengguna meminta ganti logo/gambar/banner dengan foto yang diunggah: LANGSUNG perbarui berkas `{$primaryFile}` (menggunakan patch_file atau write_file) agar atribut src pada tag img atau favicon langsung mengarah ke URL foto tersebut! Jangan biarkan pratinjau kosong atau logo lama tetap terpasang.\n" .
            "4. Jika pengguna minta generate gambar tanpa upload: panggil generate_image dengan prompt detail bahasa Inggris, lalu pasang hasilnya di kode pada seksi yang tepat (ekstensi .jpg / .png, BUKAN .svg).\n" .
            "5. Jika teknologi adalah NEXTJS atau HTML, JANGAN menulis tag PHP (<?php require_once ... ?>). Gunakan HTML5 + Tailwind CSS + Alpine.js modern.\n" .
            "6. JANGAN PERNAH menyuruh pengguna mengedit file sendiri! Seluruh perubahan WAJIB langsung diterapkan.\n" .
            "7. KONSISTENSI DESIGN.MD: Pertahankan palet warna, variabel CSS (`design-theme.css`), tipografi, dan gaya estetika dari `DESIGN.md` proyek ini di seluruh halaman yang dibuat atau diubah, kecuali pengguna secara eksplisit meminta mengganti tema warna/desain.\n" .
            "8. Berikan balasan penjelasan yang MENDALAM, RINCI, DAN ORGANIK (BUKAN TEMPLATE KAKU): sebutkan apa saja yang diubah, berkas mana yang dimodifikasi, di bagian/seksi mana letak perubahannya, dan bagaimana hasilnya. DILARANG menggunakan emoji apapun.\n";

        return $systemPrompt;
    }
}
