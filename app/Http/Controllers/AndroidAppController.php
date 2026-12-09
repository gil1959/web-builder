<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Hosting\AndroidBuildService;
use App\Services\Hosting\AndroidIconGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AndroidAppController extends Controller
{
    public function compile(Request $request, Project $project, AndroidBuildService $buildService): JsonResponse
    {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'package_name' => 'required|string|regex:/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+[0-9a-z_]$/i',
            'app_name' => 'required|string|max:100',
            'custom_icon' => 'nullable|image|max:4096',
        ]);

        $explicitIconPath = null;
        if ($request->hasFile('custom_icon')) {
            $iconFile = $request->file('custom_icon');
            $ext = strtolower($iconFile->getClientOriginalExtension() ?: 'png');
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $ext = 'png';
            }
            $destDir = $project->absolute_storage_path . '/public/images';
            File::ensureDirectoryExists($destDir);
            // Bersihkan file app-icon lama dengan ekstensi berbeda
            foreach (['png', 'jpg', 'jpeg', 'webp'] as $oldExt) {
                $old = "{$destDir}/app-icon.{$oldExt}";
                if (File::exists($old)) {
                    @File::delete($old);
                }
            }
            $targetPath = "{$destDir}/app-icon.{$ext}";
            try {
                $iconFile->move($destDir, "app-icon.{$ext}");
            } catch (\Throwable $e) {
                File::put($targetPath, (string) File::get($iconFile->getRealPath()));
            }
            $explicitIconPath = $targetPath;
        }

        try {
            $result = $buildService->compileAndroidApp(
                $project,
                $validated['package_name'],
                $validated['app_name'],
                $explicitIconPath
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menampilkan pratinjau PNG (192x192) ikon aplikasi APK yang akan dipasang di HP Android.
     */
    public function iconPreview(Request $request, Project $project, AndroidIconGenerator $iconGenerator): Response
    {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $appName = trim((string) ($project->android_app_name ?: $project->name));
        $pngBytes = $iconGenerator->generatePreviewPngBytes(
            $project->absolute_storage_path . '/public',
            $appName
        );

        if ($pngBytes === '') {
            abort(404, 'Pratinjau ikon aplikasi tidak tersedia.');
        }

        return response($pngBytes, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function downloadApk(Project $project): BinaryFileResponse
    {
        $paths = [
            public_path("storage/builds/{$project->id}/app-release.apk"),
            storage_path("app/public/builds/{$project->id}/app-release.apk"),
        ];

        foreach ($paths as $path) {
            if (File::exists($path)) {
                return response()->download($path, "{$project->subdomain}-release.apk", [
                    'Content-Type' => 'application/vnd.android.package-archive',
                ]);
            }
        }

        abort(404, 'Berkas APK belum dikompilasi atau tidak ditemukan.');
    }

    public function downloadAab(Project $project): BinaryFileResponse
    {
        $paths = [
            public_path("storage/builds/{$project->id}/app-release.aab"),
            storage_path("app/public/builds/{$project->id}/app-release.aab"),
        ];

        foreach ($paths as $path) {
            if (File::exists($path)) {
                return response()->download($path, "{$project->subdomain}-release.aab", [
                    'Content-Type' => 'application/octet-stream',
                ]);
            }
        }

        abort(404, 'Berkas AAB belum dikompilasi atau tidak ditemukan.');
    }
}
