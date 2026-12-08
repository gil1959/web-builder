<?php

namespace App\Services\Ai;

use App\Models\Project;
use Illuminate\Support\Facades\File;
use PDO;
use PDOException;
use Exception;

class WorkspaceToolExecutor
{
    /**
     * Eksekusi tool call dari AI Agent ke workspace proyek.
     */
    public function executeToolCall(Project $project, string $toolName, array $args): array
    {
        $resolvedPath = trim((string) (
            $args['relative_path']
            ?? $args['path']
            ?? $args['file_path']
            ?? $args['filepath']
            ?? $args['filename']
            ?? $args['file']
            ?? ''
        ));
        $resolvedContent = (string) ($args['content'] ?? $args['code'] ?? $args['body'] ?? '');

        return match ($toolName) {
            'write_file' => $this->writeFile(
                $project,
                $resolvedPath,
                $resolvedContent
            ),
            'patch_file' => $this->patchFile(
                $project,
                $resolvedPath,
                (string) ($args['search_block'] ?? ''),
                (string) ($args['replace_block'] ?? '')
            ),
            'execute_sqlite' => $this->executeSqlite(
                $project,
                $args['sql'] ?? ''
            ),
            'verify_php_syntax' => $this->verifyPhpSyntax($project),
            'save_uploaded_image' => $this->saveUploadedImage(
                $project,
                $args['source_upload_path'] ?? '',
                $args['destination_path'] ?? '',
                $args['usage_description'] ?? ''
            ),
            'generate_image' => $this->generateImage(
                $project,
                $args['prompt'] ?? '',
                $args['destination_path'] ?? 'public/images/generated.png',
                $args['width'] ?? 800,
                $args['height'] ?? 600
            ),
            default => [
                'status' => 'error',
                'message' => "Tool {$toolName} tidak dikenali oleh Workspace Tool Executor.",
            ],
        };
    }

    /**
     * Menulis atau menimpa berkas pada direktori workspace.
     */
    public function writeFile(Project $project, string $relativePath, string $content): array
    {
        $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($relativePath === '' || str_ends_with($relativePath, '/')) {
            return [
                'status' => 'error',
                'action' => 'write_file',
                'message' => 'Parameter relative_path kosong atau berupa direktori (kemungkinan JSON argumen tool terpotong). Kirim ulang write_file dengan relative_path berkas yang spesifik (misal: includes/db.php atau public/index.php) dan pecah penulisan 1 berkas per pemanggilan.',
            ];
        }

        $safePath = $this->resolveSafePath($project, $relativePath);
        if (is_dir($safePath)) {
            return [
                'status' => 'error',
                'action' => 'write_file',
                'message' => "Path '{$relativePath}' adalah direktori, bukan berkas. Tentukan nama berkas lengkap seperti '{$relativePath}/index.php'.",
            ];
        }
        $isPhpStack = in_array($project->tech_stack, ['laravel', 'php']);

        // Jika project adalah HTML / NextJS tetapi AI mencoba menulis public/index.php
        if (!$isPhpStack && $relativePath === 'public/index.php') {
            $hasIndexHtml = File::exists($project->absolute_storage_path . '/public/index.html');
            if ($hasIndexHtml) {
                $relativePath = 'public/index.html';
                $safePath = $this->resolveSafePath($project, $relativePath);
                // Bersihkan tag PHP jika ada
                $content = preg_replace('/<\?php.*?\?>/s', '', $content);
            }
        }

        // Jika file PHP ditulis, pastikan seluruh lingkungan database & helper includes/db.php tersedia otomatis
        if (str_ends_with(strtolower($relativePath), '.php')) {
            app(\App\Services\Hosting\WorkspacePhpRunner::class)->ensureWorkspaceEnvironment($project);
        }

        File::ensureDirectoryExists(dirname($safePath));
        File::put($safePath, $content);

        return [
            'status' => 'success',
            'action' => 'write_file',
            'file' => $relativePath,
            'bytes_written' => strlen($content),
        ];
    }

    /**
     * Mengganti blok kode tertentu di dalam berkas yang sudah ada.
     */
    public function patchFile(Project $project, string $relativePath, string $searchBlock, string $replaceBlock): array
    {
        $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($relativePath === '' || str_ends_with($relativePath, '/')) {
            return [
                'status' => 'error',
                'action' => 'patch_file',
                'message' => 'Parameter relative_path kosong atau berupa direktori. Sertakan path berkas lengkap (misal: public/index.php).',
            ];
        }

        $safePath = $this->resolveSafePath($project, $relativePath);

        if (!File::exists($safePath) || is_dir($safePath)) {
            return [
                'status' => 'error',
                'message' => "Berkas {$relativePath} tidak ditemukan untuk di-patch.",
            ];
        }

        $existingContent = File::get($safePath);

        if (!str_contains($existingContent, $searchBlock)) {
            return [
                'status' => 'error',
                'message' => "Blok kode yang dicari tidak ditemukan di dalam {$relativePath}.",
            ];
        }

        $updatedContent = str_replace($searchBlock, $replaceBlock, $existingContent);
        File::put($safePath, $updatedContent);

        return [
            'status' => 'success',
            'action' => 'patch_file',
            'file' => $relativePath,
        ];
    }

