<?php

namespace App\Services\Hosting;

use App\Models\Project;
use App\Services\Ai\ProjectGeneratorService;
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

        // Pastikan includes/db.php tersedia untuk proyek berbasis PHP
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

        // Bangun struktur halaman web lengkap (Navbar, Hero, Features, Services, Pricing, Steps, FAQ, Footer)
        // alih-alih halaman dummy minimalis agar pratinjau langsung tampil profesional
        $generator = app(ProjectGeneratorService::class);
        $designSpec = $generator->resolveDesignSpec($project);
        $stack = $project->tech_stack ?: 'laravel';
        $generator->generateCompleteScaffold($project, $stack, $designSpec);
    }
}
