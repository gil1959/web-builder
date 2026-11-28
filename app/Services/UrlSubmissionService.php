<?php

namespace App\Services;

use App\Models\GoogleIndexingLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class UrlSubmissionService
{
    public const DAILY_QUOTA_LIMIT = 200;

    public function __construct(
        protected SiteSettingService $settings
    ) {}

    public function getServiceAccountPath(): string
    {
        return storage_path('app/private/google-indexing-sa.json');
    }

    public function getServiceAccountData(): ?array
    {
        $path = $this->getServiceAccountPath();
        if (File::exists($path)) {
            $decoded = json_decode((string) File::get($path), true);
            if (is_array($decoded) && !empty($decoded['client_email']) && !empty($decoded['private_key'])) {
                return $decoded;
            }
        }

        $legacyRaw = trim((string) $this->settings->get('submit_url', 'google_service_account_json', ''));
        if ($legacyRaw !== '') {
            $decoded = json_decode($legacyRaw, true);
            if (is_array($decoded) && !empty($decoded['client_email']) && !empty($decoded['private_key'])) {
                return $decoded;
            }
        }

        return null;
    }

    public function getServiceAccountMetadata(): array
    {
        $sa = $this->getServiceAccountData();

        return [
            'google_sa_configured' => $sa !== null,
            'google_sa_email' => $sa['client_email'] ?? $this->settings->get('submit_url', 'google_sa_email', ''),
            'google_sa_project_id' => $sa['project_id'] ?? $this->settings->get('submit_url', 'google_sa_project_id', ''),
            'google_sa_uploaded_at' => $this->settings->get('submit_url', 'google_sa_uploaded_at', ''),
        ];
    }

    public function saveServiceAccountJson(string $rawJson): array
    {
        $decoded = json_decode(trim($rawJson), true);
        if (!is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            throw new \InvalidArgumentException('Format berkas JSON Google Service Account tidak valid. Pastikan terdapat client_email dan private_key.');
        }

        $pkey = @openssl_pkey_get_private((string) $decoded['private_key']);
        if ($pkey === false) {
            throw new \InvalidArgumentException('Private key di dalam berkas JSON Service Account tidak dapat dibaca OpenSSL.');
        }

        $path = $this->getServiceAccountPath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $uploadedAt = now()->toDateTimeString();
        $this->settings->setGroup('submit_url', [
            'google_sa_email' => (string) $decoded['client_email'],
            'google_sa_project_id' => (string) ($decoded['project_id'] ?? ''),
            'google_sa_uploaded_at' => $uploadedAt,
            'google_service_account_json' => '',
            'active_mode' => 'json',
        ]);

        Cache::forget('google_indexing_sa_token_' . md5((string) $decoded['client_email']));

        return [
            'google_sa_configured' => true,
            'google_sa_email' => (string) $decoded['client_email'],
            'google_sa_project_id' => (string) ($decoded['project_id'] ?? ''),
            'google_sa_uploaded_at' => $uploadedAt,
        ];
    }

    public function removeServiceAccountJson(): void
    {
        $sa = $this->getServiceAccountData();
        if (!empty($sa['client_email'])) {
            Cache::forget('google_indexing_sa_token_' . md5((string) $sa['client_email']));
        }

        $path = $this->getServiceAccountPath();
        if (File::exists($path)) {
            File::delete($path);
        }

        $this->settings->setGroup('submit_url', [
            'google_sa_email' => '',
            'google_sa_project_id' => '',
            'google_sa_uploaded_at' => '',
            'google_service_account_json' => '',
        ]);
    }

    public function getOAuthRedirectUri(): string
    {
        return url('/admin/settings/general/indexing/oauth/callback');
    }

    public function getOAuthMetadata(): array
    {
        $clientId = trim((string) $this->settings->get('integration_google', 'client_id', ''), " \t\n\r\0\x0B\"'");
        $clientSecret = trim((string) $this->settings->get('integration_google', 'client_secret', ''), " \t\n\r\0\x0B\"'");
        $accessToken = trim((string) $this->settings->get('submit_url', 'oauth_access_token', ''));
        $refreshToken = trim((string) $this->settings->get('submit_url', 'oauth_refresh_token', ''));
        $email = trim((string) $this->settings->get('submit_url', 'oauth_email', ''));
        $expiresAt = trim((string) $this->settings->get('submit_url', 'oauth_expires_at', ''));

        $saConfigured = $this->getServiceAccountData() !== null;
        $oauthConnected = $accessToken !== '' || $refreshToken !== '';
        $savedMode = (string) $this->settings->get('submit_url', 'active_mode', '');

        if (!in_array($savedMode, ['json', 'oauth'], true)) {
            $activeMode = $saConfigured ? 'json' : ($oauthConnected ? 'oauth' : 'json');
        } elseif ($savedMode === 'oauth' && !$oauthConnected && $saConfigured) {
            $activeMode = 'json';
        } elseif ($savedMode === 'json' && !$saConfigured && $oauthConnected) {
            $activeMode = 'oauth';
        } else {
            $activeMode = $savedMode;
        }

        return [
            'oauth_connected' => $oauthConnected,
            'oauth_email' => $email,
            'oauth_expires_at' => $expiresAt,
            'oauth_client_configured' => $clientId !== '' && $clientSecret !== '',
            'oauth_redirect_uri' => $this->getOAuthRedirectUri(),
            'active_mode' => $activeMode,
        ];
    }

    public function buildOAuthAuthorizationUrl(string $state): string
    {
        $clientId = trim((string) $this->settings->get('integration_google', 'client_id', ''), " \t\n\r\0\x0B\"'");

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $this->getOAuthRedirectUri(),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/indexing https://www.googleapis.com/auth/userinfo.email',
            'state' => $state,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $query;
    }

    public function exchangeOAuthCode(string $code): array
    {
        $clientId = trim((string) $this->settings->get('integration_google', 'client_id', ''), " \t\n\r\0\x0B\"'");
        $clientSecret = trim((string) $this->settings->get('integration_google', 'client_secret', ''), " \t\n\r\0\x0B\"'");

        if ($clientId === '' || $clientSecret === '') {
            return ['status' => 'error', 'message' => 'Google Client ID & Client Secret belum diisi pada tab Integrasi.'];
        }

        try {
            $tokenResp = Http::withoutVerifying()
                ->asForm()
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => $this->getOAuthRedirectUri(),
                    'grant_type' => 'authorization_code',
                ]);

            if (!$tokenResp->successful() || empty($tokenResp->json('access_token'))) {
                $errDesc = $tokenResp->json('error_description') ?? $tokenResp->json('error') ?? ('HTTP ' . $tokenResp->status());
                return ['status' => 'error', 'message' => 'Gagal menukar kode OAuth Google: ' . $errDesc];
            }

            $accessToken = (string) $tokenResp->json('access_token');
            $refreshToken = (string) ($tokenResp->json('refresh_token') ?? $this->settings->get('submit_url', 'oauth_refresh_token', ''));
            $expiresIn = max(60, (int) $tokenResp->json('expires_in', 3600));
            $expiresAt = now()->addSeconds($expiresIn)->toDateTimeString();

            $email = (string) $this->settings->get('submit_url', 'oauth_email', '');
            $userResp = Http::withoutVerifying()
                ->withToken($accessToken)
                ->timeout(10)
                ->get('https://www.googleapis.com/oauth2/v2/userinfo');

            if ($userResp->successful() && !empty($userResp->json('email'))) {
                $email = (string) $userResp->json('email');
            }

            $this->settings->setGroup('submit_url', [
                'oauth_access_token' => $accessToken,
                'oauth_refresh_token' => $refreshToken,
                'oauth_expires_at' => $expiresAt,
                'oauth_email' => $email,
                'active_mode' => 'oauth',
            ]);

            return [
                'status' => 'success',
                'email' => $email,
                'message' => 'Akun Google berhasil dihubungkan untuk Google Indexing API' . ($email ? " ({$email})" : '.'),
            ];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => 'Gagal menghubungi Google OAuth: ' . $e->getMessage()];
        }
    }

    public function disconnectOAuth(): void
    {
        $saConfigured = $this->getServiceAccountData() !== null;

        $this->settings->setGroup('submit_url', [
            'oauth_access_token' => '',
            'oauth_refresh_token' => '',
            'oauth_expires_at' => '',
            'oauth_email' => '',
            'active_mode' => $saConfigured ? 'json' : 'oauth',
        ]);
    }

    public function getOAuthAccessToken(): array
    {
        $accessToken = trim((string) $this->settings->get('submit_url', 'oauth_access_token', ''));
        $refreshToken = trim((string) $this->settings->get('submit_url', 'oauth_refresh_token', ''));
        $expiresAtRaw = trim((string) $this->settings->get('submit_url', 'oauth_expires_at', ''));

        $isExpired = true;
        if ($accessToken !== '' && $expiresAtRaw !== '') {
            try {
                $isExpired = Carbon::parse($expiresAtRaw)->subSeconds(60)->isPast();
            } catch (\Throwable $e) {
                $isExpired = true;
            }
        }

        if ($accessToken !== '' && !$isExpired) {
            return ['access_token' => $accessToken];
        }

        if ($refreshToken === '') {
            if ($accessToken !== '') {
                return ['access_token' => $accessToken];
            }
            return ['error' => 'Akun Google OAuth 2.0 belum terhubung atau sesi telah berakhir. Silakan hubungkan kembali akun Google Anda.'];
        }

        $clientId = trim((string) $this->settings->get('integration_google', 'client_id', ''), " \t\n\r\0\x0B\"'");
        $clientSecret = trim((string) $this->settings->get('integration_google', 'client_secret', ''), " \t\n\r\0\x0B\"'");

        if ($clientId === '' || $clientSecret === '') {
            return ['error' => 'Client ID dan Client Secret Google belum dikonfigurasi pada tab Integrasi.'];
        }

        try {
            $resp = Http::withoutVerifying()
                ->asForm()
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'refresh_token' => $refreshToken,
                    'grant_type' => 'refresh_token',
                ]);

            if ($resp->successful() && !empty($resp->json('access_token'))) {
                $newToken = (string) $resp->json('access_token');
                $expiresIn = max(60, (int) $resp->json('expires_in', 3600));
                $this->settings->setGroup('submit_url', [
                    'oauth_access_token' => $newToken,
                    'oauth_expires_at' => now()->addSeconds($expiresIn)->toDateTimeString(),
                ]);
                return ['access_token' => $newToken];
            }

            return [
                'error' => 'Gagal memperbarui token Google OAuth: ' . ($resp->json('error_description') ?? $resp->json('error') ?? ('HTTP ' . $resp->status())),
            ];
        } catch (\Throwable $e) {
            return ['error' => 'Gagal memperbarui token Google OAuth: ' . $e->getMessage()];
        }
    }

    public function getCachedServiceAccountToken(array $sa): array
    {
        $cacheKey = 'google_indexing_sa_token_' . md5((string) ($sa['client_email'] ?? 'sa'));
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return ['access_token' => $cached];
        }

        $res = $this->requestGoogleAccessToken($sa);
        if (!empty($res['access_token'])) {
            Cache::put($cacheKey, $res['access_token'], now()->addMinutes(50));
        }

        return $res;
    }

    public function testGoogleServiceAccount(): array
    {
        $sa = $this->getServiceAccountData();
        if (!$sa) {
            return [
                'status' => 'error',
                'message' => 'Berkas JSON Google Service Account belum diunggah.',
            ];
        }

        try {
            $tokenRes = $this->requestGoogleAccessToken($sa);
            if (!empty($tokenRes['access_token'])) {
                Cache::put(
                    'google_indexing_sa_token_' . md5((string) $sa['client_email']),
                    $tokenRes['access_token'],
                    now()->addMinutes(50)
                );

                return [
                    'status' => 'success',
                    'message' => "Autentikasi Google Indexing API berhasil untuk {$sa['client_email']}. Pastikan email tersebut sudah ditambahkan sebagai Owner di Google Search Console properti Anda.",
                    'client_email' => $sa['client_email'],
                    'project_id' => $sa['project_id'] ?? '',
                ];
            }

            return [
                'status' => 'error',
                'message' => 'Google OAuth menolak Service Account: ' . ($tokenRes['error'] ?? 'Gagal mendapatkan Access Token.'),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => 'Gagal menghubungi Google OAuth: ' . $e->getMessage(),
            ];
        }
    }

    public function submitSingleUrlToGoogle(
        string $url,
        string $actionType = 'URL_UPDATED',
        string $mode = 'json',
        ?int $userId = null
    ): array {
        $actionType = in_array($actionType, ['URL_UPDATED', 'URL_DELETED'], true) ? $actionType : 'URL_UPDATED';
        $mode = in_array($mode, ['json', 'oauth'], true) ? $mode : 'json';

        $usedToday = $this->getQuotaUsedToday();
        if ($usedToday >= self::DAILY_QUOTA_LIMIT) {
            $log = $this->recordIndexingLog(
                $url,
                $actionType,
                $mode,
                429,
                false,
                'Kuota harian Google Indexing API (200 URL/hari) telah tercapai.',
                null,
                $userId
            );

            return [
                'status' => 'error',
                'http_code' => 429,
                'message' => 'Kuota harian 200 URL telah habis untuk hari ini.',
                'log' => $log,
                'stats' => $this->getIndexingDashboardStats(),
            ];
        }

        $sa = $this->getServiceAccountData();
        if ($mode === 'oauth') {
            $tokenRes = $this->getOAuthAccessToken();
        } else {
            if (!$sa) {
                $log = $this->recordIndexingLog(
                    $url,
                    $actionType,
                    $mode,
                    401,
                    false,
                    'File JSON Service Account belum diunggah di Server.',
                    null,
                    $userId
                );

                return [
                    'status' => 'error',
                    'http_code' => 401,
                    'message' => 'File JSON Service Account belum diunggah di Server.',
                    'log' => $log,
                    'stats' => $this->getIndexingDashboardStats(),
                ];
            }
            $tokenRes = $this->getCachedServiceAccountToken($sa);
        }

        $accessToken = $tokenRes['access_token'] ?? null;
        if (!$accessToken) {
            $errMsg = (string) ($tokenRes['error'] ?? 'Gagal memperoleh Google Access Token.');
            $log = $this->recordIndexingLog($url, $actionType, $mode, 401, false, $errMsg, null, $userId);

            return [
                'status' => 'error',
                'http_code' => 401,
                'message' => $errMsg,
                'log' => $log,
                'stats' => $this->getIndexingDashboardStats(),
            ];
        }

        $this->settings->set('submit_url', 'active_mode', $mode);

        try {
            $resp = Http::withoutVerifying()
                ->withToken($accessToken)
                ->timeout(15)
                ->post('https://indexing.googleapis.com/v3/urlNotifications:publish', [
                    'url' => $url,
                    'type' => $actionType,
                ]);

            $statusCode = $resp->status();
            $isSuccess = $resp->successful();
            $rawBody = substr($resp->body(), 0, 2000);

            if ($isSuccess) {
                $notifyTime = $resp->json('urlNotificationMetadata.latestUpdate.notifyTime')
                    ?? $resp->json('urlNotificationMetadata.latestRemove.notifyTime')
                    ?? now()->toIso8601String();
                $msg = "Sukses ({$statusCode} OK) - {$actionType} diterima Google pada {$notifyTime}";
            } else {
                $apiMsg = $resp->json('error.message') ?? ('HTTP ' . $statusCode);
                $hint = '';
                if ($statusCode === 403 && $mode === 'json' && !empty($sa['client_email'])) {
                    $hint = " (Pastikan {$sa['client_email']} berstatus Owner di Google Search Console)";
                } elseif ($statusCode === 403 && $mode === 'oauth') {
                    $hint = ' (Pastikan akun Google OAuth terdaftar sebagai Owner di Search Console property)';
                }
                $msg = "Error {$statusCode}: {$apiMsg}{$hint}";
            }

            $log = $this->recordIndexingLog($url, $actionType, $mode, $statusCode, $isSuccess, $msg, $rawBody, $userId);

            return [
                'status' => $isSuccess ? 'success' : 'error',
                'http_code' => $statusCode,
                'message' => $msg,
                'log' => $log,
                'stats' => $this->getIndexingDashboardStats(),
            ];
        } catch (\Throwable $e) {
            $errMsg = 'Koneksi ke Google Indexing API gagal: ' . $e->getMessage();
            $log = $this->recordIndexingLog($url, $actionType, $mode, 0, false, $errMsg, null, $userId);

            return [
                'status' => 'error',
                'http_code' => 0,
                'message' => $errMsg,
                'log' => $log,
                'stats' => $this->getIndexingDashboardStats(),
            ];
        }
    }

    public function getQuotaUsedToday(): int
    {
        if (!Schema::hasTable('google_indexing_logs')) {
            return 0;
        }

        return (int) GoogleIndexingLog::whereDate('created_at', today())
            ->where('is_success', true)
            ->count();
    }

    public function getIndexingDashboardStats(): array
    {
        $oauth = $this->getOAuthMetadata();
        $saMeta = $this->getServiceAccountMetadata();
        $activeMode = $oauth['active_mode'];
        $modeReady = $activeMode === 'oauth' ? $oauth['oauth_connected'] : $saMeta['google_sa_configured'];

        if (!Schema::hasTable('google_indexing_logs')) {
            return [
                'total_submitted' => 0,
                'total_success' => 0,
                'total_failed' => 0,
                'success_rate' => 0,
                'quota_limit' => self::DAILY_QUOTA_LIMIT,
                'quota_used_today' => 0,
                'quota_remaining' => self::DAILY_QUOTA_LIMIT,
                'active_mode' => $activeMode,
                'mode_ready' => $modeReady,
                'chart_7d' => $this->buildEmptyChart7d(),
                'recent_logs' => [],
            ];
        }

        $total = (int) GoogleIndexingLog::count();
        $success = (int) GoogleIndexingLog::where('is_success', true)->count();
        $failed = max(0, $total - $success);
        $rate = $total > 0 ? (int) round(($success / $total) * 100) : 0;
        $usedToday = $this->getQuotaUsedToday();
        $remaining = max(0, self::DAILY_QUOTA_LIMIT - $usedToday);

        $start = now()->subDays(6)->startOfDay();
        $rows = GoogleIndexingLog::where('created_at', '>=', $start)
            ->get(['created_at', 'is_success']);

        $byDate = [];
        foreach ($rows as $row) {
            $d = $row->created_at?->format('Y-m-d');
            if (!$d) {
                continue;
            }
            if (!isset($byDate[$d])) {
                $byDate[$d] = ['success' => 0, 'failed' => 0];
            }
            if ($row->is_success) {
                $byDate[$d]['success']++;
            } else {
                $byDate[$d]['failed']++;
            }
        }

        $dayNames = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];

        $chart7d = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateStr = $day->format('Y-m-d');
            $counts = $byDate[$dateStr] ?? ['success' => 0, 'failed' => 0];
            $chart7d[] = [
                'date' => $dateStr,
                'label' => $dayNames[(int) $day->dayOfWeek] ?? $day->format('D'),
                'full_date' => $day->format('d M Y'),
                'success' => $counts['success'],
                'failed' => $counts['failed'],
            ];
        }

        $recentLogs = GoogleIndexingLog::latest('id')
            ->limit(50)
            ->get()
            ->map(function (GoogleIndexingLog $log) {
                return [
                    'id' => $log->id,
                    'url' => $log->url,
                    'action_type' => $log->action_type,
                    'auth_mode' => $log->auth_mode,
                    'status_code' => $log->status_code,
                    'is_success' => $log->is_success,
                    'response_message' => $log->response_message,
                    'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
                    'created_human' => $log->created_at?->format('d M Y H:i'),
                ];
            })
            ->values()
            ->all();

        return [
            'total_submitted' => $total,
            'total_success' => $success,
            'total_failed' => $failed,
            'success_rate' => $rate,
            'quota_limit' => self::DAILY_QUOTA_LIMIT,
            'quota_used_today' => $usedToday,
            'quota_remaining' => $remaining,
            'active_mode' => $activeMode,
            'mode_ready' => $modeReady,
            'chart_7d' => $chart7d,
            'recent_logs' => $recentLogs,
        ];
    }

    protected function buildEmptyChart7d(): array
    {
        $dayNames = [0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];
        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $chart[] = [
                'date' => $day->format('Y-m-d'),
                'label' => $dayNames[(int) $day->dayOfWeek] ?? $day->format('D'),
                'full_date' => $day->format('d M Y'),
                'success' => 0,
                'failed' => 0,
            ];
        }
        return $chart;
    }

    protected function recordIndexingLog(
        string $url,
        string $actionType,
        string $authMode,
        int $statusCode,
        bool $isSuccess,
        string $responseMessage,
        ?string $responseBody = null,
        ?int $userId = null
    ): ?array {
        if (!Schema::hasTable('google_indexing_logs')) {
            return null;
        }

        $row = GoogleIndexingLog::create([
            'url' => mb_substr($url, 0, 1024),
            'action_type' => $actionType,
            'auth_mode' => $authMode,
            'status_code' => $statusCode,
            'is_success' => $isSuccess,
            'response_message' => $responseMessage,
            'response_body' => $responseBody,
            'user_id' => $userId ?? auth()->id(),
        ]);

        return [
            'id' => $row->id,
            'url' => $row->url,
            'action_type' => $row->action_type,
            'auth_mode' => $row->auth_mode,
            'status_code' => $row->status_code,
            'is_success' => $row->is_success,
            'response_message' => $row->response_message,
            'created_at' => $row->created_at?->format('Y-m-d H:i:s'),
            'created_human' => $row->created_at?->format('d M Y H:i'),
        ];
    }

    public function submitUrls(array $urls, string $actionType = 'URL_UPDATED', string $engine = 'both'): array
    {
        $cleanUrls = array_values(array_unique(array_filter(array_map('trim', $urls))));
        if (empty($cleanUrls)) {
            return ['status' => 'error', 'message' => 'Tidak ada URL valid untuk dikirim.'];
        }

        $actionType = in_array($actionType, ['URL_UPDATED', 'URL_DELETED'], true) ? $actionType : 'URL_UPDATED';
        $engine = in_array($engine, ['both', 'google', 'indexnow'], true) ? $engine : 'both';

        $results = [];

        $hasLocalUrl = collect($cleanUrls)->contains(function ($u) {
            $h = strtolower((string) parse_url($u, PHP_URL_HOST));
            return in_array($h, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($h, '.local');
        });

        // 1. IndexNow (Bing, Yandex, Naver, Seznam)
        if ($engine === 'both' || $engine === 'indexnow') {
            $indexNowKey = trim((string) $this->settings->get('submit_url', 'indexnow_key', ''));
            if (!empty($indexNowKey)) {
                $results['indexnow'] = $this->submitToIndexNow($cleanUrls, $indexNowKey);
            } else {
                $results['indexnow'] = [
                    'status' => 'skipped',
                    'message' => 'IndexNow API Key belum diisi.',
                ];
            }
        }

        // 2. Google Indexing API (via Service Account JSON JWT or OAuth 2.0)
        if ($engine === 'both' || $engine === 'google') {
            $sa = $this->getServiceAccountData();
            $oauth = $this->getOAuthMetadata();

            if ($sa || $oauth['oauth_connected']) {
                $mode = $oauth['active_mode'];
                if ($mode === 'oauth' && !$oauth['oauth_connected']) {
                    $mode = 'json';
                } elseif ($mode === 'json' && !$sa && $oauth['oauth_connected']) {
                    $mode = 'oauth';
                }
                $results['google'] = $this->submitToGoogleIndexing($cleanUrls, $sa, $actionType, $mode);
            } else {
                $results['google'] = [
                    'status' => 'skipped',
                    'message' => 'Berkas JSON Google Service Account atau akun OAuth Google belum dihubungkan.',
                ];
            }
        }

        if ($hasLocalUrl) {
            $results['warning'] = 'Sebagian URL mengarah ke host lokal (localhost / 127.0.0.1). Mesin pencari publik hanya dapat mengindeks domain publik yang aktif di internet.';
        }

        // 3. Simpan ke riwayat log legacy Submit URL
        $logs = $this->settings->getJson('submit_url', 'submission_logs', []);
        array_unshift($logs, [
            'submitted_at' => now()->toDateTimeString(),
            'action_type' => $actionType,
            'engine' => $engine,
            'urls' => $cleanUrls,
            'results' => $results,
        ]);
        $logs = array_slice($logs, 0, 20);
        $this->settings->set('submit_url', 'submission_logs', $logs);

        return [
            'status' => 'success',
            'urls' => $cleanUrls,
            'results' => $results,
            'logs' => $logs,
            'indexing_stats' => $this->getIndexingDashboardStats(),
        ];
    }

    protected function submitToIndexNow(array $urls, string $key): array
    {
        $firstHost = parse_url($urls[0] ?? url('/'), PHP_URL_HOST) ?: (parse_url(url('/'), PHP_URL_HOST) ?: 'localhost');

        try {
            $payload = [
                'host' => $firstHost,
                'key' => $key,
                'keyLocation' => url("/{$key}.txt"),
                'urlList' => $urls,
            ];

            $response = Http::withoutVerifying()
                ->timeout(10)
                ->post('https://api.indexnow.org/indexnow', $payload);

            return [
                'status' => $response->successful() ? 'success' : 'error',
                'http_code' => $response->status(),
                'message' => $response->successful()
                    ? count($urls) . ' URL berhasil dikirim ke IndexNow (Bing / Yandex).'
                    : 'IndexNow merespons HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 180),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'error',
                'message' => 'Gagal menghubungi IndexNow: ' . $e->getMessage(),
            ];
        }
    }

    protected function submitToGoogleIndexing(array $urls, ?array $sa, string $actionType = 'URL_UPDATED', string $mode = 'json'): array
    {
        $successCount = 0;
        $errors = [];

        foreach (array_slice($urls, 0, 25) as $u) {
            $res = $this->submitSingleUrlToGoogle($u, $actionType, $mode);
            if (($res['status'] ?? 'error') === 'success') {
                $successCount++;
            } else {
                $errors[] = "{$u} (" . ($res['message'] ?? 'Error') . ')';
            }
        }

        return [
            'status' => $successCount > 0 && empty($errors)
                ? 'success'
                : ($successCount > 0 ? 'partial' : 'error'),
            'message' => $successCount > 0 && empty($errors)
                ? "{$successCount} URL berhasil dikirim ke Google Indexing API ({$actionType})."
                : ($successCount > 0 ? "{$successCount} berhasil, sebagian gagal: " : 'Google Indexing API gagal: ') . implode(' | ', $errors),
        ];
    }

    protected function requestGoogleAccessToken(array $sa): array
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/indexing',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signatureInput = "{$header}.{$claims}";
        $signature = '';
        $ok = @openssl_sign($signatureInput, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256);
        if (!$ok) {
            return ['error' => 'Gagal menandatangani JWT dengan private_key OpenSSL.'];
        }

        $jwt = $signatureInput . '.' . $this->base64UrlEncode($signature);

        $resp = Http::withoutVerifying()
            ->asForm()
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if ($resp->successful() && !empty($resp->json('access_token'))) {
            return ['access_token' => $resp->json('access_token')];
        }

        return [
            'error' => $resp->json('error_description') ?? $resp->json('error') ?? ('HTTP ' . $resp->status()),
        ];
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
