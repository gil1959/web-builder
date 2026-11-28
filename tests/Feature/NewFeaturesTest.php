<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\BankAccount;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Plan;
use App\Models\Project;
use App\Models\PushNotification;
use App\Models\PushSubscription;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Visitor;
use App\Services\SiteSettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
{
    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    public function test_admin_dashboard_stats_and_unique_ip_visitor_tracking(): void
    {
        $today = now()->toDateString();
        $testIp = '198.51.100.' . rand(10, 240);

        $beforeCount = Visitor::whereDate('visit_date', $today)->count();

        // Hit public page twice from same IP -> should count as 1 unique IP row today, 2 hits
        $this->withServerVariables(['REMOTE_ADDR' => $testIp])->get('/')->assertStatus(200);
        $this->withServerVariables(['REMOTE_ADDR' => $testIp])->get('/artikel')->assertStatus(200);

        $visitor = Visitor::where('ip_address', $testIp)->whereDate('visit_date', $today)->first();
        $this->assertNotNull($visitor);
        $this->assertGreaterThanOrEqual(2, $visitor->hits);
        $this->assertEquals($beforeCount + 1, Visitor::whereDate('visit_date', $today)->count());

        $response = $this->actingAs($this->admin())->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('stats.total_revenue')
            ->has('stats.total_users')
            ->has('traffic.today')
            ->has('traffic.week')
            ->has('traffic.total')
            ->has('traffic.chart_7_days', 7)
        );

        $visitor->delete();
    }

    public function test_settings_general_identity_seo_contact_tracking_and_submit_url(): void
    {
        $admin = $this->admin();
        $settings = app(SiteSettingService::class);
        $origIdentity = $settings->getGroup('identity');
        $origSeo = $settings->getGroup('seo');
        $origContact = $settings->getGroup('contact');
        $origTracking = $settings->getGroup('tracking');

        $logo = UploadedFile::fake()->image('brand-logo.png', 240, 80);
        $favicon = UploadedFile::fake()->image('favicon.png', 64, 64);

        $this->actingAs($admin)->postJson('/admin/settings/general/identity', [
            'site_name' => 'VibeBuilder Uji',
            'site_badge' => 'Cloud',
            'site_tagline' => 'Tagline Uji Coba',
            'logo' => $logo,
            'favicon' => $favicon,
        ])->assertStatus(200)->assertJson(['status' => 'success']);

        $this->actingAs($admin)->postJson('/admin/settings/general/seo', [
            'meta_title' => 'SEO Uji Global Title',
            'meta_description' => 'Deskripsi SEO Global Uji',
            'meta_keywords' => 'uji, seo, global',
            'meta_robots' => 'index, follow',
        ])->assertStatus(200);

        $this->actingAs($admin)->postJson('/admin/settings/general/contact', [
            'email' => 'cs@uji.test',
            'phone' => '+628111222333',
            'whatsapp' => '628111222333',
            'address' => 'Jl. Sudirman No 1 Jakarta',
            'footer_description' => 'Footer Kustom Uji',
            'footer_copyright' => 'Copyright Uji 2026',
            'footer_badge' => 'Keamanan SSL Penuh',
        ])->assertStatus(200);

        $this->actingAs($admin)->postJson('/admin/settings/general/tracking', [
            'google_analytics_id' => 'G-UJITEST123',
            'google_tag_manager_id' => 'GTM-UJITEST',
            'facebook_pixel_id' => '9988776655',
            'tiktok_pixel_id' => 'TTPIX999',
            'custom_head_script' => '<meta name="uji-head-marker" content="yes">',
            'custom_body_script' => '<div data-uji-body="yes"></div>',
        ])->assertStatus(200);

        // Verify public HTML actually injects Identity, SEO, Tracking scripts
        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringContainsString('SEO Uji Global Title', $homeHtml);
        $this->assertStringContainsString('Deskripsi SEO Global Uji', $homeHtml);
        $this->assertStringContainsString('G-UJITEST123', $homeHtml);
        $this->assertStringContainsString('GTM-UJITEST', $homeHtml);
        $this->assertStringContainsString('9988776655', $homeHtml);
        $this->assertStringContainsString('TTPIX999', $homeHtml);
        $this->assertStringContainsString('uji-head-marker', $homeHtml);
        $this->assertStringContainsString('data-uji-body', $homeHtml);

        // IndexNow + verification key route + manual submit + sitemap.xml
        $indexNowKey = 'abc123def456ghi789jkl012';
        Http::fake([
            'api.indexnow.org/*' => Http::response('', 200),
        ]);

        $this->actingAs($admin)->postJson('/admin/settings/general/submit-url', [
            'indexnow_key' => $indexNowKey,
            'google_service_account_json' => '',
            'auto_submit_enabled' => true,
        ])->assertStatus(200);

        $this->get("/{$indexNowKey}.txt")->assertStatus(200)->assertSee($indexNowKey);
        $sitemapRes = $this->get('/sitemap.xml')->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $sitemapRes->headers->get('Content-Type'));

        $submitRes = $this->actingAs($admin)->postJson('/admin/settings/general/submit-url/run', [
            'mode' => 'single',
            'url' => 'http://localhost/artikel',
        ])->assertStatus(200);
        $this->assertEquals('success', $submitRes->json('results.indexnow.status'));

        // Cleanup uploaded files & restore settings
        $newIdentity = $settings->getGroup('identity');
        if (!empty($newIdentity['logo_path'])) {
            @unlink(storage_path('app/public/' . $newIdentity['logo_path']));
        }
        if (!empty($newIdentity['favicon_path'])) {
            @unlink(storage_path('app/public/' . $newIdentity['favicon_path']));
        }
        $settings->setGroup('identity', $origIdentity);
        $settings->setGroup('seo', $origSeo);
        $settings->setGroup('contact', $origContact);
        $settings->setGroup('tracking', $origTracking);
    }

    public function test_offline_payment_unique_code_swift_bank_account_and_tripay_settings(): void
    {
        $admin = $this->admin();
        $settings = app(SiteSettingService::class);
        $origOffline = $settings->getGroup('payment_offline');
        $origTripay = $settings->getGroup('payment_tripay');

        // Configure narrow unique code range [222, 222]
        $this->actingAs($admin)->postJson('/admin/settings/general/offline-payment', [
            'is_enabled' => true,
            'unique_code_min' => 222,
            'unique_code_max' => 222,
        ])->assertStatus(200);

        // Add manual bank account with optional SWIFT code
        $bankRes = $this->actingAs($admin)->postJson('/admin/bank-accounts', [
            'bank_name' => 'Bank Mandiri Uji',
            'account_number' => '1400012345678',
            'account_holder' => 'PT Uji Builder',
            'swift_code' => 'BMRIIDJAXXX',
            'is_active' => true,
        ])->assertStatus(200);

        $bankId = $bankRes->json('bank.id');
        $this->assertDatabaseHas('bank_accounts', [
            'id' => $bankId,
            'swift_code' => 'BMRIIDJAXXX',
        ]);

        // User checkout manual uses configured unique code range (222)
        $user = User::where('role', 'user')->firstOrFail();
        $plan = Plan::where('price', '>', 0)->firstOrFail();

        $checkoutRes = $this->actingAs($user)->postJson('/billing/checkout/manual', [
            'plan_id' => $plan->id,
            'bank_account_id' => $bankId,
        ])->assertStatus(200);

        $txId = $checkoutRes->json('transaction.id');
        $this->assertEquals(222, $checkoutRes->json('transaction.unique_code'));
        $this->assertEquals($plan->price + 222, $checkoutRes->json('transaction.total_amount'));

        // TriPay test connection with mocked response
        Http::fake([
            'tripay.co.id/*' => Http::response([
                'success' => true,
                'data' => [
                    ['code' => 'BRIVA'],
                    ['code' => 'QRIS'],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)->postJson('/admin/settings/general/tripay-payment', [
            'is_enabled' => true,
            'merchant_code' => 'TP_UJI_99',
            'api_key' => 'DEV-APIKEY-UJI',
            'private_key' => 'PRIV-UJI',
            'is_production' => false,
        ])->assertStatus(200);

        $tripayTest = $this->actingAs($admin)->postJson('/admin/settings/general/tripay-test', [
            'api_key' => 'DEV-APIKEY-UJI',
            'is_production' => false,
        ])->assertStatus(200);
        $this->assertStringContainsString('BRIVA', $tripayTest->json('message'));

        // Cleanup
        Transaction::where('id', $txId)->delete();
        BankAccount::where('id', $bankId)->delete();
        $settings->setGroup('payment_offline', $origOffline);
        $settings->setGroup('payment_tripay', $origTripay);
    }

    public function test_google_login_toggle_visibility_and_oauth_callback(): void
    {
        $admin = $this->admin();
        $settings = app(SiteSettingService::class);
        $origGoogle = $settings->getGroup('integration_google');

        // 1. Disabled -> prop google_login_enabled is false, /auth/google redirects back with error
        $this->actingAs($admin)->postJson('/admin/settings/general/google-auth', [
            'is_enabled' => false,
            'client_id' => '',
            'client_secret' => '',
        ])->assertStatus(200);

        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $this->app['auth']->forgetGuards();

        $this->get('/login')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('site_settings.google_login_enabled', false)
        );
        $this->get('/register')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('site_settings.google_login_enabled', false)
        );
        $this->get('/auth/google')->assertRedirect('/login');

        // 2. Enabled -> prop google_login_enabled is true on /login and /register
        $this->actingAs($admin)->postJson('/admin/settings/general/google-auth', [
            'is_enabled' => true,
            'client_id' => 'test-google-client-id.apps.googleusercontent.com',
            'client_secret' => 'test-google-client-secret',
        ])->assertStatus(200);

        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        $this->app['auth']->forgetGuards();

        $this->get('/login')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('site_settings.google_login_enabled', true)
        );
        $this->get('/register')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('site_settings.google_login_enabled', true)
        );

        $redirectRes = $this->get('/auth/google');
        $redirectRes->assertStatus(302);
        $targetLocation = $redirectRes->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', $targetLocation);
        parse_str((string) parse_url($targetLocation, PHP_URL_QUERY), $qs);
        $state = $qs['state'] ?? '';
        $this->assertNotEmpty($state);

        // 3. Callback registers new user cleanly with mocked Google OAuth endpoints
        $googleEmail = 'oauth.uji.' . uniqid() . '@gmail.com';
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-access-token'], 200),
            'www.googleapis.com/oauth2/v2/userinfo' => Http::response([
                'id' => 'goog-99887766',
                'email' => $googleEmail,
                'name' => 'Pengguna Google Uji',
                'picture' => 'https://example.com/avatar.jpg',
            ], 200),
        ]);

        $callbackRes = $this->withSession(['google_oauth_state' => $state])
            ->get('/auth/google/callback?code=authcode123&state=' . urlencode($state));

        $callbackRes->assertRedirect('/dashboard');
        $created = User::where('email', $googleEmail)->first();
        $this->assertNotNull($created);
        $this->assertEquals('goog-99887766', $created->google_id);

        // Cleanup
        $this->post('/logout');
        $created->delete();
        $settings->setGroup('integration_google', $origGoogle);
    }

    public function test_articles_crud_with_gd_seo_resize_and_public_views(): void
    {
        $admin = $this->admin();

        $thumb = UploadedFile::fake()->image('thumb.png', 800, 500);
        $seoImg = UploadedFile::fake()->image('seo-wide.jpg', 1600, 900);
        $suffix = rand(1000, 9999);

        $res = $this->actingAs($admin)->postJson('/admin/articles', [
            'title' => "Panduan Uji Otomatis Web Builder {$suffix}",
            'slug' => '',
            'content' => '<h2>Subjudul</h2><p style="text-align: justify;"><strong>Teks Tebal</strong> dan <em>Miring</em> rata kanan kiri.</p>',
            'category' => 'Tutorial',
            'thumbnail' => $thumb,
            'seo_image' => $seoImg,
            'meta_keywords' => 'laravel,web builder,seo',
            'meta_description' => 'Meta deskripsi artikel uji.',
            'social_title' => 'Social Judul Uji',
            'social_description' => 'Social Deskripsi Uji',
            'is_published' => true,
        ]);

        $res->assertStatus(200);
        $article = Article::findOrFail($res->json('article.id'));
        $this->assertEquals("panduan-uji-otomatis-web-builder-{$suffix}", $article->slug);

        // Verify SEO image was resized to exact 1180x600px
        $this->assertNotEmpty($article->seo_image_path);
        $seoFullPath = storage_path('app/public/' . $article->seo_image_path);
        $this->assertFileExists($seoFullPath);
        [$width, $height] = getimagesize($seoFullPath);
        $this->assertEquals(1180, $width);
        $this->assertEquals(600, $height);

        // Public list & detail increment view count
        $this->get('/artikel')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Public/Articles')
        );
        $this->get('/artikel/' . $article->slug)->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Public/ArticleDetail')
            ->where('article.slug', $article->slug)
        );
        $this->assertEquals(1, $article->fresh()->views_count);

        // Admin update & delete
        $this->actingAs($admin)->postJson("/admin/articles/{$article->id}", [
            'title' => 'Panduan Uji Diperbarui',
            'slug' => $article->slug,
            'content' => '<p>Konten diperbarui.</p>',
            'category' => 'Berita & Update',
            'is_published' => true,
        ])->assertStatus(200);
        $this->assertEquals('Panduan Uji Diperbarui', $article->fresh()->title);

        $this->actingAs($admin)->deleteJson("/admin/articles/{$article->id}")->assertStatus(200);
        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
    }

    public function test_dynamic_privacy_and_terms_pages_editable_by_admin(): void
    {
        $admin = $this->admin();
        $privacy = Page::where('slug', 'privacy-policy')->firstOrFail();
        $origContent = $privacy->content;

        $customHtml = '<h2>Kebijakan Privasi Diperbarui</h2><p style="text-align: center;"><strong>Data terlindungi</strong> dengan enkripsi penuh.</p>';

        $this->actingAs($admin)->postJson("/admin/pages/{$privacy->id}", [
            'title' => $privacy->title,
            'content' => $customHtml,
            'meta_description' => 'Deskripsi privasi uji',
            'is_active' => true,
        ])->assertStatus(200);

        $this->get('/kebijakan-privasi')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Public/PageView')
            ->where('page.content', $customHtml)
        );

        $this->get('/syarat-ketentuan')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Public/PageView')
            ->where('pageKey', 'terms')
        );

        // Restore original content
        $privacy->update(['content' => $origContent]);
    }

    public function test_page_settings_and_custom_sections_crud(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/admin/settings/pages/home/config', [
            'config' => [
                'page_bg_color' => '#eef2ff',
                'hero_title' => 'Bangun Web Uji Kustom',
            ],
        ])->assertStatus(200);

        $secRes = $this->actingAs($admin)->postJson('/admin/settings/pages/sections', [
            'page_key' => 'home',
            'title' => 'Section Promo Uji',
            'subtitle' => 'Subjudul Promo',
            'content' => '<p><strong>Isi promo</strong> lengkap.</p>',
            'bg_color' => '#ffffff',
            'text_color' => '#111111',
            'cta_text' => 'Mulai Sekarang',
            'cta_url' => '/register',
            'layout' => 'banner',
            'is_visible' => true,
        ])->assertStatus(200);

        $sectionId = $secRes->json('section.id');

        $this->get('/')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('pageConfig.page_bg_color', '#eef2ff')
            ->where('pageConfig.hero_title', 'Bangun Web Uji Kustom')
            ->has('customSections', fn (Assert $sections) => $sections->etc())
        );

        // Cleanup section & reset home config
        $this->actingAs($admin)->deleteJson("/admin/settings/pages/sections/{$sectionId}")->assertStatus(200);
        $this->actingAs($admin)->postJson('/admin/settings/pages/home/reset')->assertStatus(200);
    }

    public function test_admin_can_login_as_user_and_return_to_admin(): void
    {
        $admin = $this->admin();
        $targetUser = User::where('role', 'user')->firstOrFail();

        $res = $this->actingAs($admin)->post("/admin/login-as/{$targetUser->id}");
        $res->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($targetUser);
        $res->assertSessionHas('impersonator_admin_id', $admin->id);

        // User dashboard shows active impersonation prop
        $this->get('/dashboard')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('impersonation.active', true)
            ->where('impersonation.admin_id', $admin->id)
        );

        // Return to admin works even while authenticated as non-admin user
        $ret = $this->post('/impersonate/return');
        $ret->assertRedirect('/admin/users');
        $this->assertAuthenticatedAs($admin);
        $ret->assertSessionMissing('impersonator_admin_id');
    }

    public function test_push_notification_subscribe_feed_and_admin_dispatch(): void
    {
        $admin = $this->admin();
        $user = User::where('role', 'user')->firstOrFail();

        $this->postJson('/push/subscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/uji-endpoint-123',
            'keys' => [
                'p256dh' => 'test-p256dh-key',
                'auth' => 'test-auth-key',
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/uji-endpoint-123',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->postJson('/admin/push-notifications/settings', [
            'is_enabled' => true,
            'position' => 'bottom-left',
            'title' => 'Info Sistem Uji',
            'prompt_text' => 'Aktifkan notifikasi.',
            'accent_color' => '#008fff',
        ])->assertStatus(200);

        $sendRes = $this->actingAs($admin)->postJson('/admin/push-notifications/send', [
            'title' => 'Rilis Fitur Uji',
            'body' => 'Fitur baru telah hadir hari ini.',
            'action_url' => '/artikel',
            'target' => 'all',
        ])->assertStatus(200);

        $notifId = $sendRes->json('notification.id');

        $feed = $this->actingAs($user)->getJson('/push/feed')->assertStatus(200);
        $this->assertTrue(collect($feed->json('notifications'))->contains('title', 'Rilis Fitur Uji'));

        // Unsubscribe works
        $this->postJson('/push/unsubscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/uji-endpoint-123',
        ])->assertStatus(200);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/uji-endpoint-123',
            'is_active' => false,
        ]);

        // Cleanup
        PushNotification::where('id', $notifId)->delete();
        PushSubscription::where('endpoint', 'https://fcm.googleapis.com/fcm/send/uji-endpoint-123')->delete();
    }

    public function test_profile_update_avatar_and_otp_verified_email_password_changes(): void
    {
        Mail::fake();

        $testUser = User::create([
            'name' => 'Profil Uji Awal',
            'email' => 'profiluji_' . uniqid() . '@example.com',
            'password' => Hash::make('RahasiaAwal123'),
            'role' => 'user',
            'plan' => 'starter',
            'email_verified_at' => now(),
        ]);

        // 1. Update general fields & upload avatar
        $this->actingAs($testUser)->postJson('/profile', [
            'name' => 'Profil Uji Baru',
            'phone' => '08123456789',
            'city' => 'Bandung',
            'address' => 'Jl. Braga No. 10',
            'bio' => 'Pengembang Fullstack',
        ])->assertStatus(200);

        $avatar = UploadedFile::fake()->image('avatar.png', 500, 500);
        $avatarRes = $this->actingAs($testUser)->postJson('/profile/avatar', [
            'avatar' => $avatar,
        ])->assertStatus(200);

        $this->assertNotNull($testUser->fresh()->avatar_path);
        $avatarFull = storage_path('app/public/' . $testUser->fresh()->avatar_path);
        $this->assertFileExists($avatarFull);
        [$aw, $ah] = getimagesize($avatarFull);
        $this->assertEquals(300, $aw);
        $this->assertEquals(300, $ah);

        // 2. Request email change -> generates OTP & verifies -> forces logout
        $newEmail = 'profilbaru_' . uniqid() . '@example.com';
        $reqEmailRes = $this->actingAs($testUser)->postJson('/profile/change-email/request', [
            'new_email' => $newEmail,
            'current_password' => 'RahasiaAwal123',
        ])->assertStatus(200);

        $otpEmail = $reqEmailRes->json('dev_otp');
        $this->assertNotEmpty($otpEmail);

        // Wrong OTP rejected
        $this->actingAs($testUser)->postJson('/profile/change-email/verify', [
            'otp' => '000000',
        ])->assertStatus(422);

        // Valid OTP updates email & logs out
        $verifyEmailRes = $this->actingAs($testUser)->postJson('/profile/change-email/verify', [
            'otp' => $otpEmail,
        ])->assertStatus(200)->assertJson(['redirect' => '/login']);

        $this->assertGuest();
        $this->assertEquals($newEmail, $testUser->fresh()->email);

        // 3. Re-login and test password change with OTP -> forces logout & new password works
        $reqPassRes = $this->actingAs($testUser)->postJson('/profile/change-password/request', [
            'current_password' => 'RahasiaAwal123',
            'new_password' => 'RahasiaBaru999',
            'new_password_confirmation' => 'RahasiaBaru999',
        ])->assertStatus(200);

        $otpPass = $reqPassRes->json('dev_otp');
        $this->assertNotEmpty($otpPass);

        $this->actingAs($testUser)->postJson('/profile/change-password/verify', [
            'otp' => $otpPass,
        ])->assertStatus(200)->assertJson(['redirect' => '/login']);

        $this->assertGuest();
        $this->assertTrue(Hash::check('RahasiaBaru999', $testUser->fresh()->password));

        // Cleanup
        @unlink($avatarFull);
        $testUser->delete();
    }

    public function test_dynamic_plan_crud_and_real_capability_enforcement(): void
    {
        $admin = $this->admin();

        // Create a custom plan with studio disabled & max_projects = 2 & source_export enabled
        $planRes = $this->actingAs($admin)->postJson('/admin/plans', [
            'name' => 'Paket Custom Uji',
            'slug' => 'paket_custom_uji_' . rand(100, 999),
            'description' => 'Paket custom untuk verifikasi fitur.',
            'type' => 'subscription',
            'price' => 75000,
            'ai_credits_bonus' => 60000,
            'duration_days' => 30,
            'max_projects' => 2,
            'allow_studio' => false,
            'allow_custom_domain' => true,
            'allow_source_export' => false,
            'allow_android_build' => false,
            'features' => ['Maksimal 2 Proyek', 'Dukungan Custom Domain'],
            'is_featured' => true,
        ])->assertStatus(200);

        $plan = Plan::findOrFail($planRes->json('plan.id'));

        $testUser = User::create([
            'name' => 'User Paket Dinamis',
            'email' => 'plandyn_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'plan' => 'pro',
            'plan_id' => $plan->id,
            'pro_expires_at' => now()->addDays(30),
            'ai_credits' => 60000,
            'email_verified_at' => now(),
        ]);

        $project = Project::create([
            'user_id' => $testUser->id,
            'name' => 'Proyek Paket Uji',
            'subdomain' => 'pkuji' . rand(100, 999),
            'status' => 'active',
            'storage_path' => config('ai_agent.workspaces_root') . '/pkuji_test',
            'tech_stack' => 'laravel',
        ]);

        // 1. User has max_projects = 2, studio blocked (403), source_export blocked (403), android_build blocked (403), custom_domain allowed!
        $this->assertEquals(2, $testUser->max_projects);
        $this->actingAs($testUser)->getJson("/workspace/{$project->subdomain}")->assertStatus(403);
        $this->actingAs($testUser)->getJson("/projects/{$project->id}/export")->assertStatus(403);
        $this->actingAs($testUser)->postJson("/projects/{$project->id}/build-android", [
            'package_name' => 'com.uji.app',
            'app_name' => 'App Uji',
        ])->assertStatus(403);
        $this->actingAs($testUser)->postJson("/projects/{$project->id}/custom-domain", [
            'custom_domain' => 'customuji' . rand(100, 999) . '.id',
        ])->assertStatus(200);

        // 2. Admin updates the plan to enable Studio & Source Export dynamically -> immediately allowed for user!
        $this->actingAs($admin)->postJson("/admin/plans/{$plan->id}", [
            'name' => $plan->name,
            'price' => 75000,
            'ai_credits_bonus' => 60000,
            'max_projects' => 5,
            'allow_studio' => true,
            'allow_custom_domain' => false,
            'allow_source_export' => true,
            'allow_android_build' => true,
        ])->assertStatus(200);

        $freshUser = $testUser->fresh();
        $this->assertEquals(5, $freshUser->max_projects);
        $this->assertTrue($freshUser->canAccessStudio());
        $this->assertTrue($freshUser->canExportSource());
        $this->assertTrue($freshUser->canBuildAndroid());
        $this->assertFalse($freshUser->canUseCustomDomain());

        $this->actingAs($freshUser)->get("/workspace/{$project->subdomain}")->assertStatus(200);
        $this->actingAs($freshUser)->postJson("/projects/{$project->id}/custom-domain", [
            'custom_domain' => 'customblocked.id',
        ])->assertStatus(403);

        // Cleanup
        File::deleteDirectory($project->absolute_storage_path);
        $project->delete();
        $testUser->delete();
        $this->actingAs($admin)->deleteJson("/admin/plans/{$plan->id}")->assertStatus(200);
    }

    public function test_dynamic_footer_columns_links_and_bottom_texts_are_editable(): void
    {
        $admin = $this->admin();
        $settings = app(SiteSettingService::class);
        $origContact = $settings->getContactWithFooter();

        $payload = [
            'email' => 'cs@uji-footer.test',
            'phone' => '+628111999',
            'whatsapp' => '628111999',
            'address' => 'Jakarta Uji Footer',
            'footer_description' => 'Deskripsi Footer Uji',
            'footer_copyright' => '© 2026 Uji Footer',
            'footer_badge' => 'SSL Badge Uji',
            'footer_col1_title' => 'Layanan Kustom',
            'footer_col1_items' => [
                ['label' => 'Item Fitur 1', 'url' => ''],
                ['label' => 'Dokumentasi Eksternal', 'url' => 'https://example.com/docs'],
            ],
            'footer_col2_title' => 'Legal Uji',
            'footer_col2_items' => [
                ['label' => 'Kebijakan Baru', 'url' => '/kebijakan-privasi'],
            ],
            'footer_col3_title' => 'Portal Uji',
            'footer_col3_items' => [
                ['label' => 'Masuk Portal', 'url' => '/login'],
            ],
            'footer_bottom_right_1' => 'Standar Uji 1',
            'footer_bottom_right_2' => 'Server Uji 2',
        ];

        $this->actingAs($admin)->postJson('/admin/settings/general/contact', $payload)
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->get('/')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->where('site_settings.contact.footer_col1_title', 'Layanan Kustom')
            ->where('site_settings.contact.footer_col1_items.1.url', 'https://example.com/docs')
            ->where('site_settings.contact.footer_col2_title', 'Legal Uji')
            ->where('site_settings.contact.footer_col3_title', 'Portal Uji')
            ->where('site_settings.contact.footer_bottom_right_1', 'Standar Uji 1')
            ->where('site_settings.contact.footer_bottom_right_2', 'Server Uji 2')
        );

        // Restore original contact & footer
        $settings->setGroup('contact', $origContact);
    }

    public function test_unified_payment_methods_bank_logo_offline_pay_page_and_admin_modals(): void
    {
        $admin = $this->admin();
        $settings = app(SiteSettingService::class);
        $origTripay = $settings->getGroup('payment_tripay');

        // 1. Admin creates Bank Account with logo
        $logo = UploadedFile::fake()->image('bca-logo.png', 160, 60);
        $bankRes = $this->actingAs($admin)->postJson('/admin/bank-accounts', [
            'bank_name' => 'Bank Uji Logo',
            'account_number' => '8880001112',
            'account_holder' => 'PT Uji Logo',
            'swift_code' => 'CENAIDJA',
            'is_active' => true,
            'logo' => $logo,
        ])->assertStatus(200);

        $bankId = $bankRes->json('bank.id');
        $bankLogoPath = $bankRes->json('bank.logo_path');
        $this->assertNotEmpty($bankLogoPath);
        $this->assertFileExists(storage_path('app/public/' . $bankLogoPath));

        // Enable TriPay with mocked payment-channel endpoint
        Http::fake([
            'tripay.co.id/*/merchant/payment-channel*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'code' => 'QRIS',
                        'name' => 'QRIS TriPay Resmi',
                        'group' => 'E-Wallet',
                        'icon_url' => 'https://tripay.co.id/images/payment-channel/qris.png',
                        'active' => true,
                        'total_fee' => ['flat' => 750],
                    ],
                ],
            ], 200),
        ]);
        app(\App\Services\Payment\TripayPaymentService::class)->clearChannelsCache();
        $settings->setGroup('payment_tripay', [
            'is_enabled' => '1',
            'api_key' => 'DEV-KEY-TEST',
            'private_key' => 'PRIV-KEY-TEST',
            'merchant_code' => 'TP123',
            'is_production' => '0',
        ]);

        // 2. User /billing receives unified paymentMethods containing both TriPay & Bank with logos
        $user = User::create([
            'name' => 'User Billing Uji',
            'email' => 'billing_uji_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'plan' => 'starter',
            'email_verified_at' => now(),
        ]);

        $plan = Plan::where('price', '>', 0)->firstOrFail();

        $this->actingAs($user)->get('/billing')->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Billing/Index')
            ->has('paymentMethods')
        );

        // 3. Checkout manual returns redirect_url to /billing/pay/{tx}
        $checkoutRes = $this->actingAs($user)->postJson('/billing/checkout/manual', [
            'plan_id' => $plan->id,
            'bank_account_id' => $bankId,
        ])->assertStatus(200);

        $txId = $checkoutRes->json('transaction.id');
        $this->assertStringEndsWith("/billing/pay/{$txId}", $checkoutRes->json('redirect_url'));

        // Open dedicated offline payment page
        $this->actingAs($user)->get("/billing/pay/{$txId}")->assertStatus(200)->assertInertia(fn (Assert $page) => $page
            ->component('Billing/PayOffline')
            ->where('transaction.id', $txId)
        );

        // Upload proof returns "Pembayaran Anda sedang diproses."
        $proof = UploadedFile::fake()->image('struk.jpg', 400, 600);
        $uploadRes = $this->actingAs($user)->postJson("/billing/transactions/{$txId}/upload-proof", [
            'proof_image' => $proof,
        ])->assertStatus(200);

        $this->assertEquals('Pembayaran Anda sedang diproses.', $uploadRes->json('message'));
        $this->assertEquals('waiting_verification', $uploadRes->json('transaction.status'));
        $proofPath = $uploadRes->json('transaction.payment_proof_path');

        // 4. Admin reject requires reason
        $this->actingAs($admin)->postJson("/admin/payments/{$txId}/reject", [
            'reason' => '',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson("/admin/payments/{$txId}/reject", [
            'reason' => 'Nominal transfer kurang 198 rupiah.',
        ])->assertStatus(200);
        $this->assertDatabaseHas('transactions', [
            'id' => $txId,
            'status' => 'rejected',
            'admin_notes' => 'Nominal transfer kurang 198 rupiah.',
        ]);

        // 5. Admin approve activates plan capabilities
        $this->actingAs($admin)->postJson("/admin/payments/{$txId}/approve", [
            'notes' => 'Disetujui setelah transfer ulang.',
        ])->assertStatus(200);

        $this->assertEquals('paid', Transaction::find($txId)->status);
        $this->assertEquals($plan->id, $user->fresh()->plan_id);

        // Cleanup
        @unlink(storage_path('app/public/' . $proofPath));
        @unlink(storage_path('app/public/' . $bankLogoPath));
        Transaction::where('id', $txId)->delete();
        $user->delete();
        $this->actingAs($admin)->deleteJson("/admin/bank-accounts/{$bankId}")->assertStatus(200);
        $settings->setGroup('payment_tripay', $origTripay);
    }

    public function test_submit_url_json_file_upload_test_google_and_bulk_url_deleted(): void
    {
        $admin = $this->admin();
        $submitter = app(\App\Services\UrlSubmissionService::class);

        // Generate valid RSA private key for Service Account JSON test
        $res = @openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'config' => dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
        ]);
        $this->assertNotFalse($res, 'OpenSSL RSA key generation should succeed');
        openssl_pkey_export($res, $pemKey, null, ['config' => dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf']);

        $saPayload = json_encode([
            'type' => 'service_account',
            'project_id' => 'uji-indexing-project',
            'private_key' => $pemKey,
            'client_email' => 'indexing-bot@uji-indexing-project.iam.gserviceaccount.com',
        ]);
        $jsonFile = UploadedFile::fake()->createWithContent('service-account.json', $saPayload);

        $saveRes = $this->actingAs($admin)->post('/admin/settings/general/submit-url', [
            'indexnow_key' => 'abc123def456ghi789jkl012',
            'auto_submit_enabled' => '1',
            'google_sa_file' => $jsonFile,
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $this->assertTrue((bool) $saveRes->json('submitUrl.google_sa_configured'));
        $this->assertEquals('indexing-bot@uji-indexing-project.iam.gserviceaccount.com', $saveRes->json('submitUrl.google_sa_email'));

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-google-sa-token'], 200),
            'indexing.googleapis.com/v3/urlNotifications:publish' => Http::response(['urlNotificationMetadata' => ['url' => 'https://example.com/artikel/a']], 200),
            'api.indexnow.org/indexnow' => Http::response('', 200),
        ]);

        $this->actingAs($admin)->postJson('/admin/settings/general/submit-url/test-google')
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $runRes = $this->actingAs($admin)->postJson('/admin/settings/general/submit-url/run', [
            'mode' => 'bulk',
            'urls_text' => "https://example.com/artikel/a\nhttps://example.com/artikel/b",
            'action_type' => 'URL_DELETED',
            'engine' => 'both',
        ])->assertStatus(200);

        $this->assertEquals('success', $runRes->json('results.google.status'));
        $this->assertEquals('success', $runRes->json('results.indexnow.status'));

        // Remove uploaded service account file
        $this->actingAs($admin)->postJson('/admin/settings/general/submit-url', [
            'indexnow_key' => '',
            'auto_submit_enabled' => false,
            'remove_google_sa' => true,
        ])->assertStatus(200);
        $this->assertNull($submitter->getServiceAccountData());
    }

    public function test_windows_serve_command_passthrough_and_smtp_scheme_configuration(): void
    {
        $vars = \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables;
        $this->assertContains('SystemRoot', $vars);
        $this->assertContains('windir', $vars);

        $settings = app(SiteSettingService::class);
        $origSmtp = $settings->getGroup('integration_smtp');

        $settings->setGroup('integration_smtp', [
            'mailer' => 'smtp',
            'host' => 'smtp.gmail.com',
            'port' => '465',
            'encryption' => 'ssl',
            'username' => 'tester@gmail.com',
            'password' => 'apppass123',
            'from_address' => 'tester@gmail.com',
            'from_name' => 'Tester',
        ]);
        $settings->applyRuntimeConfigs();

        $this->assertEquals('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertEquals('smtp.gmail.com', config('mail.mailers.smtp.host'));

        // Restore original SMTP
        $settings->setGroup('integration_smtp', $origSmtp);
        $settings->applyRuntimeConfigs();
    }
}
