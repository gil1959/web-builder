<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Hosting\ProjectExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectExportController extends Controller
{
    public function download(Request $request, Project $project, ProjectExportService $exportService): BinaryFileResponse
    {
        if ($request->user()->id !== $project->user_id && ! $request->user()->isAdmin()) {
            abort(403, 'Akses unduh ditolak.');
        }

        if (! $request->user()->canExportSource()) {
            abort(403, 'Paket langganan Anda belum mencakup fitur ekspor arsip ZIP sumber kode.');
        }

        $zipPath = $exportService->generateZip($project);

        return response()->download($zipPath, "{$project->subdomain}_source_code.zip");
    }
}

