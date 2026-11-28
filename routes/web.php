<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\WorkspaceChatController;
use App\Http\Controllers\AndroidAppController;
use App\Http\Controllers\CustomDomainController;
use App\Http\Controllers\ProjectExportController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicArticleController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\Admin\AiProviderController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BankAccountController;
use App\Http\Controllers\Admin\DashboardStatsController;
use App\Http\Controllers\Admin\DesignTemplateController;
use App\Http\Controllers\Admin\GoogleIndexingController;
use App\Http\Controllers\Admin\LoginAsController;
use App\Http\Controllers\Admin\ManualPaymentApprovalController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PageSectionController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\PopupWidgetController;
use App\Http\Controllers\Admin\PushNotificationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SmtpSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\AccountRecoveryController;
use App\Http\Controllers\Auth\EmailVerificationOtpController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\Plan;
use App\Services\PageConfigService;

// 1. Landing Page & Public CMS Pages
Route::get('/', function (PageConfigService $pageConfig) {
    $plans = Plan::where('is_active', true)->orderBy('price')->get()->map(function ($plan) {
        $arr = $plan->toArray();
        $arr['features'] = $plan->display_features;
        return $arr;
    });

    return Inertia::render('Welcome', [
        'plans' => $plans,
        'pageConfig' => $pageConfig->getPageConfig('home'),
        'customSections' => $pageConfig->getVisibleSections('home'),
    ]);
})->name('home');

