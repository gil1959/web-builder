<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Hosting\CustomDomainManager;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CustomDomainController extends Controller
{
    public function store(Request $request, Project $project, CustomDomainManager $domainManager): JsonResponse
    {
        $validated = $request->validate([
            'custom_domain' => 'required|string|max:255',
        ]);

        try {
            $domainManager->linkCustomDomain($project, $validated['custom_domain']);

            return response()->json([
                'status' => 'success',
                'message' => "Domain kustom {$validated['custom_domain']} berhasil dihubungkan.",
                'custom_domain' => $project->fresh()->custom_domain,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function verify(Request $request, Project $project, CustomDomainManager $domainManager): JsonResponse
    {
        $result = $domainManager->verifyDns($project);

        return response()->json($result);
    }
}
