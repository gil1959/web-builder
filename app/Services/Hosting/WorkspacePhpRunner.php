<?php

namespace App\Services\Hosting;

use App\Models\Project;
use App\Services\Ai\AiSkillsPrompt;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use ParseError;
use Throwable;

class WorkspacePhpRunner
{
    private const NON_FATAL_ERROR_MASK = E_NOTICE | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED | E_WARNING | E_USER_WARNING;

    /**
     * Memastikan seluruh direktori, berkas SQLite, dan helper database workspace tersedia.
     */
    public function ensureWorkspaceEnvironment(Project $project): void
    {
        $storagePath = $project->absolute_storage_path;

        File::ensureDirectoryExists("{$storagePath}/public");
        File::ensureDirectoryExists("{$storagePath}/includes");
        File::ensureDirectoryExists("{$storagePath}/database");
        File::ensureDirectoryExists("{$storagePath}/db");

        $canonicalDb = "{$storagePath}/database/database.sqlite";
        if (!File::exists($canonicalDb)) {
            @touch($canonicalDb);
        }

        $legacyDb = "{$storagePath}/db/database.sqlite";
        if (!File::exists($legacyDb)) {
            @touch($legacyDb);
        }

        $includesDb = "{$storagePath}/includes/db.php";
        if (!File::exists($includesDb)) {
            $stub = <<<'PHP'
<?php
global $pdo, $db;
$dbPath = __DIR__ . '/../database/database.sqlite';
if (!is_dir(dirname($dbPath))) {
    @mkdir(dirname($dbPath), 0775, true);
}
if (!file_exists($dbPath)) {
    @touch($dbPath);
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    try {
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (Throwable $e) {
        $pdo = null;
    }
}
$db = $pdo;
$GLOBALS['pdo'] = $pdo;
$GLOBALS['db'] = $pdo;
PHP;
            File::put($includesDb, $stub);
        }
    }

    /**
     * Mengeksekusi berkas PHP workspace secara terisolasi agar warning non-fatal tidak memicu 500
     * dan error fatal dirender dengan halaman diagnostik yang aman.
     */
    public function execute(
        Project $project,
        string $fileToServe,
        bool $isPreviewContext = false,
        ?callable $htmlTransformer = null
    ): Response {
        $this->ensureWorkspaceEnvironment($project);

        $startObLevel = ob_get_level();
        $currentDir = getcwd() ?: base_path();
        $warnings = [];

        $hasOriginalMethod = array_key_exists('REQUEST_METHOD', $_SERVER);
        $originalMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $originalGet = $_GET;
        $originalPost = $_POST;

        $httpRequest = app()->bound('request') ? request() : null;
        if ($httpRequest) {
            $_SERVER['REQUEST_METHOD'] = strtoupper($httpRequest->method());
            if (empty($_GET) && !empty($httpRequest->query())) {
                $_GET = $httpRequest->query();
            }
            if (empty($_POST) && !empty($httpRequest->post())) {
                $_POST = $httpRequest->post();
            }
        }

        set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$warnings): bool {
            if (($severity & self::NON_FATAL_ERROR_MASK) !== 0) {
                $warnings[] = [
                    'severity' => $severity,
                    'message' => $message,
                    'file' => $file,
                    'line' => $line,
                ];
                return true;
            }

            return false;
        });

        try {
            ob_start();
            @chdir(dirname($fileToServe));

            (static function (string $__workspaceFile): void {
                global $pdo, $db;
                require $__workspaceFile;
            })($fileToServe);

            $chunks = [];
            while (ob_get_level() > $startObLevel) {
                array_unshift($chunks, (string) ob_get_clean());
            }
            $output = implode('', $chunks);
        } catch (Throwable $e) {
            while (ob_get_level() > $startObLevel) {
                @ob_end_clean();
            }

            $relativeFile = $this->sanitizeWorkspaceFilePath($project->absolute_storage_path, $e->getFile());

            Log::warning('Workspace PHP runtime error', [
                'project_id' => $project->id,
                'subdomain' => $project->subdomain,
                'file' => $relativeFile,
                'line' => $e->getLine(),
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'warnings_count' => count($warnings),
            ]);

            return $this->renderErrorPage(
                $project,
                $relativeFile,
                $e->getLine(),
                $e->getMessage(),
                $isPreviewContext
            );
        } finally {
            if ($hasOriginalMethod) {
                $_SERVER['REQUEST_METHOD'] = $originalMethod;
            } else {
                unset($_SERVER['REQUEST_METHOD']);
            }
            $_GET = $originalGet;
            $_POST = $originalPost;

            @chdir($currentDir);
            restore_error_handler();
        }

