<?php

namespace App\Services\Hosting;

use App\Models\Project;
use ZipArchive;
use Illuminate\Support\Facades\File;
use Exception;

class ProjectExportService
{
    public function generateZip(Project $project): string
    {
        $exportDir = storage_path("app/exports");
        File::ensureDirectoryExists($exportDir);

        $zipPath = "{$exportDir}/{$project->subdomain}_cpanel_export.zip";

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception("Gagal membuat berkas arsip ZIP.");
        }

        // Add default .htaccess
        $htaccess = "# Konfigurasi Apache cPanel VibeCoder\nRewriteEngine On\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule ^(.*)$ public/index.php [L,QSA]\nOptions -Indexes\n";
        $zip->addFromString('.htaccess', $htaccess);

        // Add workspace files if exist or default PHP structure
        $workspaceDir = $project->absolute_storage_path;
        if (File::exists($workspaceDir)) {
            $files = File::allFiles($workspaceDir);
            foreach ($files as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($workspaceDir) + 1));
                if (!str_starts_with($relative, 'android-scaffold')) {
                    $zip->addFile($file->getPathname(), $relative);
                }
            }
        } else {
            // Default sample bundle
            $zip->addFromString('public/index.php', "<?php echo 'Aplikasi Web VibeCoder Aktif'; ?>");
            $zip->addFromString('includes/db.php', "<?php \$pdo = new PDO('sqlite:' . __DIR__ . '/../db/database.sqlite'); ?>");
            $zip->addFromString('README.md', "# {$project->name}\nAplikasi PHP 8.3 & SQLite mandiri siap diunggah ke cPanel.");
        }

        $zip->close();
        return $zipPath;
    }
}

