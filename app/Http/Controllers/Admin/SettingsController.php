<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TestSmtpMail;
use App\Models\Article;
use App\Models\BankAccount;
use App\Services\ImageUploadService;
use App\Services\Payment\TripayPaymentService;
use App\Services\SiteSettingService;
use App\Services\UrlSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function general(Request $request, SiteSettingService $settings, UrlSubmissionService $submitter): Response
    {
        $identity = $settings->getGroup('identity', [
            'site_name' => 'VibeCoder PaaS',
            'site_badge' => 'PaaS',
            'site_tagline' => 'Platform Pembangun Aplikasi Web Cerdas',
            'logo_path' => '',
            'favicon_path' => '',
        ]);
        $identity['logo_url'] = $settings->resolveAssetUrl($identity['logo_path'] ?? '');
        $identity['favicon_url'] = $settings->resolveAssetUrl($identity['favicon_path'] ?? '');

        $seo = $settings->getGroup('seo', [
            'meta_title' => 'VibeCoder AI | Platform Pembangun Aplikasi Web Cerdas',
            'meta_description' => '',
            'meta_keywords' => '',
            'og_image' => '',
            'meta_robots' => 'index, follow',
        ]);
        $seo['og_image_url'] = $settings->resolveAssetUrl($seo['og_image'] ?? '');

        $contact = $settings->getContactWithFooter();

        $paymentOffline = [
            'is_enabled' => $settings->getBool('payment_offline', 'is_enabled', true),
            'unique_code_min' => $settings->getInt('payment_offline', 'unique_code_min', 101),
            'unique_code_max' => $settings->getInt('payment_offline', 'unique_code_max', 999),
        ];

        $paymentTripay = [
            'is_enabled' => $settings->getBool('payment_tripay', 'is_enabled', true),
            'merchant_code' => $settings->get('payment_tripay', 'merchant_code', config('tripay.merchant_code', 'TP18928')),
            'api_key' => $settings->get('payment_tripay', 'api_key', config('tripay.api_key', '')),
            'private_key' => $settings->get('payment_tripay', 'private_key', config('tripay.private_key', '')),
            'is_production' => $settings->getBool('payment_tripay', 'is_production', (bool) config('tripay.is_production', false)),
            'callback_url' => url('/api/webhooks/tripay'),
        ];

        $tracking = $settings->getGroup('tracking', [
            'google_analytics_id' => '',
            'google_tag_manager_id' => '',
            'facebook_pixel_id' => '',
            'tiktok_pixel_id' => '',
            'custom_head_script' => '',
            'custom_body_script' => '',
        ]);

        $saMeta = $submitter->getServiceAccountMetadata();
        $submitUrl = [
            'indexnow_key' => $settings->get('submit_url', 'indexnow_key', ''),
            'google_service_account_json' => $settings->get('submit_url', 'google_service_account_json', ''),
            'google_sa_configured' => $saMeta['google_sa_configured'],
            'google_sa_email' => $saMeta['google_sa_email'],
            'google_sa_project_id' => $saMeta['google_sa_project_id'],
            'google_sa_uploaded_at' => $saMeta['google_sa_uploaded_at'],
            'auto_submit_enabled' => $settings->getBool('submit_url', 'auto_submit_enabled', false),
            'submission_logs' => $settings->getJson('submit_url', 'submission_logs', []),
            'sitemap_url' => url('/sitemap.xml'),
        ];

        $smtp = [
            'mailer' => $settings->get('integration_smtp', 'mailer', config('mail.default', 'log')),
            'host' => $settings->get('integration_smtp', 'host', config('mail.mailers.smtp.host', '127.0.0.1')),
            'port' => $settings->getInt('integration_smtp', 'port', (int) config('mail.mailers.smtp.port', 2525)),
            'username' => $settings->get('integration_smtp', 'username', config('mail.mailers.smtp.username', '')),
            'password' => $settings->get('integration_smtp', 'password', '') ? '••••••••' : '',
            'encryption' => $settings->get('integration_smtp', 'encryption', config('mail.mailers.smtp.encryption', 'tls') ?: 'none'),
            'from_address' => $settings->get('integration_smtp', 'from_address', config('mail.from.address', 'noreply@vibecoder.my.id')),
            'from_name' => $settings->get('integration_smtp', 'from_name', config('mail.from.name', 'VibeCoder PaaS')),
        ];

        $googleAuth = [
            'is_enabled' => $settings->getBool('integration_google', 'is_enabled', false),
            'client_id' => $settings->get('integration_google', 'client_id', ''),
            'client_secret' => $settings->get('integration_google', 'client_secret', ''),
            'redirect_uri' => url('/auth/google/callback'),
        ];

        return Inertia::render('Admin/Settings/General', [
            'initialTab' => $request->query('tab', 'identity'),
            'identity' => $identity,
            'seo' => $seo,
            'contact' => $contact,
            'paymentOffline' => $paymentOffline,
            'bankAccounts' => BankAccount::latest()->get(),
            'paymentTripay' => $paymentTripay,
            'tracking' => $tracking,
            'submitUrl' => $submitUrl,
            'indexingDashboard' => $submitter->getIndexingDashboardStats(),
            'indexingOAuth' => $submitter->getOAuthMetadata(),
            'smtpConfig' => $smtp,
            'googleAuth' => $googleAuth,
            'hostingSubdomain' => app(\App\Services\Hosting\SubdomainProvisioner::class)->getPublicConfig($request->getHost()),
        ]);
    }

    public function updateIdentity(Request $request, SiteSettingService $settings, ImageUploadService $uploader): JsonResponse
    {
        $validated = $request->validate([
            'site_name' => 'required|string|max:120',
            'site_badge' => 'nullable|string|max:30',
            'site_tagline' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:4096',
            'favicon' => 'nullable|file|mimes:png,jpg,jpeg,ico,webp,svg|max:2048',
            'remove_logo' => 'nullable|boolean',
            'remove_favicon' => 'nullable|boolean',
        ]);

        $data = [
            'site_name' => $validated['site_name'],
            'site_badge' => $validated['site_badge'] ?? '',
            'site_tagline' => $validated['site_tagline'] ?? '',
        ];

        $currentLogo = $settings->get('identity', 'logo_path', '');
        if ($request->boolean('remove_logo')) {
            $uploader->deleteImage($currentLogo);
            $data['logo_path'] = '';
        } elseif ($request->hasFile('logo')) {
            $uploader->deleteImage($currentLogo);
            $data['logo_path'] = $uploader->storeImage($request->file('logo'), 'site', 'logo');
        }

        $currentFavicon = $settings->get('identity', 'favicon_path', '');
        if ($request->boolean('remove_favicon')) {
            $uploader->deleteImage($currentFavicon);
            $data['favicon_path'] = '';
        } elseif ($request->hasFile('favicon')) {
            $uploader->deleteImage($currentFavicon);
            $data['favicon_path'] = $uploader->storeImage($request->file('favicon'), 'site', 'favicon');
        }

        $settings->setGroup('identity', $data);
        $settings->applyRuntimeConfigs();

        $fresh = $settings->getGroup('identity', []);
        $fresh['logo_url'] = $settings->resolveAssetUrl($fresh['logo_path'] ?? '');
        $fresh['favicon_url'] = $settings->resolveAssetUrl($fresh['favicon_path'] ?? '');

        return response()->json([
            'status' => 'success',
            'message' => 'Identitas website berhasil diperbarui.',
            'identity' => $fresh,
        ]);
    }

    public function updateSeo(Request $request, SiteSettingService $settings, ImageUploadService $uploader): JsonResponse
    {
        $validated = $request->validate([
            'meta_title' => 'required|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:500',
            'meta_robots' => 'nullable|string|max:60',
            'og_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
            'remove_og_image' => 'nullable|boolean',
        ]);

        $data = [
            'meta_title' => $validated['meta_title'],
            'meta_description' => $validated['meta_description'] ?? '',
            'meta_keywords' => $validated['meta_keywords'] ?? '',
            'meta_robots' => $validated['meta_robots'] ?? 'index, follow',
        ];

        $currentOg = $settings->get('seo', 'og_image', '');
        if ($request->boolean('remove_og_image')) {
            $uploader->deleteImage($currentOg);
            $data['og_image'] = '';
        } elseif ($request->hasFile('og_image')) {
            $uploader->deleteImage($currentOg);
            $data['og_image'] = $uploader->storeResizedCover($request->file('og_image'), 'site', 1200, 630, 'og');
        }

        $settings->setGroup('seo', $data);
        $fresh = $settings->getGroup('seo', []);
        $fresh['og_image_url'] = $settings->resolveAssetUrl($fresh['og_image'] ?? '');

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan SEO Global berhasil disimpan.',
            'seo' => $fresh,
        ]);
    }

    public function updateContact(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:60',
            'whatsapp' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:500',
            'footer_description' => 'nullable|string|max:1000',
            'footer_copyright' => 'nullable|string|max:255',
            'footer_badge' => 'nullable|string|max:255',
            'footer_col1_title' => 'nullable|string|max:120',
            'footer_col1_items' => 'nullable|array',
            'footer_col1_items.*.label' => 'required|string|max:160',
            'footer_col1_items.*.url' => 'nullable|string|max:500',
            'footer_col2_title' => 'nullable|string|max:120',
            'footer_col2_items' => 'nullable|array',
            'footer_col2_items.*.label' => 'required|string|max:160',
            'footer_col2_items.*.url' => 'nullable|string|max:500',
            'footer_col3_title' => 'nullable|string|max:120',
            'footer_col3_items' => 'nullable|array',
            'footer_col3_items.*.label' => 'required|string|max:160',
            'footer_col3_items.*.url' => 'nullable|string|max:500',
            'footer_bottom_right_1' => 'nullable|string|max:200',
            'footer_bottom_right_2' => 'nullable|string|max:200',
        ]);

        $normalizeItems = static function ($items): array {
            if (!is_array($items)) {
                return [];
            }
            $out = [];
            foreach ($items as $item) {
                $label = trim((string) ($item['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $out[] = [
                    'label' => $label,
                    'url' => trim((string) ($item['url'] ?? '')),
                ];
            }
            return array_values($out);
        };

        $payload = [
            'email' => $validated['email'] ?? '',
            'phone' => $validated['phone'] ?? '',
            'whatsapp' => $validated['whatsapp'] ?? '',
            'address' => $validated['address'] ?? '',
            'footer_description' => $validated['footer_description'] ?? '',
            'footer_copyright' => $validated['footer_copyright'] ?? '',
            'footer_badge' => $validated['footer_badge'] ?? '',
            'footer_col1_title' => $validated['footer_col1_title'] ?? '',
            'footer_col1_items' => $normalizeItems($validated['footer_col1_items'] ?? []),
            'footer_col2_title' => $validated['footer_col2_title'] ?? '',
            'footer_col2_items' => $normalizeItems($validated['footer_col2_items'] ?? []),
            'footer_col3_title' => $validated['footer_col3_title'] ?? '',
            'footer_col3_items' => $normalizeItems($validated['footer_col3_items'] ?? []),
            'footer_bottom_right_1' => $validated['footer_bottom_right_1'] ?? '',
            'footer_bottom_right_2' => $validated['footer_bottom_right_2'] ?? '',
        ];

        $settings->setGroup('contact', $payload);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan Kontak & Footer berhasil disimpan.',
            'contact' => $settings->getContactWithFooter(),
        ]);
    }

    public function updateOfflinePayment(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'unique_code_min' => 'required|integer|min:1|max:9999',
            'unique_code_max' => 'required|integer|min:1|max:9999|gte:unique_code_min',
        ]);

        $settings->setGroup('payment_offline', [
            'is_enabled' => $validated['is_enabled'] ? '1' : '0',
            'unique_code_min' => (string) $validated['unique_code_min'],
            'unique_code_max' => (string) $validated['unique_code_max'],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan pembayaran offline dan kode unik transfer manual berhasil disimpan.',
        ]);
    }

    public function updateTripayPayment(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'merchant_code' => 'nullable|string|max:80',
            'api_key' => 'nullable|string|max:255',
            'private_key' => 'nullable|string|max:255',
            'is_production' => 'required|boolean',
        ]);

        $settings->setGroup('payment_tripay', [
            'is_enabled' => $validated['is_enabled'] ? '1' : '0',
            'merchant_code' => $validated['merchant_code'] ?? '',
            'api_key' => $validated['api_key'] ?? '',
            'private_key' => $validated['private_key'] ?? '',
            'is_production' => $validated['is_production'] ? '1' : '0',
        ]);
        $settings->applyRuntimeConfigs();
        app(TripayPaymentService::class)->clearChannelsCache();

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi gateway pembayaran TriPay berhasil disimpan.',
        ]);
    }

    public function testTripayConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'api_key' => 'required|string',
            'is_production' => 'required|boolean',
        ]);

        $baseUrl = $validated['is_production'] ? 'https://tripay.co.id/api/' : 'https://tripay.co.id/api-sandbox/';

        try {
            $res = Http::withoutVerifying()
                ->withHeaders(['Authorization' => 'Bearer ' . $validated['api_key']])
                ->timeout(10)
                ->get($baseUrl . 'merchant/payment-channel');

            if ($res->successful() && ($res->json('success') === true)) {
                $channels = collect($res->json('data') ?? [])->pluck('code')->take(8)->implode(', ');
                return response()->json([
                    'status' => 'success',
                    'message' => 'Koneksi TriPay valid. Kanal aktif terdeteksi: ' . ($channels ?: 'OK'),
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'TriPay menolak kredensial: ' . ($res->json('message') ?? 'HTTP ' . $res->status()),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal terhubung ke server TriPay: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateTracking(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'google_analytics_id' => 'nullable|string|max:100',
            'google_tag_manager_id' => 'nullable|string|max:100',
            'facebook_pixel_id' => 'nullable|string|max:100',
            'tiktok_pixel_id' => 'nullable|string|max:100',
            'custom_head_script' => 'nullable|string|max:20000',
            'custom_body_script' => 'nullable|string|max:20000',
        ]);

        $settings->setGroup('tracking', [
            'google_analytics_id' => $validated['google_analytics_id'] ?? '',
            'google_tag_manager_id' => $validated['google_tag_manager_id'] ?? '',
            'facebook_pixel_id' => $validated['facebook_pixel_id'] ?? '',
            'tiktok_pixel_id' => $validated['tiktok_pixel_id'] ?? '',
            'custom_head_script' => $validated['custom_head_script'] ?? '',
            'custom_body_script' => $validated['custom_body_script'] ?? '',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan Global Tracking Script berhasil disimpan dan langsung aktif.',
        ]);
    }

    public function updateSubmitUrl(Request $request, SiteSettingService $settings, UrlSubmissionService $submitter): JsonResponse
    {
        $validated = $request->validate([
            'indexnow_key' => 'nullable|string|max:128',
            'google_service_account_json' => 'nullable|string|max:30000',
            'google_sa_file' => 'nullable|file|mimes:json,txt|max:512',
            'remove_google_sa' => 'nullable|boolean',
            'auto_submit_enabled' => 'required|boolean',
        ]);

        $settings->setGroup('submit_url', [
            'indexnow_key' => trim((string) ($validated['indexnow_key'] ?? '')),
            'auto_submit_enabled' => $validated['auto_submit_enabled'] ? '1' : '0',
        ]);

        if ($request->boolean('remove_google_sa')) {
            $submitter->removeServiceAccountJson();
        } elseif ($request->hasFile('google_sa_file')) {
            $raw = file_get_contents($request->file('google_sa_file')->getRealPath());
            try {
                $submitter->saveServiceAccountJson((string) $raw);
            } catch (\InvalidArgumentException $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }
        } elseif (!empty(trim((string) ($validated['google_service_account_json'] ?? '')))) {
            try {
                $submitter->saveServiceAccountJson((string) $validated['google_service_account_json']);
            } catch (\InvalidArgumentException $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        $meta = $submitter->getServiceAccountMetadata();

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi Submit URL Indexing berhasil disimpan.',
            'submitUrl' => [
                'indexnow_key' => trim((string) ($validated['indexnow_key'] ?? '')),
                'google_sa_configured' => $meta['google_sa_configured'],
                'google_sa_email' => $meta['google_sa_email'],
                'google_sa_project_id' => $meta['google_sa_project_id'],
                'google_sa_uploaded_at' => $meta['google_sa_uploaded_at'],
                'auto_submit_enabled' => $validated['auto_submit_enabled'],
            ],
        ]);
    }

    public function testGoogleIndexingConnection(UrlSubmissionService $submitter): JsonResponse
    {
        $res = $submitter->testGoogleServiceAccount();

        return response()->json($res, ($res['status'] ?? 'error') === 'success' ? 200 : 422);
    }

    public function submitUrlNow(Request $request, UrlSubmissionService $submitter): JsonResponse
    {
        $validated = $request->validate([
            'mode' => 'required|in:single,bulk,sitemap',
            'url' => 'nullable|url',
            'urls_text' => 'nullable|string|max:15000',
            'action_type' => 'nullable|in:URL_UPDATED,URL_DELETED',
            'engine' => 'nullable|in:both,google,indexnow',
        ]);

        $urls = [];
        if ($validated['mode'] === 'single') {
            if (empty($validated['url'])) {
                return response()->json(['status' => 'error', 'message' => 'URL wajib diisi.'], 422);
            }
            $urls[] = $validated['url'];
        } elseif ($validated['mode'] === 'bulk') {
            $lines = preg_split('/\r\n|\r|\n/', (string) ($validated['urls_text'] ?? ''));
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '' && filter_var($trimmed, FILTER_VALIDATE_URL)) {
                    $urls[] = $trimmed;
                }
            }
            if (empty($urls)) {
                return response()->json(['status' => 'error', 'message' => 'Masukkan minimal satu URL yang valid (diawali http:// atau https://).'], 422);
            }
        } else {
            $urls[] = url('/');
            $urls[] = url('/artikel');
            $urls[] = url('/kebijakan-privasi');
            $urls[] = url('/syarat-ketentuan');
            $articleSlugs = Article::where('is_published', true)->pluck('slug');
            foreach ($articleSlugs as $slug) {
                $urls[] = url('/artikel/' . $slug);
            }
        }

        $actionType = $validated['action_type'] ?? 'URL_UPDATED';
        $engine = $validated['engine'] ?? 'both';

        $res = $submitter->submitUrls($urls, $actionType, $engine);

        return response()->json([
            'status' => 'success',
            'message' => 'Proses pengiriman URL ke mesin pencari selesai dijalankan.',
            'results' => $res['results'] ?? [],
            'logs' => $res['logs'] ?? [],
        ]);
    }

    public function updateSmtp(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'mailer' => 'required|in:smtp,log',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'encryption' => 'nullable|in:tls,ssl,none',
            'from_address' => 'required|email|max:255',
            'from_name' => 'required|string|max:100',
        ]);

        $cleanHost = trim((string) $validated['host'], " \t\n\r\0\x0B\"'");
        $cleanUsername = trim((string) ($validated['username'] ?? ''), " \t\n\r\0\x0B\"'");

        $payload = [
            'mailer' => $validated['mailer'],
            'host' => $cleanHost,
            'port' => (string) $validated['port'],
            'username' => $cleanUsername,
            'encryption' => $validated['encryption'] ?? 'tls',
            'from_address' => trim((string) $validated['from_address'], " \t\n\r\0\x0B\"'"),
            'from_name' => trim((string) $validated['from_name']),
        ];

        if (!empty($validated['password']) && $validated['password'] !== '••••••••') {
            $cleanPassword = trim((string) $validated['password'], " \t\n\r\0\x0B\"'");
            if (str_contains(strtolower($cleanHost), 'gmail')) {
                $cleanPassword = str_replace(' ', '', $cleanPassword);
            }
            $payload['password'] = $cleanPassword;
        }

        $settings->setGroup('integration_smtp', $payload);
        $settings->clearCache();
        $settings->applyRuntimeConfigs();

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi server email SMTP berhasil disimpan.',
        ]);
    }

    public function testSmtp(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'recipient' => 'required|email|max:255',
        ]);

        $settings->clearCache();
        $settings->applyRuntimeConfigs();
        try {
            Mail::purge('smtp');
        } catch (\Throwable $e) {
        }

        try {
            Mail::to($validated['recipient'])->send(new TestSmtpMail(now()->format('d M Y H:i:s T')));

            return response()->json([
                'status' => 'success',
                'message' => "Email uji coba berhasil dikirimkan ke {$validated['recipient']}.",
            ]);
        } catch (\Throwable $e) {
            $err = $e->getMessage();
            $host = strtolower((string) config('mail.mailers.smtp.host', ''));
            if (str_contains($host, 'gmail') && (str_contains($err, '535') || stripos($err, 'Username and Password') !== false || stripos($err, 'BadCredentials') !== false)) {
                $err .= ' (Catatan Gmail: pastikan menggunakan App Password 16 karakter dari keamanan akun Google, bukan password login biasa).';
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengirim email uji coba: ' . $err,
            ], 500);
        }
    }

    public function updateGoogleAuth(Request $request, SiteSettingService $settings, UrlSubmissionService $submitter): JsonResponse
    {
        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'client_id' => 'nullable|string|max:255',
            'client_secret' => 'nullable|string|max:255',
        ]);

        $cleanClientId = trim((string) ($validated['client_id'] ?? ''), " \t\n\r\0\x0B\"'");
        $cleanClientSecret = trim((string) ($validated['client_secret'] ?? ''), " \t\n\r\0\x0B\"'");

        if ($validated['is_enabled'] && (empty($cleanClientId) || empty($cleanClientSecret))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Client ID dan Client Secret Google wajib diisi sebelum mengaktifkan Login via Google.',
            ], 422);
        }

        $settings->setGroup('integration_google', [
            'is_enabled' => $validated['is_enabled'] ? '1' : '0',
            'client_id' => $cleanClientId,
            'client_secret' => $cleanClientSecret,
        ]);
        $settings->clearCache();

        return response()->json([
            'status' => 'success',
            'message' => $validated['is_enabled']
                ? 'Integrasi Login & Registrasi via Google berhasil diaktifkan.'
                : 'Integrasi Login via Google dinonaktifkan.',
            'indexingOAuth' => $submitter->getOAuthMetadata(),
        ]);
    }

    public function updateSubdomainConfig(Request $request, \App\Services\Hosting\SubdomainProvisioner $provisioner): JsonResponse
    {
        $validated = $request->validate([
            'mode' => 'required|string|in:path_live,subdomain_wildcard,subdomain_cpanel',
            'root_domain' => 'required|string|max:190',
            'cpanel_host' => 'nullable|string|max:190',
            'cpanel_port' => 'nullable|integer|min:1|max:65535',
            'cpanel_username' => 'nullable|string|max:100',
            'cpanel_api_token' => 'nullable|string|max:255',
            'cpanel_document_root' => 'nullable|string|max:190',
            'nameserver_1' => 'nullable|string|max:190',
            'nameserver_2' => 'nullable|string|max:190',
        ]);

        if ($validated['mode'] === 'subdomain_cpanel') {
            if (empty($validated['cpanel_host']) || empty($validated['cpanel_username'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Host cPanel dan Username cPanel wajib diisi untuk mengaktifkan mode Subdomain Otomatis cPanel (AutoSSL).',
                ], 422);
            }
            $existing = $provisioner->getConfig($request->getHost());
            $incomingToken = trim((string) ($validated['cpanel_api_token'] ?? ''));
            if ($incomingToken === '' && empty($existing['cpanel_api_token'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'cPanel API Token wajib diisi untuk mode Subdomain Otomatis cPanel.',
                ], 422);
            }
        }

        $saved = $provisioner->saveConfig($validated);

        return response()->json([
            'status' => 'success',
            'message' => match ($saved['mode']) {
                'subdomain_cpanel' => "Mode Subdomain Real cPanel (*.{$saved['root_domain']}) dengan AutoSSL berhasil disimpan.",
                'subdomain_wildcard' => "Mode Subdomain Wildcard Real (*.{$saved['root_domain']}) berhasil disimpan.",
                default => 'Mode Jalur Aman HTTPS (/live/{subdomain}) berhasil disimpan.',
            },
            'hostingSubdomain' => $saved,
        ]);
    }

    public function testCpanelSubdomainConnection(Request $request, \App\Services\Hosting\SubdomainProvisioner $provisioner): JsonResponse
    {
        $validated = $request->validate([
            'cpanel_host' => 'nullable|string|max:190',
            'cpanel_port' => 'nullable|integer|min:1|max:65535',
            'cpanel_username' => 'nullable|string|max:100',
            'cpanel_api_token' => 'nullable|string|max:255',
        ]);

        $res = $provisioner->testCpanelConnection($validated);

        return response()->json($res, ($res['status'] ?? 'error') === 'success' ? 200 : 422);
    }

    public function syncAllSubdomainsToCpanel(\App\Services\Hosting\SubdomainProvisioner $provisioner): JsonResponse
    {
        $cfg = $provisioner->getConfig();
        if ($cfg['mode'] !== 'subdomain_cpanel') {
            return response()->json([
                'status' => 'error',
                'message' => 'Aktifkan dan simpan terlebih dahulu mode Subdomain Otomatis cPanel (AutoSSL) sebelum melakukan sinkronisasi proyek.',
            ], 422);
        }

        $summary = $provisioner->syncAllProjectsToCpanel();

        $firstFailure = collect($summary['details'] ?? [])
            ->first(fn ($d) => ($d['status'] ?? '') !== 'success');

        if (($summary['failed'] ?? 0) > 0 && ($summary['synced'] ?? 0) === 0) {
            $reason = $firstFailure['message'] ?? 'cPanel menolak pembuatan subdomain.';
            return response()->json([
                'status' => 'error',
                'message' => "Sinkronisasi gagal ({$summary['failed']} proyek): {$reason}",
                'summary' => $summary,
            ], 422);
        }

        $extraNote = ($summary['failed'] ?? 0) > 0 && $firstFailure
            ? ' Detail gagal: ' . ($firstFailure['subdomain'] ?? '') . ' — ' . ($firstFailure['message'] ?? '')
            : '';

        return response()->json([
            'status' => 'success',
            'message' => "Sinkronisasi selesai: {$summary['synced']} proyek aktif di cPanel (gagal: {$summary['failed']}). AutoSSL telah dipicu.{$extraNote}",
            'summary' => $summary,
        ]);
    }
}
