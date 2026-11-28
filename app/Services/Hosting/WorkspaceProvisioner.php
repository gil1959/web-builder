<?php

namespace App\Services\Hosting;

use App\Models\Project;
use Illuminate\Support\Facades\File;

class WorkspaceProvisioner
{
    public function provision(Project $project): void
    {
        $dir = $project->absolute_storage_path;
        File::ensureDirectoryExists("{$dir}/public");
        File::ensureDirectoryExists("{$dir}/includes");
        File::ensureDirectoryExists("{$dir}/db");

        // public/index.php
        $indexPhp = <<<PHP
<?php
require_once __DIR__ . '/../includes/db.php';
\$pdo = \$pdo ?? (\$GLOBALS['pdo'] ?? null);
\$products = [];
if (\$pdo) {
    \$stmt = \$pdo->query("SELECT * FROM products ORDER BY id DESC");
    \$products = \$stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$project->name}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans p-6">
    <div class="max-w-4xl mx-auto bg-white p-6 rounded shadow">
        <h1 class="text-2xl font-bold text-blue-600 mb-2">{$project->name}</h1>
        <p class="text-sm text-slate-500 mb-6">Aplikasi PHP 8.3 Native, SQLite PDO, Tailwind CSS & Alpine.js Aktif</p>
        <div class="border-t pt-4">
            <h2 class="font-bold text-slate-800 mb-2">Daftar Produk Awal</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                <?php foreach (\$products as \$p): ?>
                    <li class="py-2 flex justify-between">
                        <span><?= htmlspecialchars(\$p['name']) ?></span>
                        <span class="font-bold text-blue-600">Rp <?= number_format(\$p['price'], 0, ',', '.') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</body>
</html>
PHP;

        // includes/db.php
        $dbPhp = <<<PHP
<?php
global \$pdo;
\$dbPath = __DIR__ . '/../db/database.sqlite';
if (!isset(\$pdo) || !(\$pdo instanceof PDO)) {
    try {
        \$pdo = new PDO("sqlite:" . \$dbPath);
        \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        \$pdo->exec("
            CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                price REAL NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");

        \$check = \$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        if (\$check == 0) {
            \$stmt = \$pdo->prepare("INSERT INTO products (name, price) VALUES (?, ?)");
            \$stmt->execute(['Beras Pandan Wangi 5kg', 78000]);
            \$stmt->execute(['Minyak Goreng 2L', 34500]);
            \$stmt->execute(['Kopi Arabika 200g', 42000]);
        }
    } catch (PDOException \$e) {
        die("Koneksi SQLite Gagal: " . \$e->getMessage());
    }
}
\$GLOBALS['pdo'] = \$pdo;
PHP;

        File::put("{$dir}/public/index.php", $indexPhp);
        File::put("{$dir}/includes/db.php", $dbPhp);
    }
}

