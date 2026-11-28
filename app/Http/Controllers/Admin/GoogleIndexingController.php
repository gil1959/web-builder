<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\GoogleIndexingLog;
use App\Services\SiteSettingService;
use App\Services\UrlSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GoogleIndexingController extends Controller
{
    public function stats(UrlSubmissionService $submitter): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'indexingDashboard' => $submitter->getIndexingDashboardStats(),
            'indexingOAuth' => $submitter->getOAuthMetadata(),
            'saMeta' => $submitter->getServiceAccountMetadata(),
        ]);
    }

    public function uploadJson(Request $request, UrlSubmissionService $submitter): JsonResponse
    {
        $request->validate([
            'json_file' => 'required_without:file|nullable|file|mimes:json,txt|max:1024',
            'file' => 'required_without:json_file|nullable|file|mimes:json,txt|max:1024',
        ], [
            'json_file.required_without' => 'Pilih file Service Account Private Key (.json) terlebih dahulu.',
        ]);

        $uploaded = $request->file('json_file') ?: $request->file('file');
        $raw = (string) file_get_contents($uploaded->getRealPath());

        try {
            $saMeta = $submitter->saveServiceAccountJson($raw);

            return response()->json([
                'status' => 'success',
                'message' => 'File JSON Service Account berhasil disimpan dan aktif di Server.',
                'saMeta' => $saMeta,
                'indexingDashboard' => $submitter->getIndexingDashboardStats(),
                'indexingOAuth' => $submitter->getOAuthMetadata(),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function deleteJson(UrlSubmissionService $submitter): JsonResponse
    {
        $submitter->removeServiceAccountJson();

        return response()->json([
            'status' => 'success',
            'message' => 'File JSON Service Account berhasil dihapus dari Server.',
            'saMeta' => $submitter->getServiceAccountMetadata(),
            'indexingDashboard' => $submitter->getIndexingDashboardStats(),
            'indexingOAuth' => $submitter->getOAuthMetadata(),
        ]);
    }

    public function oauthRedirect(
        Request $request,
        SiteSettingService $settings,
        UrlSubmissionService $submitter
    ): RedirectResponse {
        $clientId = trim((string) $settings->get('integration_google', 'client_id', ''));
        $clientSecret = trim((string) $settings->get('integration_google', 'client_secret', ''));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()
                ->route('admin.settings.general', ['tab' => 'submit_url'])
                ->with('error', 'Client ID dan Client Secret Google belum diisi di tab Integrasi.');
        }

        $state = Str::random(40);
        $request->session()->put('indexing_oauth_state', $state);

        return redirect()->away($submitter->buildOAuthAuthorizationUrl($state));
    }

    public function oauthCallback(
        Request $request,
        UrlSubmissionService $submitter
    ): RedirectResponse {
        if ($request->has('error')) {
            return redirect()
                ->route('admin.settings.general', ['tab' => 'submit_url'])
                ->with('error', 'Koneksi Google OAuth dibatalkan: ' . $request->query('error'));
        }

        $expectedState = $request->session()->pull('indexing_oauth_state');
        $incomingState = $request->query('state');

        if (!$expectedState || !$incomingState || !hash_equals($expectedState, $incomingState)) {
            return redirect()
                ->route('admin.settings.general', ['tab' => 'submit_url'])
                ->with('error', 'Sesi OAuth Google Indexing tidak valid atau telah kedaluwarsa.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()
                ->route('admin.settings.general', ['tab' => 'submit_url'])
                ->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        $res = $submitter->exchangeOAuthCode($code);

        if (($res['status'] ?? 'error') === 'success') {
            return redirect()
                ->route('admin.settings.general', ['tab' => 'submit_url'])
                ->with('message', $res['message']);
        }

        return redirect()
            ->route('admin.settings.general', ['tab' => 'submit_url'])
            ->with('error', $res['message'] ?? 'Gagal menghubungkan akun Google OAuth.');
    }

    public function oauthDisconnect(UrlSubmissionService $submitter): JsonResponse
    {
        $submitter->disconnectOAuth();

        return response()->json([
            'status' => 'success',
            'message' => 'Koneksi akun Google OAuth berhasil diputuskan.',
            'indexingOAuth' => $submitter->getOAuthMetadata(),
            'indexingDashboard' => $submitter->getIndexingDashboardStats(),
        ]);
    }

    public function submitSingle(Request $request, UrlSubmissionService $submitter): JsonResponse
    {
        $validated = $request->validate([
            'url' => 'required|url|max:1024',
            'action_type' => 'nullable|in:URL_UPDATED,URL_DELETED',
            'auth_mode' => 'nullable|in:json,oauth',
        ], [
            'url.required' => 'URL wajib diisi.',
            'url.url' => 'Format URL tidak valid.',
        ]);

        $actionType = $validated['action_type'] ?? 'URL_UPDATED';
        $authMode = $validated['auth_mode'] ?? 'json';

        $res = $submitter->submitSingleUrlToGoogle(
            $validated['url'],
            $actionType,
            $authMode,
            $request->user()?->id
        );

        return response()->json($res, 200);
    }

    public function sitemapUrls(): JsonResponse
    {
        $urls = [
            url('/'),
            url('/artikel'),
            url('/kebijakan-privasi'),
            url('/syarat-ketentuan'),
        ];

        $slugs = Article::where('is_published', true)->pluck('slug');
        foreach ($slugs as $slug) {
            $urls[] = url('/artikel/' . $slug);
        }

        return response()->json([
            'status' => 'success',
            'urls' => array_values(array_unique($urls)),
        ]);
    }

    public function clearLogs(UrlSubmissionService $submitter): JsonResponse
    {
        if (Schema::hasTable('google_indexing_logs')) {
            GoogleIndexingLog::query()->delete();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Seluruh riwayat log Google Indexing berhasil dibersihkan.',
            'indexingDashboard' => $submitter->getIndexingDashboardStats(),
        ]);
    }
}
