<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Plan;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::withCount('projects')
            ->with(['projects' => function ($q) {
                $q->select('id', 'user_id', 'name', 'subdomain', 'tech_stack', 'status', 'created_at', 'updated_at')
                  ->latest();
            }])
            ->latest();

        // 1. Filter Pencarian Nama / Email / Subdomain Proyek
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('projects', function ($qp) use ($search) {
                      $qp->where('name', 'like', "%{$search}%")
                         ->orWhere('subdomain', 'like', "%{$search}%");
                  });
            });
        }

        // 2. Filter Tingkat Peran (Role)
        if ($request->filled('role') && in_array($request->query('role'), ['user', 'admin'])) {
            $query->where('role', $request->query('role'));
        }

        // 3. Filter Paket Langganan
        if ($request->filled('plan') && in_array($request->query('plan'), ['starter', 'pro'])) {
            $query->where('plan', $request->query('plan'));
        }

        // 4. Pengaturan Tampilan Per Halaman (Termasuk "Semua Pengguna")
        $perPageParam = $request->query('per_page', '20');
        if ($perPageParam === 'all') {
            $totalCount = (clone $query)->count();
            $users = $query->paginate(max($totalCount, 1))->withQueryString();
        } else {
            $perPage = max((int) $perPageParam, 10);
            $users = $query->paginate($perPage)->withQueryString();
        }

        // Statistik Ringkasan
        $stats = [
            'total_users' => User::count(),
            'total_pro_users' => User::where('plan', 'pro')->count(),
            'total_projects' => Project::count(),
            'total_credits_allocated' => (int) User::sum('ai_credits'),
        ];

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'plans' => Plan::orderBy('price')->get(),
            'stats' => $stats,
            'filters' => [
                'search' => $request->query('search', ''),
                'role' => $request->query('role', ''),
                'plan' => $request->query('plan', ''),
                'per_page' => $perPageParam,
            ],
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => 'required|in:user,admin',
            'plan' => 'required|in:starter,pro',
            'plan_id' => 'nullable|exists:plans,id',
            'ai_credits' => 'required|integer|min:0',
            'project_quota' => 'nullable|integer|min:0',
            'password' => 'nullable|string|min:6',
            'email_verified' => 'nullable|boolean',
        ]);

        $planValue = $validated['plan'];
        $planId = $validated['plan_id'] ?? $user->plan_id;
        if (!empty($validated['plan_id'])) {
            $chosenPlan = Plan::find($validated['plan_id']);
            if ($chosenPlan && $chosenPlan->type !== 'credit_topup') {
                $planValue = ((int) $chosenPlan->price <= 0) ? 'starter' : 'pro';
            }
        } elseif ($planValue !== $user->plan) {
            $matched = $planValue === 'pro'
                ? Plan::where('type', 'subscription')->where('is_active', true)->first()
                : Plan::where('slug', 'starter_lifetime')->orWhere('price', 0)->first();
            $planId = $matched?->id;
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'plan' => $planValue,
            'plan_id' => $planId,
            'ai_credits' => (int) $validated['ai_credits'],
            'max_ai_credits' => max((int) $validated['ai_credits'], (int) ($user->max_ai_credits ?? 0)),
            'project_quota' => isset($validated['project_quota']) && $validated['project_quota'] !== '' ? (int) $validated['project_quota'] : null,
        ];

        // Pembaruan Kata Sandi jika diisi oleh Admin
        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        // Pembaruan Status Verifikasi Email
        if (isset($validated['email_verified'])) {
            $updateData['email_verified_at'] = $validated['email_verified'] ? ($user->email_verified_at ?: now()) : null;
        }

        $user->update($updateData);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Data pengguna {$user->name} berhasil diperbarui secara menyeluruh.",
                'user' => $user->fresh()->loadCount('projects'),
            ]);
        }

        return redirect()->back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user)
    {
        // Cegah admin menghapus dirinya sendiri yang sedang login
        if ($user->id === auth()->id()) {
            if ($request->wantsJson() && !$request->header('X-Inertia')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $userName = $user->name;

        // 1. Bersihkan seluruh berkas fisik workspace proyek milik pengguna
        foreach ($user->projects as $project) {
            $storagePath = $project->absolute_storage_path;
            if (File::exists($storagePath)) {
                File::deleteDirectory($storagePath);
            }
            $project->messages()->delete();
            $project->delete();
        }

        // 2. Bersihkan riwayat transaksi pengguna
        $user->transactions()->delete();

        // 3. Hapus entitas pengguna
        $user->delete();

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Pengguna {$userName} beserta seluruh proyek terkait berhasil dihapus.",
            ]);
        }

        return redirect()->back()->with('success', "Pengguna {$userName} beserta seluruh proyek terkait berhasil dihapus.");
    }

    public function adjustCredits(Request $request, User $user)
    {
        $validated = $request->validate([
            'ai_credits' => 'required|integer|min:0',
            'plan' => 'required|in:starter,pro',
            'role' => 'required|in:user,admin',
            'project_quota' => 'nullable|integer|min:0',
        ]);

        $maxCredits = max((int) $validated['ai_credits'], (int) ($user->max_ai_credits ?? 0));
        $validated['max_ai_credits'] = $maxCredits;

        $user->update($validated);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Kredit & status akun {$user->name} berhasil diperbarui.",
                'user' => $user->fresh(),
            ]);
        }

        return redirect()->back()->with('success', "Kredit & status akun {$user->name} berhasil diperbarui.");
    }

    public function adjustQuota(Request $request, User $user)
    {
        $validated = $request->validate([
            'project_quota' => 'nullable|integer|min:0',
        ]);

        $quota = isset($validated['project_quota']) && $validated['project_quota'] !== '' ? (int) $validated['project_quota'] : null;
        $user->update(['project_quota' => $quota]);

        $msgQuota = $quota ? "{$quota} proyek" : "mengikuti paket ({$user->max_projects} proyek)";

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Alokasi kuota proyek untuk {$user->name} disetel menjadi {$msgQuota}.",
                'user' => $user->fresh(),
            ]);
        }

        return redirect()->back()->with('success', "Alokasi kuota proyek untuk {$user->name} disetel menjadi {$msgQuota}.");
    }

    public function userProjects(User $user): JsonResponse
    {
        $projects = $user->projects()
            ->withCount('messages')
            ->latest()
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'subdomain' => $p->subdomain,
                    'description' => $p->description,
                    'tech_stack' => $p->tech_stack,
                    'status' => $p->status,
                    'messages_count' => $p->messages_count,
                    'created_at' => $p->created_at->toDateTimeString(),
                    'updated_at' => $p->updated_at->toDateTimeString(),
                    'preview_url' => url('/workspaces/' . $p->subdomain),
                ];
            });

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'plan' => $user->plan,
                'max_projects' => $user->max_projects,
                'current_projects_count' => $projects->count(),
            ],
            'projects' => $projects,
        ]);
    }

    public function updateProject(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'subdomain' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('projects', 'subdomain')->ignore($project->id),
            ],
            'description' => 'nullable|string|max:1000',
            'tech_stack' => 'required|in:laravel,nextjs,vite',
            'status' => 'required|in:active,archived,draft,building',
        ]);

        $oldSubdomain = $project->subdomain;
        $newSubdomain = strtolower($validated['subdomain']);

        // Jika subdomain berubah, pindahkan direktori fisik berkas workspace
        if ($oldSubdomain !== $newSubdomain) {
            $oldPath = storage_path('workspaces/' . $oldSubdomain);
            $newPath = storage_path('workspaces/' . $newSubdomain);

            if (File::exists($oldPath)) {
                if (!File::exists(dirname($newPath))) {
                    File::makeDirectory(dirname($newPath), 0755, true);
                }
                File::moveDirectory($oldPath, $newPath);
            }
            $validated['subdomain'] = $newSubdomain;
            $validated['storage_path'] = 'workspaces/' . $newSubdomain;
        }

        $project->update($validated);

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Proyek '{$project->name}' berhasil diperbarui oleh admin.",
                'project' => $project->fresh(),
            ]);
        }

        return redirect()->back()->with('success', "Proyek '{$project->name}' berhasil diperbarui oleh admin.");
    }

    public function destroyProject(Request $request, Project $project)
    {
        $projectName = $project->name;
        $storagePath = $project->absolute_storage_path;

        // 1. Bersihkan berkas fisik workspace dari disk
        if (File::exists($storagePath)) {
            File::deleteDirectory($storagePath);
        }

        // 2. Hapus riwayat pesan chat AI terkait proyek
        $project->messages()->delete();

        // 3. Hapus entitas proyek dari database
        $project->delete();

        if ($request->wantsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'message' => "Proyek '{$projectName}' beserta seluruh berkas workspace berhasil dihapus.",
            ]);
        }

        return redirect()->back()->with('success', "Proyek '{$projectName}' beserta seluruh berkas workspace berhasil dihapus.");
    }
}