Route::get('/artikel', [PublicArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{article:slug}', [PublicArticleController::class, 'show'])->name('articles.show');
Route::get('/kebijakan-privasi', [PublicPageController::class, 'privacy'])->name('pages.privacy');
Route::get('/syarat-ketentuan', [PublicPageController::class, 'terms'])->name('pages.terms');

// SEO Sitemap, Robots & IndexNow Verification Key
Route::get('/sitemap.xml', [PublicArticleController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicArticleController::class, 'robots'])->name('robots');
Route::get('/{key}.txt', [PublicArticleController::class, 'indexNowKey'])
    ->where('key', '[A-Za-z0-9\-]{16,128}')
    ->name('indexnow.key');

// Push Notification Widget API (Guest & Auth)
Route::post('/push/subscribe', [PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');
Route::get('/push/feed', [PushSubscriptionController::class, 'feed'])->name('push.feed');

// 2. Authentication & Google OAuth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    // Pemulihan Kata Sandi (Password Reset)
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');

    // Bantuan Akun / Lupa Alamat Email
    Route::get('/account-recovery', [AccountRecoveryController::class, 'create'])->name('account.recovery');
    Route::post('/account-recovery/search', [AccountRecoveryController::class, 'search'])->name('account.recovery.search');

    // Google OAuth Login & Register
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Kembalikan Sesi Impersonasi Login As ke Akun Admin
Route::post('/impersonate/return', [LoginAsController::class, 'returnToAdmin'])
    ->middleware('auth')
    ->name('impersonate.return');

// 2.5 Verifikasi Email OTP (Auth Protected)
Route::middleware('auth')->group(function () {
    Route::get('/verify-email', [EmailVerificationOtpController::class, 'show'])->name('verification.notice');
    Route::post('/verify-email', [EmailVerificationOtpController::class, 'verify'])->name('verification.verify');
    Route::post('/verify-email/resend', [EmailVerificationOtpController::class, 'resend'])->name('verification.resend');
});

// 3. User Workspace, Profile & Dashboard (Auth & Verified Protected)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [ProjectController::class, 'index'])->name('dashboard');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    Route::get('/workspace/{project:subdomain}', [WorkspaceChatController::class, 'show'])
        ->middleware('pro.plan:studio')
        ->name('workspace.show');
    Route::get('/workspace/{project:subdomain}/files', [WorkspaceChatController::class, 'getFiles'])
        ->middleware('pro.plan:studio')
        ->name('workspace.files');
    Route::get('/workspace/{project:subdomain}/file-content', [WorkspaceChatController::class, 'getFileContent'])
        ->middleware('pro.plan:studio')
        ->name('workspace.file_content');
    Route::post('/workspace/{project:subdomain}/chat', [WorkspaceChatController::class, 'sendMessage'])
        ->middleware(['pro.plan:studio', 'sufficient.credits'])
        ->name('workspace.chat');

    Route::post('/projects/{project}/build-android', [AndroidAppController::class, 'compile'])
        ->middleware('pro.plan:android_build')
        ->name('projects.build_android');

    Route::get('/projects/{project}/download-apk', [AndroidAppController::class, 'downloadApk'])
        ->name('projects.download_apk');

    Route::get('/projects/{project}/download-aab', [AndroidAppController::class, 'downloadAab'])
        ->name('projects.download_aab');

    Route::post('/projects/{project}/custom-domain', [CustomDomainController::class, 'store'])
        ->middleware('pro.plan:custom_domain')
        ->name('projects.custom_domain');

    Route::post('/projects/{project}/verify-custom-domain', [CustomDomainController::class, 'verify'])
        ->middleware('pro.plan:custom_domain')
        ->name('projects.verify_custom_domain');

    Route::get('/projects/{project}/export', [ProjectExportController::class, 'download'])
        ->middleware('pro.plan:source_export')
        ->name('projects.export');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/pay/{transaction}', [BillingController::class, 'showPaymentPage'])->name('billing.pay');
    Route::post('/billing/checkout/tripay', [BillingController::class, 'checkoutTripay'])->name('billing.checkout.tripay');
    Route::post('/billing/checkout/manual', [BillingController::class, 'checkoutManual'])->name('billing.checkout.manual');
    Route::post('/billing/transactions/{transaction}/upload-proof', [BillingController::class, 'uploadProof'])->name('billing.upload_proof');

    // Profil Pengguna & Administrator (dengan Konfirmasi OTP untuk Email & Kata Sandi)
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::post('/profile/change-email/request', [ProfileController::class, 'requestEmailChange'])->name('profile.change_email.request');
    Route::post('/profile/change-email/verify', [ProfileController::class, 'verifyEmailChange'])->name('profile.change_email.verify');
    Route::post('/profile/change-password/request', [ProfileController::class, 'requestPasswordChange'])->name('profile.change_password.request');
    Route::post('/profile/change-password/verify', [ProfileController::class, 'verifyPasswordChange'])->name('profile.change_password.verify');
});

// 4. Admin Control Center (Auth & Admin Protected)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard Statistik & Trafik
    Route::get('/dashboard', [DashboardStatsController::class, 'index'])->name('dashboard');
    Route::get('/', fn () => redirect()->route('admin.dashboard'));

    // Koneksi AI & Failover
    Route::get('/ai-providers', [AiProviderController::class, 'index'])->name('ai_providers.index');
    Route::post('/ai-providers', [AiProviderController::class, 'store'])->name('ai_providers.store');
    Route::post('/ai-providers/test-connection', [AiProviderController::class, 'testConnection'])->name('ai_providers.test');
    Route::post('/ai-providers/fetch-live-models', [AiProviderController::class, 'fetchLiveModels'])->name('ai_providers.fetch_models');
    Route::post('/ai-providers/reorder', [AiProviderController::class, 'reorder'])->name('ai_providers.reorder');
    Route::post('/ai-providers/{provider}', [AiProviderController::class, 'update'])->name('ai_providers.update');
    Route::delete('/ai-providers/{provider}', [AiProviderController::class, 'destroy'])->name('ai_providers.destroy');

    // Persetujuan Pembayaran (Status Transaksi Pelanggan)
    Route::get('/payments', [ManualPaymentApprovalController::class, 'index'])->name('payments.index');
    Route::post('/payments/tripay-config', [ManualPaymentApprovalController::class, 'updateTripayConfig'])->name('payments.tripay_config');
    Route::post('/payments/{tx}/approve', [ManualPaymentApprovalController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{tx}/reject', [ManualPaymentApprovalController::class, 'reject'])->name('payments.reject');

    // Manajemen Rekening Bank Manual
    Route::get('/bank-accounts', [BankAccountController::class, 'index'])->name('bank_accounts.index');
    Route::post('/bank-accounts', [BankAccountController::class, 'store'])->name('bank_accounts.store');
    Route::post('/bank-accounts/{bankAccount}', [BankAccountController::class, 'update'])->name('bank_accounts.update');
    Route::post('/bank-accounts/{bankAccount}/toggle', [BankAccountController::class, 'toggle'])->name('bank_accounts.toggle');
    Route::delete('/bank-accounts/{bankAccount}', [BankAccountController::class, 'destroy'])->name('bank_accounts.destroy');

    // Manajemen Paket Langganan Dinamis
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::post('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
    Route::post('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('plans.toggle');
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');

    // Manajemen Pengguna, Proyek & Login As
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/adjust-credits', [UserController::class, 'adjustCredits'])->name('users.adjust_credits');
    Route::post('/users/{user}/adjust-quota', [UserController::class, 'adjustQuota'])->name('users.adjust_quota');
    Route::get('/users/{user}/projects', [UserController::class, 'userProjects'])->name('users.projects');
    Route::post('/login-as/{user}', [LoginAsController::class, 'loginAs'])->name('login_as');

    // Manajemen Proyek Pengguna oleh Admin
    Route::post('/projects/{project}/admin-update', [UserController::class, 'updateProject'])->name('projects.admin_update');
    Route::delete('/projects/{project}/admin-delete', [UserController::class, 'destroyProject'])->name('projects.admin_delete');

    // Manajemen Template Desain
    Route::get('/design-templates', [DesignTemplateController::class, 'index'])->name('design_templates.index');
    Route::post('/design-templates', [DesignTemplateController::class, 'store'])->name('design_templates.store');
    Route::post('/design-templates/{template}', [DesignTemplateController::class, 'update'])->name('design_templates.update');
    Route::post('/design-templates/{template}/toggle', [DesignTemplateController::class, 'toggle'])->name('design_templates.toggle');
    Route::delete('/design-templates/{template}', [DesignTemplateController::class, 'destroy'])->name('design_templates.destroy');

    // Artikel CRUD & AI Content Generator
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
    Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
    Route::post('/articles/generate-ai', [ArticleController::class, 'generateAiContent'])->name('articles.generate_ai');
    Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
    Route::post('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
    Route::delete('/articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
    Route::post('/media/upload', [ArticleController::class, 'uploadEditorImage'])->name('media.upload');

    // Halaman Legal (Kebijakan Privasi & Syarat Ketentuan)
    Route::get('/pages', [PageController::class, 'index'])->name('pages.index');
    Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::post('/pages/{page}', [PageController::class, 'update'])->name('pages.update');

    // Push Notifikasi & Widget
    Route::get('/push-notifications', [PushNotificationController::class, 'index'])->name('push_notifications.index');
    Route::get('/push-notifications/search-users', [PushNotificationController::class, 'searchUsers'])->name('push_notifications.search_users');
    Route::post('/push-notifications/settings', [PushNotificationController::class, 'updateWidgetSettings'])->name('push_notifications.settings');
    Route::post('/push-notifications/regenerate-keys', [PushNotificationController::class, 'regenerateKeys'])->name('push_notifications.regenerate_keys');
    Route::post('/push-notifications/send', [PushNotificationController::class, 'send'])->name('push_notifications.send');

    // Kelola Pop-Up Widget
    Route::get('/popups', [PopupWidgetController::class, 'index'])->name('popups.index');
    Route::post('/popups', [PopupWidgetController::class, 'update'])->name('popups.update');

    // Pengaturan: General (Identitas, SEO, Kontak, Pembayaran, Tracking, Submit URL, Integrasi) & Page Settings
    Route::get('/settings/general', [SettingsController::class, 'general'])->name('settings.general');
    Route::post('/settings/general/identity', [SettingsController::class, 'updateIdentity'])->name('settings.identity');
    Route::post('/settings/general/seo', [SettingsController::class, 'updateSeo'])->name('settings.seo');
    Route::post('/settings/general/contact', [SettingsController::class, 'updateContact'])->name('settings.contact');
    Route::post('/settings/general/offline-payment', [SettingsController::class, 'updateOfflinePayment'])->name('settings.offline_payment');
    Route::post('/settings/general/tripay-payment', [SettingsController::class, 'updateTripayPayment'])->name('settings.tripay_payment');
    Route::post('/settings/general/tripay-test', [SettingsController::class, 'testTripayConnection'])->name('settings.tripay_test');
    Route::post('/settings/general/tracking', [SettingsController::class, 'updateTracking'])->name('settings.tracking');
    Route::post('/settings/general/submit-url', [SettingsController::class, 'updateSubmitUrl'])->name('settings.submit_url');
    Route::post('/settings/general/submit-url/test-google', [SettingsController::class, 'testGoogleIndexingConnection'])->name('settings.submit_url.test_google');
    Route::post('/settings/general/submit-url/run', [SettingsController::class, 'submitUrlNow'])->name('settings.submit_url.run');
    Route::get('/settings/general/indexing/stats', [GoogleIndexingController::class, 'stats'])->name('settings.indexing.stats');
    Route::post('/settings/general/indexing/upload-json', [GoogleIndexingController::class, 'uploadJson'])->name('settings.indexing.upload_json');
    Route::delete('/settings/general/indexing/json', [GoogleIndexingController::class, 'deleteJson'])->name('settings.indexing.delete_json');
    Route::get('/settings/general/indexing/oauth/redirect', [GoogleIndexingController::class, 'oauthRedirect'])->name('settings.indexing.oauth.redirect');
    Route::get('/settings/general/indexing/oauth/callback', [GoogleIndexingController::class, 'oauthCallback'])->name('settings.indexing.oauth.callback');
    Route::post('/settings/general/indexing/oauth/disconnect', [GoogleIndexingController::class, 'oauthDisconnect'])->name('settings.indexing.oauth.disconnect');
    Route::post('/settings/general/indexing/submit-single', [GoogleIndexingController::class, 'submitSingle'])->name('settings.indexing.submit_single');
    Route::get('/settings/general/indexing/sitemap-urls', [GoogleIndexingController::class, 'sitemapUrls'])->name('settings.indexing.sitemap_urls');
    Route::delete('/settings/general/indexing/logs', [GoogleIndexingController::class, 'clearLogs'])->name('settings.indexing.logs.clear');
    Route::post('/settings/general/smtp', [SettingsController::class, 'updateSmtp'])->name('settings.smtp');
    Route::post('/settings/general/smtp-test', [SettingsController::class, 'testSmtp'])->name('settings.smtp_test');
    Route::post('/settings/general/google-auth', [SettingsController::class, 'updateGoogleAuth'])->name('settings.google_auth');

    Route::get('/settings/pages', [PageSectionController::class, 'index'])->name('settings.pages');
    Route::post('/settings/pages/{pageKey}/config', [PageSectionController::class, 'updatePageConfig'])->name('settings.pages.config');
    Route::post('/settings/pages/{pageKey}/reset', [PageSectionController::class, 'resetPageConfig'])->name('settings.pages.reset');
    Route::post('/settings/pages/{pageKey}/reorder', [PageSectionController::class, 'reorderSections'])->name('settings.pages.reorder');
    Route::post('/settings/pages/testimonials/upload-avatar', [PageSectionController::class, 'uploadTestimonialAvatar'])->name('settings.pages.testimonials.upload_avatar');
    Route::post('/settings/pages/sections', [PageSectionController::class, 'storeSection'])->name('settings.pages.sections.store');
    Route::post('/settings/pages/sections/{section}', [PageSectionController::class, 'updateSection'])->name('settings.pages.sections.update');
    Route::delete('/settings/pages/sections/{section}', [PageSectionController::class, 'destroySection'])->name('settings.pages.sections.destroy');

    // Backward-compatible SMTP API endpoints
    Route::get('/smtp', [SmtpSettingsController::class, 'index'])->name('smtp.index');
    Route::post('/smtp', [SmtpSettingsController::class, 'update'])->name('smtp.update');
    Route::post('/smtp/test', [SmtpSettingsController::class, 'testConnection'])->name('smtp.test');
});

// 5. Sandbox Workspace Local Preview Route
Route::get('/workspaces/{subdomain}/{any?}', function (string $subdomain, ?string $any = null) {
    $project = \App\Models\Project::where('subdomain', $subdomain)->firstOrFail();
    $storagePath = $project->absolute_storage_path;

    $hasIndexPhp = \Illuminate\Support\Facades\File::exists($storagePath . '/public/index.php');
    $hasIndexHtml = \Illuminate\Support\Facades\File::exists($storagePath . '/public/index.html');

    if (!$hasIndexPhp && !$hasIndexHtml) {
        app(\App\Services\Hosting\WorkspaceProvisioner::class)->provision($project);
        $hasIndexPhp = true;
    }

    $isPhpStack = in_array($project->tech_stack, ['laravel', 'php']);
    if ($isPhpStack) {
        $defaultFile = $hasIndexPhp ? 'index.php' : 'index.html';
    } else {
        $defaultFile = $hasIndexHtml ? 'index.html' : ($hasIndexPhp ? 'index.php' : 'index.html');
    }

    $cleanAny = $any ? urldecode($any) : $defaultFile;
    $cleanAny = ltrim(str_replace(['../', '..\\'], '', $cleanAny), '/\\');
    if (str_starts_with($cleanAny, 'public/')) {
        $cleanAny = substr($cleanAny, 7);
    }

    $candidates = [
        $storagePath . '/public/' . $cleanAny,
        $storagePath . '/' . $cleanAny,
        $storagePath . '/public/uploads/' . basename($cleanAny),
        $storagePath . '/public/images/' . basename($cleanAny),
    ];

    $fileToServe = null;
    foreach ($candidates as $cand) {
        $real = realpath($cand) ?: $cand;
        if (\Illuminate\Support\Facades\File::exists($real) && !is_dir($real)) {
            $fileToServe = $real;
            break;
        }
    }

    if (!$fileToServe) {
        abort(404, "Berkas workspace {$any} tidak ditemukan.");
    }

    $fixPreviewHtml = function (string $html) use ($subdomain) {
        if (!str_contains($html, '<base ') && preg_match('/<head[^>]*>/i', $html, $matches)) {
            $baseTag = "\n    <base href=\"/workspaces/{$subdomain}/\">";
            $html = str_replace($matches[0], $matches[0] . $baseTag, $html);
        }

        $html = preg_replace(
            '/(src|href|poster)=([\"\'])\/(uploads|images)\//i',
            '$1=$2/workspaces/' . $subdomain . '/$3/',
            $html
        );

        $html = str_replace(
            "/workspaces/{$subdomain}/public/",
            "/workspaces/{$subdomain}/",
            $html
        );

        $html = preg_replace(
            '/url\(([\"\']?)\/(uploads|images)\//i',
            'url($1/workspaces/' . $subdomain . '/$2/',
            $html
        );

        return $html;
    };

    if (str_ends_with($fileToServe, '.php')) {
        $includesDb = $storagePath . '/includes/db.php';
        if (!\Illuminate\Support\Facades\File::exists($includesDb)) {
            \Illuminate\Support\Facades\File::ensureDirectoryExists($storagePath . '/includes');
            \Illuminate\Support\Facades\File::ensureDirectoryExists($storagePath . '/database');
            $dbPath = $storagePath . '/database/database.sqlite';
            if (!file_exists($dbPath)) { @touch($dbPath); }
            $stub = "<?php\n\$pdo = null;\ntry {\n    \$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n} catch (Exception \$e) {}\n";
            \Illuminate\Support\Facades\File::put($includesDb, $stub);
        }

        ob_start();
        $currentDir = getcwd();
        chdir(dirname($fileToServe));
        try {
            global $pdo;
            require $fileToServe;
            $output = ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        } finally {
            chdir($currentDir);
        }

        $output = $fixPreviewHtml($output);

        return response($output)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    if (str_ends_with($fileToServe, '.html')) {
        $htmlContent = \Illuminate\Support\Facades\File::get($fileToServe);
        $htmlContent = $fixPreviewHtml($htmlContent);

        return response($htmlContent)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    return response()->file($fileToServe, [
        'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        'Pragma' => 'no-cache',
        'Expires' => '0',
    ]);
})->where('any', '.*')->name('workspace.preview');

// 5.1 Fallback Global Route untuk /uploads/{file} dan /images/{file}
Route::get('/uploads/{file}', function ($file, \Illuminate\Http\Request $request) {
    $cleanFile = basename(urldecode($file));
    $referer = $request->header('referer', '');
    if (preg_match('/workspaces\/([a-zA-Z0-9_\-]+)/', $referer, $matches)) {
        $sub = $matches[1];
        $candidate = storage_path("workspaces/{$sub}/public/uploads/{$cleanFile}");
        if (\Illuminate\Support\Facades\File::exists($candidate)) {
            return response()->file($candidate);
        }
    }
    $allMatches = glob(storage_path("workspaces/*/public/uploads/{$cleanFile}"));
    if (!empty($allMatches) && \Illuminate\Support\Facades\File::exists($allMatches[0])) {
        return response()->file($allMatches[0]);
    }
    abort(404, 'Berkas upload tidak ditemukan.');
})->where('file', '.*');

Route::get('/images/{file}', function ($file, \Illuminate\Http\Request $request) {
    $cleanFile = basename(urldecode($file));
    $referer = $request->header('referer', '');
    if (preg_match('/workspaces\/([a-zA-Z0-9_\-]+)/', $referer, $matches)) {
        $sub = $matches[1];
        $candidate = storage_path("workspaces/{$sub}/public/images/{$cleanFile}");
        if (\Illuminate\Support\Facades\File::exists($candidate)) {
            return response()->file($candidate);
        }
    }
    $allMatches = glob(storage_path("workspaces/*/public/images/{$cleanFile}"));
    if (!empty($allMatches) && \Illuminate\Support\Facades\File::exists($allMatches[0])) {
        return response()->file($allMatches[0]);
    }
    abort(404, 'Berkas gambar tidak ditemukan.');
})->where('file', '.*');

// 5.5 Fallback Route Unduhan Biner APK, AAB & Penyimpanan Publik
Route::get('/storage/builds/{project}/{file}', function ($projectId, $file) {
    $project = \App\Models\Project::findOrFail($projectId);
    $paths = [
        public_path("storage/builds/{$projectId}/{$file}"),
        storage_path("app/public/builds/{$projectId}/{$file}"),
    ];
    foreach ($paths as $path) {
        if (\Illuminate\Support\Facades\File::exists($path)) {
            $mime = str_ends_with($file, '.apk') ? 'application/vnd.android.package-archive' : (\Illuminate\Support\Facades\File::mimeType($path) ?: 'application/octet-stream');
            return response()->download($path, "{$project->subdomain}-{$file}", [
                'Content-Type' => $mime,
            ]);
        }
    }
    abort(404, 'Berkas biner build tidak ditemukan.');
});

Route::get('/storage/{path}', function ($path) {
    $paths = [
        public_path("storage/{$path}"),
        storage_path("app/public/{$path}"),
    ];
    foreach ($paths as $p) {
        if (\Illuminate\Support\Facades\File::exists($p) && !\Illuminate\Support\Facades\File::isDirectory($p)) {
            return response()->file($p, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        }
    }
    abort(404, 'Berkas tidak ditemukan.');
})->where('path', '.*');

// 6. Live Custom Domain & Subdomain Route
Route::get('/live/{identifier}/{any?}', function (string $identifier, ?string $any = null) {
    $project = \App\Models\Project::where('custom_domain', $identifier)
        ->orWhere('subdomain', $identifier)
        ->firstOrFail();

    $storagePath = $project->absolute_storage_path;
    $hasIndexPhp = \Illuminate\Support\Facades\File::exists($storagePath . '/public/index.php');
    $hasIndexHtml = \Illuminate\Support\Facades\File::exists($storagePath . '/public/index.html');

    if (!$hasIndexPhp && !$hasIndexHtml) {
        app(\App\Services\Hosting\WorkspaceProvisioner::class)->provision($project);
        $hasIndexPhp = true;
    }

    $defaultFile = $hasIndexPhp ? 'index.php' : 'index.html';
    $rawFile = $storagePath . '/public/' . ($any ?: $defaultFile);
    $fileToServe = realpath($rawFile) ?: $rawFile;

    if (!\Illuminate\Support\Facades\File::exists($fileToServe)) {
        abort(404, "Berkas {$any} tidak ditemukan.");
    }

    if (str_ends_with($fileToServe, '.php')) {
        ob_start();
        $currentDir = getcwd();
        chdir(dirname($fileToServe));
        try {
            global $pdo;
            require $fileToServe;
            $output = ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        } finally {
            chdir($currentDir);
        }
        return response($output)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    if (str_ends_with($fileToServe, '.html')) {
        return response(\Illuminate\Support\Facades\File::get($fileToServe))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    return response()->file($fileToServe);
})->where('any', '.*')->name('custom_domain.preview');
