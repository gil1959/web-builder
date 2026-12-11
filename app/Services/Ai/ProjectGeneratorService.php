<?php

namespace App\Services\Ai;

use App\Models\Project;
use App\Models\ProjectMessage;
use App\Services\Hosting\WorkspacePhpRunner;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ProjectGeneratorService
{
    private const CANCEL_FILENAME = '.generation_cancelled';
    private const STATE_FILENAME = '.generation_state.json';
    private const MAX_ROUNDS_PER_MODEL = 15;
    private const MAX_MODEL_FAILOVERS = 3;

    public function __construct(
        protected MultiAiRouterService $aiRouter,
        protected WorkspaceToolExecutor $toolExecutor
    ) {}

    /**
     * Menyiapkan ruang kerja proyek & state awal generasi AI (cepat < 1 detik, aman di cPanel tanpa terminal).
     */
    public function prepareWorkspace(Project $project): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $storageDir = $project->absolute_storage_path;
        File::ensureDirectoryExists($storageDir);
        Cache::forget(self::cancelCacheKey((int) $project->id));
        if (File::exists("{$storageDir}/" . self::CANCEL_FILENAME)) {
            File::delete("{$storageDir}/" . self::CANCEL_FILENAME);
        }
        app(WorkspacePhpRunner::class)->ensureWorkspaceEnvironment($project);

        $designHelper = app(DesignSystemHelper::class);
        $designSpec = $this->resolveDesignSpec($project);
        $stack = $project->tech_stack ?: 'laravel';

        // Tulis spesifikasi DESIGN.md & PRD.md langsung ke akar ruang kerja proyek
        File::put("{$storageDir}/DESIGN.md", $designSpec);

        // Kompilasi otomatis CSS variables, Tailwind v4 @theme, design tokens & Google Fonts ke public/design-theme.css
        $themeCss = $designHelper->buildDesignThemeCss($project, $designSpec);
        $hasThemeCssFile = $themeCss !== '';
        if ($hasThemeCssFile) {
            File::ensureDirectoryExists("{$storageDir}/public");
            File::put("{$storageDir}/public/design-theme.css", $themeCss);
        }
        $designSignature = $designHelper->extractDesignSignature($project, $designSpec);

        $fullDescription = trim((string) ($project->description ?: 'Aplikasi web interaktif modern.'));
        $fullRequirements = trim((string) ($project->requirements ?: ''));
        $prdMarkdown = "# DOKUMEN KEBUTUHAN PRODUK (PRD) — {$project->name}\n\n"
            . "## Deskripsi Aplikasi\n{$fullDescription}\n\n"
            . "## Spesifikasi Fitur, Halaman, dan Alur PRD Lengkap\n"
            . ($fullRequirements !== '' ? $fullRequirements : $fullDescription) . "\n";
        File::put("{$storageDir}/PRD.md", $prdMarkdown);

        // Inisialisasi memori konteks permanen proyek (PROJECT_CONTEXT.md)
        app(ProjectContextService::class)->getOrInitializeContext($project);

        $systemPrompt = $this->buildSystemPrompt($project, $stack, $designSpec, $hasThemeCssFile);
        $userPrompt = $this->buildUserPrompt($project, $stack, $designSpec, $hasThemeCssFile);

        $initialGeneratedFiles = ['DESIGN.md', 'PRD.md', 'includes/db.php', 'PROJECT_CONTEXT.md'];
        if ($hasThemeCssFile) {
            $initialGeneratedFiles[] = 'public/design-theme.css';
        }

        $state = [
            'stack' => $stack,
            'system_prompt' => $systemPrompt,
            'initial_user_prompt' => $userPrompt,
            'design_signature' => $designSignature,
            'has_design_theme_css' => $hasThemeCssFile,
            'conv_history' => [
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'round' => 0,
            'max_rounds' => self::MAX_ROUNDS_PER_MODEL,
            'model_attempt' => 0,
            'max_model_failovers' => self::MAX_MODEL_FAILOVERS,
            'excluded_models' => [],
            'current_provider_id' => null,
            'current_model_used' => '',
            'provider_used' => '',
            'last_provider_used' => '',
            'generated_files' => $initialGeneratedFiles,
            'code_files_written' => [],
            'executed_tool_calls' => [],
            'tokens_deducted' => 0,
            'summary_reply' => '',
            'pending_tool_calls' => null,
            'pending_tool_results' => null,
        ];

        $this->saveState($project, $state);

        return $state;
    }

    public static function cancelCacheKey(int $projectId): string
    {
        return "project_gen_cancelled_{$projectId}";
    }

    public function requestCancellation(Project $project): void
    {
        Cache::put(self::cancelCacheKey((int) $project->id), true, now()->addMinutes(15));
        $cancelMarker = $project->absolute_storage_path . '/' . self::CANCEL_FILENAME;
        if (File::exists(dirname($cancelMarker))) {
            File::put($cancelMarker, (string) time());
        }
    }

    public function isCancelled(Project $project): bool
    {
        if (Cache::get(self::cancelCacheKey((int) $project->id)) === true) {
            return true;
        }
        $cancelMarker = $project->absolute_storage_path . '/' . self::CANCEL_FILENAME;
        if (File::exists($cancelMarker)) {
            return true;
        }
        return !Project::whereKey($project->id)->exists();
    }

    private function cancelledResult(): array
    {
        return [
            'status' => 'cancelled',
            'message' => 'Proses pembuatan proyek dihentikan oleh Anda. Ruang kerja sementara telah dibersihkan.',
        ];
    }

    /**
     * Menjalankan tepat 1 putaran generasi AI (anti-timeout Cloudflare 524 & LiteSpeed di cPanel tanpa terminal).
     * Mengembalikan status: 'in_progress' | 'completed' | 'failed' | 'cancelled'.
     */
    public function runGenerationStep(Project $project, ?callable $onHeartbeat = null): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        if ($this->isCancelled($project)) {
            $this->deleteState($project);
            return $this->cancelledResult();
        }

        $state = $this->loadState($project);
        if ($state === null) {
            if ($this->isCancelled($project)) {
                return $this->cancelledResult();
            }
            $state = $this->prepareWorkspace($project);
        }

        $heartbeatWithCancel = function (bool $probeOnly = false) use ($project, $onHeartbeat): bool {
            if ($this->isCancelled($project)) {
                return false;
            }
            if ($onHeartbeat !== null) {
                $res = $onHeartbeat($probeOnly);
                if ($res === false) {
                    return false;
                }
            }
            return true;
        };

        $storageDir = $project->absolute_storage_path;
        $stack = (string) ($state['stack'] ?: ($project->tech_stack ?: 'laravel'));
        $systemPrompt = (string) $state['system_prompt'];
        $tools = config('ai_agent.tools_schema');

        $round = (int) $state['round'];
        $maxRounds = (int) ($state['max_rounds'] ?: self::MAX_ROUNDS_PER_MODEL);
        $excludedModels = (array) ($state['excluded_models'] ?? []);
        $convHistory = (array) ($state['conv_history'] ?? []);
        $pendingToolCalls = $state['pending_tool_calls'] ?? null;
        $pendingToolResults = $state['pending_tool_results'] ?? null;

        try {
            if (!empty($pendingToolCalls) && !empty($pendingToolResults)) {
                $currentResponse = $this->aiRouter->chatWithToolResults(
                    $convHistory,
                    $tools,
                    $systemPrompt,
                    $pendingToolCalls,
                    $pendingToolResults,
                    [],
                    $excludedModels,
                    isset($state['current_provider_id']) ? (int) $state['current_provider_id'] : null,
                    ($state['current_model_used'] ?? '') !== '' ? (string) $state['current_model_used'] : null,
                    $heartbeatWithCancel
                );
            } else {
                $designAttachments = ($round === 0)
                    ? app(DesignSystemHelper::class)->resolveDesignVisionAttachments($project)
                    : [];

                $currentResponse = $this->aiRouter->chatWithFailover(
                    $convHistory,
                    $tools,
                    $systemPrompt,
                    $designAttachments,
                    $excludedModels,
                    $heartbeatWithCancel
                );
            }
        } catch (\Throwable $callErr) {
            if ($callErr->getMessage() === MultiAiRouterService::CANCELLED_EXCEPTION_MESSAGE || $this->isCancelled($project)) {
                $this->deleteState($project);
                return $this->cancelledResult();
            }
            // Jika putaran awal (round === 0) langsung lempar exception dari chatWithFailover,
            // berarti seluruh provider sudah dicoba oleh MultiAiRouterService — hentikan langsung tanpa loop kosong.
            if ($round === 0 && empty($pendingToolCalls)) {
                $this->deleteState($project);
                Log::warning('ProjectGeneratorService: seluruh provider AI gagal pada panggilan awal.', [
                    'project_id' => $project->id,
                    'error' => $callErr->getMessage(),
                ]);
                return [
                    'status' => 'failed',
                    'message' => $callErr->getMessage() ?: 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.',
                ];
            }

            Log::warning('ProjectGeneratorService putaran model gagal, mencoba model cadangan.', [
                'project_id' => $project->id,
                'provider' => $state['provider_used'] ?? '',
                'round' => $round,
                'error' => $callErr->getMessage(),
            ]);

            return $this->advanceModelFailoverOrFail($project, $state, $callErr->getMessage());
        }

        // Batalkan segera bila pengguna menghentikan generasi saat AI sedang merespons
        if ($this->isCancelled($project)) {
            $this->deleteState($project);
            return $this->cancelledResult();
        }

        // Catat info provider & token dari respons AI
        $currentModelUsed = (string) ($currentResponse['model_used'] ?? ($state['current_model_used'] ?? ''));
        $currentProviderId = $currentResponse['provider_id'] ?? ($state['current_provider_id'] ?? null);
        $providerLabel = (string) ($currentResponse['provider_used'] ?? 'AI Provider');
        $providerUsed = $providerLabel . ($currentModelUsed !== '' ? ' (' . $currentModelUsed . ')' : '');

        $state['current_model_used'] = $currentModelUsed;
        $state['current_provider_id'] = $currentProviderId;
        $state['provider_used'] = $providerUsed;
        $state['last_provider_used'] = $providerUsed;
        $state['tokens_deducted'] = (int) ($state['tokens_deducted'] ?? 0) + (int) ($currentResponse['usage']['total_tokens'] ?? ($round === 0 ? 1500 : 0));

        $round++;
        $state['round'] = $round;

        $toolCalls = $currentResponse['message']['tool_calls'] ?? null;
        $text = (string) ($currentResponse['message']['content'] ?? '');
        if (trim($text) !== '') {
            $state['summary_reply'] = $text;
        }

        $toolResultsThisRound = [];
        $filesWrittenThisRound = [];

        // 1. Eksekusi seluruh tool_calls secara presisi
        if (!empty($toolCalls) && is_array($toolCalls)) {
            foreach ($toolCalls as $call) {
                if ($this->isCancelled($project)) {
                    $this->deleteState($project);
                    return $this->cancelledResult();
                }
                $fnName = $call['function']['name'] ?? '';
                $rawArgs = $call['function']['arguments'] ?? '{}';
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
                        Log::warning('ProjectGeneratorService: JSON argumen tool_call tidak valid/terpotong.', [
                            'project_id' => $project->id,
                            'round' => $round,
                            'tool' => $fnName,
                            'finish_reason' => $currentResponse['finish_reason'] ?? null,
                            'raw_length' => strlen((string) $rawArgs),
                            'json_error' => json_last_error_msg(),
                        ]);
                    }
                }

                if ($jsonDecodeFailed) {
                    $execResult = [
                        'status' => 'error',
                        'message' => "Argumen JSON untuk tool `{$fnName}` terpotong/tidak valid (kemungkinan respons terlalu panjang dalam 1 giliran). WAJIB tulis berkas SATU PER SATU per pemanggilan `write_file` dengan isi bersih dan lengkap agar JSON tidak terpotong.",
                    ];
                } else {
                    if (in_array($fnName, ['write_file', 'patch_file'], true) && empty($args['relative_path'])) {
                        $args['relative_path'] = $args['path'] ?? $args['file_path'] ?? $args['filepath'] ?? $args['filename'] ?? $args['file'] ?? '';
                    }

                    try {
                        $execResult = $this->toolExecutor->executeToolCall($project, $fnName, $args);
                    } catch (\Throwable $toolErr) {
                        Log::warning('ProjectGeneratorService: eksekusi tool gagal, meneruskan error ke AI untuk diperbaiki.', [
                            'project_id' => $project->id,
                            'tool' => $fnName,
                            'error' => $toolErr->getMessage(),
                        ]);
                        $execResult = [
                            'status' => 'error',
                            'message' => 'Gagal mengeksekusi tool: ' . $toolErr->getMessage() . '. Perbaiki argumen dan panggil write_file kembali.',
                        ];
                    }
                }

                if ($fnName === 'write_file' && ($execResult['status'] ?? '') === 'success') {
                    $relPath = ltrim((string) ($args['relative_path'] ?? ''), '/');
                    if (in_array($relPath, ['index.php', 'index.html'], true)) {
                        $targetMirror = 'public/' . $relPath;
                        if (!File::exists("{$storageDir}/{$targetMirror}")) {
                            $this->toolExecutor->writeFile($project, $targetMirror, (string) ($args['content'] ?? ''));
                            $state['generated_files'][] = $targetMirror;
                            $state['code_files_written'][] = $targetMirror;
                            $filesWrittenThisRound[] = $targetMirror;
                        }
                    }
                }

                $cleanCall = $call;
                unset($cleanCall['_gemini_part'], $cleanCall['_gemini_model_parts'], $cleanCall['_reasoning_content'], $cleanCall['_assistant_content']);
                $state['executed_tool_calls'][] = $cleanCall;

                $toolResultsThisRound[] = [
                    'call_id' => $call['id'] ?? null,
                    'tool' => $fnName,
                    'result' => $execResult,
                ];

                if (in_array($fnName, ['write_file', 'patch_file'], true) && ($execResult['status'] ?? '') === 'success') {
                    $writtenRel = $execResult['file'] ?? ($args['relative_path'] ?? '');
                    if ($writtenRel !== '') {
                        $state['generated_files'][] = $writtenRel;
                        $state['code_files_written'][] = $writtenRel;
                        $filesWrittenThisRound[] = $writtenRel;
                    }
                }
            }
        }

        // 2. Ekstraksi blok kode jika model merespons dalam format markdown ```path ... ``` atau HTML/PHP langsung
        if (preg_match_all('/```(?:[a-zA-Z0-9_\-\.]+)?\s*(?:\/\/\s*|#\s*)?([a-zA-Z0-9_\-\.\/]+\.[a-zA-Z0-9]+)\r?\n([\s\S]*?)```/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $path = trim($m[1]);
                $content = $m[2];
                if ($path !== '' && trim($content) !== '' && !str_contains($path, '..')) {
                    $this->toolExecutor->writeFile($project, $path, $content);
                    $state['generated_files'][] = $path;
                    $state['code_files_written'][] = $path;
                    $filesWrittenThisRound[] = $path;
                }
            }
        } elseif (!$this->hasUsableFrontend($storageDir, $stack) && preg_match('/```(?:php|html|phtml)?\s*\r?\n([\s\S]*?)```/i', $text, $singleBlock)) {
            $candidateCode = trim($singleBlock[1]);
            if (strlen($candidateCode) >= 300 && preg_match('/<(?:!doctype|html|body|section|header|nav|main)/i', $candidateCode)) {
                $primaryTarget = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';
                $this->toolExecutor->writeFile($project, $primaryTarget, $candidateCode);
                $state['generated_files'][] = $primaryTarget;
                $state['code_files_written'][] = $primaryTarget;
                $filesWrittenThisRound[] = $primaryTarget;
            }
        }

        // Simpan catatan progres ke conv_history agar putaran berikutnya selalu ingat berkas yang sudah dibuat
        $allWrittenSoFar = array_values(array_unique((array) ($state['code_files_written'] ?? [])));

        // 3. Evaluasi kualitas full-stack, kelengkapan PRD, & kepatuhan desain (template admin / custom DESIGN.md)
        if ($this->hasUsableFrontend($storageDir, $stack)) {
            $quality = $this->evaluateWorkspaceQuality(
                $project,
                $storageDir,
                $stack,
                (array) ($state['design_signature'] ?? []),
                (bool) ($state['has_design_theme_css'] ?? false),
                $round
            );
            if ($quality['ok'] ?? false) {
                return $this->finalizeProject($project, $state);
            }

            $issues = $quality['issues'] ?? ['Kode belum lengkap.'];
            $issuesText = implode(' | ', $issues);
            Log::warning('ProjectGeneratorService mendeteksi kekurangan kualitas/full-stack, meminta AI melengkapi.', [
                'project_id' => $project->id,
                'round' => $round,
                'issues' => $issues,
            ]);

            if ($round < $maxRounds) {
                $writtenNote = !empty($allWrittenSoFar)
                    ? ' Berkas yang sudah tersimpan di disk saat ini: ' . implode(', ', $allWrittenSoFar) . '.'
                    : '';
                $repairInstruction = "PERINGATAN VERIFIKASI FULL-STACK & KUALITAS OTOMATIS: Kekurangan berikut WAJIB diselesaikan sebelum selesai: {$issuesText}.{$writtenNote} Segera panggil `write_file` untuk memperbaiki dan melengkapi seluruh berkas yang kurang SEKARANG juga.";

                if (!empty($toolCalls) && !empty($toolResultsThisRound)) {
                    // Catat ringkasan putaran sebelumnya di conv_history bila ini bukan putaran pertama
                    if ($round > 1 && !empty($allWrittenSoFar)) {
                        $convHistory = [
                            ['role' => 'user', 'content' => (string) $state['initial_user_prompt']],
                            ['role' => 'assistant', 'content' => 'Berkas yang sudah saya tulis pada putaran sebelumnya: ' . implode(', ', $allWrittenSoFar) . '.'],
                            ['role' => 'user', 'content' => 'Lanjutkan melengkapi berkas yang masih kurang hingga seluruh PRD & lapisan full-stack terverifikasi.'],
                        ];
                    }

                    $lastIdx = count($toolResultsThisRound) - 1;
                    if ($lastIdx >= 0 && is_array($toolResultsThisRound[$lastIdx]['result'])) {
                        $toolResultsThisRound[$lastIdx]['result']['php_validation_error'] = $quality['php_validation_error'] ?? $issuesText;
                        $toolResultsThisRound[$lastIdx]['result']['missing_requirements'] = $issues;
                        $toolResultsThisRound[$lastIdx]['result']['next_required_step'] = $repairInstruction;
                    }

                    $state['conv_history'] = $convHistory;
                    $state['pending_tool_calls'] = $toolCalls;
                    $state['pending_tool_results'] = $toolResultsThisRound;
                } else {
                    if (trim($text) !== '') {
                        $convHistory[] = ['role' => 'assistant', 'content' => $text];
                    }
                    $convHistory[] = ['role' => 'user', 'content' => $repairInstruction];
                    $state['conv_history'] = $convHistory;
                    $state['pending_tool_calls'] = null;
                    $state['pending_tool_results'] = null;
                }

                $this->saveState($project, $state);

                return [
                    'status' => 'in_progress',
                    'round' => $round,
                    'max_rounds' => $maxRounds,
                    'model_attempt' => (int) $state['model_attempt'] + 1,
                    'provider_used' => $providerUsed,
                    'files_written' => $allWrittenSoFar,
                    'progress_label' => "Putaran {$round}: AI sedang melengkapi berkas & memperbaiki hasil verifikasi full-stack...",
                    'issues_remaining' => $issues,
                ];
            }

            return $this->advanceModelFailoverOrFail($project, $state);
        }

        // 4. Belum ada frontend utuh — lanjutkan putaran jika AI baru menulis DB/API/berkas pendukung
        if ($round < $maxRounds && !empty($toolCalls) && !empty($toolResultsThisRound)) {
            $primaryTarget = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';
            $writtenNote = !empty($allWrittenSoFar)
                ? ' Berkas yang sudah tersimpan: ' . implode(', ', $allWrittenSoFar) . '.'
                : '';

            if ($round > 1 && !empty($allWrittenSoFar)) {
                $convHistory = [
                    ['role' => 'user', 'content' => (string) $state['initial_user_prompt']],
                    ['role' => 'assistant', 'content' => 'Berkas yang sudah saya tulis sejauh ini: ' . implode(', ', $allWrittenSoFar) . '.'],
                    ['role' => 'user', 'content' => "Lanjutkan sekarang dengan menulis `{$primaryTarget}` beserta halaman PRD lainnya."],
                ];
            }

            $lastIdx = count($toolResultsThisRound) - 1;
            if ($lastIdx >= 0 && is_array($toolResultsThisRound[$lastIdx]['result'])) {
                $toolResultsThisRound[$lastIdx]['result']['next_required_step'] = "Berkas antarmuka utama `{$primaryTarget}` BELUM dibuat.{$writtenNote} Panggil `write_file` untuk `{$primaryTarget}` SEKARANG dengan struktur web profesional lengkap (Sticky Navbar, Hero, Fitur/Katalog, Paket/Layanan, Cara Kerja, Testimoni, FAQ, Kontak, Footer) sesuai PRD pengguna.";
            }

            $state['conv_history'] = $convHistory;
            $state['pending_tool_calls'] = $toolCalls;
            $state['pending_tool_results'] = $toolResultsThisRound;
            $this->saveState($project, $state);

            return [
                'status' => 'in_progress',
                'round' => $round,
                'max_rounds' => $maxRounds,
                'model_attempt' => (int) $state['model_attempt'] + 1,
                'provider_used' => $providerUsed,
                'files_written' => $allWrittenSoFar,
                'progress_label' => "Putaran {$round}: Berkas backend/pendukung selesai (" . count($allWrittenSoFar) . " berkas). AI sedang membangun antarmuka utama...",
                'issues_remaining' => [],
            ];
        }

        // Model berhenti tanpa menghasilkan frontend utuh -> pindah ke model cadangan
        return $this->advanceModelFailoverOrFail($project, $state);
    }

    /**
     * Mode sinkron (tetap didukung penuh untuk kompatibilitas API & pengujian otomatis) —
     * memanfaatkan mesin step-by-step yang sama tanpa duplikasi kode dan tanpa fallback palsu.
     */
    public function generate(Project $project, ?callable $onHeartbeat = null): array
    {
        $this->prepareWorkspace($project);

        $safetyCap = (self::MAX_ROUNDS_PER_MODEL + 2) * (self::MAX_MODEL_FAILOVERS + 1);
        for ($step = 0; $step < $safetyCap; $step++) {
            $res = $this->runGenerationStep($project, $onHeartbeat);
            if (($res['status'] ?? '') === 'completed') {
                return [
                    'status' => 'success',
                    'files_count' => $res['files_count'],
                    'files' => $res['files'],
                    'stack' => $res['stack'],
                    'provider_used' => $res['provider_used'] ?? '',
                ];
            }
            if (($res['status'] ?? '') === 'cancelled' || $this->isCancelled($project)) {
                $this->deleteState($project);
                throw new Exception($res['message'] ?? 'Proses generasi dihentikan oleh pengguna.');
            }
            if (($res['status'] ?? '') === 'failed') {
                throw new Exception($res['message'] ?? 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat membangun website Anda. Silakan coba kembali beberapa saat lagi.');
            }
        }

        $this->deleteState($project);
        throw new Exception('Layanan AI sedang sibuk atau mengalami gangguan sementara saat membangun website Anda. Silakan coba kembali beberapa saat lagi.');
    }

    /**
     * Menghapus berkas sementara & proyek gagal secara bersih tanpa menyisakan fallback palsu.
     */
    public function cleanupFailedProject(Project $project): void
    {
        $this->deleteState($project);
        if (File::exists($project->absolute_storage_path)) {
            File::deleteDirectory($project->absolute_storage_path);
        }
        if ($project->exists) {
            $project->delete();
        }
    }

    private function advanceModelFailoverOrFail(Project $project, array $state, ?string $reason = null): array
    {
        if ($this->isCancelled($project)) {
            $this->deleteState($project);
            return $this->cancelledResult();
        }

        $currentProviderId = $state['current_provider_id'] ?? null;
        $currentModelUsed = (string) ($state['current_model_used'] ?? '');
        $excludedModels = (array) ($state['excluded_models'] ?? []);

        $excludeKey = $currentProviderId ? "{$currentProviderId}:{$currentModelUsed}" : $currentModelUsed;
        $modelAttempt = (int) ($state['model_attempt'] ?? 0) + 1;
        $maxFailovers = (int) ($state['max_model_failovers'] ?: self::MAX_MODEL_FAILOVERS);

        if ($excludeKey !== '' && !in_array($excludeKey, $excludedModels, true) && $modelAttempt < $maxFailovers) {
            $excludedModels[] = $excludeKey;
            $allWritten = array_values(array_unique((array) ($state['code_files_written'] ?? [])));

            $resumePrompt = (string) $state['initial_user_prompt'];
            if (!empty($allWritten)) {
                $resumePrompt .= "\n\nCATATAN PROGRES SEBELUMNYA: Berkas berikut sudah ada di disk: "
                    . implode(', ', $allWritten)
                    . ". Periksa dan lengkapi seluruh berkas yang masih kurang atau bermasalah hingga 100% PRD selesai.";
            }

            $state['excluded_models'] = $excludedModels;
            $state['model_attempt'] = $modelAttempt;
            $state['round'] = 0;
            $state['current_provider_id'] = null;
            $state['current_model_used'] = '';
            $state['pending_tool_calls'] = null;
            $state['pending_tool_results'] = null;
            $state['conv_history'] = [
                ['role' => 'user', 'content' => $resumePrompt],
            ];
            $this->saveState($project, $state);

            return [
                'status' => 'in_progress',
                'round' => 0,
                'max_rounds' => (int) ($state['max_rounds'] ?: self::MAX_ROUNDS_PER_MODEL),
                'model_attempt' => $modelAttempt + 1,
                'provider_used' => $state['last_provider_used'] ?? '',
                'files_written' => $allWritten,
                'progress_label' => 'Beralih otomatis ke model AI cadangan untuk menyelesaikan pembangunan aplikasi...',
                'issues_remaining' => [],
            ];
        }

        $this->deleteState($project);
        Log::warning('ProjectGeneratorService gagal menghasilkan frontend lengkap setelah failover.', [
            'project_id' => $project->id,
            'last_provider' => $state['last_provider_used'] ?? '',
            'excluded_models' => $excludedModels,
            'reason' => $reason,
        ]);

        return [
            'status' => 'failed',
            'message' => 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat membangun website Anda. Silakan coba kembali beberapa saat lagi.',
        ];
    }

    private function finalizeProject(Project $project, array $state): array
    {
        if ($this->isCancelled($project)) {
            $this->deleteState($project);
            return $this->cancelledResult();
        }

        $this->deleteState($project);

        $stack = (string) ($state['stack'] ?: ($project->tech_stack ?: 'laravel'));
        $providerUsed = (string) ($state['provider_used'] ?: ($state['last_provider_used'] ?: 'AI Provider'));
        $codeFilesWritten = array_values(array_unique((array) ($state['code_files_written'] ?? [])));
        $generatedFiles = array_values(array_unique((array) ($state['generated_files'] ?? [])));
        $executedToolCalls = (array) ($state['executed_tool_calls'] ?? []);
        $summaryReply = trim((string) ($state['summary_reply'] ?? ''));

        if ($summaryReply === '') {
            $writtenList = implode(', ', array_slice($codeFilesWritten, 0, 6));
            $summaryReply = "Aplikasi {$project->name} berhasil dibangun langsung oleh AI ({$providerUsed}). Berkas yang dihasilkan: {$writtenList}.";
        }

        $tokensDeducted = (int) ($state['tokens_deducted'] ?? 0);
        if ($tokensDeducted <= 0) {
            $tokensDeducted = 1500;
        }
        if ($project->user && $project->user->ai_credits > 0) {
            $deduction = min($tokensDeducted, (int) $project->user->ai_credits);
            $project->user->decrement('ai_credits', $deduction);
        }

        // Simpan pesan awal asisten AI di riwayat proyek (bebas emoji)
        $cleanSummary = AiSkillsPrompt::stripRawEmojis($summaryReply);
        ProjectMessage::create([
            'project_id' => $project->id,
            'role' => 'assistant',
            'content' => $cleanSummary . "\n\nSeluruh berkas website telah selesai dihasilkan oleh AI. Anda dapat memeriksa pratinjau langsung di panel kanan atau melihat berkas kode sumber di tab Berkas & Kode.",
            'tool_calls' => !empty($executedToolCalls) ? $executedToolCalls : null,
            'provider_used' => $providerUsed,
            'tokens_used' => $tokensDeducted,
            'credits_deducted' => $tokensDeducted,
        ]);

        $project->update(['status' => 'active']);

        return [
            'status' => 'completed',
            'files_count' => count($generatedFiles),
            'files' => $generatedFiles,
            'stack' => $stack,
            'provider_used' => $providerUsed,
        ];
    }

    private function hasUsableFrontend(string $storageDir, string $stack): bool
    {
        $primary = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';
        $alt = in_array($stack, ['laravel', 'php'], true) ? 'public/index.html' : 'public/index.php';

        foreach ([$primary, $alt] as $rel) {
            $full = "{$storageDir}/{$rel}";
            if (File::exists($full)) {
                $body = (string) File::get($full);
                if (strlen($body) >= 300 && preg_match('/<(?:!doctype|html|body|section|header|nav|main|div)\b/i', $body)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function evaluateWorkspaceQuality(
        Project $project,
        string $storageDir,
        string $stack,
        array $designSignature = [],
        bool $hasThemeCssFile = false,
        int $round = 1
    ): array {
        $runner = app(WorkspacePhpRunner::class);
        $isPhpStack = in_array($stack, ['laravel', 'php'], true);
        $hasPhp = File::exists("{$storageDir}/public/index.php");
        $hasHtml = File::exists("{$storageDir}/public/index.html");

        $activeRel = $isPhpStack
            ? ($hasPhp ? 'public/index.php' : 'public/index.html')
            : ($hasHtml ? 'public/index.html' : ($hasPhp ? 'public/index.php' : 'public/index.html'));

        $fullFrontend = "{$storageDir}/{$activeRel}";
        if (!File::exists($fullFrontend)) {
            return [
                'ok' => false,
                'frontend_usable' => false,
                'php_validation_error' => "Berkas antarmuka utama {$activeRel} belum dibuat.",
                'issues' => ["Berkas antarmuka utama {$activeRel} belum dibuat."],
            ];
        }

        $body = (string) File::get($fullFrontend);
        if (strlen($body) < 300 || !preg_match('/<(?:!doctype|html|body|section|header|nav|main|div)\b/i', $body)) {
            return [
                'ok' => false,
                'frontend_usable' => false,
                'php_validation_error' => "Berkas {$activeRel} masih kosong atau belum berupa halaman HTML lengkap.",
                'issues' => ["Berkas {$activeRel} masih kosong atau belum berupa halaman HTML lengkap."],
            ];
        }

        $inspection = $runner->inspectGeneratedPage($project, $activeRel);
        if (!($inspection['ok'] ?? false)) {
            return [
                'ok' => false,
                'frontend_usable' => false,
                'php_validation_error' => $inspection['error'],
                'issues' => [$inspection['error'] ?? 'Berkas PHP gagal dijalankan.'],
            ];
        }

        $issues = [];
        $frontendHasEnoughBody = ($inspection['main_content_chars'] >= 45 || $inspection['section_count'] >= 1);
        if (!$frontendHasEnoughBody) {
            $issues[] = "Halaman {$activeRel} hanya berisi header/navbar dan footer dengan isi konten <main> yang kosong/kurang. WAJIB render SELURUH seksi konten utama (Hero, katalog/fitur sesuai PRD, formulir/aksi, testimoni/FAQ) di dalam <main>!";
        }

        if ($inspection['has_emojis']) {
            $issues[] = "Ditemukan karakter emoji Unicode di dalam {$activeRel}. WAJIB hapus seluruh emoji Unicode (pada announcement bar, teks, badge, tombol, ikon kontak, maupun footer) dan ganti semuanya dengan ikon <svg> inline yang rapi!";
        }

        if (!empty($inspection['missing_linked_pages'])) {
            $missingList = implode(', ', $inspection['missing_linked_pages']);
            $issues[] = "Navbar atau halaman menautkan berkas lokal yang belum dibuat: {$missingList}. WAJIB buat berkas-berkas tersebut menggunakan `write_file` agar seluruh link menu berjalan tanpa 404!";
        }

        // Pastikan bila HTML memakai class utilitas Tailwind CSS, CDN Tailwind benar-benar dimuat di <head>
        $combinedHtmlForStyle = $body . "\n" . (string) ($inspection['rendered_html'] ?? '');
        $usesTailwindClasses = preg_match_all('/\b(?:sm:|md:|lg:|xl:|grid-cols-\d|space-[xy]-\d|bg-(?:slate|gray|zinc|neutral|stone|sky|blue|emerald|rose|amber)-\d{2,3}|text-(?:xs|sm|base|lg|xl|2xl|3xl))\b/', $combinedHtmlForStyle) >= 3;
        $hasTailwindLoader = stripos($combinedHtmlForStyle, 'cdn.tailwindcss.com') !== false
            || stripos($combinedHtmlForStyle, '@tailwindcss/') !== false;
        if ($usesTailwindClasses && !$hasTailwindLoader) {
            $issues[] = "Halaman {$activeRel} memakai class utilitas Tailwind CSS tetapi belum memuat `<script src=\"https://cdn.tailwindcss.com\"></script>` di `<head>`. Segera tambahkan script Tailwind CDN tersebut di `<head>` (sebelum `design-theme.css`) agar tampilan CSS tidak hancur!";
        }

        // Validasi kepatuhan template desain pilihan admin atau custom DESIGN.md (pada putaran awal s/d 5)
        if (!empty($designSignature) && $round <= 5) {
            $combinedHtml = $body . "\n" . (string) ($inspection['rendered_html'] ?? '');
            $designIssues = app(DesignSystemHelper::class)->evaluateDesignCompliance(
                $combinedHtml,
                $designSignature,
                $hasThemeCssFile
            );
            foreach ($designIssues as $dIssue) {
                $issues[] = $dIssue;
            }
        }

        if ($isPhpStack) {
            $incDbPath = "{$storageDir}/includes/db.php";
            $incDbCode = File::exists($incDbPath) ? (string) File::get($incDbPath) : '';
            if (!preg_match('/CREATE\s+TABLE/i', $incDbCode)) {
                $issues[] = "Lapisan Database `includes/db.php` belum ditulis dengan skema `CREATE TABLE IF NOT EXISTS` dan data awal realistis sesuai PRD. Panggil `write_file` untuk `includes/db.php` sekarang.";
            } else {
                $dbCheck = $runner->validatePhpFile($project, 'includes/db.php');
                if (!($dbCheck['ok'] ?? false)) {
                    $issues[] = $dbCheck['error'];
                }
            }

            $apiPath = "{$storageDir}/public/api.php";
            if (!File::exists($apiPath) || strlen((string) File::get($apiPath)) < 80) {
                $issues[] = "Lapisan Backend API `public/api.php` belum dibuat. Panggil `write_file` untuk `public/api.php` guna menyediakan endpoint JSON CRUD/pemesanan/kontak terhubung SQLite sesuai PRD.";
            } else {
                $apiCheck = $runner->validatePhpFile($project, 'public/api.php');
                if (!($apiCheck['ok'] ?? false)) {
                    $issues[] = $apiCheck['error'];
                }
            }
        } else {
            $hasStackSource = ($stack === 'nextjs' && (File::exists("{$storageDir}/app/page.tsx") || File::exists("{$storageDir}/src/app/page.tsx")))
                || ($stack === 'vitejs' && (File::exists("{$storageDir}/src/App.jsx") || File::exists("{$storageDir}/src/App.tsx")));
            $hasBackendApi = File::exists("{$storageDir}/public/api.php") && strlen((string) File::get("{$storageDir}/public/api.php")) >= 80;
            if (!$hasStackSource && !$hasBackendApi) {
                $stackTarget = $stack === 'nextjs' ? 'app/page.tsx' : 'src/App.jsx';
                $issues[] = "Berkas sumber stack `{$stackTarget}` atau backend `public/api.php` belum ditulis. Buat berkas tersebut dengan `write_file` sekarang.";
            }
        }

        return [
            'ok' => empty($issues),
            'frontend_usable' => $frontendHasEnoughBody,
            'php_validation_error' => $issues[0] ?? null,
            'issues' => $issues,
        ];
    }

    private function stateFilePath(Project $project): string
    {
        return $project->absolute_storage_path . '/' . self::STATE_FILENAME;
    }

    private function loadState(Project $project): ?array
    {
        $path = $this->stateFilePath($project);
        if (!File::exists($path)) {
            return null;
        }
        $decoded = json_decode((string) File::get($path), true);
        return is_array($decoded) ? $decoded : null;
    }

    private function saveState(Project $project, array $state): void
    {
        $path = $this->stateFilePath($project);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($state, JSON_UNESCAPED_UNICODE));
    }

    private function deleteState(Project $project): void
    {
        $path = $this->stateFilePath($project);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function resolveDesignSpec(Project $project): string
    {
        $project->loadMissing('designTemplate');
        $skills = AiSkillsPrompt::universalUiAndEngineeringSkills();

        if ($project->custom_design_md && trim($project->custom_design_md) !== '') {
            return "# SPESIFIKASI DESAIN KUSTOM PENGGUNA (DESIGN.MD)\n\n"
                . trim($project->custom_design_md)
                . "\n\n" . $skills;
        }

        if ($project->design_template_id && $project->designTemplate) {
            $template = $project->designTemplate;
            $spec = "# SPESIFIKASI UTAMA TEMPLATE DESAIN RESMI: " . strtoupper($template->name) . "\n" .
                   "Kategori Desain: " . strtoupper($template->category) . "\n\n" .
                   "ATURAN DESAIN DAN ESTETIKA WAJIB (DESIGN.MD):\n" .
                   $template->design_md;

            if (!empty($template->tailwind_v4)) {
                $spec .= "\n\n# KONFIGURASI TAILWIND V4 RESMI:\n" . $template->tailwind_v4;
            }
            if (!empty($template->css_variables)) {
                $spec .= "\n\n# CSS VARIABLES RESMI:\n" . $template->css_variables;
            }
            if (!empty($template->design_tokens)) {
                $spec .= "\n\n# DESIGN TOKENS:\n" . $template->design_tokens;
            }

            return $spec . "\n\n" . $skills;
        }

        return "# Panduan Desain: Clean Modern Aesthetic\n- Palet Warna: Honk Blue (#008fff), Slate, Putih Bersih\n- Tipografi: Plus Jakarta Sans, sudut membulat 16px, drop shadow halus.\n\n" . $skills;
    }

    protected function buildSystemPrompt(Project $project, string $stack, string $designSpec, bool $hasThemeCssFile = false): string
    {
        $universalSkills = AiSkillsPrompt::universalUiAndEngineeringSkills();
        $designDirective = app(DesignSystemHelper::class)->buildDesignDirectiveBlock($project, $designSpec, $hasThemeCssFile);
        $designDirectiveSection = $designDirective !== '' ? "\n{$designDirective}\n" : '';

        // Sertakan ISI LENGKAP DESIGN.md (template admin maupun custom DESIGN.md) langsung di System Prompt
        // agar selalu menjadi acuan otoritas tertinggi di SETIAP putaran generasi (tidak tenggelam di bawah PRD panjang)
        $cleanDesignSpec = trim(str_replace($universalSkills, '', $designSpec));
        $fullDesignSystemSection = $cleanDesignSpec !== ''
            ? "\n======================================================================\n"
              . "DOKUMEN DESIGN.MD LENGKAP (TEMPLATE ADMIN / CUSTOM USER — WAJIB DIIKUTI 100%):\n"
              . "======================================================================\n"
              . mb_substr($cleanDesignSpec, 0, 35000, 'UTF-8') . "\n"
            : '';

        return <<<PROMPT
Anda adalah Principal Full-Stack Software Engineer & UI/UX Architect AI di platform VibeCoder. Tugas utama Anda adalah merekayasa SELURUH lapisan aplikasi web (Frontend + Backend API + Basis Data SQLite + Halaman Pendukung PRD) secara LENGKAP, RESPONSIF, dan BERFUNGSI SEPENUHNYA menggunakan pemanggilan tool `write_file`.

STACK PILIHAN PENGGUNA: {$stack} (Pilihan: laravel, nextjs, vitejs)
{$designDirectiveSection}
ATURAN ARSITEKTUR & IMPLEMENTASI WAJIB:
1. WAJIB FULL-STACK LENGKAP: Jangan berhenti hanya dengan menulis 1 berkas! Pada generasi awal, Anda WAJIB menulis seluruh berkas inti:
   - `includes/db.php` (Koneksi PDO SQLite ke `__DIR__ . '/../database/database.sqlite'` + skema lengkap `CREATE TABLE IF NOT EXISTS` dan seeder data awal realistis sesuai topik PRD)
   - `public/api.php` (Backend JSON REST API untuk CRUD, pencarian/filter, pemesanan, kontak, atau autentikasi sesuai PRD menggunakan PDO prepared statements)
   - `public/index.php` atau `public/index.html` (Frontend penuh yang menampilkan SELURUH seksi PRD di dalam `<main>`)
   - Halaman tambahan jika disebut di PRD/navbar (misal `public/admin.php` bila PRD menyebut Panel Admin / Login Admin / Kelola Data)
   - Untuk `nextjs` / `vitejs`, sertakan juga `app/page.tsx` atau `src/App.jsx` dan `package.json`.
2. IMPLEMENTASI 100% DESKRIPSI & PRD: Baca setiap poin, seksi, halaman, dan fitur di Deskripsi maupun Dokumen PRD pengguna lalu wujudkan semuanya secara nyata di dalam `<main>` (dilarang keras hanya menulis navbar dan footer!).
3. KEPATUHAN DESIGN.MD & TEMPLATE DESAIN KETAT (PRIORITAS TERTINGGI):
   - Anda WAJIB membaca dan mematuhi SELURUH isi dokumen `DESIGN.md` di bawah ini (filosofi visual, palet warna hex, variabel CSS `var(--...)`, konfigurasi Tailwind v4 / design tokens, tipografi, skala heading, radius, border, elevasi/shadow, tata letak komponen, serta mode terang/gelap).
   - Jika `public/design-theme.css` telah disiapkan di workspace, WAJIB tautkan `<link rel="stylesheet" href="design-theme.css">` di dalam `<head>` pada seluruh halaman HTML/PHP dan JANGAN menimpa/menghapus `public/design-theme.css`.
   - Jika memakai class utilitas Tailwind CSS (`flex`, `grid`, `px-4`, `md:grid-cols-3`, dll.), WAJIB muat `<script src="https://cdn.tailwindcss.com"></script>` di `<head>` sebelum `design-theme.css`.
   - DILARANG keras menghasilkan UI biru/slate generik standar yang menyimpang dari `DESIGN.md` pilihan pengguna.
4. KEAMANAN RUNTIME PHP 8.3 & SQLITE WAJIB:
   - DILARANG melakukan `require`/`require_once` ke berkas lokal yang belum Anda tulis dengan `write_file` (hanya `../includes/db.php` yang selalu tersedia).
   - SELALU gunakan `require_once` (jangan `require`) saat memuat `../includes/db.php`, dan bungkus setiap fungsi pembantu di `includes/db.php` dengan `if (!function_exists('...')) { ... }` agar tidak pernah terjadi error `Cannot redeclare`.
   - DILARANG keras memanggil fungsi pembantu baru (seperti `getDatabaseConnection()`, `db()`, `getDb()`, dll.) di `public/index.php` atau `public/api.php` sebelum Anda benar-benar menuliskan definisi fungsi tersebut di `includes/db.php` atau berkas terkait.
   - Semua query SQLite wajib diawali `CREATE TABLE IF NOT EXISTS` dan dibungkus blok `try { ... } catch (\Throwable \$e) {}` agar tidak pernah memicu PDOException saat pertama kali dibuka.
   - Gunakan `if (session_status() === PHP_SESSION_NONE && !headers_sent()) { @session_start(); }`, jangan pernah memanggil `exit`/`die` di level atas `public/index.php`, dan selalu pakai null-coalescing (`?? ''`) untuk array/superglobal.
5. Gunakan Bahasa Indonesia yang bersih, profesional, dan DILARANG keras menggunakan emoji Unicode apa pun (gunakan inline SVG icon di semua tempat).
{$fullDesignSystemSection}
{$universalSkills}
PROMPT;
    }

    protected function buildUserPrompt(Project $project, string $stack, string $designSpec, bool $hasThemeCssFile = false): string
    {
        $desc = trim((string) ($project->description ?: 'Aplikasi web interaktif modern.'));
        $reqs = trim((string) ($project->requirements ?: ''));
        $effectivePrd = $reqs !== '' ? mb_substr($reqs, 0, 65000, 'UTF-8') : 'Gunakan deskripsi utama untuk merancang seluruh seksi, fitur CRUD/interaktif, dan basis data aplikasi.';
        $primaryUiFile = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';

        $designHelper = app(DesignSystemHelper::class);
        $designDirective = $designHelper->buildDesignDirectiveBlock($project, $designSpec, $hasThemeCssFile);
        $topDesignBlock = $designDirective !== '' ? "\n{$designDirective}\n" : '';

        $hasVisionRef = !empty($designHelper->resolveDesignVisionAttachments($project));
        $visionNote = $hasVisionRef
            ? "\nLAMPIRAN GAMBAR REFERENSI DESAIN: Screenshot/visual acuan desain telah dilampirkan pada permintaan ini. Tiru komposisi warna, kontras latar, tipografi, gaya kartu, radius, dan nuansa visualnya secara akurat.\n"
            : '';

        $themeCssStepNote = $hasThemeCssFile
            ? ' WAJIB memuat `<link rel="stylesheet" href="design-theme.css">` di dalam `<head>` serta menerapkan variabel CSS & palet warna/font resmi dari `DESIGN.md`.'
            : '';

        $analysis = app(DocumentTextExtractor::class)->analyzePrdRequirements($desc, $reqs);
        $checklistText = '';
        if (!empty($analysis['sections'])) {
            $checklistLines = array_map(
                fn ($idx, $item) => ($idx + 1) . ". {$item}",
                array_keys($analysis['sections']),
                $analysis['sections']
            );
            $checklistText = "\nDAFTAR POIN/SEKSI PRD YANG WAJIB TERWUJUD UTUH DI DALAM <main>:\n" . implode("\n", $checklistLines) . "\n";
        }

        $adminInstruction = $analysis['needs_admin']
            ? "   - WAJIB buat halaman `public/admin.php` lengkap (login admin/pengelola + dashboard CRUD terhubung SQLite) karena PRD menyebut fitur Admin/Pengelola, dan pastikan tautan ke `admin.php` berfungsi.\n"
            : '';

        $stackExtraInstruction = match ($stack) {
            'nextjs' => "   - Sertakan juga `app/page.tsx` dan `package.json` untuk stack Next.js selain `public/index.html`, `includes/db.php`, dan `public/api.php`.\n",
            'vitejs' => "   - Sertakan juga `src/App.jsx` dan `package.json` untuk stack Vite.js selain `public/index.html`, `includes/db.php`, dan `public/api.php`.\n",
            default => '',
        };

        return <<<PROMPT
Bangun aplikasi web FULL-STACK lengkap berkualitas produksi berdasarkan seluruh deskripsi, PRD, dan DESAIN PILIHAN PENGGUNA di bawah ini:
- Nama Aplikasi: {$project->name}
- Pilihan Stack: {$stack}
{$topDesignBlock}{$visionNote}
DESKRIPSI LENGKAP PENGGUNA (WAJIB DIPATUHI):
{$desc}

DOKUMEN PRD & SPESIFIKASI LENGKAP PENGGUNA (WAJIB DIWUJUDKAN 100%, JANGAN DILEWATI):
{$effectivePrd}
{$checklistText}
REFERENSI DESAIN LENGKAP:
Seluruh dokumen `DESIGN.md` lengkap (beserta CSS Variables, Tailwind v4, Design Tokens, gaya komponen, dan aturan visualnya) sudah dilampirkan di System Prompt dan tersimpan di berkas `DESIGN.md` pada workspace. WAJIB ikuti 100% palet warna, tipografi, gaya kartu/tombol, border, radius, dan nuansa visual dari `DESIGN.md` tersebut!

URUTAN EKSEKUSI TOOL WAJIB (PANGGIL `write_file` UNTUK SEMUA LAPISAN):
1. `includes/db.php` — Inisialisasi koneksi SQLite PDO + skema lengkap `CREATE TABLE IF NOT EXISTS` dan seeder data awal realistis sesuai {$project->name} & PRD.
2. `public/api.php` — Backend JSON API lengkap (GET list/detail, POST tambah/booking/order/kontak/auth, PUT/DELETE bila perlu) memakai PDO prepared statements.
3. `{$primaryUiFile}` — Halaman antarmuka lengkap responsif (Navbar responsif + drawer mobile, Hero penuh, seluruh seksi & fitur interaktif dari PRD di dalam `<main>`, formulir/filter terhubung ke backend/SQLite, testimoni/FAQ, CTA & Footer dengan `pb-24` jika ada tombol melayang).{$themeCssStepNote} WAJIB pakai inline `<svg>` icon dan ZERO emoji Unicode!
{$adminInstruction}{$stackExtraInstruction}
CATATAN TEKNIS PENTING: Tulis maksimal 1–2 berkas per putaran tool `write_file` (misalnya tulis `includes/db.php` & `public/api.php` dahulu, lalu `public/index.php` di putaran berikutnya) agar argumen JSON tidak pernah terpotong oleh batas token output.

Panggil tool `write_file` sekarang juga untuk membangun seluruh berkas di atas!
PROMPT;
    }
}
