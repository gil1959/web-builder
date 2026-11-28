<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::withCount('users')->orderBy('price')->latest()->get();

        return Inertia::render('Admin/Plans', [
            'plans' => $plans,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|alpha_dash|unique:plans,slug',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:subscription,one_time,credit_topup',
            'price' => 'required|integer|min:0',
            'ai_credits_bonus' => 'required|integer|min:0',
            'duration_days' => 'nullable|integer|min:1',
            'max_projects' => 'nullable|integer|min:0',
            'allow_studio' => 'boolean',
            'allow_custom_domain' => 'boolean',
            'allow_source_export' => 'boolean',
            'allow_android_build' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'is_featured' => 'boolean',
            'badge_text' => 'nullable|string|max:50',
            'badge_color' => 'nullable|string|max:30',
        ]);

        $maxProjects = $validated['max_projects'] ?? ($validated['type'] === 'credit_topup' ? 0 : 1);
        $allowStudio = $request->has('allow_studio') ? $request->boolean('allow_studio') : true;
        $allowCustomDomain = $request->boolean('allow_custom_domain');
        $allowSourceExport = $request->boolean('allow_source_export');
        $allowAndroidBuild = $request->boolean('allow_android_build');

        $featuresJson = [
            'create_project' => $maxProjects > 0,
            'max_projects' => (int) $maxProjects,
            'allow_studio' => $allowStudio,
            'allow_custom_domain' => $allowCustomDomain,
            'allow_source_export' => $allowSourceExport,
            'allow_android_build' => $allowAndroidBuild,
            'ai_credits_bonus' => (int) $validated['ai_credits_bonus'],
        ];

        $plan = Plan::create([
            'name' => $validated['name'],
            'slug' => strtolower($validated['slug']),
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'price' => $validated['price'],
            'ai_credits_bonus' => $validated['ai_credits_bonus'],
            'duration_days' => $validated['duration_days'] ?? null,
            'max_projects' => $maxProjects,
            'allow_studio' => $allowStudio,
            'allow_custom_domain' => $allowCustomDomain,
            'allow_source_export' => $allowSourceExport,
            'allow_android_build' => $allowAndroidBuild,
            'features' => !empty($validated['features']) ? array_values(array_filter($validated['features'])) : null,
            'features_json' => $featuresJson,
            'is_active' => true,
            'is_featured' => $request->boolean('is_featured'),
            'badge_text' => $validated['badge_text'] ?? null,
            'badge_color' => $validated['badge_color'] ?? '#008fff',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Paket {$plan->name} berhasil ditambahkan.",
            'plan' => $plan->fresh()->loadCount('users'),
        ]);
    }

    public function update(Request $request, Plan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'type' => 'nullable|in:subscription,one_time,credit_topup',
            'price' => 'required|integer|min:0',
            'ai_credits_bonus' => 'required|integer|min:0',
            'duration_days' => 'nullable|integer|min:1',
            'max_projects' => 'nullable|integer|min:0',
            'allow_studio' => 'boolean',
            'allow_custom_domain' => 'boolean',
            'allow_source_export' => 'boolean',
            'allow_android_build' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'string|max:255',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'badge_text' => 'nullable|string|max:50',
            'badge_color' => 'nullable|string|max:30',
        ]);

        $maxProjects = $request->has('max_projects') ? (int) ($validated['max_projects'] ?? 0) : ($plan->max_projects ?? 1);
        $allowStudio = $request->has('allow_studio') ? $request->boolean('allow_studio') : $plan->allow_studio;
        $allowCustomDomain = $request->has('allow_custom_domain') ? $request->boolean('allow_custom_domain') : $plan->allow_custom_domain;
        $allowSourceExport = $request->has('allow_source_export') ? $request->boolean('allow_source_export') : $plan->allow_source_export;
        $allowAndroidBuild = $request->has('allow_android_build') ? $request->boolean('allow_android_build') : $plan->allow_android_build;

        $featuresJson = [
            'create_project' => $maxProjects > 0,
            'max_projects' => $maxProjects,
            'allow_studio' => $allowStudio,
            'allow_custom_domain' => $allowCustomDomain,
            'allow_source_export' => $allowSourceExport,
            'allow_android_build' => $allowAndroidBuild,
            'ai_credits_bonus' => (int) $validated['ai_credits_bonus'],
        ];

        $updatePayload = [
            'name' => $validated['name'],
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $plan->description,
            'type' => $validated['type'] ?? $plan->type,
            'price' => $validated['price'],
            'ai_credits_bonus' => $validated['ai_credits_bonus'],
            'duration_days' => $validated['duration_days'] ?? null,
            'max_projects' => $maxProjects,
            'allow_studio' => $allowStudio,
            'allow_custom_domain' => $allowCustomDomain,
            'allow_source_export' => $allowSourceExport,
            'allow_android_build' => $allowAndroidBuild,
            'features_json' => $featuresJson,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $plan->is_active,
            'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : $plan->is_featured,
            'badge_text' => array_key_exists('badge_text', $validated) ? $validated['badge_text'] : $plan->badge_text,
            'badge_color' => array_key_exists('badge_color', $validated) ? $validated['badge_color'] : $plan->badge_color,
        ];

        if (array_key_exists('features', $validated)) {
            $updatePayload['features'] = !empty($validated['features'])
                ? array_values(array_filter($validated['features']))
                : null;
        }

        $plan->update($updatePayload);

        return response()->json([
            'status' => 'success',
            'message' => "Paket {$plan->name} berhasil diperbarui.",
            'plan' => $plan->fresh()->loadCount('users'),
        ]);
    }

    public function toggle(Plan $plan): JsonResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return response()->json([
            'status' => 'success',
            'message' => "Status paket {$plan->name} berhasil diubah.",
            'is_active' => $plan->is_active,
        ]);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        if ($plan->transactions()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Paket yang memiliki riwayat transaksi tidak dapat dihapus permanen. Nonaktifkan saja agar data faktur tetap utuh.',
            ], 422);
        }

        $planName = $plan->name;
        $plan->users()->update(['plan_id' => null]);
        $plan->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Paket {$planName} berhasil dihapus.",
        ]);
    }
}
