<?php

namespace App\Services\Hosting;

use App\Models\Project;
use Illuminate\Support\Facades\File;
use PDO;
use PDOException;

class WorkspaceProvisioner
{
    public function provision(Project $project): void
    {
        $dir = $project->absolute_storage_path;
        File::ensureDirectoryExists("{$dir}/public");
        File::ensureDirectoryExists("{$dir}/includes");
        File::ensureDirectoryExists("{$dir}/db");
        File::ensureDirectoryExists("{$dir}/database");

        // Pastikan includes/db.php dan file SQLite tersedia untuk proyek PHP
        $dbPhp = <<<'PHP'
<?php
global $pdo;
$dbPath = __DIR__ . '/../database/database.sqlite';
if (!is_dir(dirname($dbPath))) {
    @mkdir(dirname($dbPath), 0775, true);
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    try {
        $pdo = new PDO("sqlite:" . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        $pdo = null;
    }
}
$GLOBALS['pdo'] = $pdo;
PHP;
        if (!File::exists("{$dir}/includes/db.php")) {
            File::put("{$dir}/includes/db.php", $dbPhp);
        }
        $dbFile = "{$dir}/database/database.sqlite";
        if (!File::exists($dbFile)) {
            @touch($dbFile);
        }

        $hasPhp = File::exists("{$dir}/public/index.php");
        $hasHtml = File::exists("{$dir}/public/index.html");
        if ($hasPhp || $hasHtml) {
            return;
        }

        // Hanya inisialisasi halaman status netral bila ruang kerja benar-benar masih kosong (misalnya dari seeder)
        $isPhpStack = in_array($project->tech_stack, ['laravel', 'php'], true);
        $targetFile = $isPhpStack ? "{$dir}/public/index.php" : "{$dir}/public/index.html";
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars($project->description ?: 'Gunakan chat studio AI untuk membangun halaman website ini.', ENT_QUOTES, 'UTF-8');

        $neutralHtml = <<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$appName}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-6 font-sans">
    <div class="max-w-xl w-full bg-white border border-slate-200 rounded-2xl shadow-sm p-8 text-center space-y-4">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">Workspace Siap</span>
        <h1 class="text-2xl font-bold text-slate-900">{$appName}</h1>
        <p class="text-sm text-slate-600">{$description}</p>
        <p class="text-xs text-slate-500">Halaman antarmuka belum dihasilkan oleh AI. Kirimkan instruksi melalui Chat Studio AI di panel kiri untuk merender tampilan website sesuai kebutuhan Anda.</p>
    </div>
</body>
</html>
HTML;

        File::put($targetFile, $neutralHtml);
    }
}
