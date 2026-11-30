<?php

namespace App\Services\Ai;

use App\Models\Project;
use App\Models\DesignTemplate;
use App\Models\ProjectMessage;
use Illuminate\Support\Facades\File;
use Exception;
use PDO;

class ProjectGeneratorService
{
    public function __construct(
        protected MultiAiRouterService $aiRouter,
        protected WorkspaceToolExecutor $toolExecutor
    ) {}

    public function generate(Project $project): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $storageDir = $project->absolute_storage_path;
        File::ensureDirectoryExists($storageDir);
        app(\App\Services\Hosting\WorkspacePhpRunner::class)->ensureWorkspaceEnvironment($project);

        $designSpec = $this->resolveDesignSpec($project);
        $stack = $project->tech_stack ?: 'laravel';

        // Tulis spesifikasi DESIGN.md & PRD.md langsung ke akar ruang kerja proyek
        File::put("{$storageDir}/DESIGN.md", $designSpec);
        $fullDescription = trim((string) ($project->description ?: 'Aplikasi web interaktif modern.'));
        $fullRequirements = trim((string) ($project->requirements ?: ''));
        $prdMarkdown = "# DOKUMEN KEBUTUHAN PRODUK (PRD) — {$project->name}\n\n"
            . "## Deskripsi Aplikasi\n{$fullDescription}\n\n"
            . "## Spesifikasi Fitur, Halaman, dan Alur PRD Lengkap\n"
            . ($fullRequirements !== '' ? $fullRequirements : $fullDescription) . "\n";
        File::put("{$storageDir}/PRD.md", $prdMarkdown);

        $generatedFiles = ['DESIGN.md', 'PRD.md', 'includes/db.php'];

        // Inisialisasi memori konteks permanen proyek (PROJECT_CONTEXT.md)
        app(ProjectContextService::class)->getOrInitializeContext($project);
        $generatedFiles[] = 'PROJECT_CONTEXT.md';

        $systemPrompt = $this->buildSystemPrompt($project, $stack, $designSpec);
        $userPrompt = $this->buildUserPrompt($project, $stack, $designSpec);

        $messages = [
            ['role' => 'user', 'content' => $userPrompt],
        ];

        $tools = config('ai_agent.tools_schema');

        $aiSuccess = false;
        $summaryReply = '';
        $codeFilesWritten = [];
        $executedToolCalls = [];
        $tokensDeducted = 0;
        $providerUsed = '';

        $hasUsableFrontend = function () use ($storageDir, $stack): bool {
            $primary = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';
            $alt = in_array($stack, ['laravel', 'php'], true) ? 'public/index.html' : 'public/index.php';

            foreach ([$primary, $alt] as $rel) {
                $full = "{$storageDir}/{$rel}";
                if (File::exists($full)) {
                    $body = File::get($full);
                    if (strlen($body) >= 300 && preg_match('/<(?:!doctype|html|body|section|header|nav|main|div)\b/i', $body)) {
                        return true;
                    }
                }
            }
            return false;
        };

        $evaluateWorkspaceQuality = function () use ($project, $storageDir, $stack): array {
            $runner = app(\App\Services\Hosting\WorkspacePhpRunner::class);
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
        };

        $excludedModels = [];
        $maxModelFailovers = 3;
        $lastProviderUsed = '';

        for ($modelAttempt = 0; $modelAttempt < $maxModelFailovers; $modelAttempt++) {
            $aiResponse = empty($excludedModels)
                ? $this->aiRouter->chatWithFailover($messages, $tools, $systemPrompt)
                : $this->aiRouter->chatWithFailover($messages, $tools, $systemPrompt, [], $excludedModels);

            $currentModelUsed = (string) ($aiResponse['model_used'] ?? '');
            $currentProviderId = $aiResponse['provider_id'] ?? null;
            $providerUsed = ($aiResponse['provider_used'] ?? 'AI Provider') . ($currentModelUsed !== '' ? ' (' . $currentModelUsed . ')' : '');
            $lastProviderUsed = $providerUsed;
            $tokensDeducted += (int) ($aiResponse['usage']['total_tokens'] ?? 1500);

            $maxRounds = 10;
            $round = 0;
            $currentResponse = $aiResponse;
            $convHistory = $messages;

            try {
                while ($round < $maxRounds) {
                    $round++;
                    $toolCalls = $currentResponse['message']['tool_calls'] ?? null;
                    $text = (string) ($currentResponse['message']['content'] ?? '');
                    if (trim($text) !== '') {
                        $summaryReply = $text;
                    }

                    $toolResultsThisRound = [];

                    // 1. Eksekusi seluruh tool_calls secara presisi
                    if (!empty($toolCalls) && is_array($toolCalls)) {
                        foreach ($toolCalls as $call) {
                            $fnName = $call['function']['name'] ?? '';
                            $rawArgs = $call['function']['arguments'] ?? '{}';
                            $args = is_array($rawArgs) ? $rawArgs : (json_decode((string) $rawArgs, true) ?? []);

                            // Normalisasi alias parameter path -> relative_path
                            if (in_array($fnName, ['write_file', 'patch_file'], true) && empty($args['relative_path']) && !empty($args['path'])) {
                                $args['relative_path'] = $args['path'];
                            }

                            $execResult = $this->toolExecutor->executeToolCall($project, $fnName, $args);

                            // Jika AI menulis root index.php/index.html tanpa folder public/, cerminkan juga ke public/
                            if ($fnName === 'write_file' && ($execResult['status'] ?? '') === 'success') {
                                $relPath = ltrim((string) ($args['relative_path'] ?? ''), '/');
                                if (in_array($relPath, ['index.php', 'index.html'], true)) {
                                    $targetMirror = 'public/' . $relPath;
                                    if (!File::exists("{$storageDir}/{$targetMirror}")) {
                                        $this->toolExecutor->writeFile($project, $targetMirror, (string) ($args['content'] ?? ''));
                                        $generatedFiles[] = $targetMirror;
                                        $codeFilesWritten[] = $targetMirror;
                                    }
                                }
                            }

                            $cleanCall = $call;
                            unset($cleanCall['_gemini_part']);
                            $executedToolCalls[] = $cleanCall;

                            $toolResultsThisRound[] = [
                                'call_id' => $call['id'] ?? null,
                                'tool' => $fnName,
                                'result' => $execResult,
                            ];

                            if (in_array($fnName, ['write_file', 'patch_file'], true) && ($execResult['status'] ?? '') === 'success') {
                                $writtenRel = $execResult['file'] ?? ($args['relative_path'] ?? '');
                                if ($writtenRel !== '') {
                                    $generatedFiles[] = $writtenRel;
                                    $codeFilesWritten[] = $writtenRel;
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
                                $generatedFiles[] = $path;
                                $codeFilesWritten[] = $path;
                            }
                        }
                    } elseif (!$hasUsableFrontend() && preg_match('/```(?:php|html|phtml)?\s*\r?\n([\s\S]*?)```/i', $text, $singleBlock)) {
                        $candidateCode = trim($singleBlock[1]);
                        if (strlen($candidateCode) >= 300 && preg_match('/<(?:!doctype|html|body|section|header|nav|main)/i', $candidateCode)) {
                            $primaryTarget = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';
                            $this->toolExecutor->writeFile($project, $primaryTarget, $candidateCode);
                            $generatedFiles[] = $primaryTarget;
                            $codeFilesWritten[] = $primaryTarget;
                        }
                    }

                    if ($hasUsableFrontend()) {
                        $quality = $evaluateWorkspaceQuality();
                        if ($quality['ok'] ?? false) {
                            $aiSuccess = true;
                            break 2;
                        }

                        $issuesText = implode(' | ', $quality['issues'] ?? ['Kode belum lengkap.']);
                        \Illuminate\Support\Facades\Log::warning('ProjectGeneratorService mendeteksi kekurangan kualitas/full-stack, meminta AI melengkapi.', [
                            'project_id' => $project->id,
                            'round' => $round,
                            'issues' => $quality['issues'] ?? [],
                        ]);

                        if ($round < $maxRounds) {
                            $repairInstruction = "PERINGATAN VERIFIKASI FULL-STACK & KUALITAS OTOMATIS: Kekurangan berikut WAJIB diselesaikan sebelum selesai: {$issuesText}. Segera panggil `write_file` untuk memperbaiki dan melengkapi seluruh berkas yang kurang SEKARANG juga.";

                            if (!empty($toolCalls) && !empty($toolResultsThisRound)) {
                                $lastIdx = count($toolResultsThisRound) - 1;
                                if ($lastIdx >= 0 && is_array($toolResultsThisRound[$lastIdx]['result'])) {
                                    $toolResultsThisRound[$lastIdx]['result']['php_validation_error'] = $quality['php_validation_error'] ?? $issuesText;
                                    $toolResultsThisRound[$lastIdx]['result']['missing_requirements'] = $quality['issues'] ?? [];
                                    $toolResultsThisRound[$lastIdx]['result']['next_required_step'] = $repairInstruction;
                                }

                                $currentResponse = $this->aiRouter->chatWithToolResults(
                                    $convHistory,
                                    $tools,
                                    $systemPrompt,
                                    $toolCalls,
                                    $toolResultsThisRound
                                );
                                $tokensDeducted += (int) ($currentResponse['usage']['total_tokens'] ?? 0);
                            } else {
                                if (trim($text) !== '') {
                                    $convHistory[] = ['role' => 'assistant', 'content' => $text];
                                }
                                $convHistory[] = ['role' => 'user', 'content' => $repairInstruction];
                                $currentResponse = empty($excludedModels)
                                    ? $this->aiRouter->chatWithFailover($convHistory, $tools, $systemPrompt)
                                    : $this->aiRouter->chatWithFailover($convHistory, $tools, $systemPrompt, [], $excludedModels);
                                $tokensDeducted += (int) ($currentResponse['usage']['total_tokens'] ?? 0);
                            }

                            continue;
                        }

                        break;
                    }

                    // Jika belum ada frontend utuh & AI memanggil tool, minta AI melanjutkan penulisan berkas antarmuka utama
                    if ($round < $maxRounds && !empty($toolCalls) && !empty($toolResultsThisRound)) {
                        $primaryTarget = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';
                        $lastIdx = count($toolResultsThisRound) - 1;
                        if ($lastIdx >= 0 && is_array($toolResultsThisRound[$lastIdx]['result'])) {
                            $toolResultsThisRound[$lastIdx]['result']['next_required_step'] = "Berkas antarmuka utama `{$primaryTarget}` BELUM dibuat. Panggil `write_file` untuk `{$primaryTarget}` SEKARANG dengan struktur web profesional lengkap (Sticky Navbar, Hero, Fitur/Katalog, Paket/Layanan, Cara Kerja, Testimoni, FAQ, Kontak, Footer) sesuai PRD pengguna.";
                        }

                        $currentResponse = $this->aiRouter->chatWithToolResults(
                            $convHistory,
                            $tools,
                            $systemPrompt,
                            $toolCalls,
                            $toolResultsThisRound
                        );
                        $tokensDeducted += (int) ($currentResponse['usage']['total_tokens'] ?? 0);
                    } else {
                        break;
                    }
                }
            } catch (\Throwable $roundErr) {
                \Illuminate\Support\Facades\Log::warning('ProjectGeneratorService putaran model gagal, mencoba model cadangan.', [
                    'project_id' => $project->id,
                    'provider' => $providerUsed,
                    'error' => $roundErr->getMessage(),
                ]);
            }

            // Jika model saat ini belum menghasilkan frontend utuh, tandai sebagai excluded lalu otomatis failover ke model/provider urutan berikutnya
            $excludeKey = $currentProviderId ? "{$currentProviderId}:{$currentModelUsed}" : $currentModelUsed;
            if ($excludeKey === '' || in_array($excludeKey, $excludedModels, true)) {
                break;
            }
            $excludedModels[] = $excludeKey;
        }

        if (!$aiSuccess || !$hasUsableFrontend()) {
            \Illuminate\Support\Facades\Log::warning('ProjectGeneratorService gagal menghasilkan frontend lengkap setelah failover.', [
                'project_id' => $project->id,
                'last_provider' => $lastProviderUsed,
                'excluded_models' => $excludedModels,
            ]);
            throw new Exception('Layanan AI sedang sibuk atau mengalami gangguan sementara saat membangun website Anda. Silakan coba kembali beberapa saat lagi.');
        }

        if (trim($summaryReply) === '') {
            $writtenList = implode(', ', array_slice(array_unique($codeFilesWritten), 0, 6));
            $summaryReply = "Aplikasi {$project->name} berhasil dibangun langsung oleh AI ({$providerUsed}). Berkas yang dihasilkan: {$writtenList}.";
        }

        if ($tokensDeducted <= 0) {
            $tokensDeducted = 1500;
        }
        if ($project->user && $project->user->ai_credits > 0) {
            $deduction = min((int) $tokensDeducted, (int) $project->user->ai_credits);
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
            'status' => 'success',
            'files_count' => count(array_unique($generatedFiles)),
            'files' => array_values(array_unique($generatedFiles)),
            'stack' => $stack,
        ];
    }

