<?php
/**
 * VibeCoder PaaS / Web Builder - cPanel No-Terminal Web Installer
 * Mendukung struktur folder terpisah (/home/USER/web-builder-core & /home/USER/public_html)
 * serta dapat menjalankan Composer & Laravel Artisan sepenuhnya via PHP tanpa akses SSH/Terminal.
 *
 * PENTING: Segera hapus berkas ini setelah proses deploy selesai!
 */

declare(strict_types=1);

session_start();

header('X-Robots-Tag: noindex, nofollow', true);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

/**
 * Cari direktori core Laravel secara otomatis (folder terpisah atau standar).
 */
function detectCorePath(?string $override = null): ?string
{
    $candidates = [];
    if ($override !== null && $override !== '') {
        $candidates[] = $override;
        $candidates[] = __DIR__ . '/../' . ltrim($override, '/\\');
    }
    if (!empty($_SESSION['deploy_core_path'])) {
        $candidates[] = $_SESSION['deploy_core_path'];
    }
    $candidates[] = __DIR__ . '/../web-builder-core';
    $candidates[] = __DIR__ . '/../web-builder';
    $candidates[] = __DIR__ . '/../laravel-core';
    $candidates[] = __DIR__ . '/../core';
    $candidates[] = __DIR__ . '/..';

    foreach ($candidates as $path) {
        $real = @realpath($path);
        if ($real && is_dir($real) && (file_exists($real . '/artisan') || file_exists($real . '/composer.json'))) {
            return $real;
        }
    }

    return null;
}

/**
 * Baca variabel dari file .env secara aman.
 */
function parseEnvFile(string $envPath): array
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return [];
    }
    $vars = [];
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) {
        return [];
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
            $val = substr($val, 1, -1);
        } elseif (($hashPos = strpos($val, ' #')) !== false) {
            $val = trim(substr($val, 0, $hashPos));
        }
        $vars[$key] = $val;
    }
    return $vars;
}

/**
 * Cek apakah fungsi PHP tersedia dan tidak masuk daftar disable_functions.
 */
function isPhpFunctionUsable(string $fn): bool
{
    if (!function_exists($fn)) {
        return false;
    }
    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    return !in_array($fn, $disabled, true);
}

/**
 * Helper HTML escape.
 */
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Jalankan perintah Artisan Laravel secara murni lewat PHP (tanpa exec/shell).
 */
function runArtisanInProcess(string $corePath, string $command, array $params = []): array
{
    if (!file_exists($corePath . '/vendor/autoload.php')) {
        return [false, 'Folder vendor belum terpasang. Jalankan Composer Install terlebih dahulu.'];
    }
    if (!file_exists($corePath . '/bootstrap/app.php')) {
        return [false, 'Berkas bootstrap/app.php tidak ditemukan di folder core: ' . $corePath];
    }

    try {
        @set_time_limit(180);
        require_once $corePath . '/vendor/autoload.php';
        $app = require $corePath . '/bootstrap/app.php';
        if (method_exists($app, 'usePublicPath')) {
            $app->usePublicPath(__DIR__);
        }
        $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
        $exitCode = $kernel->call($command, $params);
        $output = trim((string) $kernel->output());
        return [$exitCode === 0, $output !== '' ? $output : ("Perintah '{$command}' selesai dengan kode status: {$exitCode}")];
    } catch (\Throwable $ex) {
        return [false, 'Error Artisan (' . $command . '): ' . $ex->getMessage()];
    }
}

/**
 * Siapkan seluruh direktori storage dan bootstrap/cache dengan hak akses 0775.
 */
function prepareStorageDirectories(string $corePath): array
{
    $dirs = [
        'storage',
        'storage/app',
        'storage/app/public',
        'storage/app/private',
        'storage/app/prds',
        'storage/app/exports',
        'storage/app/keystore',
        'storage/framework',
        'storage/framework/cache',
        'storage/framework/cache/data',
        'storage/framework/cache/composer',
        'storage/framework/sessions',
        'storage/framework/testing',
        'storage/framework/views',
        'storage/logs',
        'storage/workspaces',
        'storage/custom_domains',
        'storage/builds',
        'bootstrap/cache',
    ];
    $created = [];
    $failed = [];
    foreach ($dirs as $rel) {
        $full = $corePath . '/' . $rel;
        if (!is_dir($full)) {
            if (@mkdir($full, 0775, true)) {
                $created[] = "Dibuat: {$rel}";
            } else {
                $failed[] = "Gagal buat: {$rel}";
            }
        } else {
            @chmod($full, 0775);
            $created[] = "OK (0775): {$rel}";
        }
    }

    $ok = empty($failed);
    $status = $ok
        ? 'Seluruh direktori storage dan bootstrap/cache berhasil disiapkan.'
        : 'Sebagian direktori gagal dibuat/diubah hak aksesnya.';
    return [$ok, $status, implode("\n", array_merge($failed, $created))];
}

/**
 * Hapus berkas cache lama di bootstrap/cache agar provider dev (misal Collision) tidak dipanggil di produksi.
 */
function purgeStaleBootstrapCache(string $corePath): array
{
    $removed = [];
    foreach (['packages.php', 'services.php', 'config.php', 'routes-v7.php'] as $file) {
        $full = $corePath . '/bootstrap/cache/' . $file;
        if (is_file($full) && @unlink($full)) {
            $removed[] = 'Dihapus cache lama: bootstrap/cache/' . $file;
        }
    }
    return $removed;
}

/**
 * Sinkronkan seluruh isi folder core/public (build/, index.php, .htaccess, uploads/, deploy-setup.php) ke folder publik aktif via PHP.
 */
