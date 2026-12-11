<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectMessage;
use App\Services\Ai\MultiAiRouterService;
use App\Services\Ai\WorkspaceToolExecutor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\File;

class WorkspaceChatController extends Controller
{
    public function show(Project $project): Response
    {
        // Pastikan hanya pemilik atau admin yang bisa mengakses
        if (auth()->id() !== $project->user_id && !auth()->user()->isAdmin()) {
            abort(403);
        }

        if (!auth()->user()->canAccessStudio()) {
            abort(403, 'Paket langganan Anda saat ini tidak mencakup akses ke Studio Builder. Silakan tingkatkan paket Anda.');
        }

        $project->load('messages');

        // Pastikan berkas ruang kerja terinisialisasi secara nyata di disk
        $storagePath = $project->absolute_storage_path;
        if (!\Illuminate\Support\Facades\File::exists($storagePath . '/public/index.php') && !\Illuminate\Support\Facades\File::exists($storagePath . '/public/index.html')) {
            app(\App\Services\Hosting\WorkspaceProvisioner::class)->provision($project);
        }

        $initialFiles = [];
        if (\Illuminate\Support\Facades\File::isDirectory($storagePath)) {
            $allFiles = \Illuminate\Support\Facades\File::allFiles($storagePath);
            foreach ($allFiles as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($storagePath) + 1));
                if (!str_starts_with($relative, 'android-scaffold') && $relative !== '.generation_state.json') {
                    $initialFiles[] = [
                        'name' => $file->getFilename(),
                        'path' => $relative,
                        'size' => $file->getSize(),
                        'updated_at' => date('Y-m-d H:i:s', $file->getMTime()),
                        'extension' => $file->getExtension(),
                    ];
                }
            }
        }

        $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
        $requestHost = request()->getHost();
        $previewUrl = url("/workspaces/{$project->subdomain}");
        $wildcardEnabled = $provisioner->isRealSubdomainEnabled($requestHost);
        $baseDomain = $provisioner->getRootDomain($requestHost);
        $serverIp = $provisioner->getServerPublicIp($requestHost, $project);
        $serverNameservers = $provisioner->getServerNameservers($requestHost);
        $liveUrl = $provisioner->getProjectLiveUrl($project, $requestHost);
        $displayDomain = $provisioner->getProjectDisplayDomain($project, $requestHost);

        return Inertia::render('Workspace/Builder', [
            'project' => $project,
            'messages' => $project->messages,
            'initialFiles' => $initialFiles,
            'baseDomain' => $baseDomain,
            'serverIp' => $serverIp,
            'serverNameservers' => $serverNameservers,
            'previewUrl' => $previewUrl,
            'liveUrl' => $liveUrl,
            'displayDomain' => $displayDomain,
            'wildcardEnabled' => $wildcardEnabled,
        ]);
    }

    public function sendMessage(
        Request $request,
        Project $project,
        MultiAiRouterService $aiRouter,
        WorkspaceToolExecutor $toolExecutor,
        \App\Services\Ai\ProjectContextService $contextService
    ): JsonResponse|StreamedResponse {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $validated = $request->validate([
            'prompt' => 'required|string',
            'files' => 'nullable|array',
            'files.*' => 'nullable|file|max:15360', // Max 15MB per file
        ]);

        $user = $request->user();
        if (!$user->canAccessStudio()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses Studio Builder tidak tersedia pada paket langganan Anda saat ini.',
            ], 403);
        }
        $storagePath = $project->absolute_storage_path;

        // 1. Tangani Unggahan Berkas & Foto Multimodal (termasuk .md, .txt, .docx, .pdf)
        $attachments = [];
        $promptAttachments = [];
        $clientAttachments = [];
        $uploadsDir = "{$storagePath}/public/uploads";

        if ($request->hasFile('files')) {
            File::ensureDirectoryExists($uploadsDir);
            $docExtractor = app(\App\Services\Ai\DocumentTextExtractor::class);
            foreach ($request->file('files') as $file) {
                if ($file && $file->isValid()) {
                    $origName = $file->getClientOriginalName();
                    $ext = $file->getClientOriginalExtension() ?: 'bin';
                    $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', pathinfo($origName, PATHINFO_FILENAME)) . '.' . $ext;
                    try {
                        $file->move($uploadsDir, $safeName);
                    } catch (\Throwable $moveEx) {
                        File::put("{$uploadsDir}/{$safeName}", (string) File::get($file->getRealPath()));
                    }
                    $fullUploadedPath = "{$uploadsDir}/{$safeName}";
                    $mime = File::mimeType($fullUploadedPath) ?: 'application/octet-stream';
                    $size = File::size($fullUploadedPath);
                    $relativeUrl = "/workspaces/{$project->subdomain}/uploads/{$safeName}";

                    $base64 = null;
                    $extractedText = '';
                    if (str_starts_with($mime, 'image/')) {
                        $base64 = base64_encode(File::get($fullUploadedPath));
                    } else {
                        $extractedText = $docExtractor->extract($fullUploadedPath, $ext, 40000);
                    }

                    $attData = [
                        'name' => $origName,
                        'safe_name' => $safeName,
                        'url' => $relativeUrl,
                        'path' => "public/uploads/{$safeName}",
                        'mime_type' => $mime,
                        'size' => $size,
                        'base64' => $base64,
                    ];
                    $attachments[] = $attData;

                    $promptAtt = $attData;
                    unset($promptAtt['base64']);
                    if ($extractedText !== '') {
                        $promptAtt['extracted_text'] = $extractedText;
                    }
                    $promptAttachments[] = $promptAtt;

                    // Versi ringan yang disimpan di DB & dikirim ke client
                    $clientAtt = $attData;
                    unset($clientAtt['base64']);
                    $clientAttachments[] = $clientAtt;
                }
            }
        }

        // 2. Simpan arahan pengguna dan lampiran ke memori konteks proyek yang persisten
        $contextService->recordUserDirective($project, $validated['prompt'], $promptAttachments);

        // 3. Simpan pesan user ke database
        $userMessage = ProjectMessage::create([
            'project_id' => $project->id,
            'role' => 'user',
            'content' => $validated['prompt'],
            'attachments' => !empty($clientAttachments) ? $clientAttachments : null,
        ]);

        // 4. Format riwayat pesan untuk AI
        $history = $project->messages()->orderBy('id', 'asc')->get()->map(function ($msg) {
            return [
                'role' => $msg->role,
                'content' => $msg->content,
            ];
        })->toArray();

        // 5. Tentukan berkas utama yang sedang aktif
        $hasIndexHtml = File::exists("{$storagePath}/public/index.html");
        $hasIndexPhp = File::exists("{$storagePath}/public/index.php");

        $primaryFile = ($project->tech_stack === 'laravel' || $project->tech_stack === 'php')
            ? ($hasIndexPhp ? 'public/index.php' : 'public/index.html')
            : ($hasIndexHtml ? 'public/index.html' : 'public/index.php');

        // 6. Bangun System Prompt Lengkap dan Terstruktur dengan Memori PRD, Kode Aktif & Berkas Unggahan
        $systemPrompt = $contextService->buildFullSystemPrompt(
            $project,
            $primaryFile,
            $promptAttachments
        );
        $tools = config('ai_agent.tools_schema');

        $executeChat = function (?callable $onHeartbeat = null, ?callable $onProgress = null) use (
            $project,
            $user,
            $userMessage,
            $validated,
            $history,
            $tools,
            $systemPrompt,
            $attachments,
            $storagePath,
            $primaryFile,
            $aiRouter,
            $toolExecutor
        ): array {
            if ($onProgress) {
                $onProgress('AI sedang menganalisis instruksi dan konteks proyek...');
            }

            try {
                $aiResponse = $onHeartbeat === null
                    ? $aiRouter->chatWithFailover($history, $tools, $systemPrompt, $attachments)
                    : $aiRouter->chatWithFailover($history, $tools, $systemPrompt, $attachments, [], $onHeartbeat);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Workspace chat AI failed', [
                    'project_id' => $project->id,
                    'subdomain' => $project->subdomain,
                    'error' => $e->getMessage(),
                ]);

                // Hapus pesan user yang gagal agar tidak mengotori konteks riwayat saat user mencoba ulang
                $userMessage->delete();

                return [
                    'http_status' => 422,
                    'payload' => [
                        'status' => 'error',
                        'message' => 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kirim ulang beberapa saat lagi.',
                    ],
                ];
            }

            $tokensUsed = $aiResponse['usage']['total_tokens'] ?? 1000;
            $creditsDeducted = $tokensUsed;
            $preferredProviderId = isset($aiResponse['provider_id']) ? (int) $aiResponse['provider_id'] : null;
            $preferredModel = !empty($aiResponse['model_used']) ? (string) $aiResponse['model_used'] : null;

            // Potong kredit user
            $user->decrement('ai_credits', $creditsDeducted);

            // 4. Agentic Tool Execution Loop
            $toolCalls = $aiResponse['message']['tool_calls'] ?? null;
            $toolExecutionResults = [];
            $allToolCalls = [];
            $finalAiText = $aiResponse['message']['content'] ?? '';
            $continuationError = null;

            // Jika model pertama merespons kosong tanpa tool call maupun teks, otomatis coba model cadangan
            if (empty($toolCalls) && trim((string) $finalAiText) === '') {
                $retryExcluded = [];
                if (!empty($aiResponse['provider_id']) && !empty($aiResponse['model_used'])) {
                    $retryExcluded[] = "{$aiResponse['provider_id']}:{$aiResponse['model_used']}";
                } elseif (!empty($aiResponse['model_used'])) {
                    $retryExcluded[] = (string) $aiResponse['model_used'];
                }

                try {
                    if ($onProgress) {
                        $onProgress('Mencoba model AI cadangan untuk menghasilkan respons lengkap...');
                    }
                    $nudgeHistory = array_merge($history, [
                        ['role' => 'user', 'content' => 'Respon sebelumnya kosong. Baca PRD.md serta PROJECT_CONTEXT.md lalu langsung panggil tool `write_file` atau `patch_file` untuk menerapkan perubahan lengkap ke workspace (tanpa emoji Unicode, wajib ikon SVG responsif), atau jawab pertanyaan pengguna secara jelas.'],
                    ]);
                    $retryResponse = $onHeartbeat === null
                        ? (empty($retryExcluded)
                            ? $aiRouter->chatWithFailover($nudgeHistory, $tools, $systemPrompt, $attachments)
                            : $aiRouter->chatWithFailover($nudgeHistory, $tools, $systemPrompt, $attachments, $retryExcluded))
                        : $aiRouter->chatWithFailover($nudgeHistory, $tools, $systemPrompt, $attachments, $retryExcluded, $onHeartbeat);

                    $aiResponse = $retryResponse;
                    $preferredProviderId = isset($retryResponse['provider_id']) ? (int) $retryResponse['provider_id'] : $preferredProviderId;
                    $preferredModel = !empty($retryResponse['model_used']) ? (string) $retryResponse['model_used'] : $preferredModel;
                    $tokensUsed += (int) ($retryResponse['usage']['total_tokens'] ?? 0);
                    $toolCalls = $retryResponse['message']['tool_calls'] ?? null;
                    $finalAiText = $retryResponse['message']['content'] ?? '';
                } catch (\Throwable $retryEx) {
                    \Illuminate\Support\Facades\Log::warning('Workspace chat empty-response failover failed', [
                        'project_id' => $project->id,
                        'error' => $retryEx->getMessage(),
                    ]);
                }
            }

            $maxRounds = 12; // Maksimal 12 putaran agentic untuk perubahan multi-berkas PRD tanpa batas waktu kaku
            $round = 0;
            $writtenFilesInChat = [];

            while (!empty($toolCalls) && is_array($toolCalls) && $round < $maxRounds) {
                $round++;
                if ($onProgress) {
                    $onProgress("Putaran {$round}: Menerapkan perubahan kode dan memverifikasi hasil...");
                }
                $pendingToolCallsThisRound = $toolCalls;
                $toolResultsThisRound = [];

                foreach ($toolCalls as $call) {
                    $funcName = $call['function']['name'] ?? '';
                    $rawArgs  = $call['function']['arguments'] ?? '{}';
                    $jsonDecodeFailed = false;

                    if (is_array($rawArgs)) {
                        $args = $rawArgs;
                    } else {
                        $decoded = json_decode((string) $rawArgs, true);
                        if (is_array($decoded)) {
                            $args = $decoded;
                        } else {
                            $args = [];
                            $jsonDecodeFailed = true;
                        }
                    }

                    if ($jsonDecodeFailed) {
                        $execResult = [
                            'status' => 'error',
                            'message' => "Argumen JSON untuk tool `{$funcName}` terpotong/tidak valid. Panggil `write_file` atau `patch_file` satu berkas per pemanggilan agar tidak terpotong.",
                        ];
                    } else {
                        if (in_array($funcName, ['write_file', 'patch_file'], true) && empty($args['relative_path'])) {
                            $args['relative_path'] = $args['path'] ?? $args['file_path'] ?? $args['filepath'] ?? $args['filename'] ?? $args['file'] ?? '';
                        }

                        try {
                            $execResult = $toolExecutor->executeToolCall($project, $funcName, $args);
                        } catch (\Throwable $toolErr) {
                            $execResult = [
                                'status' => 'error',
                                'message' => 'Gagal mengeksekusi tool: ' . $toolErr->getMessage(),
                            ];
                        }
                    }

                    if (in_array($funcName, ['write_file', 'patch_file'], true) && ($execResult['status'] ?? '') === 'success') {
                        $writtenFile = $execResult['file'] ?? ($args['relative_path'] ?? '');
                        $normWritten = ltrim(str_replace('\\', '/', $writtenFile), '/');
                        if ($normWritten !== '') {
                            $writtenFilesInChat[] = $normWritten;
                        }
                        $runner = app(\App\Services\Hosting\WorkspacePhpRunner::class);

                        if (in_array($normWritten, ['public/index.php', 'public/index.html'], true)) {
                            $inspection = $runner->inspectGeneratedPage($project, $normWritten);
                            $chatIssues = [];
                            if (!($inspection['ok'] ?? true)) {
                                $chatIssues[] = $inspection['error'];
                            } elseif ($inspection['main_content_chars'] < 45 && $inspection['section_count'] < 1) {
                                $chatIssues[] = "Halaman {$normWritten} hanya memiliki navbar/footer tanpa isi konten <main>. WAJIB tulis seluruh seksi PRD ke dalam <main>.";
                            }
                            if ($inspection['has_emojis'] ?? false) {
                                $chatIssues[] = "Ditemukan emoji Unicode di {$normWritten}. WAJIB ganti semua emoji dengan inline `<svg>` icon responsif.";
                            }
                            if (!empty($chatIssues)) {
                                $execResult['php_validation_error'] = $chatIssues[0];
                                $execResult['action_required'] = implode(' ', $chatIssues) . ' WAJIB segera perbaiki dengan write_file atau patch_file sebelum menjawab pengguna.';
                            }
                        } elseif ($normWritten !== '' && str_ends_with(strtolower($normWritten), '.php')) {
                            $phpValidation = $runner->validatePhpFile($project, $normWritten);
                            if (!($phpValidation['ok'] ?? true)) {
                                $execResult['php_validation_error'] = $phpValidation['error'];
                                $execResult['action_required'] = 'Berkas PHP gagal dijalankan. WAJIB segera perbaiki error ini dengan write_file atau patch_file sebelum menjawab pengguna.';
                            }
                        }
                    }

                    $entry = [
                        'call_id' => $call['id'] ?? null,
                        'tool'    => $funcName,
                        'result'  => $execResult,
                    ];
                    $toolExecutionResults[] = $entry;
                    $toolResultsThisRound[] = $entry;

                    $cleanCall = $call;
                    unset($cleanCall['_gemini_part'], $cleanCall['_gemini_model_parts'], $cleanCall['_reasoning_content'], $cleanCall['_assistant_content']);
                    $allToolCalls[] = $cleanCall;
                }

                // Kirim hasil eksekusi tools kembali ke AI agar AI memproses langkah selanjutnya
                try {
                    $continuationHistory = array_merge(
                        [['role' => 'system', 'content' => $systemPrompt]],
                        $history
                    );
                    if ($round > 1 && !empty($writtenFilesInChat)) {
                        $continuationHistory[] = [
                            'role' => 'assistant',
                            'content' => 'Berkas yang sudah dimodifikasi pada putaran sebelumnya: ' . implode(', ', array_unique($writtenFilesInChat)) . '.',
                        ];
                        $continuationHistory[] = [
                            'role' => 'user',
                            'content' => 'Lanjutkan menyelesaikan pemanggilan tool dan perbaikan yang masih diperlukan sampai seluruh permintaan selesai tanpa error PHP.',
                        ];
                    }

                    $continuationResponse = $aiRouter->chatWithToolResults(
                        $continuationHistory,
                        $tools,
                        $systemPrompt,
                        $pendingToolCallsThisRound,
                        $toolResultsThisRound,
                        $attachments,
                        [],
                        $preferredProviderId,
                        $preferredModel,
                        $onHeartbeat
                    );

                    if (!empty($continuationResponse['provider_id'])) {
                        $preferredProviderId = (int) $continuationResponse['provider_id'];
                    }
                    if (!empty($continuationResponse['model_used'])) {
                        $preferredModel = (string) $continuationResponse['model_used'];
                    }

                    $tokensUsed += $continuationResponse['usage']['total_tokens'] ?? 0;
                    $continuationContent = trim($continuationResponse['message']['content'] ?? '');
                    if (!empty($continuationContent)) {
                        $finalAiText = $continuationContent;
                    }

                    // Cek apakah model masih butuh memanggil tool lanjutan berikutnya
                    $nextCalls = $continuationResponse['message']['tool_calls'] ?? null;
                    $toolCalls = (!empty($nextCalls) && is_array($nextCalls)) ? $nextCalls : null;
                } catch (\Throwable $e) {
                    $continuationError = $e->getMessage();
                    break;
                }
            }

            // 4.5 Jaring Pengaman Otomatis Khusus Gambar (Upload & Generated):
            // Jika AI tidak memanggil write_file / patch_file untuk logo atau favicon yang diunggah
            $hasWriteOrPatch = collect($toolExecutionResults)->contains(fn($te) => in_array($te['tool'], ['write_file', 'patch_file']));
            if (!$hasWriteOrPatch) {
                $savedImgUrl = null;
                foreach ($toolExecutionResults as $te) {
                    if (in_array($te['tool'], ['generate_image', 'save_uploaded_image']) && ($te['result']['status'] ?? '') === 'success') {
                        $savedImgUrl = $te['result']['web_url'] ?? null;
                        break;
                    }
                }
                if (!$savedImgUrl && !empty($attachments)) {
                    $firstImg = collect($attachments)->first(fn($a) => str_starts_with($a['mime_type'] ?? '', 'image/'));
                    if ($firstImg) {
                        $savedImgUrl = $firstImg['url'];
                    }
                }

                $lowerPrompt = strtolower($validated['prompt']);
                $isLogoRequest = str_contains($lowerPrompt, 'logo') || str_contains($lowerPrompt, 'ikon');
                $isFaviconRequest = str_contains($lowerPrompt, 'favicon') || str_contains($lowerPrompt, 'icon');

                if ($savedImgUrl && ($isLogoRequest || $isFaviconRequest) && File::exists("{$storagePath}/{$primaryFile}")) {
                    $currentCode = File::get("{$storagePath}/{$primaryFile}");
                    $updatedCode = $currentCode;
                    $effectiveImgUrl = $savedImgUrl;

                    if ($isLogoRequest) {
                        $logoPattern = '/(<img[^>]+src=["\'])([^"\']+)(["\'][^>]*alt=["\'][^"\']*logo[^"\']*["\'][^>]*>)/i';
                        if (preg_match($logoPattern, $updatedCode)) {
                            $updatedCode = preg_replace($logoPattern, '$1' . $effectiveImgUrl . '$3', $updatedCode);
                        } else {
                            $altFirstPattern = '/(<img[^>]+alt=["\'][^"\']*logo[^"\']*["\'][^>]+src=["\'])([^"\']+)(["\'][^>]*>)/i';
                            if (preg_match($altFirstPattern, $updatedCode)) {
                                $updatedCode = preg_replace($altFirstPattern, '$1' . $effectiveImgUrl . '$3', $updatedCode);
                            } else {
                                $headerImgPattern = '/(<header[^>]*>[\s\S]*?<img[^>]+src=["\'])([^"\']+)(["\'])/i';
                                if (preg_match($headerImgPattern, $updatedCode)) {
                                    $updatedCode = preg_replace($headerImgPattern, '$1' . $effectiveImgUrl . '$3', $updatedCode, 1);
                                }
                            }
                        }
                    }

                    if ($isFaviconRequest) {
                        $favPattern = '/(<link[^>]+rel=["\'](?:shortcut )?icon["\'][^>]+href=["\'])([^"\']+)(["\'][^>]*>)/i';
                        if (preg_match($favPattern, $updatedCode)) {
                            $updatedCode = preg_replace($favPattern, '$1' . $effectiveImgUrl . '$3', $updatedCode);
                        } else {
                            $favHrefFirst = '/(<link[^>]+href=["\'])([^"\']+)(["\'][^>]+rel=["\'](?:shortcut )?icon["\'][^>]*>)/i';
                            if (preg_match($favHrefFirst, $updatedCode)) {
                                $updatedCode = preg_replace($favHrefFirst, '$1' . $effectiveImgUrl . '$3', $updatedCode);
                            }
                        }
                    }

                    if ($updatedCode !== $currentCode) {
                        File::put("{$storagePath}/{$primaryFile}", $updatedCode);
                        $autoPatchCall = [
                            'id' => 'auto_patch_' . uniqid(),
                            'type' => 'function',
                            'function' => [
                                'name' => 'patch_file',
                                'arguments' => json_encode([
                                    'relative_path' => $primaryFile,
                                    'reason' => 'Pemasangan otomatis aset logo/favicon ke kode sumber berkas utama',
                                ]),
                            ],
                        ];
                        $allToolCalls[] = $autoPatchCall;
                        $toolExecutionResults[] = [
                            'call_id' => $autoPatchCall['id'],
                            'tool' => 'patch_file',
                            'result' => [
                                'status' => 'success',
                                'file' => $primaryFile,
                                'message' => 'Aset logo/favicon berhasil dipasang ke berkas ' . $primaryFile,
                            ],
                        ];
                    }
                }
            }

            // Jaring Pengaman Otomatis (Failsafe Auto Code-Block Extractor)
            if (empty($allToolCalls) && !empty($finalAiText)) {
                $msgContent = $finalAiText;
                if (preg_match('/```(?:php|html|phtml)?\s*\n([\s\S]*?)```/i', $msgContent, $codeMatches)) {
                    $extractedCode = trim($codeMatches[1]);
                    if (str_contains($extractedCode, '<?php') || str_contains($extractedCode, '<html') || str_contains($extractedCode, '<!DOCTYPE') || str_contains($extractedCode, '<body') || str_contains($extractedCode, '<div')) {
                        $targetFile = $primaryFile ?: 'public/index.html';
                        if (preg_match('/(?:file|berkas|ke)\s+[`"\'\s]*([a-zA-Z0-9_\-\.\/]+\.(?:php|html|js|css|tsx|jsx))[`"\'\s]*/i', $msgContent, $fileMatches)) {
                            $candidate = trim($fileMatches[1]);
                            if (!str_contains($candidate, '..')) {
                                $targetFile = $candidate;
                            }
                        }

                        if (str_ends_with($targetFile, '.php')) {
                            $incDir = "{$storagePath}/includes";
                            $dbDir = "{$storagePath}/database";
                            File::ensureDirectoryExists($incDir);
                            File::ensureDirectoryExists($dbDir);
                            if (!File::exists("{$incDir}/db.php")) {
                                $sqlitePath = "{$dbDir}/database.sqlite";
                                if (!File::exists($sqlitePath)) { @touch($sqlitePath); }
                                File::put("{$incDir}/db.php", "<?php\n\$pdo = null;\ntry {\n    \$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n} catch (Exception \$e) {}\n");
                            }
                        }

                        $syntheticCall = [
                            'id' => 'auto_' . uniqid(),
                            'type' => 'function',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => $targetFile,
                                    'content' => $extractedCode,
                                ]),
                            ],
                        ];

                        $allToolCalls[] = $syntheticCall;
                        $execResult = $toolExecutor->executeToolCall($project, 'write_file', [
                            'relative_path' => $targetFile,
                            'content' => $extractedCode,
                        ]);

                        $toolExecutionResults[] = [
                            'call_id' => $syntheticCall['id'],
                            'tool' => 'write_file',
                            'result' => $execResult,
                        ];
                    }
                }
            }

            // 5. Simpan respon asisten (bebas emoji)
            $replyContent = \App\Services\Ai\AiSkillsPrompt::stripRawEmojis((string) $finalAiText);

            $isGeneric = empty($replyContent) || in_array($replyContent, [
                'Kode aplikasi telah berhasil diperbarui.',
                'Saya telah memodifikasi berkas aplikasi sesuai instruksi Anda.',
            ]);

            if ($isGeneric && !empty($toolExecutionResults)) {
                try {
                    $explainPrompt = "Operasi rekayasa berikut telah sukses diterapkan ke dalam ruang kerja proyek:\n";
                    foreach ($toolExecutionResults as $ter) {
                        $toolName = $ter['tool'];
                        $resData = is_array($ter['result']) ? json_encode($ter['result']) : (string) $ter['result'];
                        $explainPrompt .= "- {$toolName}: {$resData}\n";
                    }
                    $explainPrompt .= "\nPermintaan asli pengguna: \"" . $validated['prompt'] . "\"\n\n"
                        . "Sekarang berikan tanggapan langsung kepada pengguna yang menjelaskan secara rinci, cerdas, bersahabat, dan jelas apa saja yang baru saja Anda ubah pada kode/tata letak web, sebutkan bagian atau seksi yang dimodifikasi, dan bagaimana hasilnya sesuai dengan permintaan pengguna. "
                        . "DILARANG KERAS menggunakan emoji apapun. JANGAN gunakan respon template atau kalimat pembuka/penutup yang kaku.";

                    $explainResponse = $onHeartbeat === null
                        ? $aiRouter->chatWithFailover(
                            array_merge($history, [['role' => 'user', 'content' => $explainPrompt]]),
                            [],
                            $systemPrompt,
                            []
                        )
                        : $aiRouter->chatWithFailover(
                            array_merge($history, [['role' => 'user', 'content' => $explainPrompt]]),
                            [],
                            $systemPrompt,
                            [],
                            [],
                            $onHeartbeat
                        );

                    $tokensUsed += $explainResponse['usage']['total_tokens'] ?? 0;
                    $generatedExplanation = trim($explainResponse['message']['content'] ?? '');
                    if (!empty($generatedExplanation)) {
                        $replyContent = \App\Services\Ai\AiSkillsPrompt::stripRawEmojis($generatedExplanation);
                        $isGeneric = false;
                    }
                } catch (\Throwable $e) {
                    // Lanjut ke ringkasan berkas nyata
                }
            }

            if ($isGeneric) {
                $writtenFiles = array_values(array_filter(array_map(fn($te) => $te['result']['file'] ?? null, $toolExecutionResults)));
                if (!empty($writtenFiles)) {
                    $replyContent = 'Berkas berikut telah diperbarui langsung oleh AI: ' . implode(', ', array_unique($writtenFiles)) . '.';
                    if ($continuationError) {
                        \Illuminate\Support\Facades\Log::warning('Workspace chat continuation interrupted after file writes', [
                            'project_id' => $project->id,
                            'error' => $continuationError,
                        ]);
                    }
                } elseif ($continuationError) {
                    \Illuminate\Support\Facades\Log::warning('Workspace chat continuation failed', [
                        'project_id' => $project->id,
                        'error' => $continuationError,
                    ]);
                    return [
                        'http_status' => 503,
                        'payload' => [
                            'status' => 'error',
                            'message' => 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kirim ulang beberapa saat lagi.',
                        ],
                    ];
                } else {
                    return [
                        'http_status' => 503,
                        'payload' => [
                            'status' => 'error',
                            'message' => 'Layanan AI sedang sibuk dan tidak mengembalikan perubahan berkas. Silakan coba kirim ulang beberapa saat lagi.',
                        ],
                    ];
                }
            }

            $providerLabel = ($aiResponse['provider_used'] ?? 'AI Provider') . (!empty($aiResponse['model_used']) ? ' (' . $aiResponse['model_used'] . ')' : '');
            $assistantMessage = ProjectMessage::create([
                'project_id' => $project->id,
                'role' => 'assistant',
                'content' => $replyContent,
                'tool_calls' => !empty($allToolCalls) ? $allToolCalls : null,
                'provider_used' => $providerLabel,
                'tokens_used' => $tokensUsed,
                'credits_deducted' => $creditsDeducted,
            ]);

            return [
                'http_status' => 200,
                'payload' => [
                    'status' => 'success',
                    'reply' => $assistantMessage->content,
                    'user_message' => $userMessage,
                    'assistant_message' => $assistantMessage,
                    'tool_executions' => $toolExecutionResults,
                    'tokens_used' => $tokensUsed,
                    'remaining_credits' => $user->fresh()->ai_credits,
                ],
            ];
        };

        if ($request->header('X-Stream-Progress') === '1') {
            return response()->stream(function () use ($executeChat) {
                @ini_set('output_buffering', 'off');
                @ini_set('zlib.output_compression', '0');

                $startedAt = microtime(true);
                $emit = static function (array $frame): void {
                    echo json_encode($frame, JSON_UNESCAPED_UNICODE) . "\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    @flush();
                };

                $emit(['type' => 'start', 'elapsed' => 0]);

                $onHeartbeat = static function () use ($emit, $startedAt): void {
                    $emit([
                        'type' => 'heartbeat',
                        'elapsed' => (int) round(microtime(true) - $startedAt),
                    ]);
                };

                $onProgress = static function (string $label) use ($emit, $startedAt): void {
                    $emit([
                        'type' => 'progress',
                        'message' => $label,
                        'elapsed' => (int) round(microtime(true) - $startedAt),
                    ]);
                };

                $outcome = $executeChat($onHeartbeat, $onProgress);

                $emit([
                    'type' => 'result',
                    'http_status' => $outcome['http_status'],
                    'data' => $outcome['payload'],
                ]);
            }, 200, [
                'Content-Type' => 'application/x-ndjson; charset=UTF-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'X-Accel-Buffering' => 'no',
            ]);
        }

        $outcome = $executeChat(null, null);

        return response()->json($outcome['payload'], $outcome['http_status']);
    }

    public function getFiles(Project $project): JsonResponse
    {
        if (auth()->id() !== $project->user_id && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $storagePath = $project->absolute_storage_path;

        $files = [];
        if (\Illuminate\Support\Facades\File::isDirectory($storagePath)) {
            $allFiles = \Illuminate\Support\Facades\File::allFiles($storagePath);
            foreach ($allFiles as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($storagePath) + 1));
                if (!str_starts_with($relative, 'android-scaffold') && $relative !== '.generation_state.json') {
                    $files[] = [
                        'name' => $file->getFilename(),
                        'path' => $relative,
                        'size' => $file->getSize(),
                        'updated_at' => date('Y-m-d H:i:s', $file->getMTime()),
                        'extension' => $file->getExtension(),
                    ];
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'files' => $files,
        ]);
    }

    public function getFileContent(Request $request, Project $project): JsonResponse
    {
        if (auth()->id() !== $project->user_id && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $filePath = $request->query('path', 'public/index.php');
        if (str_contains($filePath, '..')) {
            abort(400, 'Jalur berkas tidak valid.');
        }

        $storagePath = $project->absolute_storage_path;

        $fullPath = $storagePath . '/' . $filePath;

        if (!\Illuminate\Support\Facades\File::exists($fullPath)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Berkas tidak ditemukan.',
            ], 404);
        }

        $content = \Illuminate\Support\Facades\File::get($fullPath);

        return response()->json([
            'status' => 'success',
            'path' => $filePath,
            'content' => $content,
        ]);
    }
}