    public function resolveDesignSpec(Project $project): string
    {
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

    /**
     * Resolves high-fidelity design theme tokens directly from Design.md and selected template
     */
    public function resolveDesignThemeData(string $designSpec, ?DesignTemplate $template = null): array
    {
        $tplName = $template ? $template->name : '';
        $cssVars = $template ? ($template->css_variables ?? '') : '';
        $tailwindV4 = $template ? ($template->tailwind_v4 ?? '') : '';
        $tokens = $template ? ($template->design_tokens ?? '') : '';

        $isSlush = ($template && stripos($tplName, 'slush') !== false) || 
                   stripos($designSpec, 'slush') !== false || 
                   stripos($designSpec, 'sticker universe') !== false;

        $isOryzo = ($template && stripos($tplName, 'oryzo') !== false) || 
                   stripos($designSpec, 'oryzo') !== false || 
                   stripos($designSpec, 'darkroom product editorial') !== false;

        if ($isSlush) {
            return [
                'archetype' => 'slush',
                'name' => 'Slush Inflatable Sticker Universe',
                'is_dark' => false,
                'font_family' => "'Plus Jakarta Sans', system-ui, sans-serif",
                'body_bg' => 'bg-[#f0f7ff] text-[#000000] selection:bg-[#ffd731] selection:text-black',
                'header_bg' => 'bg-white/95 border-2 border-black rounded-full shadow-[4px_4px_0px_#000000]',
                'card_bg' => 'bg-white border-2 border-black rounded-[28px] shadow-[6px_6px_0px_#000000]',
                'card_highlight_bg' => 'bg-[#dceeff] border-[3px] border-black rounded-[32px] shadow-[10px_10px_0px_#000000]',
                'card_tag_bg' => 'bg-[#ffd731] border-2 border-black text-black font-black uppercase shadow-[2px_2px_0px_#000000]',
                'btn_primary' => 'bg-[#4da2ff] hover:bg-[#388de6] text-black border-2 border-black font-black uppercase shadow-[4px_4px_0px_#000000] hover:translate-x-[-2px] hover:translate-y-[-2px] transition',
                'btn_secondary' => 'bg-white hover:bg-[#f0f0f0] text-black border-2 border-black font-black uppercase shadow-[4px_4px_0px_#000000] transition',
                'badge_style' => 'bg-[#ffd731] border-2 border-black text-black font-black shadow-[3px_3px_0px_#000000]',
                'text_primary' => 'text-[#000000]',
                'text_secondary' => 'text-black/80',
                'accent_color' => 'blue',
                'border_style' => 'border-2 border-black',
                'shadow_style' => 'shadow-[6px_6px_0px_#000000]',
                'css_variables' => $cssVars,
                'tailwind_v4' => $tailwindV4,
                'design_tokens' => $tokens,
            ];
        }

        if ($isOryzo) {
            return [
                'archetype' => 'oryzo',
                'name' => 'ORYZO Darkroom Luxury Editorial',
                'is_dark' => true,
                'font_family' => "'Plus Jakarta Sans', system-ui, sans-serif",
                'body_bg' => 'bg-[#100904] text-[#ffedd7] selection:bg-[#dc5000] selection:text-white',
                'header_bg' => 'bg-[#100904]/90 border-b border-[#40372e] backdrop-blur-md',
                'card_bg' => 'bg-[#18110b] border border-[#40372e] rounded-2xl shadow-none',
                'card_highlight_bg' => 'bg-[#22160f] border border-[#dc5000] rounded-2xl shadow-2xl',
                'card_tag_bg' => 'bg-[#18110b] border border-[#40372e] text-[#dc5000] font-mono tracking-widest uppercase',
                'btn_primary' => 'bg-[#382416] hover:bg-[#4c3220] border border-[#40372e] text-[#ffedd7] font-medium uppercase tracking-widest transition',
                'btn_secondary' => 'bg-transparent border border-dashed border-[#40372e] text-[#ffedd7]/80 hover:text-white uppercase tracking-widest transition',
                'badge_style' => 'bg-[#18110b] border border-[#40372e] text-[#dc5000] font-mono uppercase tracking-widest',
                'text_primary' => 'text-[#ffedd7]',
                'text_secondary' => 'text-[#ffedd7]/70',
                'accent_color' => 'amber',
                'border_style' => 'border border-[#40372e]',
                'shadow_style' => 'shadow-none',
                'css_variables' => $cssVars,
                'tailwind_v4' => $tailwindV4,
                'design_tokens' => $tokens,
            ];
        }

        // Generic custom parsing
        $isThemeLight = (bool) preg_match('/(\*\*Theme:\*\*\s*light|Theme:\s*light)/i', $designSpec);
        $isThemeDark = (bool) preg_match('/(\*\*Theme:\*\*\s*dark|Theme:\s*dark)/i', $designSpec);
        
        $isDark = $isThemeDark || (!$isThemeLight && (bool) preg_match('/(dark mode|tema gelap|#0b0f19|#0f172a|darkroom|onyx)/i', $designSpec . ' ' . $cssVars));

        $accent = 'blue';
        if (preg_match('/(emerald|hijau|#10b981|#059669)/i', $designSpec . ' ' . $cssVars)) {
            $accent = 'emerald';
        } elseif (preg_match('/(purple|violet|ungu|#8b5cf6|#7c3aed)/i', $designSpec . ' ' . $cssVars)) {
            $accent = 'purple';
        } elseif (preg_match('/(rose|pink|merah|#f43f5e)/i', $designSpec . ' ' . $cssVars)) {
            $accent = 'rose';
        } elseif (preg_match('/(amber|orange|oranye|kuning|#f59e0b)/i', $designSpec . ' ' . $cssVars)) {
            $accent = 'amber';
        }

        if ($isDark) {
            return [
                'archetype' => 'dark_modern',
                'name' => $tplName ?: 'Dark Onyx Modern',
                'is_dark' => true,
                'font_family' => "'Plus Jakarta Sans', system-ui, sans-serif",
                'body_bg' => 'bg-slate-950 text-slate-100 selection:bg-' . $accent . '-500 selection:text-white',
                'header_bg' => 'bg-slate-900/90 border-b border-slate-800 backdrop-blur-md',
                'card_bg' => 'bg-slate-900 border border-slate-800 rounded-2xl',
                'card_highlight_bg' => 'bg-slate-900 border-2 border-' . $accent . '-500 rounded-2xl shadow-xl',
                'card_tag_bg' => 'bg-' . $accent . '-500/10 text-' . $accent . '-400 border border-' . $accent . '-500/20 font-mono uppercase',
                'btn_primary' => 'bg-' . $accent . '-600 hover:bg-' . $accent . '-700 text-white font-extrabold uppercase shadow-lg transition',
                'btn_secondary' => 'bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 font-bold uppercase transition',
                'badge_style' => 'bg-' . $accent . '-500/10 text-' . $accent . '-400 border border-' . $accent . '-500/20 uppercase font-bold',
                'text_primary' => 'text-white',
                'text_secondary' => 'text-slate-400',
                'accent_color' => $accent,
                'border_style' => 'border border-slate-800',
                'shadow_style' => 'shadow-lg',
                'css_variables' => $cssVars,
                'tailwind_v4' => $tailwindV4,
                'design_tokens' => $tokens,
            ];
        }

        return [
            'archetype' => 'clean_light',
            'name' => $tplName ?: 'Clean Modern Light',
            'is_dark' => false,
            'font_family' => "'Plus Jakarta Sans', system-ui, sans-serif",
            'body_bg' => 'bg-slate-50 text-slate-900 selection:bg-' . $accent . '-500 selection:text-white',
            'header_bg' => 'bg-white/90 border-b border-slate-200 backdrop-blur-md',
            'card_bg' => 'bg-white border border-slate-200 rounded-2xl shadow-sm',
            'card_highlight_bg' => 'bg-white border-2 border-' . $accent . '-500 rounded-2xl shadow-xl',
            'card_tag_bg' => 'bg-' . $accent . '-50 text-' . $accent . '-600 border border-' . $accent . '-200 font-mono uppercase',
            'btn_primary' => 'bg-' . $accent . '-600 hover:bg-' . $accent . '-700 text-white font-extrabold uppercase shadow-md transition',
            'btn_secondary' => 'bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 font-bold uppercase transition',
            'badge_style' => 'bg-' . $accent . '-50 text-' . $accent . '-600 border border-' . $accent . '-200 uppercase font-bold',
            'text_primary' => 'text-slate-900',
            'text_secondary' => 'text-slate-600',
            'accent_color' => $accent,
            'border_style' => 'border border-slate-200',
            'shadow_style' => 'shadow-sm',
            'css_variables' => $cssVars,
            'tailwind_v4' => $tailwindV4,
            'design_tokens' => $tokens,
        ];
    }

    public function generateCompleteScaffold(Project $project, string $stack, string $designSpec): array
    {
        $dir = $project->absolute_storage_path;
        $createdFiles = [];

        // 1. Ekstraksi Profil Bisnis dan Kebutuhan Fitur dari PRD
        $domain = $this->resolveProjectDomainData($project);

        // 2. Ekstraksi Estetika dari Design.md & Template Terpilih
        $theme = $this->resolveDesignThemeData($designSpec, $project->designTemplate);

        File::ensureDirectoryExists("{$dir}/public");
        File::ensureDirectoryExists("{$dir}/database");

        if ($stack === 'laravel') {
            $createdFiles = array_merge($createdFiles, $this->scaffoldLaravel($project, $dir, $domain, $theme));
        } elseif ($stack === 'nextjs') {
            $createdFiles = array_merge($createdFiles, $this->scaffoldNextJs($project, $dir, $domain, $theme));
        } else {
            $createdFiles = array_merge($createdFiles, $this->scaffoldViteJs($project, $dir, $domain, $theme));
        }

        return $createdFiles;
    }

    public function resolveProjectDomainData(Project $project): array
    {
        $name = $project->name;
        $desc = $project->description ?: '';
        $reqs = $project->requirements ?: '';
        $fullText = strtolower("{$name} {$desc} {$reqs}");

        $isPlaystore = str_contains($fullText, 'play store') || str_contains($fullText, 'playstore') || 
                       str_contains($fullText, 'upload aplikasi') || str_contains($fullText, 'publikasi aplikasi') || 
                       str_contains($fullText, 'apk') || str_contains($fullText, 'aab') || str_contains($fullText, 'google play');

        $isEcommerce = str_contains($fullText, 'toko') || str_contains($fullText, 'produk') || 
                       str_contains($fullText, 'jual') || str_contains($fullText, 'belanja') || 
                       str_contains($fullText, 'cart') || str_contains($fullText, 'keranjang');

        if ($isPlaystore) {
            return [
                'type' => 'playstore',
                'badge' => 'JASA PUBLIKASI RESMI GOOGLE PLAY STORE',
                'headline' => 'Jasa Publikasi & Upload Aplikasi ke Google Play Store',
                'subheadline' => 'Bantu developer indie, startup, UMKM, dan mahasiswa menerbitkan aplikasi Android ke Play Store cepat, aman, bergaransi 100% lolos review Google, tanpa perlu bayar biaya pendaftaran akun $25 sendiri.',
                'cta_text' => 'Order Jasa via WhatsApp',
                'features' => [
                    ['title' => 'Garansi Lolos Review 100%', 'desc' => 'Dukungan penuh tim ahli hingga aplikasi resmi aktif dan tayang di Google Play Store.'],
                    ['title' => 'Proses Cepat 1 - 3 Hari', 'desc' => 'Setup metadata, optimasi aset visual, dan upload berkas AAB/APK siap rilis.'],
                    ['title' => 'Hemat Biaya Akun $25', 'desc' => 'Gunakan akun developer terverifikasi kami tanpa wajib membayar $25 ke Google.'],
                    ['title' => 'Kepatuhan Policy Lengkap', 'desc' => 'Pemeriksaan kepatuhan privasi data, deklarasi target audiens, dan izin Android.'],
                ],
                'services' => [
                    ['title' => 'Upload Aplikasi Baru ke Play Store', 'tag' => 'UTAMA', 'desc' => 'Penerbitan perdana file AAB/APK lengkap dengan pengisian deskripsi, screenshot, dan rating konten.'],
                    ['title' => 'Pembuatan Akun Google Play Developer', 'tag' => 'KONSOL', 'desc' => 'Bimbingan pendaftaran konsol developer pribadi atau organisasi, verifikasi identitas, dan D-U-N-S.'],
                    ['title' => 'Update & Revisi Versi Aplikasi', 'tag' => 'MAINTENANCE', 'desc' => 'Rilis update berkala, bug fix, penambahan fitur, dan penyesuaian target SDK 34+ terbaru.'],
                    ['title' => 'Optimasi ASO (App Store Optimization)', 'tag' => 'SEO APP', 'desc' => 'Riset kata kunci judul aplikasi, penulisan deskripsi persuasif, dan desain icon memikat.'],
                    ['title' => 'Konsultasi Kebijakan (Policy Compliance)', 'tag' => 'AUDIT', 'desc' => 'Pemeriksaan keamanan data privasi, deklarasi Data Safety Form, dan penanganan isu penolakan Google.'],
                    ['title' => 'Monitoring & Pemeliharaan Pasca-Publish', 'tag' => 'SUPPORT', 'desc' => 'Pemantauan metrik crash rate, ANR, review ulasan pengguna, dan peringatan kepatuhan Google.'],
                ],
                'packages' => [
                    [
                        'id' => 1,
                        'name' => 'Paket Basic',
                        'price' => 150000,
                        'period' => 'per aplikasi',
                        'desc' => 'Pilihan tepat untuk developer indie atau tugas kuliah yang membutuhkan publikasi cepat.',
                        'is_popular' => false,
                        'features' => [
                            'Upload 1 file AAB/APK ke Play Store',
                            'Pengisian metadata dasar (Judul & Deskripsi)',
                            'Review kepatuhan kebijakan standar Google',
                            'Garansi revisi jika ada penolakan minor (1x)',
                            'Estimasi rilis 2-4 hari kerja',
                        ]
                    ],
                    [
                        'id' => 2,
                        'name' => 'Paket Standard',
                        'price' => 350000,
                        'period' => 'per aplikasi',
                        'desc' => 'Solusi terfavorit untuk aplikasi bisnis, UMKM, dan startup dengan bantuan visual ASO.',
                        'is_popular' => true,
                        'features' => [
                            'Semua fitur pada Paket Basic',
                            'Optimasi kata kunci ASO (Judul, Short & Long Description)',
                            'Bantuan generate Screenshot Mockup profesional (4 banner)',
                            'Pengisian lengkap formulir Data Safety & Rating Usia',
                            'Pendampingan setup Google Closed Testing 14 hari',
                            'Garansi revisi hingga lolos tayang (3x)',
                        ]
                    ],
                    [
                        'id' => 3,
                        'name' => 'Paket Premium VIP',
                        'price' => 750000,
                        'period' => 'per aplikasi',
                        'desc' => 'Layanan VIP menyeluruh untuk perusahaan & software house dengan jaminan tayang 100%.',
                        'is_popular' => false,
                        'features' => [
                            'Semua fitur pada Paket Standard',
                            'Audit mendalam kepatuhan target API 34+ & Source Code',
                            'Penyediaan 20 tester aktif untuk aturan 14 hari Google',
                            'Garansi uang kembali 100% jika aplikasi ditolak permanen',
                            'Konsultasi prioritas 24/7 via WhatsApp Dedicated Specialist',
                            'Dukungan update versi gratis 1x dalam 30 hari pertama',
                        ]
                    ]
                ],
                'steps' => [
                    ['step' => '1', 'title' => 'Kirim Berkas Aplikasi', 'desc' => 'Kirim file AAB/APK, ikon aplikasi, dan draft teks deskripsi kepada tim kami.'],
                    ['step' => '2', 'title' => 'Audit & Optimasi Policy', 'desc' => 'Tim kami memverifikasi izin SDK, keamanan data, dan kepatuhan aturan Google.'],
                    ['step' => '3', 'title' => 'Upload & Review Google', 'desc' => 'Aplikasi diunggah ke Google Play Console dan dipantau selama masa review.'],
                    ['step' => '4', 'title' => 'Aplikasi Live & Tayang', 'desc' => 'Aplikasi resmi terbit di Google Play Store dan link publik langsung dapat diunduh.'],
                ],
                'faq' => [
                    ['q' => 'Apakah saya harus punya akun Google Play Console sendiri?', 'a' => 'Tidak wajib. Kami menyediakan akun developer terverifikasi siap pakai, atau kami dapat membimbing pendaftaran di akun Anda sendiri.'],
                    ['q' => 'Berapa lama proses upload sampai aplikasi live?', 'a' => 'Pengerjaan berkas dari kami selesai dalam 1-2 hari. Waktu review resmi Google biasanya memakan waktu 2 hingga 7 hari kerja.'],
                    ['q' => 'Bagaimana jika aplikasi ditolak (rejected) oleh Google?', 'a' => 'Kami memberikan garansi revisi. Tim kami akan menganalisis alasan penolakan dan membantu perbaikan hingga aplikasi disetujui.'],
                    ['q' => 'Apakah source code dan keamanan aplikasi saya aman?', 'a' => 'Sangat aman. Kami menandatangani kesepakatan kerahasiaan data (NDA) dan tidak pernah menyalahgunakan kode sumber Anda.'],
                ]
            ];
        }

        // Default Profil Bisnis Modern Sesuai Nama Proyek
        return [
            'type' => 'business',
            'badge' => 'SOLUSI DIGITAL MODERN RESMI',
            'headline' => $name . ' — Solusi Inovatif Masa Depan',
            'subheadline' => $desc ?: 'Platform aplikasi terpadu yang dirancang untuk efisiensi bisnis, keandalan performa, dan kemudahan kolaborasi tim Anda.',
            'cta_text' => 'Hubungi Tim Kami',
            'features' => [
                ['title' => 'Performa Cepat & Responsif', 'desc' => 'Dibangun dengan arsitektur modern yang ringan dan ramah perangkat mobile.'],
                ['title' => 'Keamanan Data Tingkat Tinggi', 'desc' => 'Enkripsi data dan manajemen basis data SQLite yang stabil dan terisolasi.'],
                ['title' => 'Integrasi Layanan Tanpa Batas', 'desc' => 'Dukungan API eksternal dan webhook untuk otomatisasi alur kerja Anda.'],
                ['title' => 'Skalabilitas Siap Berkembang', 'desc' => 'Arsitektur modular siap dikembangkan seiring pertumbuhan skala pengguna.'],
            ],
            'services' => [
                ['title' => 'Layanan Konsultasi Solusi', 'tag' => 'STRATEGI', 'desc' => 'Analisis komprehensif alur kerja dan implementasi sistem yang tepat sasaran.'],
                ['title' => 'Manajemen Data Terintegrasi', 'tag' => 'DATABASE', 'desc' => 'Pengelolaan data transaksi, laporan periodik, dan sinkronisasi real-time.'],
                ['title' => 'Automasi Alur Operasional', 'tag' => 'OTOMASI', 'desc' => 'Mengurangi pekerjaan manual berulang dengan modul otomatisasi cerdas.'],
                ['title' => 'Monitoring & Analitik Dashboard', 'tag' => 'ANALITIK', 'desc' => 'Visualisasi performa kunci melalui panel dasbor yang intuitif.'],
                ['title' => 'Dukungan Pelanggan Prioritas', 'tag' => '24/7', 'desc' => 'Bantuan teknis dan pemeliharaan sistem secara berkala oleh tenaga ahli.'],
                ['title' => 'Integrasi API Multi-Platform', 'tag' => 'KONEKSI', 'desc' => 'Menghubungkan aplikasi dengan berbagai sistem pembayaran dan perpesanan.'],
            ],
            'packages' => [
                [
                    'id' => 1,
                    'name' => 'Paket Starter',
                    'price' => 199000,
                    'period' => 'bulan',
                    'desc' => 'Akses dasar ke seluruh fitur utama untuk rintisan usaha atau operasional mandiri.',
                    'is_popular' => false,
                    'features' => [
                        'Akses sistem penuh',
                        'Dukungan hingga 1.000 data aktif',
                        'Laporan ringkasan mingguan',
                        'Dukungan via email & chat',
                    ]
                ],
                [
                    'id' => 2,
                    'name' => 'Paket Profesional',
                    'price' => 499000,
                    'period' => 'bulan',
                    'desc' => 'Paling direkomendasikan untuk tim yang berkembang pesat dan membutuhkan kecepatan.',
                    'is_popular' => true,
                    'features' => [
                        'Semua fitur pada Paket Starter',
                        'Kapasitas data tanpa batasan kuota',
                        'Automasi alur kerja dan webhook',
                        'Integrasi multi-pengguna & hak akses',
                        'Dukungan prioritas WhatsApp 24/7',
                    ]
                ],
                [
                    'id' => 3,
                    'name' => 'Paket Enterprise',
                    'price' => 1299000,
                    'period' => 'bulan',
                    'desc' => 'Solusi khusus dengan server terisolasi, kustomisasi modul, dan pendampingan khusus.',
                    'is_popular' => false,
                    'features' => [
                        'Semua fitur pada Paket Profesional',
                        'Kustomisasi modul sesuai kebutuhan',
                        'Dedicated Account Manager khusus',
                        'SLA jaminan uptime 99.9%',
                        'Pelatihan implementasi untuk seluruh tim',
                    ]
                ]
            ],
            'steps' => [
                ['step' => '1', 'title' => 'Pendaftaran Akun', 'desc' => 'Mulai dengan membuat profil sistem dan mengonfigurasi kebutuhan operasional Anda.'],
                ['step' => '2', 'title' => 'Sinkronisasi Data', 'desc' => 'Masukkan atau impor data bisnis ke dalam basis data aman kami secara instan.'],
                ['step' => '3', 'title' => 'Kustomisasi Alur', 'desc' => 'Sesuaikan paket, alur notifikasi, dan aturan transaksi sesuai alur kerja Anda.'],
                ['step' => '4', 'title' => 'Siap Digunakan', 'desc' => 'Sistem aktif sepenuhnya dan siap melayani pelanggan Anda dengan performa optimal.'],
            ],
            'faq' => [
                ['q' => 'Bagaimana cara memulai menggunakan sistem ini?', 'a' => 'Cukup pilih paket yang sesuai kebutuhan Anda, dan sistem akan langsung aktif dan siap digunakan.'],
                ['q' => 'Apakah data saya dapat diekspor kapan saja?', 'a' => 'Ya, Anda memiliki kendali 100% atas data Anda dan dapat mengunduh arsip SQLite atau ZIP kapan pun.'],
                ['q' => 'Apakah tersedia bantuan jika ada kendala teknis?', 'a' => 'Tim teknis kami selalu siap membantu melalui kanal WhatsApp maupun chat interaktif di dalam aplikasi.'],
            ]
        ];
    }

    protected function buildSystemPrompt(Project $project, string $stack, string $designSpec): string
    {
        $universalSkills = AiSkillsPrompt::universalUiAndEngineeringSkills();

        return <<<PROMPT
Anda adalah Principal Full-Stack Software Engineer & UI/UX Architect AI di platform VibeCoder. Tugas utama Anda adalah merekayasa SELURUH lapisan aplikasi web (Frontend + Backend API + Basis Data SQLite + Halaman Pendukung PRD) secara LENGKAP, RESPONSIF, dan BERFUNGSI SEPENUHNYA menggunakan pemanggilan tool `write_file`.

STACK PILIHAN PENGGUNA: {$stack} (Pilihan: laravel, nextjs, vitejs)

ATURAN ARSITEKTUR & IMPLEMENTASI WAJIB:
1. WAJIB FULL-STACK LENGKAP: Jangan berhenti hanya dengan menulis 1 berkas! Pada generasi awal, Anda WAJIB menulis seluruh berkas inti:
   - `includes/db.php` (Koneksi PDO SQLite ke `__DIR__ . '/../database/database.sqlite'` + skema lengkap `CREATE TABLE IF NOT EXISTS` dan seeder data awal realistis sesuai topik PRD)
   - `public/api.php` (Backend JSON REST API untuk CRUD, pencarian/filter, pemesanan, kontak, atau autentikasi sesuai PRD menggunakan PDO prepared statements)
   - `public/index.php` atau `public/index.html` (Frontend penuh yang menampilkan SELURUH seksi PRD di dalam `<main>`)
   - Halaman tambahan jika disebut di PRD/navbar (misal `public/admin.php` bila PRD menyebut Panel Admin / Login Admin / Kelola Data)
   - Untuk `nextjs` / `vitejs`, sertakan juga `app/page.tsx` atau `src/App.jsx` dan `package.json`.
2. IMPLEMENTASI 100% DESKRIPSI & PRD: Baca setiap poin, seksi, halaman, dan fitur di Deskripsi maupun Dokumen PRD pengguna lalu wujudkan semuanya secara nyata di dalam `<main>` (dilarang keras hanya menulis navbar dan footer!).
3. KEPATUHAN DESIGN.MD KETAT: Ikuti palet warna, tipografi, border, radius, tombol, serta mode terang/gelap pada Design.md tanpa mengorbankan keterbacaan atau responsivitas.
4. KEAMANAN RUNTIME PHP 8.3 & SQLITE WAJIB:
   - DILARANG melakukan `require`/`require_once` ke berkas lokal yang belum Anda tulis dengan `write_file` (hanya `../includes/db.php` yang selalu tersedia).
   - Semua query SQLite wajib diawali `CREATE TABLE IF NOT EXISTS` dan dibungkus blok `try { ... } catch (\Throwable \$e) {}` agar tidak pernah memicu PDOException saat pertama kali dibuka.
   - Gunakan `if (session_status() === PHP_SESSION_NONE && !headers_sent()) { @session_start(); }`, jangan pernah memanggil `exit`/`die` di level atas `public/index.php`, dan selalu pakai null-coalescing (`?? ''`) untuk array/superglobal.
5. Gunakan Bahasa Indonesia yang bersih, profesional, dan DILARANG keras menggunakan emoji Unicode apa pun (gunakan inline SVG icon di semua tempat).

{$universalSkills}
PROMPT;
    }

    protected function buildUserPrompt(Project $project, string $stack, string $designSpec): string
    {
        $desc = trim((string) ($project->description ?: 'Aplikasi web interaktif modern.'));
        $reqs = trim((string) ($project->requirements ?: ''));
        $effectivePrd = $reqs !== '' ? mb_substr($reqs, 0, 65000, 'UTF-8') : 'Gunakan deskripsi utama untuk merancang seluruh seksi, fitur CRUD/interaktif, dan basis data aplikasi.';
        $primaryUiFile = in_array($stack, ['laravel', 'php'], true) ? 'public/index.php' : 'public/index.html';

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
Bangun aplikasi web FULL-STACK lengkap berkualitas produksi berdasarkan seluruh deskripsi dan PRD pengguna di bawah ini:
- Nama Aplikasi: {$project->name}
- Pilihan Stack: {$stack}

DESKRIPSI LENGKAP PENGGUNA (WAJIB DIPATUHI):
{$desc}

DOKUMEN PRD & SPESIFIKASI LENGKAP PENGGUNA (WAJIB DIWUJUDKAN 100%, JANGAN DILEWATI):
{$effectivePrd}
{$checklistText}
REFERENSI DESAIN (DESIGN.MD + UNIVERSAL AI SKILLS):
{$designSpec}

URUTAN EKSEKUSI TOOL WAJIB (PANGGIL `write_file` UNTUK SEMUA LAPISAN):
1. `includes/db.php` — Inisialisasi koneksi SQLite PDO + skema lengkap `CREATE TABLE IF NOT EXISTS` dan seeder data awal realistis sesuai {$project->name} & PRD.
2. `public/api.php` — Backend JSON API lengkap (GET list/detail, POST tambah/booking/order/kontak/auth, PUT/DELETE bila perlu) memakai PDO prepared statements.
3. `{$primaryUiFile}` — Halaman antarmuka lengkap responsif (Navbar responsif + drawer mobile, Hero penuh, seluruh seksi & fitur interaktif dari PRD di dalam `<main>`, formulir/filter terhubung ke backend/SQLite, testimoni/FAQ, CTA & Footer dengan `pb-24` jika ada tombol melayang). WAJIB pakai inline `<svg>` icon dan ZERO emoji Unicode!
{$adminInstruction}{$stackExtraInstruction}
Panggil tool `write_file` sekarang juga untuk membangun seluruh berkas di atas!
PROMPT;
    }

    protected function scaffoldLaravel(Project $project, string $dir, array $domain, array $theme): array
    {
        $createdFiles = [];
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        $slug = $project->subdomain;

        File::ensureDirectoryExists("{$dir}/app/Http/Controllers");
        File::ensureDirectoryExists("{$dir}/app/Models");
        File::ensureDirectoryExists("{$dir}/bootstrap");
        File::ensureDirectoryExists("{$dir}/config");
        File::ensureDirectoryExists("{$dir}/database/migrations");
        File::ensureDirectoryExists("{$dir}/database/seeders");
        File::ensureDirectoryExists("{$dir}/public");
        File::ensureDirectoryExists("{$dir}/resources/views/layouts");
        File::ensureDirectoryExists("{$dir}/routes");
        File::ensureDirectoryExists("{$dir}/includes");

        // 1. artisan
        $artisanCode = <<<'CODE'
#!/usr/bin/env php
<?php

define('LARAVEL_START', microtime(true));

// Register The Auto Loader
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$status = $kernel->handle(
    $input = new Symfony\Component\Console\Input\ArgvInput,
    new Symfony\Component\Console\Output\ConsoleOutput
);

$kernel->terminate($input, $status);

exit($status);
CODE;
        File::put("{$dir}/artisan", $artisanCode);
        $createdFiles[] = 'artisan';

        // 2. composer.json
        $composer = [
            'name' => "vibecoder/{$slug}",
            'type' => 'project',
            'description' => "Proyek {$appName} dibangun dengan Laravel 11 & SQLite",
            'require' => [
                'php' => '^8.2',
                'laravel/framework' => '^11.0',
            ],
            'autoload' => [
                'psr-4' => [
                    'App\\' => 'app/',
                    'Database\\Factories\\' => 'database/factories/',
                    'Database\\Seeders\\' => 'database/seeders/',
                ],
            ],
        ];
        File::put("{$dir}/composer.json", json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $createdFiles[] = 'composer.json';

        // 3. bootstrap/app.php
        $bootstrapApp = <<<'CODE'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
CODE;
        File::put("{$dir}/bootstrap/app.php", $bootstrapApp);
        $createdFiles[] = 'bootstrap/app.php';

        // 4. config/app.php & config/database.php
        $configApp = "<?php\n\nreturn [\n    'name' => env('APP_NAME', '{$appName}'),\n    'env' => env('APP_ENV', 'production'),\n    'debug' => (bool) env('APP_DEBUG', false),\n    'timezone' => 'Asia/Jakarta',\n    'locale' => 'id',\n];\n";
        File::put("{$dir}/config/app.php", $configApp);
        $createdFiles[] = 'config/app.php';

        $configDb = <<<'CODE'
<?php

return [
    'default' => env('DB_CONNECTION', 'sqlite'),
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],
    ],
];
CODE;
        File::put("{$dir}/config/database.php", $configDb);
        $createdFiles[] = 'config/database.php';

        // 5. database/database.sqlite
        $sqlitePath = "{$dir}/database/database.sqlite";
        if (File::exists($sqlitePath)) {
            File::delete($sqlitePath);
        }
        touch($sqlitePath);
        
        $pdo = new PDO("sqlite:{$sqlitePath}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Buat tabel packages
        $pdo->exec("CREATE TABLE IF NOT EXISTS packages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            price INTEGER NOT NULL,
            period TEXT NOT NULL,
            description TEXT,
            is_popular INTEGER DEFAULT 0,
            features TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Buat tabel services
        $pdo->exec("CREATE TABLE IF NOT EXISTS services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            tag TEXT,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Buat tabel inquiries / orders
        $pdo->exec("CREATE TABLE IF NOT EXISTS inquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_name TEXT NOT NULL,
            whatsapp TEXT NOT NULL,
            package_name TEXT,
            notes TEXT,
            status TEXT DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Seed data paket sesuai PRD
        $stmtPkg = $pdo->prepare("INSERT INTO packages (name, price, period, description, is_popular, features) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($domain['packages'] as $pkg) {
            $stmtPkg->execute([
                $pkg['name'],
                $pkg['price'],
                $pkg['period'],
                $pkg['desc'],
                $pkg['is_popular'] ? 1 : 0,
                json_encode($pkg['features']),
            ]);
        }

        // Seed data layanan sesuai PRD
        $stmtSvc = $pdo->prepare("INSERT INTO services (title, tag, description) VALUES (?, ?, ?)");
        foreach ($domain['services'] as $svc) {
            $stmtSvc->execute([
                $svc['title'],
                $svc['tag'],
                $svc['desc'],
            ]);
        }
        $createdFiles[] = 'database/database.sqlite';

        // 6. database/migrations/2026_01_01_000001_create_app_tables.php
        $migrationCode = <<<'CODE'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->string('period')->default('per aplikasi');
            $table->text('description')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->json('features')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('tag')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('whatsapp');
            $table->string('package_name')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('services');
        Schema::dropIfExists('packages');
    }
};
CODE;
        File::put("{$dir}/database/migrations/2026_01_01_000001_create_app_tables.php", $migrationCode);
        $createdFiles[] = 'database/migrations/2026_01_01_000001_create_app_tables.php';

        // 7. app/Models/Package.php, Service.php, Inquiry.php
        $packageModel = <<<'CODE'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'is_popular' => 'boolean',
    ];
}
CODE;
        File::put("{$dir}/app/Models/Package.php", $packageModel);
        $createdFiles[] = 'app/Models/Package.php';

        $serviceModel = <<<'CODE'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $guarded = ['id'];
}
CODE;
        File::put("{$dir}/app/Models/Service.php", $serviceModel);
        $createdFiles[] = 'app/Models/Service.php';

