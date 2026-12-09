<?php

namespace App\Services\Hosting;

use App\Models\Project;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

class ProjectExportService
{
    public function generateZip(Project $project): string
    {
        $exportDir = storage_path('app/exports');
        File::ensureDirectoryExists($exportDir);

        $stack = strtolower(trim((string) ($project->tech_stack ?: 'laravel')));
        $zipPath = "{$exportDir}/{$project->subdomain}_{$stack}_export.zip";

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('Gagal membuat berkas arsip ZIP.');
        }

        match ($stack) {
            'nextjs' => $this->packNextJsProject($zip, $project),
            'vitejs' => $this->packViteJsProject($zip, $project),
            default => $this->packLaravelProject($zip, $project),
        };

        $zip->close();

        return $zipPath;
    }

    /**
     * Mengemas proyek menjadi struktur Laravel 11 lengkap (tanpa folder vendor/) yang siap dijalankan
     * melalui `composer install` + `php artisan serve`, lengkap dengan SQLite & seluruh aset workspace.
     */
    private function packLaravelProject(ZipArchive $zip, Project $project): void
    {
        $workspaceDir = $project->absolute_storage_path;
        $slug = Str::slug($project->subdomain ?: $project->name) ?: 'laravel-app';
        $appName = trim((string) $project->name) ?: 'Aplikasi Laravel';
        $appDesc = trim((string) ($project->description ?: $appName));

        $composerJson = json_encode([
            'name' => "vibecoder/{$slug}",
            'type' => 'project',
            'description' => $appDesc,
            'require' => [
                'php' => '^8.2',
                'laravel/framework' => '^11.0',
            ],
            'autoload' => [
                'psr-4' => [
                    'App\\' => 'app/',
                ],
            ],
            'scripts' => [
                'post-root-package-install' => [
                    "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
                ],
                'post-create-project-cmd' => [
                    '@php artisan key:generate --ansi',
                ],
            ],
            'minimum-stability' => 'stable',
            'prefer-stable' => true,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        $envExample = "APP_NAME=\"" . str_replace('"', '', $appName) . "\"\n"
            . "APP_ENV=local\n"
            . "APP_KEY=\n"
            . "APP_DEBUG=true\n"
            . "APP_URL=http://127.0.0.1:8000\n\n"
            . "DB_CONNECTION=sqlite\n"
            . "DB_DATABASE=database/database.sqlite\n\n"
            . "SESSION_DRIVER=file\n"
            . "CACHE_STORE=file\n";

        $artisan = <<<'PHP'
#!/usr/bin/env php
<?php

use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

require __DIR__ . '/vendor/autoload.php';

$status = (require_once __DIR__ . '/bootstrap/app.php')
    ->handleCommand(new ArgvInput());

exit($status);
PHP;

        $bootstrapApp = <<<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: ['api/*', 'api.php']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
PHP;

        $bootstrapProviders = <<<'PHP'
<?php

return [
    App\Providers\AppServiceProvider::class,
];
PHP;

        $appServiceProvider = <<<'PHP'
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}
PHP;

        $configApp = <<<'PHP'
<?php

return [
    'name' => env('APP_NAME', 'Laravel App'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => env('APP_URL', 'http://127.0.0.1:8000'),
    'timezone' => 'Asia/Jakarta',
    'locale' => 'id',
    'fallback_locale' => 'en',
    'key' => env('APP_KEY'),
    'cipher' => 'AES-256-CBC',
];
PHP;

        $routesWeb = <<<'PHP'
<?php

use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST'], '/', [WorkspaceController::class, 'index'])->name('home');
Route::match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], '/api.php', [WorkspaceController::class, 'api'])->name('workspace.api');
Route::match(['GET', 'POST'], '/{page}', [WorkspaceController::class, 'page'])
    ->where('page', '^(?!api(?:/|$)).+$')
    ->name('workspace.page');
PHP;

        $routesApi = <<<'PHP'
<?php

use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], '/{any?}', [WorkspaceController::class, 'api'])
    ->where('any', '.*');
