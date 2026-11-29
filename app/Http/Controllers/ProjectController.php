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
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $projects = $user->projects()->latest()->get();
        $maxProjects = $user->max_projects;
        $canCreate = $projects->count() < $maxProjects;

        $host = request()->getHost();
        $port = request()->getPort();
        $hasPort = $port && !in_array($port, [80, 443]);
        $baseDomain = $host . ($hasPort ? ":{$port}" : '');

        return Inertia::render('Dashboard/Index', [
            'projects' => $projects,
            'maxProjects' => $maxProjects,
            'canCreate' => $canCreate,
            'baseDomain' => $baseDomain,
            'wildcardEnabled' => (bool) config('ai_agent.wildcard_subdomain_enabled', false),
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

        $host = request()->getHost();
        $port = request()->getPort();
        $hasPort = $port && !in_array($port, [80, 443]);
        $baseDomain = $host . ($hasPort ? ":{$port}" : '');

        return Inertia::render('Dashboard/CreateProject', [
            'templates' => $templates,
            'baseDomain' => $baseDomain,
            'userCredits' => $user->ai_credits,
            'wildcardEnabled' => (bool) config('ai_agent.wildcard_subdomain_enabled', false),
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
            'description' => 'required|string|max:2000',
            'requirements' => 'nullable|string|max:10000',
            'tech_stack' => 'required|string|in:laravel,nextjs,vitejs',
            'design_template_id' => 'nullable|exists:design_templates,id',
            'custom_design_md' => 'nullable|string|max:50000',
            'custom_design_md_file' => 'nullable|file|mimes:md,txt,markdown|max:5120',
            'prd_file' => 'nullable|file|mimes:txt,md,pdf,doc,docx|max:5120',
            'custom_design_screenshot' => 'nullable|image|max:5120',
        ]);

        $subdomain = !empty($validated['subdomain'])
            ? Str::slug($validated['subdomain'])
            : Str::slug($validated['name']) . rand(100, 999);

        // Pastikan subdomain unik
        while (Project::where('subdomain', $subdomain)->exists()) {
            $subdomain = Str::slug($validated['name']) . rand(100, 999);
        }

        $storagePath = config('ai_agent.workspaces_root') . '/' . $subdomain;

        // Inisialisasi requirements secara aman (mencegah galat undefined array key)
        $requirements = $validated['requirements'] ?? '';

        // Penanganan unggahan berkas PRD
        $prdFilePath = null;
        if ($request->hasFile('prd_file')) {
            $file = $request->file('prd_file');
            $fileName = 'prd_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $dest = storage_path('app/prds');
            File::ensureDirectoryExists($dest);
            $file->move($dest, $fileName);
            $prdFilePath = 'prds/' . $fileName;

            // Baca isi file PRD (txt, md, maupun docx) untuk memperkaya konteks generator AI
            $ext = strtolower($file->getClientOriginalExtension());
            $fullPrdPath = storage_path('app/' . $prdFilePath);
            $extractedPrdText = '';

            if (in_array($ext, ['txt', 'md']) && File::exists($fullPrdPath)) {
                $extractedPrdText = File::get($fullPrdPath);
            } elseif ($ext === 'docx' && File::exists($fullPrdPath) && class_exists(\ZipArchive::class)) {
                $zip = new \ZipArchive();
                if ($zip->open($fullPrdPath) === true) {
                    $xmlContent = $zip->getFromName('word/document.xml');
                    $zip->close();
                    if ($xmlContent !== false) {
                        $xmlContent = str_replace(['</w:p>', '</w:tr>', '<w:br/>', '<w:tab/>'], ["\n", "\n", "\n", "\t"], $xmlContent);
                        $extractedPrdText = trim(html_entity_decode(strip_tags($xmlContent), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                    }
                }
            }

            if ($extractedPrdText !== '') {
                $requirements = ($requirements !== '' ? $requirements . "\n\n" : '') .
                                "--- ISI DOKUMEN PRD ---\n" . mb_substr($extractedPrdText, 0, 40000);
            }
        }

        // Penanganan berkas Design.md kustom pengguna jika diunggah dalam bentuk file
        $customDesignMd = $validated['custom_design_md'] ?? null;
        if ($request->hasFile('custom_design_md_file')) {
            $mdFile = $request->file('custom_design_md_file');
            $ext = strtolower($mdFile->getClientOriginalExtension());
            if (in_array($ext, ['md', 'txt', 'markdown'])) {
                $customDesignMd = File::get($mdFile->getRealPath());
            }
        }

        // Penanganan tangkapan layar desain kustom
        $customScreenshotPath = null;
        if ($request->hasFile('custom_design_screenshot')) {
            $file = $request->file('custom_design_screenshot');
            $fileName = 'custom_design_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $dest = public_path('uploads/custom-designs');
            File::ensureDirectoryExists($dest);
            $file->move($dest, $fileName);
            $customScreenshotPath = '/uploads/custom-designs/' . $fileName;
        }

        $project = Project::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'subdomain' => $subdomain,
            'description' => $validated['description'],
            'requirements' => $requirements ?: null,
            'prd_file_path' => $prdFilePath,
            'tech_stack' => $validated['tech_stack'],
            'design_template_id' => $validated['design_template_id'] ?? null,
            'custom_design_md' => $customDesignMd,
            'custom_design_screenshot_path' => $customScreenshotPath,
            'storage_path' => $storagePath,
            'status' => 'building',
            'android_package_name' => 'com.vibecoder.' . str_replace('-', '', $subdomain),
            'android_app_name' => $validated['name'],
        ]);

        // Rekayasa penuh oleh AI tanpa fallback website palsu; catat log teknis dan tampilkan pesan aman ke pengguna
        try {
            $genResult = $generator->generate($project);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Project generation failed', [
                'project_id' => $project->id,
                'subdomain' => $project->subdomain,
                'error' => $e->getMessage(),
            ]);

            if (File::exists($project->absolute_storage_path)) {
                File::deleteDirectory($project->absolute_storage_path);
            }
            $project->delete();

            $userMessage = 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.';

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $userMessage,
                ], 503);
            }

            return back()->withInput()->with('error', $userMessage);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Proyek {$project->name} dengan stack " . strtoupper($project->tech_stack) . " berhasil direkayasa.",
                'project' => $project,
                'redirect_url' => route('workspace.show', $project->subdomain),
                'generation_details' => $genResult,
            ]);
        }

        return redirect()->route('workspace.show', $project->subdomain)->with('message', "Proyek {$project->name} berhasil direkayasa secara penuh dan ruang kerja langsung aktif.");
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        if ($request->user()->id !== $project->user_id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        $name = $project->name;

        // Hapus direktori fisik workspace di penyimpanan disk
        if (File::exists($project->absolute_storage_path)) {
            File::deleteDirectory($project->absolute_storage_path);
        }

        $project->delete();

        return redirect()->route('dashboard')->with('message', "Proyek {$name} beserta seluruh berkas ruang kerja berhasil dihapus.");
    }
}