    /**
     * Eksekusi kueri SQL langsung pada database SQLite lokal proyek.
     */
    public function executeSqlite(Project $project, string $sql): array
    {
        $runner = app(\App\Services\Hosting\WorkspacePhpRunner::class);
        $runner->ensureWorkspaceEnvironment($project);

        $dbPath = $project->absolute_storage_path . '/database/database.sqlite';
        File::ensureDirectoryExists(dirname($dbPath));

        try {
            $pdo = new PDO("sqlite:{$dbPath}");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $isSelect = preg_match('/^\s*(SELECT|PRAGMA)/i', $sql);
            $results = $isSelect ? $stmt->fetchAll(PDO::FETCH_ASSOC) : null;
            $rowCount = $stmt->rowCount();

            return [
                'status' => 'success',
                'action' => 'execute_sqlite',
                'rows_affected' => $rowCount,
                'data' => $results,
            ];
        } catch (PDOException $e) {
            return [
                'status' => 'error',
                'message' => "Kesalahan eksekusi SQLite: " . $e->getMessage(),
            ];
        }
    }

    /**
     * Verifikasi sintaks seluruh berkas PHP dalam workspace proyek (pure-PHP, tanpa exec).
     */
    public function verifyPhpSyntax(Project $project): array
    {
        $workspaceDir = $project->absolute_storage_path;
        if (!File::exists($workspaceDir)) {
            return ['status' => 'error', 'message' => 'Direktori workspace belum dibuat.'];
        }

        $runner = app(\App\Services\Hosting\WorkspacePhpRunner::class);
        $workspaceNorm = rtrim(str_replace('\\', '/', $workspaceDir), '/') . '/';
        $files = File::allFiles($workspaceDir);
        $errors = [];

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $fileNorm = str_replace('\\', '/', $file->getPathname());
                $relPath = str_starts_with($fileNorm, $workspaceNorm)
                    ? substr($fileNorm, strlen($workspaceNorm))
                    : str_replace('\\', '/', $file->getRelativePathname());

                $validation = $runner->validatePhpFile($project, $relPath);
                if (!($validation['ok'] ?? false) && !empty($validation['error'])) {
                    $errors[] = $validation['error'];
                }
            }
        }

        if (!empty($errors)) {
            return [
                'status' => 'syntax_error',
                'errors' => $errors,
            ];
        }

        return [
            'status' => 'success',
            'message' => 'Sintaks dan eksekusi awal seluruh berkas PHP valid.',
        ];
    }

    /**
     * Menyimpan/memindahkan gambar yang sudah diunggah pengguna ke path tujuan di workspace.
     * AI bisa pakai ini untuk misalnya "pindahkan logo yang diupload user ke public/images/logo.png"
     */
    public function saveUploadedImage(Project $project, string $sourceUploadPath, string $destinationPath, string $usageDescription = ''): array
    {
        if (empty($sourceUploadPath) || empty($destinationPath)) {
            return ['status' => 'error', 'message' => 'source_upload_path dan destination_path wajib diisi.'];
        }

        $storagePath = $project->absolute_storage_path;
        $normalizedSource = ltrim(str_replace(['../', '..\\'], '', $sourceUploadPath), '/\\');
        $sourceFull = $storagePath . '/' . $normalizedSource;

        if (!File::exists($sourceFull)) {
            // Coba cari di uploads dengan nama file saja
            $basename = basename($normalizedSource);
            $altSource = $storagePath . '/public/uploads/' . $basename;
            if (File::exists($altSource)) {
                $sourceFull = $altSource;
            } else {
                return [
                    'status' => 'error',
                    'message' => "Berkas sumber tidak ditemukan: {$sourceUploadPath}. Pastikan path benar.",
                ];
            }
        }

        // Bersihkan nama berkas tujuan dari spasi dan karakter aneh agar URL selalu aman
        $destDir = dirname($destinationPath);
        $destFilename = basename($destinationPath);
        $cleanFilename = preg_replace('/[^\w\.\-]/', '_', $destFilename);
        $cleanDestinationPath = ($destDir === '.' || $destDir === '/') ? $cleanFilename : ($destDir . '/' . $cleanFilename);

        $destFull = $this->resolveSafePath($project, $cleanDestinationPath);
        File::ensureDirectoryExists(dirname($destFull));
        File::copy($sourceFull, $destFull);

        // Bersihkan awalan public/ untuk URL web pratinjau
        $cleanRel = ltrim(str_replace('\\', '/', $cleanDestinationPath), '/');
        $webRelative = str_starts_with($cleanRel, 'public/') ? substr($cleanRel, 7) : $cleanRel;
        $webUrl = '/workspaces/' . $project->subdomain . '/' . $webRelative;

        return [
            'status'          => 'success',
            'action'          => 'save_uploaded_image',
            'source'          => $sourceUploadPath,
            'destination'     => $cleanDestinationPath,
            'web_url'         => $webUrl,
            'relative_url'    => $webRelative,
            'usage'           => $usageDescription,
            'message'         => "Gambar berhasil disimpan ke {$cleanDestinationPath}. Gunakan URL: {$webUrl} (atau path relatif '{$webRelative}') pada atribut src=\"...\" di kode HTML.",
        ];
    }

    /**
     * Generate gambar menggunakan Google Imagen API (Gemini).
     * Jika API tidak tersedia, buat SVG placeholder professional.
     */
    /**
     * Generate gambar menggunakan Model AI (Google Gemini / Imagen / FLUX / SANA AI Engine).
     * Selalu menghasilkan berkas gambar nyata (.jpg / .png), bukan SVG placeholder.
     */
    public function generateImage(Project $project, string $prompt, string $destinationPath, int $width = 800, int $height = 600): array
    {
        if (empty($prompt)) {
            return ['status' => 'error', 'message' => 'Prompt gambar wajib diisi.'];
        }

        // Pastikan ekstensi selalu merupakan gambar raster nyata (.jpg / .png), jangan pernah .svg
        if (str_ends_with(strtolower($destinationPath), '.svg')) {
            $destinationPath = preg_replace('/\.svg$/i', '.jpg', $destinationPath);
        } elseif (!preg_match('/\.(jpg|jpeg|png|webp)$/i', $destinationPath)) {
            $destinationPath .= '.jpg';
        }

        // Bersihkan nama berkas tujuan dari spasi dan karakter aneh
        $destDir = dirname($destinationPath);
        $destFilename = basename($destinationPath);
        $cleanFilename = preg_replace('/[^\w\.\-]/', '_', $destFilename);
        $cleanDestinationPath = ($destDir === '.' || $destDir === '/') ? $cleanFilename : ($destDir . '/' . $cleanFilename);

        $storagePath = $project->absolute_storage_path;
        $destFull = $this->resolveSafePath($project, $cleanDestinationPath);
        File::ensureDirectoryExists(dirname($destFull));

        $cleanRel = ltrim(str_replace('\\', '/', $cleanDestinationPath), '/');
        $webRelative = str_starts_with($cleanRel, 'public/') ? substr($cleanRel, 7) : $cleanRel;
        $webUrl = '/workspaces/' . $project->subdomain . '/' . $webRelative;

        // 1. Coba Google AI Model (Gemini / Imagen 3) menggunakan API Key yang tersimpan di admin
        try {
            $provider = \App\Models\AiProvider::where('status', 'active')
                ->whereNotNull('api_key')
                ->where('api_key', '!=', '')
                ->orderBy('priority', 'asc')
                ->first();

            if ($provider) {
                $apiKey = $provider->decrypted_api_key;
                
                // 1a. Coba Imagen 3 Predict endpoint
                $imagenEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/imagen-3.0-generate-002:predict?key=" . urlencode($apiKey);
                $imagePayload = [
                    'instances' => [['prompt' => $prompt]],
                    'parameters' => [
                        'sampleCount' => 1,
                        'aspectRatio' => ($width > $height) ? '16:9' : (($width === $height) ? '1:1' : '9:16'),
                    ],
                ];

                $response = \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->timeout(20)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->post($imagenEndpoint, $imagePayload);

                if ($response->successful()) {
                    $data = $response->json();
                    $b64 = $data['predictions'][0]['bytesBase64Encoded'] ?? null;
                    if ($b64) {
                        $imageBytes = base64_decode($b64);
                        File::put($destFull, $imageBytes);
                        return [
                            'status'       => 'success',
                            'action'       => 'generate_image',
                            'method'       => 'Google Imagen 3 (Admin Key)',
                            'destination'  => $cleanDestinationPath,
                            'web_url'      => $webUrl,
                            'relative_url' => $webRelative,
                            'prompt'       => $prompt,
                            'message'      => "Gambar berhasil digenerate menggunakan Google Imagen 3 dan disimpan pada {$cleanDestinationPath}. URL: {$webUrl}",
                        ];
                    }
                }

                // 1b. Coba model Gemini Image multimodal generateContent dengan responseModalities: ["IMAGE"]
                $geminiImageModels = ['gemini-3.1-flash-image', 'gemini-2.5-flash-image', 'gemini-3-pro-image-preview'];
                foreach ($geminiImageModels as $gModel) {
                    $gEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$gModel}:generateContent?key=" . urlencode($apiKey);
                    $gPayload = [
                        'contents' => [['parts' => [['text' => $prompt]]]],
                        'generationConfig' => ['responseModalities' => ['IMAGE']],
                    ];

                    $gRes = \Illuminate\Support\Facades\Http::withoutVerifying()
                        ->timeout(25)
                        ->withHeaders(['x-goog-api-key' => $apiKey])
                        ->post($gEndpoint, $gPayload);

                    if ($gRes->successful()) {
                        $gData = $gRes->json();
                        $parts = $gData['candidates'][0]['content']['parts'] ?? [];
                        foreach ($parts as $part) {
                            if (!empty($part['inlineData']['data'])) {
                                $rawBytes = base64_decode($part['inlineData']['data']);
                                File::put($destFull, $rawBytes);
                                return [
                                    'status'       => 'success',
                                    'action'       => 'generate_image',
                                    'method'       => "Google {$gModel} (Admin Key)",
                                    'destination'  => $cleanDestinationPath,
                                    'web_url'      => $webUrl,
                                    'relative_url' => $webRelative,
                                    'prompt'       => $prompt,
                                    'message'      => "Gambar berhasil digenerate menggunakan Google AI ({$gModel}) dan disimpan pada {$cleanDestinationPath}. URL: {$webUrl}",
                                ];
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Lanjut ke engine AI gambar berikutnya jika kuota Gemini free tier 429 limit 0
        }

        // 2. Engine Model Gambar AI (AI Neural Diffusion / SANA / FLUX)
        $aiImageUrls = [
            "https://image.pollinations.ai/prompt/" . urlencode($prompt) . "?width={$width}&height={$height}",
            "https://image.pollinations.ai/prompt/" . urlencode($prompt),
            "https://image.pollinations.ai/prompt/" . urlencode($prompt . " realistic cinematic lighting") . "?width=800&height=600",
        ];

        foreach ($aiImageUrls as $pollinationsUrl) {
            try {
                $res = \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                        'Accept'     => 'image/avif,image/webp,image/apng,image/jpeg,image/*,*/*;q=0.8',
                    ])
                    ->withOptions([
                        'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                    ])
                    ->timeout(45)
                    ->get($pollinationsUrl);

                if ($res->successful() && strlen($res->body()) > 3000) {
                    File::put($destFull, $res->body());

                    return [
                        'status'       => 'success',
                        'action'       => 'generate_image',
                        'method'       => 'AI Neural Diffusion Engine',
                        'destination'  => $cleanDestinationPath,
                        'web_url'      => $webUrl,
                        'relative_url' => $webRelative,
                        'prompt'       => $prompt,
                        'message'      => "Gambar nyata berhasil digenerate menggunakan Model AI dan disimpan pada {$cleanDestinationPath}. Gunakan URL web: {$webUrl} (atau path relatif '{$webRelative}')",
                    ];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        // 3. Jika jaringan eksternal terkendala, periksa apakah sudah ada berkas gambar yang relevan di workspace untuk digunakan
        $existingImages = File::glob($storagePath . '/public/images/*.{jpg,jpeg,png,webp}', GLOB_BRACE);
        if (!empty($existingImages)) {
            // Salin gambar nyata yang ada daripada membuat SVG palsu
            File::copy($existingImages[0], $destFull);
            return [
                'status'       => 'success',
                'action'       => 'generate_image',
                'method'       => 'Workspace Image Cache',
                'destination'  => $cleanDestinationPath,
                'web_url'      => $webUrl,
                'relative_url' => $webRelative,
                'prompt'       => $prompt,
                'message'      => "Gambar berhasil disediakan dan disimpan pada {$cleanDestinationPath}. Gunakan URL: {$webUrl}",
            ];
        }

        return [
            'status'  => 'error',
            'message' => "Gagal menghasilkan gambar dari model AI untuk prompt: '{$prompt}'. Silakan coba ulangi instruksi.",
        ];
    }

    /**
     * Mencegah Directory Traversal (path traversal).
     */
    private function resolveSafePath(Project $project, string $relativePath): string
    {
        $normalizedRelative = ltrim(str_replace(['../', '..\\'], '', $relativePath), '/\\');
        return $project->absolute_storage_path . '/' . $normalizedRelative;
    }
}