function syncPublicFromCore(string $corePath, string $publicDir): array
{
    $srcBase = @realpath($corePath . '/public');
    $destBase = @realpath($publicDir) ?: rtrim($publicDir, '/\\');

    if (!$srcBase || !is_dir($srcBase)) {
        return [false, 'Folder sumber public/ di core tidak ditemukan: ' . $corePath . '/public', ''];
    }
    if ($srcBase === $destBase) {
        return [true, 'Folder core/public sama dengan folder publik saat ini, tidak perlu menyalin.', "Lokasi: {$destBase}"];
    }

    $copied = 0;
    $errors = [];

    // Bersihkan aset Vite lama di public_html/build/assets agar tidak menumpuk
    $oldBuildAssets = $destBase . '/build/assets';
    if (is_dir($oldBuildAssets)) {
        $oldItems = @scandir($oldBuildAssets) ?: [];
        foreach ($oldItems as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $oldFile = $oldBuildAssets . '/' . $item;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
    }

    $copyRecursive = function (string $src, string $dst) use (&$copyRecursive, &$copied, &$errors): void {
        if (!is_dir($dst) && !@mkdir($dst, 0755, true)) {
            $errors[] = "Gagal membuat direktori: {$dst}";
            return;
        }
        $items = @scandir($src);
        if ($items === false) {
            $errors[] = "Gagal membaca direktori: {$src}";
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || $item === 'storage') {
                continue;
            }
            $s = $src . '/' . $item;
            $d = $dst . '/' . $item;
            if (is_dir($s)) {
                $copyRecursive($s, $d);
            } elseif (is_file($s)) {
                if (@copy($s, $d)) {
                    $copied++;
                } else {
                    $errors[] = "Gagal menyalin: {$item}";
                }
            }
        }
    };

    $copyRecursive($srcBase, $destBase);

    if (!empty($errors)) {
        return [false, "Sinkronisasi selesai dengan " . count($errors) . " kendala ({$copied} berkas tersalin).", implode("\n", $errors)];
    }

    return [true, "Berhasil menyalin {$copied} berkas dari core/public ke folder publik aktif.", "Sumber: {$srcBase}\nTujuan: {$destBase}"];
}

/**
 * Unduh composer-stable.phar dan jalankan composer install --no-dev lewat PHP tanpa terminal.
 */
function installVendorViaComposer(string $corePath): array
{
    @ignore_user_abort(true);
    @set_time_limit(300);
    if (@ini_set('memory_limit', '-1') === false) {
        @ini_set('memory_limit', '1024M');
    }

    if (!file_exists($corePath . '/composer.json')) {
        return [false, 'composer.json tidak ditemukan di ' . $corePath, ''];
    }

    $composerHome = $corePath . '/storage/framework/cache/composer';
    if (!is_dir($composerHome)) {
        @mkdir($composerHome, 0755, true);
    }

    // Simpan composer.phar di storage/framework/cache/composer (ter-ignore Git) agar root repo cPanel tetap bersih
    $legacyPhar = $corePath . '/composer.phar';
    if (is_file($legacyPhar)) {
        @unlink($legacyPhar);
    }
    $composerPhar = $composerHome . '/composer.phar';
    $logLines = [];

    if (!is_file($composerPhar) || filesize($composerPhar) < 500000) {
        $composerUrl = 'https://getcomposer.org/composer-stable.phar';
        $pharBytes = false;

        if (function_exists('curl_init')) {
            $ch = curl_init($composerUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 90,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'VibeCoder-WebInstaller/1.0',
            ]);
            $res = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            if ($res !== false && $httpCode >= 200 && $httpCode < 300) {
                $pharBytes = $res;
            } else {
                $logLines[] = "cURL download composer.phar gagal (HTTP {$httpCode}): {$curlErr}";
            }
        }

        if ($pharBytes === false && ini_get('allow_url_fopen')) {
            $pharBytes = @file_get_contents($composerUrl);
        }

        if ($pharBytes === false || strlen($pharBytes) < 500000) {
            return [
                false,
                'Gagal mengunduh composer-stable.phar dari getcomposer.org.',
                implode("\n", $logLines) . "\nPastikan outbound HTTPS aktif atau gunakan metode cadangan ekstrak vendor.zip.",
            ];
        }

        if (@file_put_contents($composerPhar, $pharBytes) === false) {
            return [false, "Gagal menulis composer.phar ke {$composerPhar}.", ''];
        }
        $logLines[] = 'Berhasil mengunduh composer.phar ke cache storage (' . round(strlen($pharBytes) / 1024 / 1024, 2) . ' MB).';
    } else {
        $logLines[] = 'Menggunakan composer.phar yang sudah ada di ' . $composerPhar;
    }

    putenv('COMPOSER_HOME=' . $composerHome);
    putenv('COMPOSER_ALLOW_SUPERUSER=1');
    putenv('COMPOSER_MEMORY_LIMIT=-1');
    putenv('COMPOSER_NO_INTERACTION=1');
    $_ENV['COMPOSER_HOME'] = $composerHome;
    $_SERVER['COMPOSER_HOME'] = $composerHome;

    $ranComposer = false;
    $composerOk = false;
    $statusMsg = '';

    // Metode Utama: Jalankan Composer in-process via Phar dengan --no-scripts agar aman meski proc_open dimatikan
    if (class_exists('Phar')) {
        try {
            $prevCwd = getcwd();
            @chdir($corePath);
            require_once 'phar://' . $composerPhar . '/vendor/autoload.php';
            $input = new \Symfony\Component\Console\Input\ArrayInput([
                'command' => 'install',
                '--no-dev' => true,
                '--optimize-autoloader' => true,
                '--prefer-dist' => true,
                '--no-scripts' => true,
                '--no-interaction' => true,
                '--working-dir' => $corePath,
            ]);
            $output = new \Symfony\Component\Console\Output\BufferedOutput();
            $application = new \Composer\Console\Application();
            $application->setAutoExit(false);
            $code = $application->run($input, $output);
            if ($prevCwd) {
                @chdir($prevCwd);
            }
            $logLines[] = trim($output->fetch());
            $ranComposer = true;
            $composerOk = ($code === 0 && file_exists($corePath . '/vendor/autoload.php'));
            $statusMsg = $composerOk
                ? 'Composer install (--no-dev) berhasil dan folder vendor sudah siap!'
                : "Composer selesai dengan kode status {$code}. Periksa log di bawah.";
        } catch (\Throwable $ce) {
            $logLines[] = 'In-process Phar Composer kendala: ' . $ce->getMessage();
        }
    }

    // Metode Fallback: proc_open bila Phar tidak tersedia
    if (!$ranComposer && isPhpFunctionUsable('proc_open')) {
        $cmd = 'php ' . escapeshellarg($composerPhar) . ' install --no-dev --optimize-autoloader --prefer-dist --no-scripts --no-interaction --working-dir=' . escapeshellarg($corePath) . ' 2>&1';
        $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open($cmd, $spec, $pipes, $corePath);
        if (is_resource($proc)) {
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            $logLines[] = trim($stdout . "\n" . $stderr);
            $composerOk = ($code === 0 && file_exists($corePath . '/vendor/autoload.php'));
            $statusMsg = $composerOk
                ? 'Composer install via proc_open berhasil!'
                : "Composer proc_open selesai dengan kode {$code}.";
        }
    }

    if (!$ranComposer && !$composerOk && empty($statusMsg)) {
        $statusMsg = 'Ekstensi Phar dan proc_open sama-sama tidak aktif di server ini.';
    }

    // Hapus cache lama (misal sisa packages.php yang masih memuat Collision dev provider), lalu jalankan package:discover
    if ($composerOk && file_exists($corePath . '/vendor/autoload.php')) {
        $purged = purgeStaleBootstrapCache($corePath);
        foreach ($purged as $pLine) {
            $logLines[] = $pLine;
        }
        [$discOk, $discOut] = runArtisanInProcess($corePath, 'package:discover');
        $logLines[] = '[artisan package:discover] ' . ($discOk ? 'OK' : 'PERINGATAN') . "\n" . $discOut;
    }

    return [$composerOk, $statusMsg, implode("\n", array_filter($logLines))];
}

