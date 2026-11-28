<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Hosting\AndroidBuildService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AndroidAppController extends Controller
{
    public function compile(Request $request, Project $project, AndroidBuildService $buildService): JsonResponse
    {
        $validated = $request->validate([
            'package_name' => 'required|string|regex:/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+[0-9a-z_]$/i',
            'app_name' => 'required|string|max:100',
        ]);

        try {
            $result = $buildService->compileAndroidApp($project, $validated['package_name'], $validated['app_name']);

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], 500);
        }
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