PHP;

        $workspaceController = <<<'PHP'
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->renderPhpPage(resource_path('views/pages/index.php'));
    }

    public function api(Request $request): Response
    {
        $apiFile = resource_path('views/pages/api.php');
        if (!file_exists($apiFile)) {
            return response(json_encode(['status' => 'ok', 'data' => []]), 200)
                ->header('Content-Type', 'application/json; charset=UTF-8');
        }

        return $this->renderPhpPage($apiFile, true);
    }

    public function page(Request $request, string $page): Response
    {
        $clean = ltrim(str_replace(['../', '..\\'], '', $page), '/');
        $candidates = [
            resource_path("views/pages/{$clean}"),
            resource_path("views/pages/{$clean}.php"),
            resource_path("views/pages/{$clean}.html"),
        ];

        foreach ($candidates as $file) {
            if (file_exists($file) && is_file($file)) {
                if (str_ends_with(strtolower($file), '.html')) {
                    return response((string) file_get_contents($file), 200)
                        ->header('Content-Type', 'text/html; charset=UTF-8');
                }
                return $this->renderPhpPage($file);
            }
        }

        abort(404);
    }

    private function renderPhpPage(string $filePath, bool $isJson = false): Response
    {
        if (!file_exists($filePath)) {
            abort(404);
        }

        $prevDir = getcwd() ?: base_path();
        ob_start();
        try {
            @chdir(public_path());
            include $filePath;
            $output = (string) ob_get_clean();
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            @chdir($prevDir);
            throw $e;
        }
        @chdir($prevDir);

        $trimmed = ltrim($output);
        $looksJson = $isJson || str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[');

        return response($output, 200)
            ->header('Content-Type', $looksJson ? 'application/json; charset=UTF-8' : 'text/html; charset=UTF-8');
    }
}
PHP;

        $laravelPublicIndex = <<<'PHP'
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__ . '/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/../vendor/autoload.php';

(require_once __DIR__ . '/../bootstrap/app.php')
    ->handleRequest(Request::capture());
PHP;

        $publicHtaccess = <<<'HTACCESS'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
HTACCESS;

        $gitignore = "/vendor\n/node_modules\n.env\n/storage/*.key\n/storage/logs/*.log\n";

        $readme = <<<MD
# {$appName} (Laravel 11)