        $inquiryModel = <<<'CODE'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = ['id'];
}
CODE;
        File::put("{$dir}/app/Models/Inquiry.php", $inquiryModel);
        $createdFiles[] = 'app/Models/Inquiry.php';

        // 8. app/Http/Controllers/HomeController.php
        $homeController = <<<'CODE'
<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Service;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $packages = Package::all();
        $services = Service::all();
        return view('home', compact('packages', 'services'));
    }
}
CODE;
        File::put("{$dir}/app/Http/Controllers/HomeController.php", $homeController);
        $createdFiles[] = 'app/Http/Controllers/HomeController.php';

        // 9. routes/web.php
        $routes = <<<'CODE'
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index'])->name('home');
CODE;
        File::put("{$dir}/routes/web.php", $routes);
        $createdFiles[] = 'routes/web.php';

        // 10. includes/db.php (Helper PDO langsung untuk preview)
        $includesDb = <<<'CODE'
<?php
$sqliteDbPath = __DIR__ . '/../database/database.sqlite';
try {
    $pdo = new PDO("sqlite:" . $sqliteDbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    $pdo = null;
}
CODE;
        File::put("{$dir}/includes/db.php", $includesDb);
        $createdFiles[] = 'includes/db.php';

        // 11. resources/views/home.blade.php & public/index.php
        $htmlHome = $this->renderHtmlHome($project, $domain, $theme);

        File::put("{$dir}/resources/views/home.blade.php", $htmlHome);
        $createdFiles[] = 'resources/views/home.blade.php';

        $previewIndex = "<?php\nrequire_once __DIR__ . '/../includes/db.php';\n" .
                        "\$pdo = \$pdo ?? (\$GLOBALS['pdo'] ?? null);\n" .
                        "\$packages = [];\n\$services = [];\n" .
                        "if (\$pdo) {\n" .
                        "    \$packages = \$pdo->query('SELECT * FROM packages')->fetchAll(PDO::FETCH_ASSOC);\n" .
                        "    foreach (\$packages as &\$pkg) { \$pkg['features'] = json_decode(\$pkg['features'], true) ?? []; }\n" .
                        "    \$services = \$pdo->query('SELECT * FROM services')->fetchAll(PDO::FETCH_ASSOC);\n" .
                        "}\n?>\n" . $htmlHome;

        File::put("{$dir}/public/index.php", $previewIndex);
        $createdFiles[] = 'public/index.php';

        // 12. .env & .env.example
        $env = "APP_NAME=\"{$appName}\"\nAPP_ENV=local\nAPP_KEY=base64:randomkey\nAPP_DEBUG=true\nDB_CONNECTION=sqlite\n";
        File::put("{$dir}/.env", $env);
        File::put("{$dir}/.env.example", $env);
        $createdFiles[] = '.env';
        $createdFiles[] = '.env.example';

        // 13. README.md
        $readme = "# {$appName}\n> Aplikasi Web Resmi Dibangun dengan Arsitektur Laravel 11 MVC & Basis Data SQLite\n\nTemplate Desain: {$theme['name']}\n";
        File::put("{$dir}/README.md", $readme);
        $createdFiles[] = 'README.md';

        return $createdFiles;
    }

    protected function scaffoldNextJs(Project $project, string $dir, array $domain, array $theme): array
    {
        $createdFiles = [];
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        $slug = $project->subdomain;

        File::ensureDirectoryExists("{$dir}/app");
        File::ensureDirectoryExists("{$dir}/components");
        File::ensureDirectoryExists("{$dir}/public");

        $package = [
            'name' => $slug,
            'version' => '0.1.0',
            'private' => true,
            'scripts' => [
                'dev' => 'next dev',
                'build' => 'next build',
                'start' => 'next start',
            ],
            'dependencies' => [
                'next' => '14.2.15',
                'react' => '^18.3.0',
                'react-dom' => '^18.3.0',
                'lucide-react' => '^0.453.0',
                'clsx' => '^2.1.1',
            ],
            'devDependencies' => [
                'typescript' => '^5',
                '@types/node' => '^20',
                '@types/react' => '^18',
                '@types/react-dom' => '^18',
                'postcss' => '^8',
                'tailwindcss' => '^3.4.1',
            ],
        ];
        File::put("{$dir}/package.json", json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $createdFiles[] = 'package.json';

        $tsconfig = [
            'compilerOptions' => [
                'target' => 'es5',
                'lib' => ['dom', 'dom.iterable', 'esnext'],
                'allowJs' => true,
                'skipLibCheck' => true,
                'strict' => true,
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
        ];
        File::put("{$dir}/tsconfig.json", json_encode($tsconfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $createdFiles[] = 'tsconfig.json';

        $tailwindConfig = "/** @type {import('tailwindcss').Config} */\nmodule.exports = {\n  content: ['./app/**/*.{js,ts,jsx,tsx,mdx}', './components/**/*.{js,ts,jsx,tsx,mdx}'],\n  theme: { extend: {} },\n  plugins: [],\n};\n";
        File::put("{$dir}/tailwind.config.js", $tailwindConfig);
        $createdFiles[] = 'tailwind.config.js';

        $nextConfig = "/** @type {import('next').NextConfig} */\nconst nextConfig = {};\nmodule.exports = nextConfig;\n";
        File::put("{$dir}/next.config.js", $nextConfig);
        $createdFiles[] = 'next.config.js';

        $appLayout = "import './globals.css';\n\nexport const metadata = {\n  title: '{$appName}',\n  description: '{$domain['headline']}',\n};\n\nexport default function RootLayout({ children }: { children: React.ReactNode }) {\n  return (\n    <html lang=\"id\">\n      <body>{children}</body>\n    </html>\n  );\n}\n";
        File::put("{$dir}/app/layout.tsx", $appLayout);
        $createdFiles[] = 'app/layout.tsx';

        $globalsCss = "@tailwind base;\n@tailwind components;\n@tailwind utilities;\n";
        if (!empty($theme['css_variables'])) {
            $globalsCss .= "\n:root {\n" . $theme['css_variables'] . "\n}\n";
        }
        if (!empty($theme['tailwind_v4'])) {
            $globalsCss .= "\n" . $theme['tailwind_v4'] . "\n";
        }
        File::put("{$dir}/app/globals.css", $globalsCss);
        $createdFiles[] = 'app/globals.css';

        $appPage = $this->renderNextJsPage($project, $domain, $theme);
        File::put("{$dir}/app/page.tsx", $appPage);
        $createdFiles[] = 'app/page.tsx';

        $previewHtml = $this->renderHtmlHome($project, $domain, $theme);
        File::put("{$dir}/public/index.html", $previewHtml);
        $createdFiles[] = 'public/index.html';

        $readme = "# {$appName}\n> Next.js 14 App Router Project\n\nJalankan `npm install` lalu `npm run dev`.\n";
        File::put("{$dir}/README.md", $readme);
        $createdFiles[] = 'README.md';

        return $createdFiles;
    }

    protected function scaffoldViteJs(Project $project, string $dir, array $domain, array $theme): array
    {
        $createdFiles = [];
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        $slug = $project->subdomain;

        File::ensureDirectoryExists("{$dir}/src/components");
        File::ensureDirectoryExists("{$dir}/public");

        $package = [
            'name' => $slug,
            'private' => true,
            'version' => '1.0.0',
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
                'vite' => '^5.4.8',
                'tailwindcss' => '^3.4.13',
                'autoprefixer' => '^10.4.20',
                'postcss' => '^8.4.47',
            ],
        ];
        File::put("{$dir}/package.json", json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $createdFiles[] = 'package.json';

        $viteConfig = "import { defineConfig } from 'vite';\nimport react from '@vitejs/plugin-react';\n\nexport default defineConfig({\n  plugins: [react()],\n});\n";
        File::put("{$dir}/vite.config.js", $viteConfig);
        $createdFiles[] = 'vite.config.js';

        $entryHtml = "<!doctype html>\n<html lang=\"id\">\n  <head>\n    <meta charset=\"UTF-8\" />\n    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\" />\n    <title>{$appName}</title>\n  </head>\n  <body>\n    <div id=\"root\"></div>\n    <script type=\"module\" src=\"/src/main.jsx\"></script>\n  </body>\n</html>\n";
        File::put("{$dir}/index.html", $entryHtml);
        $createdFiles[] = 'index.html';

        $mainJsx = "import React from 'react';\nimport ReactDOM from 'react-dom/client';\nimport App from './App.jsx';\nimport './index.css';\n\nReactDOM.createRoot(document.getElementById('root')).render(\n  <React.StrictMode>\n    <App />\n  </React.StrictMode>,\n);\n";
        File::put("{$dir}/src/main.jsx", $mainJsx);
        $viteCss = "@tailwind base;\n@tailwind components;\n@tailwind utilities;\n";
        if (!empty($theme['css_variables'])) {
            $viteCss .= "\n:root {\n" . $theme['css_variables'] . "\n}\n";
        }
        if (!empty($theme['tailwind_v4'])) {
            $viteCss .= "\n" . $theme['tailwind_v4'] . "\n";
        }
        File::put("{$dir}/src/index.css", $viteCss);
        $createdFiles[] = 'src/main.jsx';
        $createdFiles[] = 'src/index.css';

        $appJsx = $this->renderReactAppJsx($project, $domain, $theme);
        File::put("{$dir}/src/App.jsx", $appJsx);
        $createdFiles[] = 'src/App.jsx';

        $previewHtml = $this->renderHtmlHome($project, $domain, $theme);
        File::put("{$dir}/public/index.html", $previewHtml);
        $createdFiles[] = 'public/index.html';

        $readme = "# {$appName}\n> Vite React SPA Project\n\nJalankan `npm install` lalu `npm run dev`.\n";
        File::put("{$dir}/README.md", $readme);
        $createdFiles[] = 'README.md';

        return $createdFiles;
    }

    /**
     * Menghasilkan antarmuka HTML/Tailwind lengkap yang mencakup 100% PRD dan Design.md
     */
    public function renderHtmlHome(Project $project, array $domain, array $theme): string
    {
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        $headline = htmlspecialchars($domain['headline'], ENT_QUOTES, 'UTF-8');
        $subheadline = htmlspecialchars($domain['subheadline'], ENT_QUOTES, 'UTF-8');
        $badge = htmlspecialchars($domain['badge'], ENT_QUOTES, 'UTF-8');
        $appInitial = strtoupper(substr($project->name, 0, 1));

        $archetype = $theme['archetype'] ?? 'slush';
        $isSlush = ($archetype === 'slush');
        $isOryzo = ($archetype === 'oryzo');

        $cssBlock = '';
        if (!empty($theme['css_variables'])) {
            $cssBlock .= ":root {\n" . $theme['css_variables'] . "\n}\n";
        }
        if (!empty($theme['tailwind_v4'])) {
            $cssBlock .= $theme['tailwind_v4'] . "\n";
        }
        $fontFam = $theme['font_family'] ?? "'Plus Jakarta Sans', sans-serif";
        $styleTag = "<style>html { scroll-behavior: smooth; } body { font-family: {$fontFam}; } {$cssBlock}</style>";

        // Paket Harga HTML
        $packagesHtml = '';
        foreach ($domain['packages'] as $pkg) {
            $formattedPrice = number_format($pkg['price'], 0, ',', '.');
            $waMessage = urlencode("Halo {$appName}, saya ingin memesan {$pkg['name']} untuk publikasi aplikasi saya. Mohon informasi detailnya.");

            if ($isSlush) {
                // Slush Sticker Theme
                if ($pkg['is_popular']) {
                    $cardStyle = 'relative bg-[#dceeff] border-[3px] border-black rounded-[32px] p-7 sm:p-8 shadow-[10px_10px_0px_#000000] flex flex-col justify-between scale-105 z-10 transition';
                    $popBadge = '<span class="absolute -top-4 left-1/2 -translate-x-1/2 bg-[#ffd731] border-2 border-black text-black text-[11px] font-black uppercase px-4 py-1.5 rounded-full shadow-[3px_3px_0px_#000000] tracking-wider">PALING DIMINATI</span>';
                    $btnClass = 'w-full py-4 px-4 rounded-full bg-[#4da2ff] hover:bg-[#388de6] border-2 border-black text-black font-black text-xs uppercase tracking-wider shadow-[4px_4px_0px_#000000] transition';
                    $tagBadge = '<span class="px-3 py-1 bg-[#ffd731] border-2 border-black rounded-full text-[10px] font-black uppercase shadow-[2px_2px_0px_#000000]">TERFAVORIT</span>';
                } elseif ($pkg['price'] > 500000) {
                    $cardStyle = 'relative bg-[#f5e8ff] border-2 border-black rounded-[28px] p-6 sm:p-8 flex flex-col justify-between shadow-[6px_6px_0px_#000000] hover:translate-x-[-2px] hover:translate-y-[-2px] transition';
                    $popBadge = '';
                    $btnClass = 'w-full py-3.5 px-4 rounded-full bg-[#5c4ade] hover:bg-[#4d3ecc] border-2 border-black text-white font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_#000000] transition';
                    $tagBadge = '<span class="px-3 py-1 bg-[#e9ccff] border-2 border-black rounded-full text-[10px] font-black uppercase shadow-[2px_2px_0px_#000000]">VIP TAYANG</span>';
                } else {
                    $cardStyle = 'relative bg-white border-2 border-black rounded-[28px] p-6 sm:p-8 flex flex-col justify-between shadow-[6px_6px_0px_#000000] hover:translate-x-[-2px] hover:translate-y-[-2px] transition';
                    $popBadge = '';
                    $btnClass = 'w-full py-3.5 px-4 rounded-full bg-white hover:bg-black hover:text-white border-2 border-black text-black font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_#000000] transition';
                    $tagBadge = '<span class="px-3 py-1 bg-[#55db9c] border-2 border-black rounded-full text-[10px] font-black uppercase shadow-[2px_2px_0px_#000000]">STARTER</span>';
                }

                $featuresList = '';
                foreach ($pkg['features'] as $feat) {
                    $featuresList .= '<li class="flex items-center space-x-2 text-xs text-black font-medium"><span class="w-4 h-4 rounded-full bg-[#55db9c] border border-black flex items-center justify-center text-[10px] font-black flex-shrink-0">✓</span><span>' . htmlspecialchars($feat) . '</span></li>';
                }

                $packagesHtml .= <<<HTML
                <div class="{$cardStyle}">
                    {$popBadge}
                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="text-2xl font-black text-black">{$pkg['name']}</h3>
                            {$tagBadge}
                        </div>
                        <p class="text-xs text-black/80 mt-2 leading-relaxed">{$pkg['desc']}</p>
                        <div class="my-6">
                            <span class="text-xs font-bold text-black/70">Rp</span>
                            <span class="text-4xl font-black text-black font-mono">{$formattedPrice}</span>
                            <span class="text-xs text-black/70">/{$pkg['period']}</span>
                        </div>
                        <ul class="space-y-3 pt-6 border-t-2 border-black/20">
                            {$featuresList}
                        </ul>
                    </div>
                    <div class="mt-8">
                        <a href="https://wa.me/6281234567890?text={$waMessage}" target="_blank" class="{$btnClass} inline-flex items-center justify-center space-x-2">
                            <span>Pesan Paket Ini</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
HTML;
            } elseif ($isOryzo) {
                // ORYZO Luxury Minimal Darkroom Theme
                $borderClass = $pkg['is_popular'] ? 'border border-[#dc5000] bg-[#21160e] shadow-2xl' : 'border border-[#40372e] bg-[#18110b] hover:border-[#6c5f51]';
                $popBadge = $pkg['is_popular'] ? '<span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-[#dc5000] text-white text-[9px] font-mono tracking-widest uppercase px-3 py-1 rounded-full">POPULER</span>' : '';
                $btnClass = $pkg['is_popular'] ? 'bg-[#dc5000] hover:bg-[#b84300] text-white' : 'bg-[#382416] hover:bg-[#4c3220] text-[#ffedd7]';

                $featuresList = '';
                foreach ($pkg['features'] as $feat) {
                    $featuresList .= '<li class="flex items-center space-x-2 text-xs text-[#ffedd7]/70 font-light"><span class="text-[#dc5000]">•</span><span>' . htmlspecialchars($feat) . '</span></li>';
                }

                $packagesHtml .= <<<HTML
                <div class="relative rounded-2xl p-6 sm:p-8 flex flex-col justify-between {$borderClass} transition duration-300">
                    {$popBadge}
                    <div>
                        <h3 class="text-lg font-medium uppercase tracking-wider text-[#ffedd7]">{$pkg['name']}</h3>
                        <p class="text-xs text-[#ffedd7]/60 mt-1.5 leading-relaxed font-light">{$pkg['desc']}</p>
                        <div class="my-6">
                            <span class="text-xs text-[#ffedd7]/50">Rp</span>
                            <span class="text-3xl font-medium text-[#ffedd7] font-mono">{$formattedPrice}</span>
                            <span class="text-xs text-[#ffedd7]/50">/{$pkg['period']}</span>
                        </div>
                        <ul class="space-y-3 pt-6 border-t border-[#40372e]">
                            {$featuresList}
                        </ul>
                    </div>
                    <div class="mt-8">
                        <a href="https://wa.me/6281234567890?text={$waMessage}" target="_blank" class="w-full inline-flex items-center justify-center py-3 px-4 rounded-full text-xs font-medium uppercase tracking-widest border border-[#40372e] {$btnClass} transition">
                            <span>Pilih Paket</span>
                        </a>
                    </div>
                </div>
HTML;
            } else {
                // Clean Generic
                $cardBg = $theme['card_bg'];
                $popBadge = $pkg['is_popular'] ? '<span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-blue-600 text-white text-[10px] font-black uppercase px-3 py-1 rounded-full shadow-md">POPULER</span>' : '';
                $featuresList = '';
                foreach ($pkg['features'] as $feat) {
                    $featuresList .= '<li class="flex items-center space-x-2 text-xs ' . $theme['text_secondary'] . '"><span>✓</span><span>' . htmlspecialchars($feat) . '</span></li>';
                }

                $packagesHtml .= <<<HTML
                <div class="relative {$cardBg} p-6 sm:p-8 flex flex-col justify-between">
                    {$popBadge}
                    <div>
                        <h3 class="text-xl font-bold {$theme['text_primary']}">{$pkg['name']}</h3>
                        <p class="text-xs {$theme['text_secondary']} mt-1.5">{$pkg['desc']}</p>
                        <div class="my-6">
                            <span class="text-xs">Rp</span>
                            <span class="text-3xl font-black font-mono">{$formattedPrice}</span>
                            <span class="text-xs">/{$pkg['period']}</span>
                        </div>
                        <ul class="space-y-3 pt-6 border-t border-slate-200/40">{$featuresList}</ul>
                    </div>
                    <div class="mt-8">
                        <a href="https://wa.me/6281234567890?text={$waMessage}" target="_blank" class="w-full inline-flex items-center justify-center py-3 px-4 rounded-xl text-xs font-bold {$theme['btn_primary']}">
                            <span>Pesan Paket</span>
                        </a>
                    </div>
                </div>
HTML;
            }
        }

        // 4 Keunggulan Utama
        $featuresHtml = '';
        $stickerColors = ['bg-[#dceeff]', 'bg-[#e9ccff]', 'bg-[#d1fae5]', 'bg-[#fef3c7]'];
        foreach ($domain['features'] as $idx => $f) {
            if ($isSlush) {
                $bgC = $stickerColors[$idx % count($stickerColors)];
                $rot = ($idx % 2 === 0) ? 'rotate-[-1deg]' : 'rotate-[1deg]';
                $featuresHtml .= <<<HTML
                <div class="{$bgC} border-2 border-black rounded-[24px] p-5 shadow-[4px_4px_0px_#000000] {$rot} text-left space-y-1.5 transition hover:scale-105">
                    <h4 class="font-black text-sm text-black">{$f['title']}</h4>
                    <p class="text-[11px] text-black/80 font-medium leading-relaxed">{$f['desc']}</p>
                </div>
HTML;
            } elseif ($isOryzo) {
                $featuresHtml .= <<<HTML
                <div class="bg-[#18110b] border border-[#40372e] rounded-xl p-5 text-left space-y-2">
                    <h4 class="font-medium text-xs tracking-wider uppercase text-[#ffedd7]">{$f['title']}</h4>
                    <p class="text-[11px] text-[#ffedd7]/60 font-light leading-relaxed">{$f['desc']}</p>
                </div>
HTML;
            } else {
                $featuresHtml .= <<<HTML
                <div class="{$theme['card_bg']} p-4 text-left space-y-1">
                    <h4 class="font-bold text-xs {$theme['text_primary']}">{$f['title']}</h4>
                    <p class="text-[11px] {$theme['text_secondary']}">{$f['desc']}</p>
                </div>
HTML;
            }
        }

        // Daftar Layanan
        $servicesHtml = '';
        $serviceWash = ['bg-white', 'bg-[#f5f9ff]', 'bg-[#fdfaff]', 'bg-white', 'bg-[#fff8f0]', 'bg-[#f5f9ff]'];
        $tagBgs = ['bg-[#dceeff]', 'bg-[#55db9c]', 'bg-[#e9ccff]', 'bg-[#ffd731]', 'bg-[#fb4903] text-white', 'bg-[#4da2ff]'];
        foreach ($domain['services'] as $idx => $svc) {
            if ($isSlush) {
                $wash = $serviceWash[$idx % count($serviceWash)];
                $tagBg = $tagBgs[$idx % count($tagBgs)];
                $servicesHtml .= <<<HTML
                <div class="{$wash} border-2 border-black rounded-[24px] p-6 shadow-[5px_5px_0px_#000000] space-y-3 transition hover:translate-x-[-2px] hover:translate-y-[-2px]">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase px-3 py-1 rounded-full border border-black shadow-[2px_2px_0px_#000000] {$tagBg}">
                            {$svc['tag']}
                        </span>
                        <span class="w-3 h-3 rounded-full bg-black"></span>
                    </div>
                    <h4 class="font-black text-base text-black">{$svc['title']}</h4>
                    <p class="text-xs text-black/80 font-medium leading-relaxed">{$svc['desc']}</p>
                </div>
HTML;
            } elseif ($isOryzo) {
                $servicesHtml .= <<<HTML
                <div class="bg-[#18110b] border border-[#40372e] rounded-2xl p-6 space-y-3 hover:border-[#6c5f51] transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[9px] font-mono tracking-widest uppercase px-2.5 py-0.5 rounded-full border border-[#40372e] text-[#dc5000]">
                            {$svc['tag']}
                        </span>
                    </div>
                    <h4 class="font-medium text-sm tracking-wide uppercase text-[#ffedd7]">{$svc['title']}</h4>
                    <p class="text-xs text-[#ffedd7]/60 font-light leading-relaxed">{$svc['desc']}</p>
                </div>
HTML;
            } else {
                $servicesHtml .= <<<HTML
                <div class="{$theme['card_bg']} p-6 space-y-3">
                    <span class="text-[10px] font-bold font-mono uppercase px-2.5 py-0.5 rounded-full {$theme['card_tag_bg']}">{$svc['tag']}</span>
                    <h4 class="font-bold text-base {$theme['text_primary']}">{$svc['title']}</h4>
                    <p class="text-xs leading-relaxed {$theme['text_secondary']}">{$svc['desc']}</p>
                </div>
HTML;
            }
        }

        // Langkah Cara Kerja
        $stepsHtml = '';
        foreach ($domain['steps'] as $st) {
            if ($isSlush) {
                $stepsHtml .= <<<HTML
                <div class="bg-white border-2 border-black rounded-[24px] p-6 shadow-[5px_5px_0px_#000000] text-center space-y-3 relative hover:scale-105 transition">
                    <div class="w-12 h-12 rounded-full bg-[#ffd731] border-2 border-black text-black flex items-center justify-center font-black text-base mx-auto shadow-[3px_3px_0px_#000000]">
                        {$st['step']}
                    </div>
                    <h4 class="font-black text-sm text-black">{$st['title']}</h4>
                    <p class="text-xs text-black/80 font-medium leading-relaxed">{$st['desc']}</p>
                </div>
HTML;
            } elseif ($isOryzo) {
                $stepsHtml .= <<<HTML
                <div class="bg-[#18110b] border border-[#40372e] rounded-2xl p-6 text-center space-y-3">
                    <div class="w-10 h-10 rounded-full bg-[#382416] border border-[#40372e] text-[#dc5000] flex items-center justify-center font-mono font-bold text-sm mx-auto">
                        {$st['step']}
                    </div>
                    <h4 class="font-medium text-xs tracking-wider uppercase text-[#ffedd7]">{$st['title']}</h4>
                    <p class="text-xs text-[#ffedd7]/60 font-light leading-relaxed">{$st['desc']}</p>
                </div>
HTML;
            } else {
                $stepsHtml .= <<<HTML
                <div class="{$theme['card_bg']} p-6 text-center space-y-3">
                    <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-black text-sm mx-auto">{$st['step']}</div>
                    <h4 class="font-bold text-sm {$theme['text_primary']}">{$st['title']}</h4>
                    <p class="text-xs {$theme['text_secondary']}">{$st['desc']}</p>
                </div>
HTML;
            }
        }

        // FAQ
        $faqHtml = '';
        foreach ($domain['faq'] as $idx => $f) {
            if ($isSlush) {
                $faqHtml .= <<<HTML
                <div class="bg-white border-2 border-black rounded-[20px] p-6 shadow-[4px_4px_0px_#000000] space-y-2">
                    <h5 class="font-black text-sm text-black flex items-center space-x-2">
                        <span class="bg-[#55db9c] border border-black px-2.5 py-0.5 rounded-full text-xs font-black shadow-[1px_1px_0px_#000000]">Q</span>
                        <span>{$f['q']}</span>
                    </h5>
                    <p class="text-xs text-black/80 pl-8 font-medium leading-relaxed">{$f['a']}</p>
                </div>
HTML;
            } elseif ($isOryzo) {
                $faqHtml .= <<<HTML
                <div class="bg-[#18110b] border border-[#40372e] rounded-xl p-5 space-y-2">
                    <h5 class="font-medium text-xs tracking-wide uppercase text-[#ffedd7] flex items-center space-x-2">
                        <span class="text-[#dc5000] font-mono">Q:</span>
                        <span>{$f['q']}</span>
                    </h5>
                    <p class="text-xs text-[#ffedd7]/60 pl-5 font-light leading-relaxed">{$f['a']}</p>
                </div>
HTML;
            } else {
                $faqHtml .= <<<HTML
                <div class="{$theme['card_bg']} p-5 space-y-2">
                    <h5 class="font-bold text-sm {$theme['text_primary']}">Q: {$f['q']}</h5>
                    <p class="text-xs {$theme['text_secondary']} pl-5">{$f['a']}</p>
                </div>
HTML;
            }
        }

        if ($isSlush) {
            // Render Slush Sticker Layout
            return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$appName} | {$headline}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    {$styleTag}
</head>
<body class="bg-[#f0f7ff] text-[#000000] selection:bg-[#ffd731] selection:text-black antialiased">

    <!-- Top Floating Sticker Navigation -->
    <div class="max-w-6xl mx-auto px-6 pt-6">
        <header class="bg-white/95 border-2 border-black rounded-full shadow-[4px_4px_0px_#000000] px-6 h-18 py-3 flex items-center justify-between sticky top-4 z-40 backdrop-blur-md">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-[#4da2ff] border-2 border-black shadow-[2px_2px_0px_#000000] text-black font-black flex items-center justify-center text-lg">
                    {$appInitial}
                </div>
                <div>
                    <h1 class="font-black text-black text-base tracking-tight leading-none">{$appName}</h1>
                    <span class="text-[9px] bg-[#55db9c] border border-black px-2 py-0.5 rounded-full text-black font-mono font-bold tracking-wider uppercase shadow-[1px_1px_0px_#000000]">
                        SLUSH STICKER UNIVERSE
                    </span>
                </div>
            </div>

            <nav class="hidden md:flex items-center space-x-6 text-xs font-black uppercase tracking-wider text-black">
                <a href="#layanan" class="hover:text-[#4da2ff] transition">Layanan</a>
                <a href="#paket" class="hover:text-[#4da2ff] transition">Paket Harga</a>
                <a href="#cara-kerja" class="hover:text-[#4da2ff] transition">Cara Kerja</a>
                <a href="#faq" class="hover:text-[#4da2ff] transition">FAQ</a>
            </nav>

            <a href="https://wa.me/6281234567890?text=Halo%20{$appName},%20saya%20ingin%20konsultasi%20layanan" target="_blank" class="px-5 py-2.5 rounded-full text-xs font-black uppercase tracking-wider bg-[#000000] text-white hover:bg-[#4da2ff] hover:text-black border-2 border-black transition shadow-[3px_3px_0px_#4da2ff] flex items-center space-x-1.5">
                <span>Konsultasi WA</span>
                <span>⚡</span>
            </a>
        </header>
    </div>

    <!-- Hero Section Sesuai PRD & Template Slush -->
    <section class="max-w-6xl mx-auto px-6 pt-16 pb-12 text-center space-y-6">
        <div class="inline-flex items-center space-x-2 px-4 py-1.5 rounded-full bg-[#ffd731] border-2 border-black text-black font-black text-xs uppercase tracking-wider shadow-[3px_3px_0px_#000000] rotate-[-1deg]">
            <span>✨</span>
            <span>{$badge}</span>
        </div>

        <h2 class="text-4xl sm:text-6xl font-black text-black tracking-tight leading-[0.98] max-w-4xl mx-auto">
            {$headline}
        </h2>

        <p class="text-sm sm:text-base text-black/85 font-medium max-w-2xl mx-auto leading-relaxed">
            {$subheadline}
        </p>

        <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="#paket" class="w-full sm:w-auto px-8 py-4 rounded-full bg-[#4da2ff] hover:bg-[#388de6] border-2 border-black text-black font-black text-xs uppercase tracking-wider shadow-[5px_5px_0px_#000000] hover:translate-x-[-2px] hover:translate-y-[-2px] transition">
                Lihat Pilihan Paket & Harga
            </a>
            <a href="#cara-kerja" class="w-full sm:w-auto px-6 py-4 rounded-full bg-white hover:bg-[#e9e9e9] border-2 border-black text-black font-black text-xs uppercase tracking-wider shadow-[5px_5px_0px_#000000] transition">
                Alur Cara Kerja Kami
            </a>
        </div>

        <!-- 4 Keunggulan Utama Stiker -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-12">
            {$featuresHtml}
        </div>
    </section>

    <!-- Seksi Layanan Sesuai PRD -->
    <section id="layanan" class="max-w-6xl mx-auto px-6 py-16 space-y-8 border-t-2 border-black/10">
        <div class="text-center space-y-2">
            <span class="px-3 py-1 bg-[#e9ccff] border-2 border-black rounded-full text-[10px] font-black uppercase shadow-[2px_2px_0px_#000000]">LAYANAN UNGGULAN</span>
            <h3 class="text-3xl sm:text-4xl font-black text-black tracking-tight">Cakupan Layanan Profesional</h3>
            <p class="text-xs sm:text-sm text-black/70 font-medium">Seluruh aspek teknis dan administratif penerbitan aplikasi kami tangani tuntas.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {$servicesHtml}
        </div>
    </section>

    <!-- Seksi Paket Harga Sesuai PRD -->
    <section id="paket" class="max-w-6xl mx-auto px-6 py-16 space-y-8 border-t-2 border-black/10">
        <div class="text-center space-y-2">
            <span class="px-3 py-1 bg-[#ffd731] border-2 border-black rounded-full text-[10px] font-black uppercase shadow-[2px_2px_0px_#000000]">TRANSPARAN & RESMI</span>
            <h3 class="text-3xl sm:text-4xl font-black text-black tracking-tight">Pilihan Paket Harga Layanan</h3>
            <p class="text-xs sm:text-sm text-black/70 font-medium">Garansi uang kembali dan revisi hingga aplikasi disetujui Google Play Store.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch pt-4">
            {$packagesHtml}
        </div>
    </section>

    <!-- Seksi Cara Kerja -->
    <section id="cara-kerja" class="max-w-6xl mx-auto px-6 py-16 space-y-8 border-t-2 border-black/10">
        <div class="text-center space-y-2">
            <h3 class="text-3xl font-black text-black tracking-tight">Alur Pengerjaan Praktis</h3>
            <p class="text-xs sm:text-sm text-black/70 font-medium">Hanya 4 langkah mudah dari berkas di laptop hingga live di Play Store.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
            {$stepsHtml}
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="max-w-4xl mx-auto px-6 py-16 space-y-6 border-t-2 border-black/10">
        <div class="text-center space-y-2">
            <h3 class="text-3xl font-black text-black tracking-tight">Pertanyaan yang Sering Diajukan (FAQ)</h3>
            <p class="text-xs text-black/70 font-medium">Informasi lengkap seputar akun developer, review Google, dan keamanan file.</p>
        </div>
        <div class="space-y-4">
            {$faqHtml}
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white border-t-2 border-black py-10 text-center text-xs font-bold text-black mt-16">
        <div class="max-w-6xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>© 2026 {$appName}. Seluruh hak cipta dilindungi.</p>
            <p class="font-mono text-[11px] bg-[#ffd731] border border-black px-3 py-1 rounded-full shadow-[2px_2px_0px_#000000]">
                Direkayasa oleh VibeCoder AI — Slush Design System
            </p>
        </div>
    </footer>
</body>
</html>
HTML;
        }

        // Generic / ORYZO Layout
        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$appName} | {$headline}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    {$styleTag}
</head>
<body class="{$theme['body_bg']} antialiased">

    <!-- Header & Navigasi -->
    <header class="{$theme['header_bg']} sticky top-0 z-40 transition">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-black shadow-sm">
                    {$appInitial}
                </div>
                <div>
                    <h1 class="font-extrabold {$theme['text_primary']} text-base tracking-tight leading-none">{$appName}</h1>
                    <span class="text-[10px] font-mono font-bold tracking-widest uppercase {$theme['badge_style']}">
                        {$domain['badge']}
                    </span>
                </div>
            </div>

            <nav class="hidden md:flex items-center space-x-6 text-xs font-semibold {$theme['text_secondary']}">
                <a href="#layanan" class="hover:text-blue-500 transition">Layanan</a>
                <a href="#paket" class="hover:text-blue-500 transition">Paket Harga</a>
                <a href="#cara-kerja" class="hover:text-blue-500 transition">Cara Kerja</a>
                <a href="#faq" class="hover:text-blue-500 transition">FAQ</a>
            </nav>

            <a href="https://wa.me/6281234567890?text=Halo%20{$appName},%20saya%20ingin%20konsultasi%20layanan" target="_blank" class="px-4 py-2 rounded-xl text-xs font-bold {$theme['btn_primary']} transition flex items-center space-x-1.5">
                <span>Konsultasi WA</span>
            </a>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="max-w-6xl mx-auto px-6 pt-16 pb-12 text-center space-y-6">
        <div class="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider {$theme['badge_style']}">
            <span>{$badge}</span>
        </div>

        <h2 class="text-3xl sm:text-5xl font-extrabold {$theme['text_primary']} tracking-tight leading-tight max-w-4xl mx-auto">
            {$headline}
        </h2>

        <p class="text-sm sm:text-base {$theme['text_secondary']} max-w-2xl mx-auto leading-relaxed">
            {$subheadline}
        </p>

        <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="#paket" class="w-full sm:w-auto px-8 py-3.5 rounded-xl font-extrabold text-xs uppercase tracking-wider {$theme['btn_primary']}">
                Lihat Pilihan Paket & Harga
            </a>
            <a href="#cara-kerja" class="w-full sm:w-auto px-6 py-3.5 rounded-xl font-bold text-xs {$theme['btn_secondary']}">
                Alur Cara Kerja Kami
            </a>
        </div>

        <!-- 4 Keunggulan Utama -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-12">
            {$featuresHtml}
        </div>
    </section>

    <!-- Seksi Layanan Sesuai PRD -->
    <section id="layanan" class="max-w-6xl mx-auto px-6 py-16 space-y-8 border-t border-slate-200/50">
        <div class="text-center space-y-2">
            <h3 class="text-2xl sm:text-3xl font-black {$theme['text_primary']} tracking-tight">Cakupan Layanan Profesional</h3>
            <p class="text-xs sm:text-sm {$theme['text_secondary']}">Seluruh aspek teknis dan administratif penerbitan aplikasi kami tangani tuntas.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {$servicesHtml}
        </div>
    </section>

    <!-- Seksi Paket Harga Sesuai PRD -->
    <section id="paket" class="max-w-6xl mx-auto px-6 py-16 space-y-8 border-t border-slate-200/50">
        <div class="text-center space-y-2">
            <h3 class="text-2xl sm:text-3xl font-black {$theme['text_primary']} tracking-tight">Pilihan Paket Harga Layanan</h3>
            <p class="text-xs sm:text-sm {$theme['text_secondary']}">Garansi uang kembali dan revisi hingga aplikasi disetujui Google Play Store.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch pt-4">
            {$packagesHtml}
        </div>
    </section>

    <!-- Seksi Cara Kerja -->
    <section id="cara-kerja" class="max-w-6xl mx-auto px-6 py-16 space-y-8 border-t border-slate-200/50">
        <div class="text-center space-y-2">
            <h3 class="text-2xl sm:text-3xl font-black {$theme['text_primary']} tracking-tight">Alur Pengerjaan Praktis</h3>
            <p class="text-xs sm:text-sm {$theme['text_secondary']}">Hanya 4 langkah mudah dari berkas di laptop hingga live di Play Store.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
            {$stepsHtml}
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="max-w-4xl mx-auto px-6 py-16 space-y-6 border-t border-slate-200/50">
        <div class="text-center space-y-2">
            <h3 class="text-2xl font-black {$theme['text_primary']} tracking-tight">Pertanyaan yang Sering Diajukan (FAQ)</h3>
            <p class="text-xs {$theme['text_secondary']}">Informasi lengkap seputar akun developer, review Google, dan keamanan file.</p>
        </div>
        <div class="space-y-3">
            {$faqHtml}
        </div>
    </section>

    <!-- Footer -->
    <footer class="{$theme['header_bg']} border-t py-8 text-center text-xs {$theme['text_secondary']}">
        <div class="max-w-6xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p>© 2026 {$appName}. Seluruh hak cipta dilindungi.</p>
            <p class="font-mono text-[11px]">Direkayasa oleh VibeCoder AI — {$theme['name']}</p>
        </div>
    </footer>
</body>
</html>
HTML;
    }

    protected function renderNextJsPage(Project $project, array $domain, array $theme): string
    {
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        return <<<TSX
'use client';

import React from 'react';

export default function HomePage() {
  return (
    <main className="min-h-screen {$theme['body_bg']} antialiased font-sans">
      <header className="border-b border-black/10 max-w-6xl mx-auto px-6 h-20 flex items-center justify-between">
        <div className="flex items-center space-x-3">
          <span className="font-black text-xl tracking-tight">{$appName}</span>
        </div>
        <a href="https://wa.me/6281234567890" target="_blank" className="{$theme['btn_primary']} px-5 py-2.5 rounded-full text-xs">
          Konsultasi WhatsApp
        </a>
      </header>
      <section className="max-w-6xl mx-auto px-6 py-16 text-center space-y-6">
        <h1 className="text-4xl sm:text-6xl font-black tracking-tight">{$domain['headline']}</h1>
        <p className="text-sm max-w-2xl mx-auto opacity-80">{$domain['subheadline']}</p>
      </section>
    </main>
  );
}
TSX;
    }

    protected function renderReactAppJsx(Project $project, array $domain, array $theme): string
    {
        $appName = htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8');
        return <<<JSX
import React from 'react';

export default function App() {
  return (
    <div className="min-h-screen {$theme['body_bg']} font-sans p-6">
      <header className="max-w-5xl mx-auto flex items-center justify-between py-6 border-b border-black/10">
        <h1 className="text-xl font-black">{$appName}</h1>
        <a href="https://wa.me/6281234567890" className="{$theme['btn_primary']} px-4 py-2 rounded-full text-xs font-bold">
          Konsultasi WhatsApp
        </a>
      </header>
      <main className="max-w-5xl mx-auto py-12 text-center space-y-4">
        <h2 className="text-3xl font-extrabold">{$domain['headline']}</h2>
        <p className="text-sm opacity-80 max-w-xl mx-auto">{$domain['subheadline']}</p>
      </main>
    </div>
  );
}
JSX;
    }
}
