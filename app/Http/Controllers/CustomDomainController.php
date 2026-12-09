<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Hosting\CustomDomainManager;
use App\Services\Hosting\SubdomainProvisioner;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CustomDomainController extends Controller
{
    public function store(
        Request $request,
        Project $project,
        CustomDomainManager $domainManager,
        SubdomainProvisioner $provisioner
    ): JsonResponse {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'custom_domain' => 'required|string|max:255',
        ]);

        try {
            $result = $domainManager->linkCustomDomain($project, $validated['custom_domain'], $request->getHost());
            $freshProject = $project->fresh();

            $message = ($result['verified'] ?? false)
                ? (string) ($result['dns']['message'] ?? "Domain kustom {$freshProject->custom_domain} berhasil dihubungkan dan terverifikasi.")
                : "Domain kustom {$freshProject->custom_domain} berhasil disimpan. Pastikan DNS mengarah ke server ini lalu klik Verifikasi Status DNS.";

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'custom_domain' => $freshProject->custom_domain,
                'custom_domain_verified' => (bool) $freshProject->custom_domain_verified,
                'dns' => $result['dns'] ?? null,
                'cpanel_provision' => $result['cpanel_provision'] ?? null,
                'live_url' => $provisioner->getProjectLiveUrl($freshProject, $request->getHost()),
                'display_domain' => $provisioner->getProjectDisplayDomain($freshProject, $request->getHost()),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function verify(
        Request $request,
        Project $project,
        CustomDomainManager $domainManager,
        SubdomainProvisioner $provisioner
    ): JsonResponse {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $result = $domainManager->verifyDns($project, $request->getHost());
        $freshProject = $project->fresh();

        return response()->json(array_merge($result, [
            'custom_domain' => $freshProject->custom_domain,
            'custom_domain_verified' => (bool) $freshProject->custom_domain_verified,
            'live_url' => $provisioner->getProjectLiveUrl($freshProject, $request->getHost()),
            'display_domain' => $provisioner->getProjectDisplayDomain($freshProject, $request->getHost()),
        ]));
    }

    public function destroy(
        Request $request,
        Project $project,
        CustomDomainManager $domainManager,
        SubdomainProvisioner $provisioner
    ): JsonResponse {
        if ($request->user()->id !== $project->user_id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $result = $domainManager->unlinkCustomDomain($project);
        $freshProject = $project->fresh();

        return response()->json([
            'status' => 'success',
            'message' => $result['removed_domain'] !== ''
                ? "Domain kustom {$result['removed_domain']} berhasil dilepas dari proyek."
                : 'Domain kustom berhasil dibersihkan.',
            'custom_domain' => null,
            'custom_domain_verified' => false,
            'live_url' => $provisioner->getProjectLiveUrl($freshProject, $request->getHost()),
            'display_domain' => $provisioner->getProjectDisplayDomain($freshProject, $request->getHost()),
        ]);
    }
}