        $trimmed = trim($output);
        $isApiEndpoint = str_ends_with(strtolower($fileToServe), 'api.php');
        $isJsonBody = $trimmed !== ''
            && (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '['))
            && json_decode($trimmed) !== null
            && json_last_error() === JSON_ERROR_NONE;

        if ($isApiEndpoint || $isJsonBody) {
            return response($output, 200)
                ->header('Content-Type', 'application/json; charset=UTF-8')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0');
        }

        if ($htmlTransformer !== null) {
            $output = $htmlTransformer($output);
        }

        return response($output, 200)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Memvalidasi sintaks, referensi require, dan eksekusi awal berkas PHP tanpa exec().
     *
     * @return array{ok: bool, error: ?string}
     */
    public function validatePhpFile(Project $project, string $relativePath): array
    {
        $this->ensureWorkspaceEnvironment($project);

        $normalizedRel = ltrim(str_replace('\\', '/', $relativePath), '/');
        $fullPath = $project->absolute_storage_path . '/' . $normalizedRel;

        if (!File::exists($fullPath) || is_dir($fullPath)) {
            return [
                'ok' => false,
                'error' => "Berkas {$normalizedRel} tidak ditemukan di workspace.",
            ];
        }

        $code = (string) File::get($fullPath);

        // 1. Cek sintaks PHP menggunakan parser token native PHP (aman di cPanel tanpa exec)
        try {
            $tokens = token_get_all($code, TOKEN_PARSE);
        } catch (ParseError $e) {
            return [
                'ok' => false,
                'error' => "PHP ParseError di {$normalizedRel} baris {$e->getLine()}: {$e->getMessage()}",
            ];
        }

        // 2. Cek pemanggilan exit/die level atas & kumpulkan deklarasi fungsi/kelas
        $inspection = $this->inspectTokens($tokens);
        if ($inspection['top_level_exit']) {
            return [
                'ok' => false,
                'error' => "Berkas {$normalizedRel} memanggil exit atau die di level atas sehingga menghentikan render halaman.",
            ];
        }

        // 3. Cek target require / require_once literal agar tidak gagal karena berkas tidak ada
        $missingRequire = $this->findMissingRequiredFile($code, dirname($fullPath));
        if ($missingRequire !== null) {
            return [
                'ok' => false,
                'error' => "Berkas yang di-require tidak ditemukan: {$missingRequire} (dipanggil dari {$normalizedRel}). Buat berkas tersebut dengan write_file atau hapus baris require tersebut.",
            ];
        }

        // 4. Deteksi statis pemanggilan fungsi global yang tidak pernah didefinisikan di berkas maupun berkas require-nya
        //    (Penting karena validasi lintas-berkas dalam proses PHP yang sama bisa melewati runtime smoke test)
        $undefinedCallError = $this->findUndefinedWorkspaceFunctionCall($code, $fullPath, $normalizedRel, $tokens);
        if ($undefinedCallError !== null) {
            return [
                'ok' => false,
                'error' => $undefinedCallError,
            ];
        }

        // 5. Deteksi deklarasi ulang fungsi bawaan engine PHP yang pasti fatal saat dijalankan di server mana pun
        $internalCollision = $this->findInternalFunctionRedeclaration($inspection['functions']);
        if ($internalCollision !== null) {
            return [
                'ok' => false,
                'error' => "Berkas {$normalizedRel} mendeklarasikan ulang fungsi bawaan PHP `{$internalCollision}()` tanpa nama unik. Ganti nama fungsi tersebut.",
            ];
        }

        // 6. Jalankan smoke-test eksekusi jika tidak berisiko bentrok deklarasi ulang fungsi/kelas (termasuk dari berkas yang di-require)
        if ($this->hasTransitiveSymbolCollision($code, $fullPath, $inspection)) {
            return ['ok' => true, 'error' => null, 'output' => $code];
        }

        return $this->runRuntimeSmokeTest($project, $fullPath, $normalizedRel);
    }

    /**
     * Menginspeksi kualitas halaman frontend yang dihasilkan (error PHP, isi <main>, emoji, tautan lokal).
     *
     * @return array{
     *     ok: bool,
     *     error: ?string,
     *     rendered_html: string,
     *     main_content_chars: int,
     *     section_count: int,
     *     has_emojis: bool,
     *     missing_linked_pages: array<int, string>
     * }
     */
    public function inspectGeneratedPage(Project $project, string $relativePath): array
    {
        $this->ensureWorkspaceEnvironment($project);

        $normalizedRel = ltrim(str_replace('\\', '/', $relativePath), '/');
        $fullPath = $project->absolute_storage_path . '/' . $normalizedRel;

        $emptyResult = [
            'ok' => false,
            'error' => "Berkas {$normalizedRel} tidak ditemukan di workspace.",
            'rendered_html' => '',
            'main_content_chars' => 0,
            'section_count' => 0,
            'has_emojis' => false,
            'missing_linked_pages' => [],
        ];

        if (!File::exists($fullPath) || is_dir($fullPath)) {
            return $emptyResult;
        }

        $renderedHtml = '';
        if (str_ends_with(strtolower($normalizedRel), '.php')) {
            $validation = $this->validatePhpFile($project, $normalizedRel);
            if (!($validation['ok'] ?? false)) {
                $emptyResult['error'] = $validation['error'] ?? 'Error validasi PHP.';
                return $emptyResult;
            }
            $renderedHtml = (string) ($validation['output'] ?? '');
            if (trim($renderedHtml) === '') {
                $renderedHtml = (string) File::get($fullPath);
            }
        } else {
            $renderedHtml = (string) File::get($fullPath);
        }

        // Hitung isi konten utama di luar <header>, <nav>, <footer>, <script>, dan <style>
        $mainHtml = preg_replace('/<!--[\s\S]*?-->/', '', $renderedHtml) ?? $renderedHtml;
        $mainHtml = preg_replace('/<(header|nav|footer|script|style)\b[^>]*>[\s\S]*?<\/\1>/is', '', $mainHtml) ?? $mainHtml;

        $sectionCount = (int) preg_match_all('/<(?:section|article)\b/i', $mainHtml);
        $visibleMainText = html_entity_decode(strip_tags($mainHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $visibleMainText = trim((string) preg_replace('/\s+/u', ' ', $visibleMainText));
        $mainContentChars = mb_strlen($visibleMainText, 'UTF-8');

        $hasEmojis = AiSkillsPrompt::containsRawEmoji($renderedHtml);

        // Deteksi tautan ke halaman .php/.html lokal yang belum dibuat di folder public/
        $missingLinkedPages = [];
        $storagePath = $project->absolute_storage_path;
        if (preg_match_all('/href=["\']\/?(?!(?:https?:|mailto:|tel:|#|javascript:))([a-zA-Z0-9_\-\/]+\.(?:php|html))(?:\?[^"\']*)?(?:#[^"\']*)?["\']/i', $renderedHtml, $linkMatches)) {
            foreach ($linkMatches[1] as $linked) {
                $cleanTarget = ltrim(str_replace('\\', '/', $linked), '/');
                if (str_starts_with($cleanTarget, 'public/')) {
                    $cleanTarget = substr($cleanTarget, 7);
                }
                if (in_array($cleanTarget, ['index.php', 'index.html'], true) || str_contains($cleanTarget, '..')) {
                    continue;
                }
                if (!File::exists("{$storagePath}/public/{$cleanTarget}") && !File::exists("{$storagePath}/{$cleanTarget}")) {
                    $missingLinkedPages[] = 'public/' . $cleanTarget;
                }
            }
        }
        $missingLinkedPages = array_values(array_unique($missingLinkedPages));

        return [
            'ok' => true,
            'error' => null,
            'rendered_html' => $renderedHtml,
            'main_content_chars' => $mainContentChars,
            'section_count' => $sectionCount,
            'has_emojis' => $hasEmojis,
            'missing_linked_pages' => $missingLinkedPages,
        ];
    }

    /**
     * Menjalankan smoke-test eksekusi GET terisolasi untuk mendeteksi error runtime/PDO sebelum selesai.
     *
     * @return array{ok: bool, error: ?string, output?: string}
     */
    private function runRuntimeSmokeTest(Project $project, string $fullPath, string $normalizedRel): array
    {
        $startObLevel = ob_get_level();
        $currentDir = getcwd() ?: base_path();

        $hasOriginalMethod = array_key_exists('REQUEST_METHOD', $_SERVER);
        $originalMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $originalGet = $_GET;
        $originalPost = $_POST;
        $originalFiles = $_FILES;

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = [];
        $_POST = [];
        $_FILES = [];

        set_error_handler(static function (int $severity): bool {
            return ($severity & self::NON_FATAL_ERROR_MASK) !== 0;
        });

        try {
            ob_start();
            @chdir(dirname($fullPath));

            (static function (string $__workspaceFile): void {
                global $pdo, $db;
                require $__workspaceFile;
            })($fullPath);

            $chunks = [];
            while (ob_get_level() > $startObLevel) {
                array_unshift($chunks, (string) ob_get_clean());
            }
            $output = implode('', $chunks);

            return ['ok' => true, 'error' => null, 'output' => $output];
        } catch (Throwable $e) {
            while (ob_get_level() > $startObLevel) {
                @ob_end_clean();
            }

            $errFile = $this->sanitizeWorkspaceFilePath($project->absolute_storage_path, $e->getFile());

            return [
                'ok' => false,
                'error' => get_class($e) . " di {$errFile} baris {$e->getLine()}: {$e->getMessage()} (saat menguji {$normalizedRel})",
            ];
        } finally {
            if ($hasOriginalMethod) {
                $_SERVER['REQUEST_METHOD'] = $originalMethod;
            } else {
                unset($_SERVER['REQUEST_METHOD']);
            }
            $_GET = $originalGet;
            $_POST = $originalPost;
            $_FILES = $originalFiles;

            @chdir($currentDir);
            restore_error_handler();
        }
    }

    /**
     * Memeriksa token untuk deklarasi fungsi/kelas serta pemanggilan exit/die level atas.
     *
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     * @return array{top_level_exit: bool, functions: array<int, string>, classes: array<int, string>}
     */
    private function inspectTokens(array $tokens): array
    {
        $depth = 0;
        $topLevelExit = false;
        $functions = [];
        $classes = [];
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (!is_array($token)) {
                if ($token === '{') {
                    $depth++;
                } elseif ($token === '}') {
                    $depth = max(0, $depth - 1);
                }
                continue;
            }

            $type = $token[0];

            if ($type === T_CURLY_OPEN || $type === T_DOLLAR_OPEN_CURLY_BRACES) {
                $depth++;
                continue;
            }

            if ($type === T_EXIT && $depth === 0) {
                $topLevelExit = true;
            }

            if ($type === T_FUNCTION && $depth === 0) {
                $name = $this->nextIdentifierToken($tokens, $i + 1, $count);
                if ($name !== null) {
                    $functions[] = $name;
                }
            }

            if (in_array($type, [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                $prev = $this->prevSignificantTokenType($tokens, $i - 1);
                if ($prev !== T_NEW) {
                    $name = $this->nextIdentifierToken($tokens, $i + 1, $count);
                    if ($name !== null) {
                        $classes[] = $name;
                    }
                }
            }
        }

        return [
            'top_level_exit' => $topLevelExit,
            'functions' => $functions,
            'classes' => $classes,
        ];
    }

    /**
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     */
    private function nextIdentifierToken(array $tokens, int $startIndex, int $count): ?string
    {
        for ($j = $startIndex; $j < $count; $j++) {
            $next = $tokens[$j];
            if (!is_array($next)) {
                if ($next === '&') {
                    continue;
                }
                return null;
            }
            if (in_array($next[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            if ($next[0] === T_STRING) {
                return $next[1];
            }
            return null;
        }

        return null;
    }

    /**
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     */
    private function prevSignificantTokenType(array $tokens, int $startIndex): ?int
    {
        for ($j = $startIndex; $j >= 0; $j--) {
            $prev = $tokens[$j];
            if (!is_array($prev)) {
                return null;
            }
            if (in_array($prev[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $prev[0];
        }

        return null;
    }

    private function findMissingRequiredFile(string $code, string $baseDir): ?string
    {
        if (!preg_match_all('/\brequire(?:_once)?\s*\(?\s*(?:__DIR__\s*\.\s*)?[\'"]([^\'"]+\.php)[\'"]\s*\)?/i', $code, $matches)) {
            return null;
        }

        foreach ($matches[1] as $rawTarget) {
            $cleaned = ltrim(str_replace('\\', '/', $rawTarget), '/');
            $candidate = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleaned);
            if (!File::exists($candidate)) {
                return $rawTarget;
            }
        }

        return null;
    }

    /**
     * Memeriksa potensi tabrakan deklarasi fungsi/kelas baik langsung maupun transitif
     * melalui berkas yang dimuat lewat require/include agar PHP tidak melempar fatal error
     * "Cannot redeclare ..." saat memvalidasi beberapa berkas workspace dalam satu proses.
     *
     * @param  array{top_level_exit: bool, functions: array<int, string>, classes: array<int, string>}  $inspection
     */
    private function hasTransitiveSymbolCollision(string $code, string $fullPath, array $inspection): bool
    {
        if ($this->hasSymbolCollision($inspection['functions'], $inspection['classes'])) {
            return true;
        }

        $includedSet = [];
        foreach (get_included_files() as $inc) {
            $normInc = str_replace('\\', '/', realpath($inc) ?: $inc);
            $includedSet[strtolower($normInc)] = true;
        }

        $normSelf = strtolower(str_replace('\\', '/', realpath($fullPath) ?: $fullPath));
        if (isset($includedSet[$normSelf])) {
            return true;
        }

        $visited = [$normSelf => true];
        return $this->scanIncludedFilesForCollision($code, dirname($fullPath), $includedSet, $visited, 0);
    }

    /**
     * @param  array<string, bool>  $includedSet
     * @param  array<string, bool>  $visited
     */
    private function scanIncludedFilesForCollision(
        string $code,
        string $baseDir,
        array $includedSet,
        array &$visited,
        int $depth
    ): bool {
        if ($depth >= 4) {
            return false;
        }

        if (!preg_match_all('/\b(require|include)(_once)?\s*\(?\s*(?:__DIR__\s*\.\s*)?[\'"]([^\'"]+\.php)[\'"]\s*\)?/i', $code, $matches, PREG_SET_ORDER)) {
            return false;
        }

        foreach ($matches as $m) {
            $isOnce = !empty($m[2]);
            $rawTarget = $m[3];
            $cleaned = ltrim(str_replace('\\', '/', $rawTarget), '/');
            $candidate = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleaned);
            if (!File::exists($candidate) || is_dir($candidate)) {
                continue;
            }

            $realCand = realpath($candidate) ?: $candidate;
            $normCand = strtolower(str_replace('\\', '/', $realCand));

            // Jika berkas target sudah pernah dimuat di proses PHP ini dan dipanggil ulang tanpa _once,
            // langsung hindari re-require agar tidak memicu Cannot redeclare
            if (!$isOnce && isset($includedSet[$normCand])) {
                return true;
            }

            if (isset($visited[$normCand])) {
                continue;
            }
            $visited[$normCand] = true;

            $childCode = (string) File::get($realCand);
            try {
                $childTokens = token_get_all($childCode, TOKEN_PARSE);
                $childInspection = $this->inspectTokens($childTokens);
                if ($this->hasSymbolCollision($childInspection['functions'], $childInspection['classes']) || isset($includedSet[$normCand])) {
                    // Bila sudah pernah dimuat di proses ini atau berisiko bentrok simbol, hindari re-require/stale require_once di smoke-test
                    if (!$isOnce || isset($includedSet[$normCand])) {
                        return true;
                    }
                    if ($this->hasSymbolCollision($childInspection['functions'], $childInspection['classes'])) {
                        return true;
                    }
                }
            } catch (ParseError $e) {
                continue;
            }

            if ($this->scanIncludedFilesForCollision($childCode, dirname($realCand), $includedSet, $visited, $depth + 1)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     */
    private function findUndefinedWorkspaceFunctionCall(string $code, string $fullPath, string $normalizedRel, array $tokens): ?string
    {
        $definedFunctions = $this->collectDefinedFunctionsRecursively($code, $fullPath, $tokens);
        $internalFunctions = array_flip(array_map('strtolower', get_defined_functions()['internal'] ?? []));

        // Kecualikan fungsi yang memang dicek keberadaannya dengan function_exists('...')
        $guardedByExists = [];
        if (preg_match_all('/function_exists\s*\(\s*[\'"]([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff\\\\]*)[\'"]\s*\)/i', $code, $guardMatches)) {
            foreach ($guardMatches[1] as $gName) {
                $guardedByExists[strtolower(ltrim($gName, '\\'))] = true;
            }
        }

        // Kecualikan simbol yang diimpor lewat `use function ...;`
        $importedFunctions = [];
        if (preg_match_all('/\buse\s+function\s+([^;]+);/i', $code, $useMatches)) {
            foreach ($useMatches[1] as $clause) {
                foreach (explode(',', $clause) as $item) {
                    $part = trim($item);
                    if (preg_match('/\bas\s+([a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)$/i', $part, $am)) {
                        $importedFunctions[strtolower($am[1])] = true;
                    } else {
                        $segs = explode('\\', $part);
                        $importedFunctions[strtolower(end($segs))] = true;
                    }
                }
            }
        }

        $count = count($tokens);
        $skipPrevTypes = [
            T_FUNCTION,
            T_NEW,
            T_OBJECT_OPERATOR,
            T_NULLSAFE_OBJECT_OPERATOR,
            T_DOUBLE_COLON,
            T_CONST,
            T_CLASS,
            T_INTERFACE,
            T_TRAIT,
            T_ENUM,
            T_NAMESPACE,
            T_USE,
            T_EXTENDS,
            T_IMPLEMENTS,
            T_INSTANCEOF,
            T_GOTO,
            defined('T_ATTRIBUTE') ? T_ATTRIBUTE : -999,
        ];

        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];
            if (!is_array($tok)) {
                continue;
            }

            $type = $tok[0];
            $rawName = $tok[1];
            $line = (int) ($tok[2] ?? 0);

            if ($type === T_STRING) {
                $prevType = $this->prevSignificantTokenType($tokens, $i - 1);
                if ($prevType !== null && in_array($prevType, $skipPrevTypes, true)) {
                    continue;
                }
                if ($this->nextSignificantTokenText($tokens, $i + 1, $count) !== '(') {
                    continue;
                }
                $fnLower = strtolower($rawName);
            } elseif (defined('T_NAME_FULLY_QUALIFIED') && $type === T_NAME_FULLY_QUALIFIED) {
                $trimmed = ltrim($rawName, '\\');
                if (str_contains($trimmed, '\\') || $this->nextSignificantTokenText($tokens, $i + 1, $count) !== '(') {
                    continue;
                }
                $fnLower = strtolower($trimmed);
                $rawName = $trimmed;
            } else {
                continue;
            }

            if (in_array($fnLower, ['self', 'parent', 'static', 'true', 'false', 'null'], true)) {
                continue;
            }

            if (
                isset($internalFunctions[$fnLower])
                || isset($definedFunctions[$fnLower])
                || isset($guardedByExists[$fnLower])
                || isset($importedFunctions[$fnLower])
            ) {
                continue;
            }

            return "Error di {$normalizedRel} baris {$line}: Call to undefined function {$rawName}(). Pastikan fungsi `{$rawName}()` benar-benar didefinisikan di {$normalizedRel} atau berkas yang di-require (misal `includes/db.php`).";
        }

        return null;
    }

    /**
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     * @return array<string, bool>
     */
    private function collectDefinedFunctionsRecursively(
        string $code,
        string $fullPath,
        array $tokens,
        array &$visited = [],
        int $depth = 0
    ): array {
        $normPath = strtolower(str_replace('\\', '/', realpath($fullPath) ?: $fullPath));
        if (isset($visited[$normPath]) || $depth > 4) {
            return [];
        }
        $visited[$normPath] = true;

        $defined = [];
        foreach ($this->extractGlobalFunctionDeclarations($tokens) as $fn) {
            $defined[strtolower($fn)] = true;
        }

        foreach ($this->extractLocalRequireTargets($code, dirname($fullPath)) as $targetPath) {
            $childCode = (string) File::get($targetPath);
            try {
                $childTokens = token_get_all($childCode, TOKEN_PARSE);
                $defined = array_merge(
                    $defined,
                    $this->collectDefinedFunctionsRecursively($childCode, $targetPath, $childTokens, $visited, $depth + 1)
                );
            } catch (ParseError $e) {
                continue;
            }
        }

        return $defined;
    }

    /**
     * Mengambil semua deklarasi fungsi global (termasuk yang dibungkus `if (!function_exists(...))`),
     * tetapi mengecualikan method di dalam class/interface/trait/enum.
     *
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     * @return array<int, string>
     */
    private function extractGlobalFunctionDeclarations(array $tokens): array
    {
        $functions = [];
        $scopeStack = [];
        $inClass = 0;
        $inFunction = 0;
        $pendingScope = null;
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];

            if (!is_array($tok)) {
                if ($tok === ';' && $pendingScope !== null) {
                    $pendingScope = null;
                } elseif ($tok === '{') {
                    $pushed = $pendingScope ?? 'block';
                    $pendingScope = null;
                    $scopeStack[] = $pushed;
                    if ($pushed === 'class') {
                        $inClass++;
                    } elseif ($pushed === 'function') {
                        $inFunction++;
                    }
                } elseif ($tok === '}') {
                    $popped = array_pop($scopeStack);
                    if ($popped === 'class') {
                        $inClass = max(0, $inClass - 1);
                    } elseif ($popped === 'function') {
                        $inFunction = max(0, $inFunction - 1);
                    }
                }
                continue;
            }

            $type = $tok[0];
            if ($type === T_CURLY_OPEN || $type === T_DOLLAR_OPEN_CURLY_BRACES) {
                $scopeStack[] = 'block';
                continue;
            }

            if (in_array($type, [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                $prev = $this->prevSignificantTokenType($tokens, $i - 1);
                if ($prev !== T_DOUBLE_COLON) {
                    $pendingScope = 'class';
                }
                continue;
            }

            if ($type === T_FUNCTION) {
                if ($inClass === 0 && $inFunction === 0) {
                    $name = $this->nextIdentifierToken($tokens, $i + 1, $count);
                    if ($name !== null) {
                        $functions[] = $name;
                    }
                }
                $pendingScope = 'function';
            }
        }

        return $functions;
    }

    /**
     * @return array<int, string>
     */
    private function extractLocalRequireTargets(string $code, string $baseDir): array
    {
        $targets = [];
        $pattern = '/\b(?:require|include)(?:_once)?\s*\(?\s*(dirname\s*\(\s*__DIR__\s*\)\s*\.\s*|__DIR__\s*\.\s*)?[\'"]([^\'"]+\.php)[\'"]\s*\)?/i';
        if (!preg_match_all($pattern, $code, $matches, PREG_SET_ORDER)) {
            return [];
        }

        foreach ($matches as $m) {
            $prefixExpr = strtolower(trim((string) ($m[1] ?? '')));
            $rawTarget = $m[2];
            $cleaned = ltrim(str_replace('\\', '/', $rawTarget), '/');
            $root = str_contains($prefixExpr, 'dirname') ? dirname($baseDir) : $baseDir;
            $candidate = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleaned);
            if (File::exists($candidate) && !is_dir($candidate)) {
                $targets[] = realpath($candidate) ?: $candidate;
            }
        }

        return array_values(array_unique($targets));
    }

    /**
     * @param  array<int, array{0:int,1:string,2:int}|string>  $tokens
     */
    private function nextSignificantTokenText(array $tokens, int $startIndex, int $count): ?string
    {
        for ($j = $startIndex; $j < $count; $j++) {
            $next = $tokens[$j];
            if (!is_array($next)) {
                return $next;
            }
            if (in_array($next[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return $next[1];
        }

        return null;
    }

    /**
     * @param  array<int, array{0:int,1:string,2:int}|string>  $functions
     */
    private function findInternalFunctionRedeclaration(array $functions): ?string
    {
        if (empty($functions)) {
            return null;
        }

        $internalSet = array_flip(array_map('strtolower', get_defined_functions()['internal'] ?? []));
        foreach ($functions as $fn) {
            if (isset($internalSet[strtolower($fn)])) {
                return $fn;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $functions
     * @param  array<int, string>  $classes
     */
    private function hasSymbolCollision(array $functions, array $classes): bool
    {
        foreach ($functions as $fn) {
            if (function_exists($fn)) {
                return true;
            }
        }

        foreach ($classes as $cls) {
            if (class_exists($cls, false) || interface_exists($cls, false) || trait_exists($cls, false)) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeWorkspaceFilePath(string $storagePath, string $filePath): string
    {
        $normStorage = rtrim(str_replace('\\', '/', $storagePath), '/');
        $normFile = str_replace('\\', '/', $filePath);

        if (str_starts_with($normFile, $normStorage . '/')) {
            return substr($normFile, strlen($normStorage) + 1);
        }

        return basename($filePath);
    }

    private function renderErrorPage(
        Project $project,
        string $relativeFile,
        int $line,
        string $message,
        bool $isPreviewContext
    ): Response {
        $safeTitle = htmlspecialchars($project->name ?: 'Website Workspace', ENT_QUOTES, 'UTF-8');
        $safeFile = htmlspecialchars($relativeFile, ENT_QUOTES, 'UTF-8');
        $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        if ($isPreviewContext) {
            $fixPrompt = "Tolong perbaiki error PHP berikut pada {$relativeFile} baris {$line}: {$message}";
            $safePromptJs = json_encode($fixPrompt, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

            $html = <<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostik Pratinjau - {$safeTitle}</title>
    <style>
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; }
        .card { max-width: 640px; width: 100%; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06); }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 700; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; margin-bottom: 12px; }
        h1 { margin: 0 0 8px 0; font-size: 20px; font-weight: 800; color: #0f172a; }
        p { margin: 0 0 16px 0; font-size: 14px; line-height: 1.6; color: #475569; }
        .box { background: #0f172a; color: #f8fafc; border-radius: 12px; padding: 14px 16px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; line-height: 1.6; overflow-x: auto; margin-bottom: 16px; }
        .meta { font-size: 12px; color: #94a3b8; margin-bottom: 6px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        button { background: #0284c7; color: #ffffff; border: none; border-radius: 10px; padding: 10px 16px; font-size: 13px; font-weight: 600; cursor: pointer; }
        button:hover { background: #0369a1; }
        .status { font-size: 12px; color: #059669; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">Kendala Kode PHP Terdeteksi</div>
        <h1>Halaman pratinjau mengalami kendala saat dijalankan</h1>
        <p>Terdapat kesalahan pada kode yang dihasilkan di workspace. Salin detail kendala di bawah ini lalu kirim ke kolom chat AI di sebelah kiri agar AI memperbaikinya secara otomatis.</p>
        <div class="box">
            <div class="meta">Berkas: {$safeFile} (baris {$line})</div>
            <div>{$safeMsg}</div>
        </div>
        <div class="actions">
            <button type="button" onclick="copyFixPrompt()">Salin Instruksi Perbaikan untuk AI</button>
            <span id="copyStatus" class="status"></span>
        </div>
    </div>
    <script>
        function copyFixPrompt() {
            var text = {$safePromptJs};
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    document.getElementById('copyStatus').textContent = 'Instruksi disalin. Tempel ke chat AI di panel kiri.';
                });
            } else {
                document.getElementById('copyStatus').textContent = text;
            }
        }
    </script>
</body>
</html>
HTML;

            return response($html, 200)
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $publicHtml = <<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Sedang Dalam Perbaikan - {$safeTitle}</title>
    <style>
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; }
        .card { max-width: 480px; width: 100%; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 32px; text-align: center; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05); }
        h1 { margin: 0 0 10px 0; font-size: 20px; font-weight: 800; color: #0f172a; }
        p { margin: 0; font-size: 14px; line-height: 1.6; color: #475569; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Halaman Sedang Dalam Perbaikan</h1>
        <p>Layanan untuk {$safeTitle} sedang mengalami gangguan sementara dan belum dapat ditampilkan saat ini. Silakan muat ulang beberapa saat lagi.</p>
    </div>
</body>
</html>
HTML;

        return response($publicHtml, 500)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Menyajikan berkas aset statis workspace dengan MIME Content-Type eksplisit per ekstensi
     * agar Apache/cPanel default_mimetype maupun fileinfo tidak menandai .css sebagai text/html atau text/plain.
     */
    public static function serveStaticAsset(string $fileToServe, bool $withNoCache = true): \Symfony\Component\HttpFoundation\Response
    {
        $ext = strtolower(pathinfo($fileToServe, PATHINFO_EXTENSION));
        $explicitMimes = [
            'css'   => 'text/css; charset=UTF-8',
            'js'    => 'application/javascript; charset=UTF-8',
            'mjs'   => 'application/javascript; charset=UTF-8',
            'json'  => 'application/json; charset=UTF-8',
            'svg'   => 'image/svg+xml',
            'xml'   => 'application/xml; charset=UTF-8',
            'txt'   => 'text/plain; charset=UTF-8',
            'map'   => 'application/json; charset=UTF-8',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'webp'  => 'image/webp',
            'ico'   => 'image/x-icon',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf'   => 'font/ttf',
            'otf'   => 'font/otf',
            'eot'   => 'application/vnd.ms-fontobject',
            'mp4'   => 'video/mp4',
            'webm'  => 'video/webm',
        ];

        $headers = [];
        if ($withNoCache) {
            $headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
            $headers['Pragma'] = 'no-cache';
            $headers['Expires'] = '0';
        }

        if (isset($explicitMimes[$ext])) {
            $headers['Content-Type'] = $explicitMimes[$ext];
        }

        if (in_array($ext, ['css', 'js', 'mjs', 'json', 'svg', 'xml', 'txt', 'map'], true)) {
            return response((string) File::get($fileToServe), 200, $headers);
        }

        return response()->file($fileToServe, $headers);
    }

    /**
     * Menambahkan data-cfasync="false" pada seluruh tag <script> HTML agar Cloudflare Rocket Loader
     * tidak mengubah script CDN Tailwind / Alpine.js menjadi type="...-text/javascript".
     */
    public static function applyCloudflareBypassToScripts(string $html): string
    {
        return preg_replace(
            '/<script(?=\s|>)(?![^>]*\bdata-cfasync\s*=)/i',
            '<script data-cfasync="false"',
            $html
        ) ?? $html;
    }
}