/**
 * Buat symlink public_html/storage -> core/storage/app/public atau konfirmasi rute fallback.
 */
function createStorageSymlink(string $corePath): array
{
    $target = $corePath . '/storage/app/public';
    $link = __DIR__ . '/storage';
    if (!is_dir($target)) {
        @mkdir($target, 0775, true);
    }
    if (is_link($link)) {
        return [true, 'Symlink public_html/storage sudah terpasang.', 'Target symlink saat ini: ' . (@readlink($link) ?: '(tidak terbaca)')];
    }
    if (file_exists($link)) {
        return [true, 'Folder/file public_html/storage sudah ada.', "Catatan: jika folder ini bukan symlink, aplikasi tetap melayani berkas melalui rute fallback PHP /storage/{path} di routes/web.php."];
    }
    if (isPhpFunctionUsable('symlink') && @symlink($target, $link)) {
        return [true, 'Symlink storage berhasil dibuat!', "Symlink: {$link} -> {$target}"];
    }
    return [
        true,
        'Fungsi symlink() dibatasi oleh hosting, namun rute fallback otomatis aktif.',
        "routes/web.php memiliki rute fallback /storage/{path} yang membaca langsung dari {$target}. Gambar logo, avatar, dan artikel tetap tampil normal.",
    ];
}

/**
 * Uji koneksi database PDO berdasarkan file .env.
 */
