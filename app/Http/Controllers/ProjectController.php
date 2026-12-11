<?php

namespace App\Http\Controllers;

use App\Models\DesignTemplate;
use App\Models\Project;
use App\Services\Ai\ProjectGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
        $requestHost = $request->getHost();

        $projects = $user->projects()->latest()->get()->map(function (Project $p) use ($provisioner, $requestHost) {
            $p->setAttribute('live_url', $provisioner->getProjectLiveUrl($p, $requestHost));
            $p->setAttribute('display_domain', $provisioner->getProjectDisplayDomain($p, $requestHost));
            return $p;
        });

        $maxProjects = $user->max_projects;
        $canCreate = $projects->count() < $maxProjects;

        return Inertia::render('Dashboard/Index', [
            'projects' => $projects,
            'maxProjects' => $maxProjects,
            'canCreate' => $canCreate,
            'baseDomain' => $provisioner->getRootDomain($requestHost),
            'wildcardEnabled' => $provisioner->isRealSubdomainEnabled($requestHost),
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $projects = $user->projects()->count();
        $maxProjects = $user->max_projects;

        if ($projects >= $maxProjects) {
            return redirect()->route('dashboard')->with('error', "Batas kuota proyek Anda telah tercapai ({$projects}/{$maxProjects}). Hubungi administrator atau tingkatkan paket untuk menambah kuota proyek.");
        }

        $templates = DesignTemplate::where('is_active', true)
            ->latest()
            ->get();

        $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
        $requestHost = $request->getHost();

        return Inertia::render('Dashboard/CreateProject', [
            'templates' => $templates,
            'baseDomain' => $provisioner->getRootDomain($requestHost),
            'userCredits' => $user->ai_credits,
            'wildcardEnabled' => $provisioner->isRealSubdomainEnabled($requestHost),
        ]);
    }

    public function store(Request $request, ProjectGeneratorService $generator): JsonResponse|RedirectResponse
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $user = $request->user();
        $maxProjects = $user->max_projects;

        if ($user->projects()->count() >= $maxProjects) {
            $quotaMsg = "Batas kuota proyek untuk akun Anda telah tercapai (maksimal {$maxProjects} proyek). Hubungi administrator jika ingin menambah kuota.";
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $quotaMsg,
                ], 422);
            }
            return back()->with('error', $quotaMsg);
        }

        // Pastikan pengguna memiliki saldo kredit AI yang cukup untuk membuat proyek baru
        if ($user->ai_credits < 500) {
            $creditMsg = "Kredit AI Anda tidak mencukupi untuk membuat aplikasi baru (Sisa: {$user->ai_credits} kredit, minimal butuh 500 kredit). Silakan hubungi admin untuk menambah kredit.";
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $creditMsg,
                ], 422);
            }
            return back()->with('error', $creditMsg);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'subdomain' => 'nullable|string|max:50|alpha_dash|unique:projects,subdomain',
            'description' => 'required|string|max:5000',
            'requirements' => 'nullable|string|max:100000',
            'tech_stack' => 'required|string|in:laravel,nextjs,vitejs',
            'design_template_id' => 'nullable|exists:design_templates,id',
            'custom_design_md' => 'nullable|string|max:100000',
            'custom_design_md_file' => [
                'nullable',
                'file',
                'max:10240',
                function ($attribute, $value, $fail) {
                    if ($value && !in_array(strtolower($value->getClientOriginalExtension()), ['md', 'markdown', 'txt'], true)) {
                        $fail('Berkas Design.md harus berformat .md, .markdown, atau .txt.');
                    }
                },
            ],
            'prd_file' => [
                'nullable',
                'file',
                'max:15360',
                function ($attribute, $value, $fail) {
                    if ($value && !in_array(strtolower($value->getClientOriginalExtension()), ['txt', 'md', 'markdown', 'pdf', 'doc', 'docx'], true)) {
                        $fail('Berkas PRD harus berformat .txt, .md, .markdown, .pdf, .doc, atau .docx.');
                    }
                },
            ],
            'custom_design_screenshot' => 'nullable|image|max:5120',
        ]);

        $subdomain = !empty($validated['subdomain'])
            ? Str::slug($validated['subdomain'])
            : Str::slug($validated['name']) . rand(100, 999);

        // Pastikan subdomain unik dan tidak memakai nama tercadang sistem
        while (
            Project::where('subdomain', $subdomain)->exists()
            || in_array($subdomain, \App\Services\Hosting\SubdomainProvisioner::RESERVED_SUBDOMAINS, true)
        ) {
            $subdomain = Str::slug($validated['name']) . rand(100, 999);
        }

        $storagePath = config('ai_agent.workspaces_root') . '/' . $subdomain;

        // Inisialisasi requirements secara aman (mencegah galat undefined array key)
        $requirements = trim((string) ($validated['requirements'] ?? ''));

        // Penanganan unggahan berkas PRD (txt, md, markdown, docx, pdf) secara penuh
        $prdFilePath = null;
        if ($request->hasFile('prd_file')) {
            $file = $request->file('prd_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'txt');
            $fileName = 'prd_' . time() . '_' . uniqid() . '.' . $ext;
            $dest = storage_path('app/prds');
            File::ensureDirectoryExists($dest);
            try {
                $file->move($dest, $fileName);
            } catch (\Throwable $moveEx) {
                File::put("{$dest}/{$fileName}", (string) File::get($file->getRealPath()));
            }
            $prdFilePath = 'prds/' . $fileName;

            $fullPrdPath = "{$dest}/{$fileName}";
            $extractedPrdText = app(\App\Services\Ai\DocumentTextExtractor::class)
                ->extract($fullPrdPath, $ext, 80000);

            if ($extractedPrdText !== '') {
                $requirements = ($requirements !== '' ? $requirements . "\n\n" : '') .
                                "--- ISI DOKUMEN PRD ({$file->getClientOriginalName()}) ---\n" . $extractedPrdText;
            }
        }

        // Penanganan berkas Design.md kustom pengguna jika diunggah dalam bentuk file
        $customDesignMd = isset($validated['custom_design_md']) && trim((string) $validated['custom_design_md']) !== ''
            ? trim((string) $validated['custom_design_md'])
            : null;
        if ($request->hasFile('custom_design_md_file')) {
            $mdFile = $request->file('custom_design_md_file');
            $ext = strtolower($mdFile->getClientOriginalExtension());
            if (in_array($ext, ['md', 'txt', 'markdown'])) {
                $uploadedMd = trim((string) File::get($mdFile->getRealPath()));
                if ($uploadedMd !== '') {
                    $customDesignMd = $uploadedMd;
                }
            }
        }

        // Penanganan tangkapan layar desain kustom
        $customScreenshotPath = null;
        if ($request->hasFile('custom_design_screenshot')) {
            $file = $request->file('custom_design_screenshot');
            $fileName = 'custom_design_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $dest = public_path('uploads/custom-designs');
            File::ensureDirectoryExists($dest);
            try {
                $file->move($dest, $fileName);
            } catch (\Throwable $moveEx) {
                File::put("{$dest}/{$fileName}", (string) File::get($file->getRealPath()));
            }
            $customScreenshotPath = '/uploads/custom-designs/' . $fileName;
        }

        // Jika pengguna menyertakan DESIGN.md kustom, pastikan template admin tidak menimpa pilihan kustom
        $resolvedTemplateId = $customDesignMd !== null
            ? null
            : ($validated['design_template_id'] ?? null);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'subdomain' => $subdomain,
            'description' => $validated['description'],
            'requirements' => $requirements ?: null,
            'prd_file_path' => $prdFilePath,
            'tech_stack' => $validated['tech_stack'],
            'design_template_id' => $resolvedTemplateId,
            'custom_design_md' => $customDesignMd,
            'custom_design_screenshot_path' => $customScreenshotPath,
            'storage_path' => $storagePath,
            'status' => 'building',
            'android_package_name' => 'com.vibecoder.' . str_replace('-', '', $subdomain),
            'android_app_name' => $validated['name'],
        ]);

        // Mode generasi bertahap anti-timeout (Cloudflare 100s / LiteSpeed cPanel tanpa terminal)
        if ($request->header('X-Async-Steps') === '1') {
            try {
                $generator->prepareWorkspace($project);

                return response()->json([
                    'status' => 'initialized',
                    'project_id' => $project->id,
                    'subdomain' => $project->subdomain,
                    'step_url' => route('projects.generate_step', $project),
                    'abort_url' => route('projects.abort_build', $project),
                ]);
            } catch (\Throwable $prepErr) {
                \Illuminate\Support\Facades\Log::error('Project workspace initialization failed', [
                    'project_id' => $project->id,
                    'error' => $prepErr->getMessage(),
                ]);
                $generator->cleanupFailedProject($project);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal menyiapkan ruang kerja proyek. Silakan coba kembali.',
                ], 500);
            }
        }

        // Rekayasa penuh oleh AI tanpa fallback website palsu; catat log teknis dan tampilkan pesan aman ke pengguna
        try {
            $genResult = $generator->generate($project);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Project generation failed', [
                'project_id' => $project->id,
                'subdomain' => $project->subdomain,
                'error' => $e->getMessage(),
            ]);

            $generator->cleanupFailedProject($project);

            $userMessage = 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.';

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $userMessage,
                ], 503);
            }

            return back()->withInput()->with('error', $userMessage);
        }

        $subdomainProvision = ['status' => 'skipped'];
        try {
            $subdomainProvision = app(\App\Services\Hosting\SubdomainProvisioner::class)->provisionSubdomain($project);
        } catch (\Throwable $subErr) {
            \Illuminate\Support\Facades\Log::warning('Provisioning subdomain cPanel gagal (non-blocking).', [
                'project_id' => $project->id,
                'subdomain' => $project->subdomain,
                'error' => $subErr->getMessage(),
            ]);
        }

        $liveUrl = app(\App\Services\Hosting\SubdomainProvisioner::class)->getProjectLiveUrl($project, $request->getHost());

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Proyek {$project->name} dengan stack " . strtoupper($project->tech_stack) . " berhasil direkayasa.",
                'project' => $project,
                'live_url' => $liveUrl,
                'subdomain_provision' => $subdomainProvision,
                'redirect_url' => route('workspace.show', $project->subdomain),
                'generation_details' => $genResult,
            ]);
        }

        return redirect()->route('workspace.show', $project->subdomain)->with('message', "Proyek {$project->name} berhasil direkayasa secara penuh dan ruang kerja langsung aktif.");
    }

    /**
     * Menjalankan 1 putaran generasi AI bertahap dengan streaming heartbeat NDJSON
     * agar kebal terhadap batas 100 detik Cloudflare (HTTP 524) & LiteSpeed cPanel tanpa terminal.
     */
    public function generateStep(Request $request, Project $project, ProjectGeneratorService $generator): JsonResponse|StreamedResponse
    {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $requestHost = $request->getHost();

        $runStep = function (?callable $onHeartbeat = null) use ($project, $generator, $requestHost): array {
            if ($generator->isCancelled($project)) {
                if ($project->status === 'building') {
                    $generator->cleanupFailedProject($project);
                }
                return [
                    'http_status' => 200,
                    'payload' => [
                        'status' => 'cancelled',
                        'message' => 'Proses pembuatan proyek dihentikan oleh Anda. Ruang kerja sementara telah dibersihkan.',
                    ],
                ];
            }

            if ($project->status === 'active') {
                $liveUrl = app(\App\Services\Hosting\SubdomainProvisioner::class)->getProjectLiveUrl($project, $requestHost);
                return [
                    'http_status' => 200,
                    'payload' => [
                        'status' => 'completed',
                        'message' => "Proyek {$project->name} siap digunakan.",
                        'project' => $project,
                        'live_url' => $liveUrl,
                        'redirect_url' => route('workspace.show', $project->subdomain),
                    ],
                ];
            }

            try {
                $stepResult = $generator->runGenerationStep($project, $onHeartbeat);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Project generation step exception', [
                    'project_id' => $project->id,
                    'subdomain' => $project->subdomain,
                    'error' => $e->getMessage(),
                ]);
                $generator->cleanupFailedProject($project);

                return [
                    'http_status' => 503,
                    'payload' => [
                        'status' => 'failed',
                        'message' => 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.',
                    ],
                ];
            }

            if (($stepResult['status'] ?? '') === 'cancelled') {
                if ($project->status === 'building') {
                    $generator->cleanupFailedProject($project);
                }

                return [
                    'http_status' => 200,
                    'payload' => [
                        'status' => 'cancelled',
                        'message' => $stepResult['message'] ?? 'Proses pembuatan proyek dihentikan oleh Anda.',
                    ],
                ];
            }

            if (($stepResult['status'] ?? '') === 'failed') {
                $generator->cleanupFailedProject($project);

                return [
                    'http_status' => 503,
                    'payload' => [
                        'status' => 'failed',
                        'message' => $stepResult['message'] ?? 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.',
                    ],
                ];
            }

            if (($stepResult['status'] ?? '') === 'completed') {
                $subdomainProvision = ['status' => 'skipped'];
                try {
                    $subdomainProvision = app(\App\Services\Hosting\SubdomainProvisioner::class)->provisionSubdomain($project);
                } catch (\Throwable $subErr) {
                    \Illuminate\Support\Facades\Log::warning('Provisioning subdomain cPanel gagal (non-blocking).', [
                        'project_id' => $project->id,
                        'subdomain' => $project->subdomain,
                        'error' => $subErr->getMessage(),
                    ]);
                }

                $liveUrl = app(\App\Services\Hosting\SubdomainProvisioner::class)->getProjectLiveUrl($project, $requestHost);

                return [
                    'http_status' => 200,
                    'payload' => [
                        'status' => 'completed',
                        'message' => "Proyek {$project->name} dengan stack " . strtoupper($project->tech_stack) . " berhasil direkayasa.",
                        'project' => $project->fresh(),
                        'live_url' => $liveUrl,
                        'subdomain_provision' => $subdomainProvision,
                        'redirect_url' => route('workspace.show', $project->subdomain),
                        'generation_details' => $stepResult,
                    ],
                ];
            }

            return [
                'http_status' => 200,
                'payload' => $stepResult,
            ];
        };

        if ($request->header('X-Stream-Progress') === '1') {
            return response()->stream(function () use ($runStep, $project, $generator) {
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

                $emit([
                    'type' => 'start',
                    'project_id' => $project->id,
                    'elapsed' => 0,
                ]);

                $onHeartbeat = static function (bool $probeOnly = false) use ($emit, $startedAt, $project, $generator): bool {
                    if ($generator->isCancelled($project) || connection_aborted()) {
                        return false;
                    }
                    if (!$probeOnly) {
                        $emit([
                            'type' => 'heartbeat',
                            'elapsed' => (int) round(microtime(true) - $startedAt),
                        ]);
                    }
                    return true;
                };

                $outcome = $runStep($onHeartbeat);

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

        $outcome = $runStep(null);

        return response()->json($outcome['payload'], $outcome['http_status']);
    }

    public function abortBuild(Request $request, Project $project, ProjectGeneratorService $generator): JsonResponse
    {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $generator->requestCancellation($project);

        if ($project->status === 'building') {
            $generator->cleanupFailedProject($project);
        }

        return response()->json([
            'status' => 'aborted',
            'message' => 'Proses pembuatan proyek berhasil dihentikan dan ruang kerja sementara dibersihkan.',
        ]);
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        if ($request->user()->id !== $project->user_id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        $name = $project->name;

        try {
            $subProvisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
            $subProvisioner->deleteSubdomain($project);
            if (!empty($project->custom_domain)) {
                $subProvisioner->deleteCustomDomain($project->custom_domain);
            }
        } catch (\Throwable $subErr) {
            \Illuminate\Support\Facades\Log::warning('Penghapusan subdomain cPanel gagal (non-blocking).', [
                'project_id' => $project->id,
                'error' => $subErr->getMessage(),
            ]);
        }

        // Hapus direktori fisik workspace di penyimpanan disk
        if (File::exists($project->absolute_storage_path)) {
            File::deleteDirectory($project->absolute_storage_path);
        }

        $project->delete();

        return redirect()->route('dashboard')->with('message', "Proyek {$name} beserta seluruh berkas ruang kerja berhasil dihapus.");
    }
}
