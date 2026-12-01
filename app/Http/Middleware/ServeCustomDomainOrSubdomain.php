<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Services\Hosting\SubdomainProvisioner;
use App\Services\Hosting\WorkspacePhpRunner;
use App\Services\Hosting\WorkspaceProvisioner;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class ServeCustomDomainOrSubdomain
{
    /**
     * Intercept and serve custom domains and real subdomains globally before Laravel routing.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provisioner = app(SubdomainProvisioner::class);
        $host = $provisioner->normalizeDomain($request->getHost());

        if ($host === '' || $provisioner->isMainPlatformHost($host)) {
            return $next($request);
        }

        $project = null;
        try {
            // 1. Cek apakah Host cocok dengan custom_domain pengguna
            $project = Project::where('custom_domain', $host)
                ->orWhere('custom_domain', 'www.' . $host)
                ->first();

            if (!$project && str_starts_with($host, 'www.')) {
                $strippedHost = substr($host, 4);
                $project = Project::where('custom_domain', $strippedHost)->first();
            }

            // 2. Cek apakah Host adalah subdomain proyek (misal: kos.sividev.com atau kos.app.sividev.com)
            if (!$project) {
                foreach ($provisioner->getCandidateBaseDomains($host) as $baseDomain) {
                    if ($baseDomain !== '' && str_ends_with($host, '.' . $baseDomain)) {
                        $sub = substr($host, 0, -strlen('.' . $baseDomain));
                        if (
                            $sub !== ''
                            && !str_contains($sub, '.')
                            && !in_array($sub, SubdomainProvisioner::RESERVED_SUBDOMAINS, true)
                        ) {
                            $project = Project::where('subdomain', $sub)->first();
                            if ($project) {
                                break;
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            return $next($request);
        }

        if ($project) {
            return $this->serveProjectWebsite($project, $request->path());
        }

        return $next($request);
    }

    private function serveProjectWebsite(Project $project, string $requestedPath): Response
    {
        $storagePath = $project->absolute_storage_path;
        $hasIndexPhp = File::exists($storagePath . '/public/index.php');
        $hasIndexHtml = File::exists($storagePath . '/public/index.html');

        if (!$hasIndexPhp && !$hasIndexHtml) {
            app(WorkspaceProvisioner::class)->provision($project);
            $hasIndexPhp = File::exists($storagePath . '/public/index.php');
            $hasIndexHtml = File::exists($storagePath . '/public/index.html');
        }

        $isPhpStack = in_array($project->tech_stack, ['laravel', 'php'], true);
        $defaultFile = $isPhpStack
            ? ($hasIndexPhp ? 'index.php' : 'index.html')
            : ($hasIndexHtml ? 'index.html' : ($hasIndexPhp ? 'index.php' : 'index.html'));

        $cleanPath = urldecode(trim($requestedPath));
        $cleanPath = ltrim(str_replace(['../', '..\\'], '', $cleanPath), '/\\');

        $subEscaped = preg_quote((string) $project->subdomain, '#');
        $cleanPath = preg_replace("#^(?:workspaces|live)/{$subEscaped}/?#i", '', $cleanPath) ?? $cleanPath;
        if (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, 7);
        }
        if ($cleanPath === '' || $cleanPath === '/') {
            $cleanPath = $defaultFile;
        }

        $candidates = [
            $storagePath . '/public/' . $cleanPath,
            $storagePath . '/public/' . $cleanPath . '.php',
            $storagePath . '/public/' . $cleanPath . '.html',
            $storagePath . '/' . $cleanPath,
            $storagePath . '/public/uploads/' . basename($cleanPath),
            $storagePath . '/public/images/' . basename($cleanPath),
        ];

        $fileToServe = null;
        foreach ($candidates as $cand) {
            $real = realpath($cand) ?: $cand;
            if (File::exists($real) && !is_dir($real)) {
                $fileToServe = $real;
                break;
            }
        }

        if (!$fileToServe) {
            $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
            $staticAssets = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'css', 'js', 'woff', 'woff2', 'ttf', 'map', 'json'];
            if (in_array($ext, $staticAssets, true)) {
                abort(404, "Aset {$cleanPath} tidak ditemukan pada proyek.");
            }
            if (File::exists($storagePath . '/public/' . $defaultFile)) {
                $fileToServe = $storagePath . '/public/' . $defaultFile;
            } else {
                abort(404, "Berkas {$requestedPath} tidak ditemukan pada proyek.");
            }
        }

        $subPattern = '#(/workspaces/' . $subEscaped . '|/live/' . $subEscaped . ')(/|\b)#i';
        $fixSubdomainHtml = static function (string $html) use ($subPattern): string {
            $html = preg_replace($subPattern, '/', $html) ?? $html;
            $html = str_replace('href="/public/', 'href="/', $html);
            $html = str_replace('src="/public/', 'src="/', $html);
            return $html;
        };

        if (str_ends_with(strtolower($fileToServe), '.php')) {
            return app(WorkspacePhpRunner::class)
                ->execute($project, $fileToServe, false, $fixSubdomainHtml);
        }

        if (str_ends_with(strtolower($fileToServe), '.html')) {
            $content = $fixSubdomainHtml((string) File::get($fileToServe));
            return response($content, 200)
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        return response()->file($fileToServe, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