function testDatabaseConnection(string $corePath, array $envVars): array
{
    $conn = strtolower((string) ($envVars['DB_CONNECTION'] ?? 'mysql'));
    try {
        if ($conn === 'sqlite') {
            $dbPath = (string) ($envVars['DB_DATABASE'] ?? ($corePath . '/database/database.sqlite'));
            if (!str_starts_with($dbPath, '/') && !preg_match('/^[A-Za-z]:/', $dbPath)) {
                $dbPath = $corePath . '/' . ltrim($dbPath, '/\\');
            }
            $pdo = new \PDO('sqlite:' . $dbPath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN);
            return [true, 'Koneksi SQLite berhasil (' . count($tables) . ' tabel ditemukan).', "Path SQLite: {$dbPath}\nDaftar tabel:\n- " . implode("\n- ", $tables)];
        }

        $host = (string) ($envVars['DB_HOST'] ?? '127.0.0.1');
        $port = (string) ($envVars['DB_PORT'] ?? '3306');
        $dbName = (string) ($envVars['DB_DATABASE'] ?? '');
        $dbUser = (string) ($envVars['DB_USERNAME'] ?? '');
        $dbPass = (string) ($envVars['DB_PASSWORD'] ?? '');
        if ($dbName === '' || $dbUser === '') {
            throw new \RuntimeException('DB_DATABASE atau DB_USERNAME belum diisi di berkas .env.');
        }
        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
        $pdo = new \PDO($dsn, $dbUser, $dbPass, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        $log = empty($tables)
            ? 'Database masih kosong (0 tabel). Silakan impor database/cpanel_mysql_export.sql lewat phpMyAdmin, atau jalankan Artisan Migrate jika ingin install bersih.'
            : "Daftar tabel:\n- " . implode("\n- ", $tables);
        return [true, "Koneksi MySQL/MariaDB berhasil! Versi: {$version} (" . count($tables) . ' tabel).', $log];
    } catch (\Throwable $dbe) {
        return [
            false,
            'Koneksi database gagal: ' . $dbe->getMessage(),
            'Periksa kembali nilai DB_CONNECTION, DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di ' . $corePath . '/.env',
        ];
    }
}

$requestedCore = isset($_REQUEST['core']) ? trim((string) $_REQUEST['core']) : null;
$corePath = detectCorePath($requestedCore);
if ($corePath && $requestedCore) {
    $_SESSION['deploy_core_path'] = $corePath;
}

$envPath = $corePath ? ($corePath . '/.env') : null;
$envVars = $envPath ? parseEnvFile($envPath) : [];
$configuredKey = trim((string) ($envVars['DEPLOY_SETUP_KEY'] ?? ''));

if (isset($_POST['logout']) || isset($_GET['logout'])) {
    unset($_SESSION['deploy_auth_key']);
    header('Location: deploy-setup.php');
    exit;
}

if (isset($_REQUEST['key'])) {
    $provided = trim((string) $_REQUEST['key']);
    if ($configuredKey !== '' && $provided !== '' && hash_equals($configuredKey, $provided)) {
        $_SESSION['deploy_auth_key'] = $provided;
    }
}

$isAuthenticated = ($configuredKey !== '' && !empty($_SESSION['deploy_auth_key']) && hash_equals($configuredKey, (string) $_SESSION['deploy_auth_key']));

// Self-destruct sebelum HTML jika diminta dan terautentikasi
// Lindungi sumber terlacak Git (core/public/deploy-setup.php) agar repo cPanel tidak berstatus dirty saat deploy berikutnya
if ($isAuthenticated && ($_POST['action'] ?? '') === 'self_destruct') {
    $selfReal = @realpath(__FILE__);
    $repoSelfReal = $corePath ? @realpath($corePath . '/public/deploy-setup.php') : false;
    if ($selfReal && $repoSelfReal && $selfReal === $repoSelfReal) {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Installer Dilindungi</title><style>body{font-family:system-ui,sans-serif;background:#0f172a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.box{max-width:560px;background:#1e293b;border:1px solid #334155;border-radius:12px;padding:28px}</style></head><body><div class="box"><h2>File Sumber Repositori Dilindungi</h2><p>Skrip ini berada langsung di dalam repositori Git (<code>' . e($selfReal) . '</code>), sehingga tidak dihapus agar fitur Deploy cPanel tidak gagal akibat perubahan terlacak. Cukup kosongkan <code>DEPLOY_SETUP_KEY=</code> di file <code>.env</code> untuk menonaktifkan akses installer.</p><p><a href="/" style="color:#38bdf8">Buka Halaman Utama</a></p></div></body></html>';
        exit;
    }
    $deletedSelf = @unlink(__FILE__);
    if ($deletedSelf) {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Installer Dihapus</title><style>body{font-family:system-ui,sans-serif;background:#0f172a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.box{max-width:520px;background:#1e293b;border:1px solid #334155;border-radius:12px;padding:28px}</style></head><body><div class="box"><h2>Berkas deploy-setup.php telah dihapus</h2><p>Demi keamanan, skrip installer di folder publik telah dihapus. Jangan lupa kosongkan juga <code>DEPLOY_SETUP_KEY=</code> di file <code>.env</code>.</p><p><a href="/" style="color:#38bdf8">Buka Halaman Utama</a></p></div></body></html>';
        exit;
    }
}

$actionStatus = null;
$actionOk = true;
$actionLog = '';

if ($isAuthenticated && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string) $_POST['action'];

    switch ($action) {
        case 'full_auto_install':
            $stepsLog = [];
            $overallOk = true;

            // 0. Sinkronkan folder core/public ke public_html
            [$okSync, $msgSync, $logSync] = syncPublicFromCore($corePath, __DIR__);
            $stepsLog[] = "=== [0/5] Sinkronisasi Berkas Publik (public/ & build/) ===\nStatus: " . ($okSync ? 'OK' : 'GAGAL') . " - {$msgSync}\n{$logSync}";
            if (!$okSync) {
                $overallOk = false;
            }

            // 1. Storage directories
            [$okStorage, $msgStorage, $logStorage] = prepareStorageDirectories($corePath);
            $stepsLog[] = "=== [1/5] Persiapan Direktori Storage & Cache ===\nStatus: " . ($okStorage ? 'OK' : 'GAGAL') . " - {$msgStorage}";
            if (!$okStorage) {
                $stepsLog[] = $logStorage;
                $overallOk = false;
            }

            // 2. Vendor via Composer Online (hanya install jika vendor/autoload.php belum ada)
            if (file_exists($corePath . '/vendor/autoload.php')) {
                $stepsLog[] = "=== [2/5] Instalasi Vendor PHP ===\nStatus: SKIP - vendor/autoload.php sudah terpasang. (Gunakan tombol di Panel 2 jika ingin install ulang).";
                $okVendor = true;
            } else {
                [$okVendor, $msgVendor, $logVendor] = installVendorViaComposer($corePath);
                $stepsLog[] = "=== [2/5] Instalasi Vendor PHP via Composer Online ===\nStatus: " . ($okVendor ? 'OK' : 'GAGAL') . " - {$msgVendor}\n" . $logVendor;
                if (!$okVendor) {
                    $overallOk = false;
                }
            }

            // 3. Symlink storage
            [$okSym, $msgSym, $logSym] = createStorageSymlink($corePath);
            $stepsLog[] = "=== [3/5] Symlink Storage Publik ===\nStatus: {$msgSym}\n{$logSym}";

            // 4. Test DB
            [$okDb, $msgDb, $logDb] = testDatabaseConnection($corePath, $envVars);
            $stepsLog[] = "=== [4/5] Pengujian Koneksi Database ===\nStatus: " . ($okDb ? 'OK' : 'GAGAL') . " - {$msgDb}";
            if (!$okDb) {
                $stepsLog[] = $logDb;
                $overallOk = false;
            }

            // 5. Purge stale bootstrap/cache, package:discover, optimize:clear & cache
            if ($okVendor && file_exists($corePath . '/vendor/autoload.php')) {
                $purged = purgeStaleBootstrapCache($corePath);
                $step5Logs = ["=== [5/5] Optimasi & Cache Produksi ==="];
                if (!empty($purged)) {
                    $step5Logs[] = implode("\n", $purged);
                }
                [$okDisc, $outDisc] = runArtisanInProcess($corePath, 'package:discover');
                $step5Logs[] = '[package:discover] ' . ($okDisc ? 'OK' : 'GAGAL') . " - {$outDisc}";
                if (!$okDisc) {
                    $overallOk = false;
                }
                [$okClr, $outClr] = runArtisanInProcess($corePath, 'optimize:clear');
                $step5Logs[] = '[optimize:clear] ' . ($okClr ? 'OK' : 'GAGAL') . " - {$outClr}";
                if (!$okClr) {
                    $overallOk = false;
                }
                foreach (['config:cache', 'route:cache', 'view:cache'] as $cmd) {
                    [$okCmd, $outCmd] = runArtisanInProcess($corePath, $cmd);
                    $step5Logs[] = "[{$cmd}] " . ($okCmd ? 'OK' : 'GAGAL') . " - {$outCmd}";
                    if (!$okCmd) {
                        $overallOk = false;
                    }
                }
                $stepsLog[] = implode("\n", $step5Logs);
            } else {
                $stepsLog[] = "=== [5/5] Optimasi & Cache Produksi ===\nDilewati karena vendor/ belum siap.";
                $overallOk = false;
            }

            $actionOk = $overallOk;
            $actionStatus = $overallOk
                ? 'Instalasi otomatis 1-klik selesai! Aplikasi siap diakses.'
                : 'Instalasi 1-klik selesai dengan beberapa catatan/kendala. Periksa rincian log di bawah.';
            $actionLog = implode("\n\n", $stepsLog);
            break;

        case 'sync_public_from_core':
            [$okSync, $msgSync, $logSync] = syncPublicFromCore($corePath, __DIR__);
            $logs = ["=== [1/2] Sinkronisasi core/public -> folder publik ===", $msgSync, $logSync];
            $overallOk = $okSync;

            $purged = purgeStaleBootstrapCache($corePath);
            if (!empty($purged)) {
                $logs[] = implode("\n", $purged);
            }

            if (file_exists($corePath . '/vendor/autoload.php')) {
                $cacheLogs = ["=== [2/2] Segarkan Cache Laravel Produksi ==="];
                foreach (['optimize:clear', 'config:cache', 'route:cache', 'view:cache'] as $cmd) {
                    [$okCmd, $outCmd] = runArtisanInProcess($corePath, $cmd);
                    $cacheLogs[] = "[{$cmd}] " . ($okCmd ? 'OK' : 'GAGAL') . " - {$outCmd}";
                    if (!$okCmd) {
                        $overallOk = false;
                    }
                }
                $logs[] = implode("\n", $cacheLogs);
            } else {
                $logs[] = "=== [2/2] Cache Laravel ===\nDilewati karena vendor/ belum terpasang.";
            }

            $actionOk = $overallOk;
            $actionStatus = $overallOk
                ? 'Sinkronisasi update terbaru dari Git ke folder publik & refresh cache berhasil!'
                : 'Sinkronisasi selesai dengan beberapa catatan kendala.';
            $actionLog = implode("\n\n", array_filter($logs));
            break;

        case 'extract_vendor_zip':
            @set_time_limit(300);
            $zipCandidates = [
                $corePath . '/vendor.zip',
                __DIR__ . '/vendor.zip',
            ];
            $zipPath = null;
            foreach ($zipCandidates as $zc) {
                if (is_file($zc)) {
                    $zipPath = $zc;
                    break;
                }
            }
            if (!$zipPath) {
                $actionOk = false;
                $actionStatus = 'Berkas vendor.zip tidak ditemukan.';
                $actionLog = "Letakkan file vendor.zip di:\n- {$corePath}/vendor.zip\natau di:\n- " . __DIR__ . '/vendor.zip';
                break;
            }
            if (!class_exists('ZipArchive')) {
                $actionOk = false;
                $actionStatus = 'Ekstensi PHP ZipArchive tidak aktif pada server ini.';
                break;
            }
            $zip = new \ZipArchive();
            $res = $zip->open($zipPath);
            if ($res !== true) {
                $actionOk = false;
                $actionStatus = "Gagal membuka berkas vendor.zip (kode error ZipArchive: {$res}).";
                break;
            }

            $hasVendorPrefix = ($zip->locateName('vendor/autoload.php') !== false);
            $extractTarget = $hasVendorPrefix ? $corePath : ($corePath . '/vendor');
            if (!is_dir($extractTarget)) {
                @mkdir($extractTarget, 0755, true);
            }
            $extracted = $zip->extractTo($extractTarget);
            $fileCount = $zip->numFiles;
            $zip->close();

            if ($extracted && file_exists($corePath . '/vendor/autoload.php')) {
                $actionOk = true;
                $actionStatus = "Berhasil mengekstrak {$fileCount} entri dari " . basename($zipPath) . '.';
                $actionLog = "Sumber: {$zipPath}\nTarget: {$extractTarget}\nStatus autoload.php: DITEMUKAN";
            } else {
                $actionOk = false;
                $actionStatus = 'Ekstraksi selesai sebagian atau vendor/autoload.php belum ditemukan.';
                $actionLog = "Cek hak akses tulis folder {$corePath} dan ruang disk cPanel Anda.";
            }
            break;

        case 'download_and_run_composer':
            [$actionOk, $actionStatus, $actionLog] = installVendorViaComposer($corePath);
            break;

        case 'prepare_storage':
            [$actionOk, $actionStatus, $actionLog] = prepareStorageDirectories($corePath);
            break;

        case 'test_db':
            [$actionOk, $actionStatus, $actionLog] = testDatabaseConnection($corePath, $envVars);
            break;

        case 'storage_link':
            [$actionOk, $actionStatus, $actionLog] = createStorageSymlink($corePath);
            break;

        case 'artisan_migrate':
            [$actionOk, $actionLog] = runArtisanInProcess($corePath, 'migrate', ['--force' => true]);
            $actionStatus = $actionOk ? 'Migrasi database selesai dijalankan.' : 'Migrasi database mengalami kendala.';
            break;

        case 'artisan_key_generate':
            [$actionOk, $actionLog] = runArtisanInProcess($corePath, 'key:generate', ['--force' => true]);
            $actionStatus = $actionOk ? 'APP_KEY baru berhasil dibuat di .env.' : 'Gagal membuat APP_KEY baru.';
            break;

        case 'artisan_optimize_clear':
            $purged = purgeStaleBootstrapCache($corePath);
            [$discOk, $discOut] = runArtisanInProcess($corePath, 'package:discover');
            [$actionOk, $clrOut] = runArtisanInProcess($corePath, 'optimize:clear');
            $actionOk = $actionOk && $discOk;
            $actionLog = trim(implode("\n", array_filter([
                !empty($purged) ? implode("\n", $purged) : null,
                "[package:discover] " . ($discOk ? 'OK' : 'GAGAL') . "\n" . $discOut,
                "[optimize:clear] " . $clrOut,
            ])));
            $actionStatus = $actionOk ? 'Seluruh cache lama, packages discovery, dan cache Laravel berhasil dibersihkan.' : 'Gagal membersihkan cache.';
            break;

        case 'artisan_optimize_cache':
            $logs = [];
            $allOk = true;
            foreach (['config:cache', 'route:cache', 'view:cache'] as $cmd) {
                [$ok, $out] = runArtisanInProcess($corePath, $cmd);
                $logs[] = "[$cmd] " . ($ok ? 'OK' : 'GAGAL') . "\n{$out}";
                if (!$ok) {
                    $allOk = false;
                }
            }
            $actionOk = $allOk;
            $actionStatus = $allOk ? 'Cache produksi (config, route, view) berhasil dibuat.' : 'Sebagian perintah cache mengalami kendala.';
            $actionLog = implode("\n\n", $logs);
            break;

        case 'cleanup_archives':
            $removed = [];
            foreach ([$corePath . '/vendor.zip', __DIR__ . '/vendor.zip', $corePath . '/composer.phar', $corePath . '/storage/framework/cache/composer/composer.phar'] as $f) {
                if (is_file($f) && @unlink($f)) {
                    $removed[] = 'Dihapus: ' . $f;
                }
            }
            $actionOk = true;
            $actionStatus = empty($removed) ? 'Tidak ada berkas vendor.zip atau composer.phar yang perlu dihapus.' : 'Berkas arsip instalasi berhasil dibersihkan.';
            $actionLog = implode("\n", $removed);
            break;
    }

    // Muat ulang .env setelah aksi (misalnya key:generate)
    if ($envPath) {
        $envVars = parseEnvFile($envPath);
    }
}

$phpVersionOk = version_compare(PHP_VERSION, '8.2.0', '>=');
$requiredExts = ['pdo_mysql', 'pdo_sqlite', 'mbstring', 'openssl', 'curl', 'zip', 'fileinfo', 'gd', 'bcmath', 'xml', 'ctype', 'tokenizer'];
$vendorReady = $corePath && file_exists($corePath . '/vendor/autoload.php');
$envReady = $corePath && is_file($corePath . '/.env');
$viteReady = is_file(__DIR__ . '/build/manifest.json');
$vendorZipExists = ($corePath && is_file($corePath . '/vendor.zip')) || is_file(__DIR__ . '/vendor.zip');
$composerPharExists = $corePath && (is_file($corePath . '/storage/framework/cache/composer/composer.phar') || is_file($corePath . '/composer.phar'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VibeCoder PaaS - Web Installer cPanel</title>
    <style>
        :root {
            --bg: #0b1120;
            --card: #111827;
            --border: #1f2937;
            --text: #f3f4f6;
            --muted: #9ca3af;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --ok: #10b981;
            --warn: #f59e0b;
            --err: #ef4444;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            padding: 24px 16px 64px;
        }
        .container { max-width: 1020px; margin: 0 auto; }
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border);
        }
        h1 { margin: 0; font-size: 1.4rem; font-weight: 700; }
        h2 { margin: 0 0 12px; font-size: 1.05rem; font-weight: 600; color: #e5e7eb; }
        p.sub { margin: 4px 0 0; color: var(--muted); font-size: 0.9rem; }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 18px;
        }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .b-ok { background: rgba(16,185,129,0.15); color: #34d399; border: 1px solid rgba(16,185,129,0.3); }
        .b-err { background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.3); }
        .b-warn { background: rgba(245,158,11,0.15); color: #fbbf24; border: 1px solid rgba(245,158,11,0.3); }
        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 18px;
            border: 1px solid;
        }
        .alert-ok { background: rgba(16,185,129,0.1); border-color: rgba(16,185,129,0.35); color: #a7f3d0; }
        .alert-err { background: rgba(239,68,68,0.1); border-color: rgba(239,68,68,0.35); color: #fecaca; }
        .alert-warn { background: rgba(245,158,11,0.1); border-color: rgba(245,158,11,0.35); color: #fde68a; }
        .alert-info { background: rgba(59,130,246,0.1); border-color: rgba(59,130,246,0.35); color: #bfdbfe; }
        pre {
            background: #030712;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px;
            overflow-x: auto;
            font-size: 0.82rem;
            color: #d1d5db;
            white-space: pre-wrap;
            margin: 10px 0 0;
        }
        code {
            background: #1f2937;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.85em;
            color: #93c5fd;
        }
        .btn {
            display: inline-block;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 9px 15px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover { background: var(--accent-hover); }
        .btn-success { background: #059669; }
        .btn-success:hover { background: #047857; }
        .btn-secondary { background: #374151; }
        .btn-secondary:hover { background: #4b5563; }
        .btn-danger { background: #dc2626; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-warn { background: #d97706; }
        .btn-warn:hover { background: #b45309; }
        .btn-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        input[type="text"], input[type="password"] {
            width: 100%;
            background: #030712;
            border: 1px solid #374151;
            color: var(--text);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.9rem;
            margin-top: 6px;
        }
        table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid var(--border); }
        .ext-grid { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>VibeCoder PaaS - Web Installer cPanel (Tanpa Terminal)</h1>
            <p class="sub">Installer berbasis PHP untuk deploy Git Version Control, folder terpisah, instalasi <code>vendor/</code> via URL, dan perintah Artisan.</p>
        </div>
        <?php if ($isAuthenticated): ?>
            <div class="btn-row" style="margin-top:0">
                <a href="/" class="btn btn-secondary">Lihat Website</a>
                <a href="?logout=1" class="btn btn-secondary">Keluar</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$corePath): ?>
        <div class="alert alert-err">
            <strong>Direktori core Laravel tidak ditemukan.</strong><br>
            Pastikan Anda telah melakukan clone Git ke <code>/home/USER/web-builder-core</code> (sejajar dengan <code>public_html</code>), atau tentukan lokasi foldernya di bawah ini:
        </div>
        <div class="card">
            <form method="get">
                <label>Path Folder Core (relatif dari <code>public_html</code> atau path absolut server):</label>
                <input type="text" name="core" placeholder="../web-builder-core" value="<?= e((string) ($requestedCore ?? '../web-builder-core')) ?>">
                <div class="btn-row">
                    <button type="submit" class="btn">Cek Lokasi Folder Core</button>
                </div>
            </form>
        </div>
    <?php elseif ($configuredKey === ''): ?>
        <div class="alert alert-warn">
            <strong>Kunci pengaman <code>DEPLOY_SETUP_KEY</code> belum diatur di file <code>.env</code>.</strong><br>
            Untuk keamanan hosting publik, installer ini terkunci sampai Anda menetapkan kunci pengaman di folder core.
        </div>
        <div class="card">
            <h2>Langkah Aktivasi Installer</h2>
            <ol>
                <li>Buka cPanel File Manager dan masuk ke folder core: <code><?= e($corePath) ?></code></li>
                <li>Jika file <code>.env</code> belum ada, salin dari <code>.env.example</code> lalu ubah namanya menjadi <code>.env</code>.</li>
                <li>Tambahkan baris berikut ke dalam <code>.env</code>:<br>
                    <code>DEPLOY_SETUP_KEY=isi_kunci_rahasia_anda_sendiri</code>
                </li>
                <li>Muat ulang halaman ini atau akses: <code>deploy-setup.php?key=isi_kunci_rahasia_anda_sendiri</code></li>
            </ol>
        </div>
    <?php elseif (!$isAuthenticated): ?>
        <div class="card" style="max-width: 480px; margin: 40px auto;">
            <h2>Masuk ke Web Installer</h2>
            <p class="sub">Masukkan nilai <code>DEPLOY_SETUP_KEY</code> yang Anda atur di file <code>.env</code> (folder core: <code><?= e(basename($corePath)) ?></code>).</p>
            <?php if (isset($_REQUEST['key'])): ?>
                <div class="alert alert-err" style="margin-top:12px;">Kunci tidak cocok dengan <code>DEPLOY_SETUP_KEY</code> di <code>.env</code>.</div>
            <?php endif; ?>
            <form method="post" style="margin-top:14px;">
                <label for="key_input">DEPLOY_SETUP_KEY</label>
                <input id="key_input" type="password" name="key" required autofocus placeholder="Masukkan kunci setup...">
                <div class="btn-row">
                    <button type="submit" class="btn">Buka Panel Installer</button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <?php if ($actionStatus !== null): ?>
            <div class="alert <?= $actionOk ? 'alert-ok' : 'alert-err' ?>">
                <strong><?= e($actionStatus) ?></strong>
                <?php if ($actionLog !== ''): ?>
                    <pre><?= e($actionLog) ?></pre>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="alert alert-info">
            <strong>Info Penting Mengenai <code>node_modules</code>:</strong>
            Anda <strong>TIDAK PERLU</strong> mengunggah atau menginstal <code>node_modules</code> di cPanel. Seluruh aset frontend React & Tailwind CSS sudah terkompilasi di dalam folder <code>public_html/build/</code>
            (Status <code>build/manifest.json</code>: <?= $viteReady ? '<span class="badge b-ok">TERSEDIA</span>' : '<span class="badge b-err">BELUM ADA</span>' ?>).
            Anda hanya perlu menyiapkan folder PHP <code>vendor/</code> lewat panel di bawah ini.
        </div>

        <!-- PANEL 1: DIAGNOSTIK -->
        <div class="card">
            <h2>1. Diagnostik Server &amp; Lokasi Folder Terpisah</h2>
            <div class="grid-2">
                <table>
                    <tr><td>Versi PHP</td><td><?= e(PHP_VERSION) ?> <?= $phpVersionOk ? '<span class="badge b-ok">OK (&ge; 8.2)</span>' : '<span class="badge b-err">Butuh &ge; 8.2</span>' ?></td></tr>
                    <tr><td>Memory Limit</td><td><?= e((string) ini_get('memory_limit')) ?></td></tr>
                    <tr><td>Max Execution Time</td><td><?= e((string) ini_get('max_execution_time')) ?> detik</td></tr>
                    <tr><td>ZipArchive / Phar</td><td><?= class_exists('ZipArchive') ? '<span class="badge b-ok">Zip OK</span>' : '<span class="badge b-err">Zip Off</span>' ?> <?= class_exists('Phar') ? '<span class="badge b-ok">Phar OK</span>' : '<span class="badge b-warn">Phar Off</span>' ?></td></tr>
                    <tr><td>Fungsi <code>symlink()</code> / <code>proc_open()</code></td><td><?= isPhpFunctionUsable('symlink') ? '<span class="badge b-ok">symlink OK</span>' : '<span class="badge b-warn">symlink Off (fallback aktif)</span>' ?> <?= isPhpFunctionUsable('proc_open') ? '<span class="badge b-ok">proc_open OK</span>' : '<span class="badge b-warn">proc_open Off (Phar mode aktif)</span>' ?></td></tr>
                </table>
                <table>
                    <tr><td>Folder Publik (<code>public_html</code>)</td><td><code><?= e(__DIR__) ?></code></td></tr>
                    <tr><td>Folder Core Laravel</td><td><code><?= e($corePath) ?></code></td></tr>
                    <tr><td>Berkas <code>.env</code></td><td><?= $envReady ? '<span class="badge b-ok">Ditemukan</span>' : '<span class="badge b-err">Tidak Ada</span>' ?></td></tr>
                    <tr><td>Folder <code>vendor/</code></td><td><?= $vendorReady ? '<span class="badge b-ok">Terpasang (autoload.php OK)</span>' : '<span class="badge b-err">Belum Terpasang</span>' ?></td></tr>
                    <tr><td>Hak Tulis Storage &amp; Cache</td><td>
                        <?= is_writable($corePath . '/storage') ? '<span class="badge b-ok">storage Writable</span>' : '<span class="badge b-err">storage Tidak Writable</span>' ?>
                        <?= is_writable($corePath . '/bootstrap/cache') ? '<span class="badge b-ok">cache Writable</span>' : '<span class="badge b-err">cache Tidak Writable</span>' ?>
                    </td></tr>
                </table>
            </div>
            <div class="ext-grid">
                <?php foreach ($requiredExts as $ext): ?>
                    <?php $loaded = extension_loaded($ext); ?>
                    <span class="badge <?= $loaded ? 'b-ok' : 'b-err' ?>"><?= e($ext) ?>: <?= $loaded ? 'ON' : 'OFF' ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- PANEL UTAMA: INSTALASI OTOMATIS 1-KLIK -->
        <div class="card" style="border-color: rgba(16,185,129,0.45); background: linear-gradient(180deg, rgba(16,185,129,0.06), var(--card));">
            <h2>Instalasi Otomatis 1-Klik (Direkomendasikan untuk Git Deploy)</h2>
            <p class="sub">
                Pastikan database sudah diimpor ke phpMyAdmin dan berkas <code>.env</code> di folder core sudah diisi dengan benar.
                Tombol ini akan menjalankan secara berurutan: (1) Buat folder storage &amp; hak akses, (2) Unduh Composer &amp; install <code>vendor/</code> (<code>--no-dev</code>), (3) Buat symlink storage, (4) Tes koneksi DB, serta (5) Bersihkan &amp; cache produksi Laravel.
            </p>
            <form method="post" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Sedang menginstall (mohon tunggu 1-3 menit)...';">
                <input type="hidden" name="action" value="full_auto_install">
                <div class="btn-row">
                    <button type="submit" class="btn btn-success">1-Klik Install Semua (Vendor + Storage + Symlink + Cache)</button>
                </div>
            </form>
        </div>

        <!-- PANEL SINKRONISASI UPDATE GIT TANPA RE-CLONE -->
        <div class="card" style="border-color: rgba(59,130,246,0.45); background: linear-gradient(180deg, rgba(59,130,246,0.06), var(--card));">
            <h2>Sinkronkan Update Git ke Folder Publik (Pengganti Deploy HEAD Commit cPanel)</h2>
            <p class="sub">
                Jika tombol <strong>Deploy HEAD Commit</strong> di cPanel terkunci setelah Anda klik <strong>Update from Remote</strong>, cukup gunakan tombol ini untuk menyalin langsung seluruh berkas <code>core/public/</code> (aset <code>build/</code>, <code>index.php</code>, <code>uploads/</code>, dll) ke folder publik Anda serta menyegarkan cache Laravel — tanpa re-clone!
            </p>
            <form method="post" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Sedang menyinkronkan berkas & cache...';">
                <input type="hidden" name="action" value="sync_public_from_core">
                <div class="btn-row">
                    <button type="submit" class="btn">Sinkronkan public/ ke public_html/ + Segarkan Cache</button>
                </div>
            </form>
        </div>

        <!-- PANEL 2: INSTALLER VENDOR MANUAL / INDIVIDUAL -->
        <div class="card">
            <h2>2. Instalasi Pustaka PHP (<code>vendor/</code>) Secara Terpisah</h2>
            <p class="sub">Gunakan metode utama online di bawah ini jika ingin menjalankan pemasangan <code>vendor/</code> saja di <code><?= e($corePath) ?></code>:</p>
            <div class="grid-2" style="margin-top:12px;">
                <div style="border:1px solid rgba(59,130,246,0.4); padding:14px; border-radius:10px;">
                    <strong>Metode Utama (Online via URL, Tanpa ZIP): <code>composer.phar</code></strong>
                    <p class="sub">Mengunduh Composer resmi langsung ke server dan menjalankan <code>composer install --no-dev --prefer-dist --no-scripts</code> murni via PHP tanpa terminal (disarankan <code>memory_limit &ge; 512M</code>).</p>
                    <p style="font-size:0.85rem;margin:8px 0 0;">Status <code>composer.phar</code>: <?= $composerPharExists ? '<span class="badge b-ok">Sudah ada</span>' : '<span class="badge b-warn">Akan diunduh otomatis</span>' ?></p>
                    <form method="post" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Sedang memproses Composer...';">
                        <input type="hidden" name="action" value="download_and_run_composer">
                        <div class="btn-row">
                            <button type="submit" class="btn">Unduh &amp; Jalankan Composer Install</button>
                        </div>
                    </form>
                </div>
                <div style="border:1px solid var(--border); padding:14px; border-radius:10px;">
                    <strong>Metode Cadangan: Ekstrak <code>vendor.zip</code></strong>
                    <p class="sub">Khusus jika hosting membatasi RAM PHP &lt; 256MB atau memblokir unduhan Composer: unggah <code>vendor.zip</code> ke <code><?= e($corePath) ?>/vendor.zip</code> lalu ekstrak di sini.</p>
                    <p style="font-size:0.85rem;margin:8px 0 0;">Status <code>vendor.zip</code>: <?= $vendorZipExists ? '<span class="badge b-ok">Ditemukan &amp; Siap Ekstrak</span>' : '<span class="badge b-warn">Belum diunggah</span>' ?></p>
                    <form method="post">
                        <input type="hidden" name="action" value="extract_vendor_zip">
                        <div class="btn-row">
                            <button type="submit" class="btn btn-secondary">Ekstrak vendor.zip</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- PANEL 3: DATABASE & STORAGE -->
        <div class="card">
            <h2>3. Persiapan Storage &amp; Pengujian Koneksi Database</h2>
            <p class="sub">Konfigurasi aktif di <code>.env</code>: <code>DB_CONNECTION=<?= e((string) ($envVars['DB_CONNECTION'] ?? 'tidak disetel')) ?></code> | <code>DB_DATABASE=<?= e((string) ($envVars['DB_DATABASE'] ?? '-')) ?></code></p>
            <div class="btn-row">
                <form method="post">
                    <input type="hidden" name="action" value="prepare_storage">
                    <button type="submit" class="btn">Siapkan Direktori Storage &amp; Permission (0775)</button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="test_db">
                    <button type="submit" class="btn btn-secondary">Tes Koneksi Database (.env)</button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="storage_link">
                    <button type="submit" class="btn btn-secondary">Buat Symlink Storage Publik</button>
                </form>
            </div>
        </div>

        <!-- PANEL 4: ARTISAN RUNNER -->
        <div class="card">
            <h2>4. Perintah Laravel Artisan (Dijalankan Murni via PHP)</h2>
            <p class="sub">Semua perintah di bawah berjalan di dalam proses PHP tanpa membutuhkan fungsi <code>exec()</code>.</p>
            <div class="alert alert-warn" style="margin-top:10px;margin-bottom:8px;">
                <strong>Peringatan APP_KEY &amp; Impor Database Lokal:</strong> Jika Anda mengimpor file <code>database/cpanel_mysql_export.sql</code> dari lokal,
                <strong>JANGAN</strong> menekan tombol <code>key:generate</code>! Salin <code>APP_KEY</code> yang sama dari <code>.env</code> lokal ke <code>.env</code> cPanel agar API Key penyedia AI yang terenkripsi tetap dapat dibaca.
                Gunakan <code>migrate</code> hanya jika Anda memulai database kosong baru.
            </div>
            <div class="btn-row">
                <form method="post">
                    <input type="hidden" name="action" value="artisan_optimize_clear">
                    <button type="submit" class="btn">1. Bersihkan Cache (optimize:clear)</button>
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="artisan_optimize_cache">
                    <button type="submit" class="btn">2. Cache Produksi (config + route + view)</button>
                </form>
                <form method="post" onsubmit="return confirm('Jalankan php artisan migrate --force? Gunakan hanya jika database masih kosong atau untuk migrasi tambahan.');">
                    <input type="hidden" name="action" value="artisan_migrate">
                    <button type="submit" class="btn btn-secondary">Jalankan Database Migrate</button>
                </form>
                <form method="post" onsubmit="return confirm('PERHATIAN: Menimpa APP_KEY akan membuat data terenkripsi dari database lokal tidak bisa dibaca. Lanjutkan?');">
                    <input type="hidden" name="action" value="artisan_key_generate">
                    <button type="submit" class="btn btn-warn">Generate APP_KEY Baru</button>
                </form>
            </div>
        </div>

        <!-- PANEL 5: PEMBERSIHAN KEAMANAN -->
        <div class="card" style="border-color: rgba(239,68,68,0.4);">
            <h2>5. Pembersihan Akhir &amp; Keamanan Produksi</h2>
            <p class="sub">
                Setelah seluruh proses setup selesai dan website berjalan normal: (1) Hapus <code>vendor.zip</code> &amp; <code>composer.phar</code>, (2) Hapus permanen <code>deploy-setup.php</code> ini, dan (3) Hapus/kosongkan baris <code>DEPLOY_SETUP_KEY=</code> di file <code>.env</code> folder core agar saat deploy ulang lewat Git (<code>.cpanel.yml</code>) di masa mendatang, skrip installer tetap terkunci otomatis.
            </p>
            <div class="btn-row">
                <form method="post">
                    <input type="hidden" name="action" value="cleanup_archives">
                    <button type="submit" class="btn btn-secondary">Hapus vendor.zip &amp; composer.phar</button>
                </form>
                <form method="post" onsubmit="return confirm('Yakin ingin menghapus deploy-setup.php secara permanen dari server?');">
                    <input type="hidden" name="action" value="self_destruct">
                    <button type="submit" class="btn btn-danger">Hapus Permanen deploy-setup.php</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
