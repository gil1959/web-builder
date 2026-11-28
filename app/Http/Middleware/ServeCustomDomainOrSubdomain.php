<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class ServeCustomDomainOrSubdomain
{
    /**
     * Intercept and serve custom domains and wildcard subdomains in real-time.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $path = $request->path();

        // Daftar jalur sistem internal yang tidak boleh dicegat
        $systemPaths = [
            'login', 'register', 'logout', 'dashboard', 'workspace',
            'admin', 'billing', 'projects', 'storage', 'live',
            'verify-email', 'forgot-password', 'reset-password', 'account-recovery',
            'build', 'assets', 'favicon.ico', 'up',
            'artikel', 'kebijakan-privasi', 'syarat-ketentuan', 'auth', 'profile',
            'push', 'sitemap.xml', 'robots.txt', 'sw.js', 'impersonate',
        ];

        foreach ($systemPaths as $sp) {
            if ($path === $sp || str_starts_with($path, "{$sp}/")) {
                return $next($request);
            }
        }

        // 1. Cek apakah Host cocok dengan custom_domain pengguna
        $project = Project::where('custom_domain', $host)
            ->orWhere('custom_domain', 'www.' . $host)
            ->first();

        if (!$project && str_starts_with($host, 'www.')) {
            $strippedHost = substr($host, 4);
            $project = Project::where('custom_domain', $strippedHost)->first();
        }

        // 2. Cek apakah Host adalah subdomain proyek (misal: pernahga.vibecoder.id atau pernahga.127.0.0.1)
        if (!$project) {
            $baseDomain = config('ai_agent.base_domain') ?: 'vibecoder.id';
            if (str_ends_with($host, '.' . $baseDomain) || str_ends_with($host, '.127.0.0.1') || str_ends_with($host, '.localhost')) {
                $sub = explode('.', $host)[0];
                if (!in_array($sub, ['www', 'app', 'admin', 'api', 'mail'])) {
                    $project = Project::where('subdomain', $sub)->first();
                }
            }
        }

        if ($project) {
            return $this->serveProjectWebsite($project, $path);
        }

        return $next($request);
    }

    private function serveProjectWebsite(Project $project, string $requestedPath): Response
    {
        $storagePath = $project->absolute_storage_path;
        $hasIndexPhp = File::exists($storagePath . '/public/index.php');
        $hasIndexHtml = File::exists($storagePath . '/public/index.html');

        if (!$hasIndexPhp && !$hasIndexHtml) {
            app(\App\Services\Hosting\WorkspaceProvisioner::class)->provision($project);
            $hasIndexPhp = true;
        }

        $isPhpStack = in_array($project->tech_stack, ['laravel', 'php']);
        $defaultFile = $isPhpStack
            ? ($hasIndexPhp ? 'index.php' : 'index.html')
            : ($hasIndexHtml ? 'index.html' : ($hasIndexPhp ? 'index.php' : 'index.html'));

        $relativePath = ($requestedPath === '/' || $requestedPath === '') ? $defaultFile : $requestedPath;
        $rawFile = $storagePath . '/public/' . $relativePath;
        $fileToServe = realpath($rawFile) ?: $rawFile;

        if (!File::exists($fileToServe)) {
            // Coba fallback ke default file jika path tidak langsung cocok
            if (File::exists($storagePath . '/public/' . $defaultFile)) {
                $fileToServe = $storagePath . '/public/' . $defaultFile;
            } else {
                abort(404, "Berkas {$requestedPath} tidak ditemukan pada proyek.");
            }
        }

        if (str_ends_with($fileToServe, '.php')) {
            $includesDb = $storagePath . '/includes/db.php';
            if (!File::exists($includesDb)) {
                File::ensureDirectoryExists($storagePath . '/includes');
                File::ensureDirectoryExists($storagePath . '/database');
                $dbPath = $storagePath . '/database/database.sqlite';
                if (!file_exists($dbPath)) { @touch($dbPath); }
                $stub = "<?php\n\$pdo = null;\ntry {\n    \$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n} catch (Exception \$e) {}\n";
                File::put($includesDb, $stub);
            }

            ob_start();
            $currentDir = getcwd();
            chdir(dirname($fileToServe));
            try {
                global $pdo;
                require $fileToServe;
                $output = ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            } finally {
                chdir($currentDir);
            }

            return response($output)
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        if (str_ends_with($fileToServe, '.html')) {
            return response(File::get($fileToServe))
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        return response()->file($fileToServe, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