## Persyaratan Sistem
- PHP >= 8.2 (dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`)
- Composer

## Cara Menjalankan di Lokal
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan serve
```
Buka browser di `http://127.0.0.1:8000`.

## Struktur Proyek
- `app/Http/Controllers/WorkspaceController.php` — Controller utama aplikasi & API
- `routes/web.php` & `routes/api.php` — Routing aplikasi Laravel
- `resources/views/pages/` — Halaman tampilan & endpoint aplikasi
- `includes/db.php` & `database/database.sqlite` — Konfigurasi & basis data SQLite
- `public/` — Entry point Laravel (`index.php`), stylesheet tema (`design-theme.css`), dan aset gambar
MD;

        $zip->addFromString('composer.json', $composerJson);
        $zip->addFromString('.env.example', $envExample);
        $zip->addFromString('.gitignore', $gitignore);
        $zip->addFromString('artisan', $artisan . "\n");
        $zip->addFromString('bootstrap/app.php', $bootstrapApp . "\n");
        $zip->addFromString('bootstrap/providers.php', $bootstrapProviders . "\n");
        $zip->addFromString('app/Providers/AppServiceProvider.php', $appServiceProvider . "\n");
        $zip->addFromString('config/app.php', $configApp . "\n");
        $zip->addFromString('routes/web.php', $routesWeb . "\n");
        $zip->addFromString('routes/api.php', $routesApi . "\n");
        $zip->addFromString('app/Http/Controllers/WorkspaceController.php', $workspaceController . "\n");
        $zip->addFromString('public/index.php', $laravelPublicIndex . "\n");
        $zip->addFromString('public/.htaccess', $publicHtaccess . "\n");
        $zip->addFromString('storage/framework/cache/.gitignore', "*\n!.gitignore\n");
        $zip->addFromString('storage/framework/sessions/.gitignore', "*\n!.gitignore\n");
        $zip->addFromString('storage/framework/views/.gitignore', "*\n!.gitignore\n");
        $zip->addFromString('storage/logs/.gitignore', "*\n!.gitignore\n");
        $zip->addFromString('README.md', $readme . "\n");

        // Salin seluruh berkas workspace nyata ke lokasi Laravel yang tepat
        if (File::isDirectory($workspaceDir)) {
            $hasDb = false;
            foreach (File::allFiles($workspaceDir) as $file) {
                $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($workspaceDir) + 1));
                if (
                    str_starts_with($rel, 'android-scaffold')
                    || $rel === '.generation_state.json'
                    || $rel === 'PROJECT_CONTEXT.md'
                ) {
                    continue;
                }

                // Pindahkan halaman .php / .html di public/ ke resources/views/pages/ agar ditangani WorkspaceController
                // sambil menyesuaikan path include `../includes/db.php` -> `base_path('includes/db.php')`
                if (preg_match('#^public/([^/]+\.(?:php|html))$#i', $rel, $m)) {
                    $fileName = $m[1];
                    $content = (string) File::get($file->getPathname());
                    if (str_ends_with(strtolower($fileName), '.php')) {
                        $content = preg_replace(
                            '/__DIR__\s*\.\s*([\'"])\/\.\.\/includes\/db\.php\1/',
                            'base_path(\'includes/db.php\')',
                            $content
                        ) ?? $content;
                    }
                    $zip->addFromString("resources/views/pages/{$fileName}", $content);
                    continue;
                }

                if ($rel === 'database/database.sqlite') {
                    $hasDb = true;
                }

                // Pertahankan includes/, database/, public/images/, public/uploads/, public/design-theme.css, DESIGN.md, PRD.md
                if ($rel === 'public/index.php') {
                    continue;
                }
                $zip->addFile($file->getPathname(), $rel);
            }

            if (!$hasDb) {
                $zip->addFromString('database/database.sqlite', '');
            }
        } else {
            $zip->addFromString('resources/views/pages/index.php', "<!doctype html><html><head><title>{$appName}</title></head><body><h1>{$appName}</h1></body></html>");
            $zip->addFromString('database/database.sqlite', '');
        }
    }

    /**
     * Mengemas proyek menjadi struktur Next.js 14 App Router murni (tanpa node_modules/ & tanpa berkas .php)
     * yang langsung bisa dijalankan melalui `npm install` lalu `npm run dev`.
     */
    private function packNextJsProject(ZipArchive $zip, Project $project): void
    {
        $slug = Str::slug($project->subdomain ?: $project->name) ?: 'nextjs-app';
        $appName = trim((string) $project->name) ?: 'Aplikasi Next.js';
        $appDesc = trim((string) ($project->description ?: $appName));

        $rendered = $this->renderWorkspacePages($project);
        $mainPage = $rendered['index'];

        $packageJson = json_encode([
            'name' => $slug,
            'version' => '1.0.0',
            'private' => true,
            'scripts' => [
                'dev' => 'next dev',
                'build' => 'next build',
                'start' => 'next start',
                'lint' => 'next lint',
            ],
            'dependencies' => [
                'next' => '^14.2.15',
                'react' => '^18.3.1',
                'react-dom' => '^18.3.1',
                'lucide-react' => '^0.453.0',
            ],
            'devDependencies' => [
                'typescript' => '^5.6.3',
                '@types/node' => '^20.16.11',
                '@types/react' => '^18.3.11',
                '@types/react-dom' => '^18.3.1',
                'tailwindcss' => '^3.4.14',
                'postcss' => '^8.4.47',
                'autoprefixer' => '^10.4.20',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        $nextConfig = <<<'JS'
/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  images: {
    unoptimized: true,
  },
};

export default nextConfig;
JS;

        $tsconfig = json_encode([
            'compilerOptions' => [
                'target' => 'es5',
                'lib' => ['dom', 'dom.iterable', 'esnext'],
                'allowJs' => true,
                'skipLibCheck' => true,
                'strict' => false,
                'noEmit' => true,
                'esModuleInterop' => true,
                'module' => 'esnext',
                'moduleResolution' => 'bundler',
                'resolveJsonModule' => true,
                'isolatedModules' => true,
                'jsx' => 'preserve',
                'incremental' => true,
                'plugins' => [['name' => 'next']],
                'paths' => ['@/*' => ['./*']],
            ],
            'include' => ['next-env.d.ts', '**/*.ts', '**/*.tsx', '.next/types/**/*.ts'],
            'exclude' => ['node_modules'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        $tailwindConfig = <<<'TS'
import type { Config } from 'tailwindcss';

const config: Config = {
  content: [
    './app/**/*.{js,ts,jsx,tsx,mdx}',
    './components/**/*.{js,ts,jsx,tsx,mdx}',
  ],
  theme: {
    extend: {},
  },
  plugins: [],
};

export default config;
TS;

        $postcssConfig = <<<'JS'
export default {
  plugins: {
    tailwindcss: {},
    autoprefixer: {},
  },
};
JS;

        $themeCss = $this->readWorkspaceThemeCss($project);
        $globalsCss = "@tailwind base;\n@tailwind components;\n@tailwind utilities;\n";
        if ($themeCss !== '') {
            $globalsCss .= "\n" . $themeCss . "\n";
        }
        if ($mainPage['inline_css'] !== '') {
            $globalsCss .= "\n/* Styles Halaman */\n" . $mainPage['inline_css'] . "\n";
        }

        $fontLinksJsx = $this->buildJsxHeadLinks($mainPage['head_links']);
        $safeTitleJson = json_encode($mainPage['title'] ?: $appName, JSON_UNESCAPED_UNICODE);
        $safeDescJson = json_encode($appDesc, JSON_UNESCAPED_UNICODE);
        $bodyClassAttr = $mainPage['body_class'] !== ''
            ? ' className=' . json_encode($mainPage['body_class'], JSON_UNESCAPED_UNICODE)
            : '';

        $layoutTsx = <<<TSX
import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
  title: {$safeTitleJson},
  description: {$safeDescJson},
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="id" suppressHydrationWarning>
      <head>
{$fontLinksJsx}        <script src="https://cdn.tailwindcss.com" />
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" />
      </head>
      <body{$bodyClassAttr} suppressHydrationWarning>
        {children}
      </body>
    </html>
  );
}
TSX;

        $pageComponent = $this->buildReactMountedPageTsx(
            'HomePage',
            $mainPage['body_html'],
            $mainPage['inline_scripts'],
            true
        );

        $readme = <<<MD
# {$appName} (Next.js)

## Persyaratan Sistem
- Node.js >= 18.x
- npm / pnpm / yarn

## Cara Menjalankan di Lokal
```bash
npm install
npm run dev
```
Buka browser di `http://localhost:3000`.

## Build Produksi
```bash
npm run build
npm start
```
MD;

        $zip->addFromString('package.json', $packageJson);
        $zip->addFromString('next.config.mjs', $nextConfig . "\n");
        $zip->addFromString('tsconfig.json', $tsconfig);
        $zip->addFromString('tailwind.config.ts', $tailwindConfig . "\n");
        $zip->addFromString('postcss.config.mjs', $postcssConfig . "\n");
        $zip->addFromString('.gitignore', "node_modules/\n.next/\nout/\n.env.local\n.DS_Store\n");
        $zip->addFromString('app/globals.css', $globalsCss);
        $zip->addFromString('app/layout.tsx', $layoutTsx . "\n");
        $zip->addFromString('app/page.tsx', $pageComponent . "\n");
        $zip->addFromString('README.md', $readme . "\n");

        // Ekspor halaman tambahan (misal admin.php -> app/admin/page.tsx)
        foreach ($rendered['extra'] as $slugName => $extraPage) {
            $compName = Str::studly($slugName) . 'Page';
            $extraTsx = $this->buildReactMountedPageTsx(
                $compName,
                $extraPage['body_html'],
                $extraPage['inline_scripts'],
                true
            );
            $zip->addFromString("app/{$slugName}/page.tsx", $extraTsx . "\n");
        }

        // Salin hanya aset statis publik (gambar, upload, design-theme.css, font) — ZERO berkas .php
        $this->copyStaticPublicAssetsToZip($zip, $project);
    }

    /**
     * Mengemas proyek menjadi struktur Vite 5 + React 18 murni (tanpa node_modules/ & tanpa berkas .php)
     * yang langsung bisa dijalankan melalui `npm install` lalu `npm run dev`.
     */
    private function packViteJsProject(ZipArchive $zip, Project $project): void
    {
        $slug = Str::slug($project->subdomain ?: $project->name) ?: 'vitejs-app';
        $appName = trim((string) $project->name) ?: 'Aplikasi Vite React';

        $rendered = $this->renderWorkspacePages($project);
        $mainPage = $rendered['index'];

        $packageJson = json_encode([
            'name' => $slug,
            'version' => '1.0.0',
            'private' => true,
            'type' => 'module',
            'scripts' => [
                'dev' => 'vite',
                'build' => 'vite build',
                'preview' => 'vite preview',
            ],
            'dependencies' => [
                'react' => '^18.3.1',
                'react-dom' => '^18.3.1',
                'lucide-react' => '^0.453.0',
            ],
            'devDependencies' => [
                '@vitejs/plugin-react' => '^4.3.2',
                'vite' => '^5.4.10',
                'tailwindcss' => '^3.4.14',
                'postcss' => '^8.4.47',
                'autoprefixer' => '^10.4.20',
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        $viteConfig = <<<'JS'
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
});
JS;

        $tailwindConfig = <<<'JS'
/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,ts,jsx,tsx}'],
  theme: {
    extend: {},
  },
  plugins: [],
};
JS;

        $postcssConfig = <<<'JS'
export default {
  plugins: {
    tailwindcss: {},
    autoprefixer: {},
  },
};
JS;

        $themeCss = $this->readWorkspaceThemeCss($project);
        $indexCss = "@tailwind base;\n@tailwind components;\n@tailwind utilities;\n";
        if ($themeCss !== '') {
            $indexCss .= "\n" . $themeCss . "\n";
        }
        if ($mainPage['inline_css'] !== '') {
            $indexCss .= "\n/* Styles Halaman */\n" . $mainPage['inline_css'] . "\n";
        }

        $safeTitle = htmlspecialchars($mainPage['title'] ?: $appName, ENT_QUOTES, 'UTF-8');
        $htmlLinks = '';
        foreach ($mainPage['head_links'] as $href) {
            $safeHref = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
            $htmlLinks .= "    <link rel=\"stylesheet\" href=\"{$safeHref}\" />\n";
        }
        $bodyClassHtml = $mainPage['body_class'] !== ''
            ? ' class="' . htmlspecialchars($mainPage['body_class'], ENT_QUOTES, 'UTF-8') . '"'
            : '';

        $rootIndexHtml = <<<HTML
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{$safeTitle}</title>
{$htmlLinks}    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  </head>
  <body{$bodyClassHtml}>
    <div id="root"></div>
    <script type="module" src="/src/main.jsx"></script>
  </body>
</html>
HTML;

        $mainJsx = <<<'JSX'
import React from 'react';
import ReactDOM from 'react-dom/client';
import App from './App.jsx';
import './index.css';

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>
);
JSX;

        $appJsx = $this->buildReactMountedPageTsx(
            'App',
            $mainPage['body_html'],
            $mainPage['inline_scripts'],
            false
        );

        $readme = <<<MD
# {$appName} (Vite + React)

## Persyaratan Sistem
- Node.js >= 18.x
- npm / pnpm / yarn

## Cara Menjalankan di Lokal
```bash
npm install
npm run dev
```
Buka browser di `http://localhost:5173`.

## Build Produksi
```bash
npm run build
npm run preview
```
MD;

        $zip->addFromString('package.json', $packageJson);
        $zip->addFromString('vite.config.js', $viteConfig . "\n");
        $zip->addFromString('tailwind.config.js', $tailwindConfig . "\n");
        $zip->addFromString('postcss.config.js', $postcssConfig . "\n");
        $zip->addFromString('.gitignore', "node_modules/\ndist/\n.env.local\n.DS_Store\n");
        $zip->addFromString('index.html', $rootIndexHtml . "\n");
        $zip->addFromString('src/main.jsx', $mainJsx . "\n");
        $zip->addFromString('src/index.css', $indexCss);
        $zip->addFromString('src/App.jsx', $appJsx . "\n");
        $zip->addFromString('README.md', $readme . "\n");

        // Salin hanya aset statis publik (gambar, upload, design-theme.css, font) — ZERO berkas .php
        $this->copyStaticPublicAssetsToZip($zip, $project);
    }

    /**
     * Mengeksekusi / membaca halaman utama & halaman tambahan workspace menjadi HTML bersih untuk ekspor JS stack.
     *
     * @return array{index: array<string, mixed>, extra: array<string, array<string, mixed>>}
     */
    private function renderWorkspacePages(Project $project): array
    {
        $dir = $project->absolute_storage_path;
        $publicDir = "{$dir}/public";
        $runner = app(WorkspacePhpRunner::class);

        $renderSingle = function (string $relPath) use ($project, $dir, $runner): array {
            $full = "{$dir}/{$relPath}";
            $rawHtml = '';
            if (File::exists($full)) {
                if (str_ends_with(strtolower($relPath), '.php')) {
                    try {
                        $resp = $runner->execute($project, $full, false);
                        $rawHtml = (string) $resp->getContent();
                    } catch (\Throwable $e) {
                        $rawHtml = (string) File::get($full);
                        $rawHtml = preg_replace('/<\?php[\s\S]*?\?>/i', '', $rawHtml) ?? $rawHtml;
                    }
                } else {
                    $rawHtml = (string) File::get($full);
                }
            }
            return $this->parseRenderedHtmlDocument($rawHtml, $project->name);
        };

        $primaryRel = File::exists("{$publicDir}/index.php")
            ? 'public/index.php'
            : (File::exists("{$publicDir}/index.html") ? 'public/index.html' : '');

        $indexParsed = $primaryRel !== ''
            ? $renderSingle($primaryRel)
            : $this->parseRenderedHtmlDocument("<!doctype html><html><head><title>{$project->name}</title></head><body><main><h1>{$project->name}</h1></main></body></html>", $project->name);

        $extraPages = [];
        if (File::isDirectory($publicDir)) {
            foreach (File::files($publicDir) as $file) {
                $name = $file->getFilename();
                $lower = strtolower($name);
                if (in_array($lower, ['index.php', 'index.html', 'api.php'], true)) {
                    continue;
                }
                if (!str_ends_with($lower, '.php') && !str_ends_with($lower, '.html')) {
                    continue;
                }
                $slug = Str::slug(pathinfo($name, PATHINFO_FILENAME));
                if ($slug !== '' && !isset($extraPages[$slug])) {
                    $extraPages[$slug] = $renderSingle("public/{$name}");
                }
            }
        }

        return [
            'index' => $indexParsed,
            'extra' => $extraPages,
        ];
    }

    /**
     * Memisahkan <title>, <link> stylesheet, <style>, class <body>, konten <body>, dan inline <script>.
     *
     * @return array{title: string, head_links: array<int, string>, inline_css: string, body_class: string, body_html: string, inline_scripts: array<int, string>}
     */
    private function parseRenderedHtmlDocument(string $html, string $fallbackTitle): array
    {
        $title = $fallbackTitle;
        if (preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $html, $tm)) {
            $cleanTitle = trim(html_entity_decode(strip_tags($tm[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($cleanTitle !== '') {
                $title = $cleanTitle;
            }
        }

        $headLinks = [];
        if (preg_match_all('/<link\b[^>]*rel=["\']stylesheet["\'][^>]*>/i', $html, $linkMatches)) {
            foreach ($linkMatches[0] as $tag) {
                if (preg_match('/href=["\']([^"\']+)["\']/i', $tag, $hm)) {
                    $href = trim($hm[1]);
                    if ($href !== '' && !str_contains($href, 'design-theme.css') && !in_array($href, $headLinks, true)) {
                        $headLinks[] = $href;
                    }
                }
            }
        }

        $inlineCssParts = [];
        if (preg_match_all('/<style\b[^>]*>([\s\S]*?)<\/style>/i', $html, $styleMatches)) {
            foreach ($styleMatches[1] as $css) {
                $trimmed = trim($css);
                if ($trimmed !== '') {
                    $inlineCssParts[] = $trimmed;
                }
            }
        }

        $bodyClass = '';
        $bodyHtml = $html;
        if (preg_match('/<body\b([^>]*)>([\s\S]*?)<\/body>/i', $html, $bm)) {
            if (preg_match('/class=["\']([^"\']*)["\']/i', $bm[1], $cm)) {
                $bodyClass = trim($cm[1]);
            }
            $bodyHtml = $bm[2];
        }

        $inlineScripts = [];
        $bodyHtml = preg_replace_callback('/<script\b([^>]*)>([\s\S]*?)<\/script>/i', static function (array $m) use (&$inlineScripts): string {
            if (preg_match('/\bsrc\s*=/i', $m[1])) {
                return '';
            }
            $code = trim($m[2]);
            if ($code !== '') {
                $inlineScripts[] = $code;
            }
            return '';
        }, $bodyHtml) ?? $bodyHtml;

        // Bersihkan link .php di href untuk struktur Next.js/Vite.js
        $bodyHtml = preg_replace('/href=(["\'])\/?([a-zA-Z0-9_-]+)\.php\1/i', 'href=$1/$2$1', $bodyHtml) ?? $bodyHtml;

        return [
            'title' => $title,
            'head_links' => $headLinks,
            'inline_css' => implode("\n\n", $inlineCssParts),
            'body_class' => $bodyClass,
            'body_html' => trim($bodyHtml),
            'inline_scripts' => $inlineScripts,
        ];
    }

    /**
     * @param  array<int, string>  $headLinks
     */
    private function buildJsxHeadLinks(array $headLinks): string
    {
        $out = '';
        foreach ($headLinks as $href) {
            $safe = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
            $out .= "        <link rel=\"stylesheet\" href=\"{$safe}\" />\n";
        }
        return $out;
    }

    /**
     * Membangun komponen React/TSX bersih untuk Next.js (`app/page.tsx`) atau Vite (`src/App.jsx`).
     *
     * @param  array<int, string>  $inlineScripts
     */
    private function buildReactMountedPageTsx(
        string $componentName,
        string $bodyHtml,
        array $inlineScripts,
        bool $isNextJs
    ): string {
        $directive = $isNextJs ? "'use client';\n\n" : '';
        $createdDecl = $isNextJs ? 'const created: HTMLScriptElement[] = [];' : 'const created = [];';
        $htmlJson = json_encode($bodyHtml, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $scriptsJson = json_encode(array_values($inlineScripts), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return <<<TSX
{$directive}import React, { useEffect } from 'react';

const PAGE_HTML = {$htmlJson};
const PAGE_SCRIPTS = {$scriptsJson};

export default function {$componentName}() {
  useEffect(() => {
    {$createdDecl}
    for (const code of PAGE_SCRIPTS) {
      if (!code || !code.trim()) continue;
      const el = document.createElement('script');
      el.textContent = code;
      document.body.appendChild(el);
      created.push(el);
    }
    return () => {
      for (const el of created) {
        if (el.parentNode) el.parentNode.removeChild(el);
      }
    };
  }, []);

  return (
    <div
      suppressHydrationWarning
      dangerouslySetInnerHTML={{ __html: PAGE_HTML }}
    />
  );
}
TSX;
    }

    private function readWorkspaceThemeCss(Project $project): string
    {
        $cssPath = $project->absolute_storage_path . '/public/design-theme.css';
        if (File::exists($cssPath)) {
            return trim((string) File::get($cssPath));
        }
        return '';
    }

    /**
     * Menyalin seluruh aset statis (gambar, upload, css, font) ke `public/` tanpa berkas `.php` atau sampah internal.
     */
    private function copyStaticPublicAssetsToZip(ZipArchive $zip, Project $project): void
    {
        $publicDir = $project->absolute_storage_path . '/public';
        if (!File::isDirectory($publicDir)) {
            return;
        }

        foreach (File::allFiles($publicDir) as $file) {
            $ext = strtolower($file->getExtension());
            if (in_array($ext, ['php', 'phtml', 'html'], true)) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($publicDir) + 1));
            $zip->addFile($file->getPathname(), "public/{$rel}");
        }
    }
}
