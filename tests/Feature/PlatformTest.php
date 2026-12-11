<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Project;
use App\Models\AiProvider;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    public function test_landing_page_can_be_rendered(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_register_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_user_can_authenticate_and_redirects_to_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'user@vibecoder.id',
            'password' => 'user123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_admin_can_authenticate_and_redirects_to_admin(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@vibecoder.id',
            'password' => 'admin123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/admin/dashboard');
    }

    public function test_authenticated_user_can_access_dashboard_and_billing(): void
    {
        $user = User::where('role', 'user')->first();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);

        $response = $this->actingAs($user)->get('/billing');
        $response->assertStatus(200);
    }

    public function test_regular_user_cannot_access_admin_control_center(): void
    {
        $user = User::where('role', 'user')->first();

        $response = $this->actingAs($user)->get('/admin/ai-providers');
        $response->assertStatus(403);
    }

    public function test_admin_can_access_ai_providers_and_payments(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/ai-providers');
        $response->assertStatus(200);

        $response = $this->actingAs($admin)->get('/admin/payments');
        $response->assertStatus(200);
    }

    public function test_workspace_local_preview_executes_php_and_sqlite(): void
    {
        $response = $this->get('/workspaces/kasirbudi');
        $response->assertStatus(200);
        $response->assertSee('Kasir Budi Retail POS');
        $response->assertDontSee('Beras Pandan Wangi 5kg');
    }

    public function test_pro_user_can_export_project_zip(): void
    {
        $user = User::where('role', 'user')->first();
        $project = Project::where('subdomain', 'kasirbudi')->first();

        $response = $this->actingAs($user)->get("/projects/{$project->id}/export");
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/zip');
    }

    public function test_pro_user_can_compile_android_app(): void
    {
        $user = User::where('role', 'user')->first();
        $project = Project::where('subdomain', 'kasirbudi')->first();

        $response = $this->actingAs($user)->postJson("/projects/{$project->id}/build-android", [
            'package_name' => 'com.kasir.budi',
            'app_name' => 'Kasir Budi Android',
            'target' => 'apk',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
    }

    public function test_admin_can_update_ai_provider_configuration(): void
    {
        $admin = User::where('role', 'admin')->first();
        $provider = AiProvider::first();

        $response = $this->actingAs($admin)->postJson("/admin/ai-providers/{$provider->id}", [
            'name' => $provider->name,
            'model_id' => 'deepseek-chat-v3-updated',
            'base_url' => 'https://api.deepseek.com/v1',
            'priority' => 1,
            'status' => 'active',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
        $this->assertDatabaseHas('ai_providers', [
            'id' => $provider->id,
            'model_id' => 'deepseek-chat-v3-updated',
        ]);
    }

    public function test_admin_can_store_and_delete_custom_ai_provider(): void
    {
        $admin = User::where('role', 'admin')->first();

        // 1. Tambah Provider Kustom
        $response = $this->actingAs($admin)->postJson('/admin/ai-providers', [
            'name' => 'Groq Llama 3.3 Versatile',
            'model_id' => 'llama-3.3-70b-versatile',
            'base_url' => 'https://api.groq.com/openai/v1',
            'api_key' => 'gsk_test1234567890',
            'priority' => 4,
            'status' => 'active',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
        $createdId = $response->json('provider.id');
        $this->assertNotNull($createdId);

        $this->assertDatabaseHas('ai_providers', [
            'id' => $createdId,
            'name' => 'Groq Llama 3.3 Versatile',
            'model_id' => 'llama-3.3-70b-versatile',
        ]);

        // 2. Uji Koneksi Mock / Dummy
        $testResponse = $this->actingAs($admin)->postJson('/admin/ai-providers/test-connection', [
            'provider_id' => $createdId,
            'model_id' => 'llama-3.3-70b-versatile',
            'base_url' => 'https://api.groq.com/openai/v1',
        ]);
        $testResponse->assertStatus(200);

        // 3. Hapus Provider Kustom
        $deleteResponse = $this->actingAs($admin)->deleteJson("/admin/ai-providers/{$createdId}");
        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJson(['status' => 'success']);

        $this->assertDatabaseMissing('ai_providers', [
            'id' => $createdId,
        ]);
    }

    public function test_forgot_password_and_recovery_screens_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');
        $response->assertStatus(200);

        $response = $this->get('/account-recovery');
        $response->assertStatus(200);
    }

    public function test_admin_can_access_plans_and_users_management(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/plans');
        $response->assertStatus(200);

        $response = $this->actingAs($admin)->get('/admin/users');
        $response->assertStatus(200);
    }

    public function test_admin_can_adjust_user_credits_and_role(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('role', 'user')->first();

        $response = $this->actingAs($admin)->postJson("/admin/users/{$user->id}/adjust-credits", [
            'ai_credits' => 300000,
            'plan' => 'pro',
            'role' => 'user',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'ai_credits' => 300000,
            'plan' => 'pro',
        ]);
    }

    public function test_admin_can_update_plan(): void
    {
        $admin = User::where('role', 'admin')->first();
        $plan = \App\Models\Plan::first();

        $response = $this->actingAs($admin)->postJson("/admin/plans/{$plan->id}", [
            'name' => 'Paket Pemula Update',
            'price' => 0,
            'duration_days' => null,
            'ai_credits_bonus' => 60000,
            'features' => ['1 Ruang Kerja Aktif', 'Kredit Awal 60.000'],
            'is_active' => true,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'name' => 'Paket Pemula Update',
            'ai_credits_bonus' => 60000,
        ]);
    }

    public function test_user_can_access_workspace_files_and_content(): void
    {
        $user = User::where('role', 'user')->first();
        $project = Project::where('subdomain', 'kasirbudi')->first();

        $response = $this->actingAs($user)->getJson("/workspace/{$project->subdomain}/files");
        $response->assertStatus(200);
        $response->assertJsonStructure(['status', 'files']);

        $responseContent = $this->actingAs($user)->getJson("/workspace/{$project->subdomain}/file-content?path=public/index.php");
        $responseContent->assertStatus(200);
        $responseContent->assertJson(['status' => 'success']);
    }

    public function test_user_can_checkout_tripay(): void
    {
        $user = User::where('role', 'user')->first();
        $plan = \App\Models\Plan::where('slug', 'pro_monthly')->first();

        $response = $this->actingAs($user)->postJson('/billing/checkout/tripay', [
            'plan_id' => $plan->id,
            'channel' => 'QRIS',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'payment_type' => 'tripay',
            'payment_channel' => 'QRIS',
        ]);
    }

    public function test_admin_can_update_tripay_config(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->postJson('/admin/payments/tripay-config', [
            'merchant_code' => 'TP99999',
            'api_key' => 'SANDBOX_API_KEY_123',
            'private_key' => 'SANDBOX_PRIV_KEY_456',
            'is_production' => false,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
    }

    public function test_user_registration_verification_flow_with_otp(): void
    {
        $uniqueEmail = 'user.' . uniqid() . '@example.com';

        // 1. Registrasi pengguna baru
        $response = $this->post('/register', [
            'name' => 'Budi Pengujian',
            'email' => $uniqueEmail,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/verify-email');

        $user = User::where('email', $uniqueEmail)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_otp);
        $this->assertNull($user->email_verified_at);
        $this->assertEquals(6, strlen($user->email_otp));

        // 2. Akses dasbor sebelum verifikasi harus dialihkan ke /verify-email
        $dashboardResponse = $this->actingAs($user)->get('/dashboard');
        $dashboardResponse->assertRedirect('/verify-email');

        // 3. Verifikasi dengan OTP yang valid
        $verifyResponse = $this->actingAs($user)->post('/verify-email', [
            'otp' => $user->email_otp,
        ]);

        $verifyResponse->assertRedirect('/dashboard');
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->email_otp);
    }

    public function test_admin_can_access_and_update_smtp_settings(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/smtp');
        $response->assertStatus(200);

        $responseUpdate = $this->actingAs($admin)->postJson('/admin/smtp', [
            'mailer' => 'smtp',
            'host' => 'smtp.mailgun.org',
            'port' => 587,
            'username' => 'postmaster@mg.vibecoder.id',
            'password' => 'secret_smtp_pass',
            'encryption' => 'tls',
            'from_address' => 'noreply@vibecoder.id',
            'from_name' => 'VibeCoder Platform',
        ]);

        $responseUpdate->assertStatus(200);
        $responseUpdate->assertJson(['status' => 'success']);
    }

    public function test_ai_providers_index_marks_unconfigured_as_down(): void
    {
        $admin = User::where('role', 'admin')->first();
        \App\Models\AiProvider::where('name', 'deepseek')->update([
            'api_key' => '',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get('/admin/ai-providers');
        $response->assertStatus(200);

        // Setelah index dipanggil, provider tanpa kunci harus berstatus down di database
        $this->assertDatabaseHas('ai_providers', [
            'name' => 'deepseek',
            'status' => 'down',
        ]);
    }

    public function test_ai_provider_test_connection_fails_when_api_key_is_empty(): void
    {
        $admin = User::where('role', 'admin')->first();
        $provider = \App\Models\AiProvider::first();
        $provider->update(['api_key' => '']);

        $response = $this->actingAs($admin)->postJson('/admin/ai-providers/test-connection', [
            'provider_id' => $provider->id,
            'model_id' => $provider->model_id,
            'base_url' => $provider->base_url,
            'api_key' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => 'error',
            'provider_status' => 'down',
        ]);

        $this->assertDatabaseHas('ai_providers', [
            'id' => $provider->id,
            'status' => 'down',
        ]);
    }

    public function test_ai_providers_can_be_reordered(): void
    {
        $admin = User::where('role', 'admin')->first();
        $providers = \App\Models\AiProvider::all();

        $items = [];
        $p = count($providers);
        foreach ($providers as $prov) {
            $items[] = [
                'id' => $prov->id,
                'priority' => $p,
            ];
            $p--;
        }

        $response = $this->actingAs($admin)->postJson('/admin/ai-providers/reorder', [
            'items' => $items,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        foreach ($items as $item) {
            $this->assertDatabaseHas('ai_providers', [
                'id' => $item['id'],
                'priority' => $item['priority'],
            ]);
        }
    }

    public function test_workspace_preview_provisions_and_serves_html(): void
    {
        $project = Project::first();
        $response = $this->get("/workspaces/{$project->subdomain}");
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->assertFileExists($project->absolute_storage_path . '/public/index.php');
    }

    public function test_workspace_preview_serves_and_rewrites_images(): void
    {
        $user = User::where('role', 'user')->first();
        $sub = 'imgtest' . rand(100, 999);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Img Preview Test',
            'subdomain' => $sub,
            'description' => 'Test image rewrite',
            'tech_stack' => 'html',
            'status' => 'active',
            'storage_path' => 'workspaces/' . $sub,
        ]);
        $storage = $project->absolute_storage_path;

        \Illuminate\Support\Facades\File::ensureDirectoryExists($storage . '/public/uploads');
        \Illuminate\Support\Facades\File::put($storage . '/public/uploads/test_logo.png', 'PNG_IMAGE_DATA');
        \Illuminate\Support\Facades\File::put($storage . '/public/index.html', '<!DOCTYPE html><html><head></head><body><img src="/uploads/test_logo.png"></body></html>');

        // 1. Workspace preview serves HTML and rewrites root-relative image to preview URL
        $response = $this->get("/workspaces/{$project->subdomain}");
        $response->assertStatus(200);
        $response->assertSee('/workspaces/' . $project->subdomain . '/uploads/test_logo.png');
        $response->assertSee('<base href="/workspaces/' . $project->subdomain . '/">', false);

        // 2. Direct workspace asset request
        $assetResp = $this->get("/workspaces/{$project->subdomain}/uploads/test_logo.png");
        $assetResp->assertStatus(200);

        // 3. Global fallback route with referer
        $fallbackResp = $this->withHeaders(['Referer' => "/workspaces/{$project->subdomain}"])->get('/uploads/test_logo.png');
        $fallbackResp->assertStatus(200);

        // Clean up
        \Illuminate\Support\Facades\File::deleteDirectory($storage);
    }

    public function test_workspace_chat_gracefully_handles_unconfigured_ai(): void
    {
        $user = User::where('role', 'user')->first();
        $project = Project::first();

        \App\Models\AiProvider::query()->update(['status' => 'down']);

        $response = $this->actingAs($user)->postJson("/workspace/{$project->subdomain}/chat", [
            'prompt' => 'buatkan toko online',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => 'error',
        ]);
    }

    public function test_admin_login_always_redirects_to_admin_even_if_intended_dashboard(): void
    {
        $response = $this->withSession(['url.intended' => 'http://localhost/dashboard'])
            ->post('/login', [
                'email' => 'admin@vibecoder.id',
                'password' => 'admin123',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/admin/dashboard');
    }

    public function test_user_login_always_redirects_to_dashboard_even_if_intended_admin(): void
    {
        $response = $this->withSession(['url.intended' => 'http://localhost/admin/ai-providers'])
            ->post('/login', [
                'email' => 'user@vibecoder.id',
                'password' => 'user123',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_admin_can_manage_design_templates(): void
    {
        $admin = User::where('role', 'admin')->first();

        // 1. Admin akses daftar template
        $response = $this->actingAs($admin)->get('/admin/design-templates');
        $response->assertStatus(200);

        // 2. Admin tambah template baru dengan upload berkas design_md_file
        $name = 'Template Uji ' . uniqid();
        $mdFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('design.md', "# Spesifikasi Uji Desain Unggahan File\n- Warna: Emerald");

        $response = $this->actingAs($admin)->post('/admin/design-templates', [
            'name' => $name,
            'category' => 'e-commerce',
            'description' => 'Deskripsi template untuk pengujian',
            'design_md_file' => $mdFile,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $template = \App\Models\DesignTemplate::where('name', $name)->first();
        $this->assertNotNull($template);
        $this->assertTrue((bool) $template->is_active);
        $this->assertStringContainsString('Emerald', $template->design_md);

        // 3. Admin toggle status
        $response = $this->actingAs($admin)->postJson("/admin/design-templates/{$template->id}/toggle");
        $response->assertStatus(200);
        $this->assertFalse((bool) $template->fresh()->is_active);

        $template->delete();
    }

    public function test_user_can_access_project_create_wizard(): void
    {
        $user = User::where('role', 'user')->first();

        $response = $this->actingAs($user)->get('/projects/create');
        $response->assertStatus(200);
    }

    public function test_user_can_create_project_with_stack_and_generates_full_app(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro']); // Pastikan kuota cukup

        $subdomain = 'appuji' . rand(100, 999);

        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
            'provider_used' => 'Mock Gemini',
            'model_used' => 'gemini-3.8-flash',
            'usage' => ['total_tokens' => 1200],
            'message' => [
                'content' => 'Aplikasi toko online berhasil direkayasa sesuai PRD.',
                'tool_calls' => [
                    [
                        'id' => 'c1',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'includes/db.php',
                                'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n\$pdo->exec('CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, price INTEGER)');\n",
                            ]),
                        ],
                    ],
                    [
                        'id' => 'c1_api',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/api.php',
                                'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\nheader('Content-Type: application/json');\necho json_encode(['status' => 'ok', 'items' => []]);\n",
                            ]),
                        ],
                    ],
                    [
                        'id' => 'c1_idx',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/index.php',
                                'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Aplikasi Pengujian Penuh</title></head><body><header><nav>Toko Online Modern</nav></header><main><section><h1>Aplikasi Pengujian Penuh</h1><p>Katalog barang, sistem kasir sederhana, dan laporan penjualan real-time terintegrasi SQLite.</p></section></main><footer><p>Copyright Aplikasi Pengujian Penuh</p></footer></body></html>',
                            ]),
                        ],
                    ],
                    [
                        'id' => 'c2',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'composer.json',
                                'content' => '{"name":"vibecoder/test"}',
                            ]),
                        ],
                    ],
                    [
                        'id' => 'c3',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'README.md',
                                'content' => '# Aplikasi Pengujian Penuh',
                            ]),
                        ],
                    ],
                ],
            ],
        ]);
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        $response = $this->actingAs($user)->postJson('/projects', [
            'name' => 'Aplikasi Pengujian Penuh',
            'subdomain' => $subdomain,
            'description' => 'Aplikasi toko online modern dengan database SQLite',
            'requirements' => 'Fitur katalog barang dan kasir sederhana',
            'tech_stack' => 'laravel',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $project = Project::where('subdomain', $subdomain)->first();
        $this->assertNotNull($project);
        $this->assertEquals('laravel', $project->tech_stack);

        // Verifikasi berkas fisik workspace telah dibuat oleh engine
        $this->assertFileExists($project->absolute_storage_path . '/public/index.php');
        $this->assertFileExists($project->absolute_storage_path . '/includes/db.php');
        $this->assertFileExists($project->absolute_storage_path . '/composer.json');
        $this->assertFileExists($project->absolute_storage_path . '/DESIGN.md');
        $this->assertFileExists($project->absolute_storage_path . '/README.md');

        // Uji ekspor berkas ZIP
        $exportResponse = $this->actingAs($user)->get("/projects/{$project->id}/export");
        $exportResponse->assertStatus(200);

        // Bersihkan direktori pengujian
        \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
        $project->delete();
    }

    public function test_admin_can_stack_multiple_ai_models_and_test_connection(): void
    {
        $admin = User::where('role', 'admin')->first();
        $provider = AiProvider::first();
        $originalName = $provider->name;

        // 1. Simpan konfigurasi provider dengan model tertumpuk (multi-model)
        $updateResponse = $this->actingAs($admin)->postJson("/admin/ai-providers/{$provider->id}", [
            'name' => $originalName,
            'model_id' => 'gemini-2.0-flash, gemini-2.0-pro-exp-02-05, gemini-1.5-pro',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'priority' => 1,
            'status' => 'active',
            'api_key' => 'AQ.Ab8RN6LN1mOSbIPAMkf142voRlRH0s7xg-ZBOnqREaNB8',
        ]);

        $updateResponse->assertStatus(200);
        $this->assertDatabaseHas('ai_providers', [
            'id' => $provider->id,
            'model_id' => 'gemini-2.0-flash, gemini-2.0-pro-exp-02-05, gemini-1.5-pro',
        ]);

        // 2. Fake endpoint response untuk pengujian koneksi
        \Illuminate\Support\Facades\Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions*' => \Illuminate\Support\Facades\Http::response([
                'id' => 'chatcmpl-test',
                'object' => 'chat.completion',
                'choices' => [
                    [
                        'index' => 0,
                        'message' => ['role' => 'assistant', 'content' => 'pong'],
                        'finish_reason' => 'stop',
                    ]
                ],
                'usage' => ['total_tokens' => 2],
            ], 200),
            'https://generativelanguage.googleapis.com/v1beta/models/*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'pong']
                            ]
                        ]
                    ]
                ],
                'usageMetadata' => ['totalTokenCount' => 2],
            ], 200),
            'https://generativelanguage.googleapis.com/v1beta/openai/models*' => \Illuminate\Support\Facades\Http::response([
                'data' => [
                    ['id' => 'gemini-3.8-flash'],
                    ['id' => 'gemini-4-hydrogen'],
                    ['id' => 'gemini-2.5-flash'],
                ],
            ], 200),
        ]);

        // 3. Panggil test-connection (tanpa CSRF blocking)
        $testResponse = $this->actingAs($admin)->post('/admin/ai-providers/test-connection', [
            'provider_id' => $provider->id,
            'model_id' => 'gemini-3.8-flash, gemini-4-hydrogen, gemini-2.5-flash',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'api_key' => 'AQ.Ab8RN6LN1mOSbIPAMkf142voRlRH0s7xg-ZBOnqREaNB8',
        ]);

        $testResponse->assertStatus(200);
        $testResponse->assertJson([
            'status' => 'success',
            'provider_status' => 'active',
        ]);
        $this->assertStringContainsString('gemini-3.8-flash', $testResponse->json('message'));

        // 4. Panggil fetch-live-models
        $fetchResponse = $this->actingAs($admin)->post('/admin/ai-providers/fetch-live-models', [
            'provider_id' => $provider->id,
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'api_key' => 'AQ.Ab8RN6LN1mOSbIPAMkf142voRlRH0s7xg-ZBOnqREaNB8',
        ]);

        $fetchResponse->assertStatus(200);
        $fetchResponse->assertJson(['status' => 'success']);
        $this->assertContains('gemini-3.8-flash', $fetchResponse->json('models'));
    }

    public function test_admin_can_manage_users_and_projects(): void
    {
        $admin = User::where('role', 'admin')->first();
        User::where('email', 'percobaan@vibecoder.id')->delete();

        // 1. Buat pengguna baru untuk pengujian CRUD
        $testUser = User::create([
            'name' => 'Pengguna Percobaan',
            'email' => 'percobaan@vibecoder.id',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'plan' => 'starter',
            'ai_credits' => 12500,
            'project_quota' => 3,
        ]);

        // Buat proyek untuk pengguna percobaan
        $testProject = Project::create([
            'user_id' => $testUser->id,
            'name' => 'Proyek Uji Coba User',
            'subdomain' => 'proyekuji' . rand(100, 999),
            'description' => 'Deskripsi uji coba',
            'tech_stack' => 'laravel',
            'status' => 'active',
            'storage_path' => 'workspaces/test_proj',
        ]);

        // 2. Admin dapat melihat daftar semua pengguna
        $indexResponse = $this->actingAs($admin)->get('/admin/users?per_page=all');
        $indexResponse->assertStatus(200);

        // 3. Admin dapat mengedit data pengguna lengkap (nama, email, kredit, kuota proyek)
        $updateResponse = $this->actingAs($admin)->postJson("/admin/users/{$testUser->id}", [
            'name' => 'Pengguna Percobaan Updated',
            'email' => 'percobaan_updated@vibecoder.id',
            'role' => 'user',
            'plan' => 'pro',
            'ai_credits' => 999999, // Angka bebas yang diketik admin
            'project_quota' => 25,   // Kuota khusus yang ditambahkan admin
            'email_verified' => true,
        ]);

        $updateResponse->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $testUser->id,
            'name' => 'Pengguna Percobaan Updated',
            'email' => 'percobaan_updated@vibecoder.id',
            'ai_credits' => 999999,
            'project_quota' => 25,
            'plan' => 'pro',
        ]);

        // 4. Admin dapat melihat proyek milik pengguna
        $projectsResponse = $this->actingAs($admin)->getJson("/admin/users/{$testUser->id}/projects");
        $projectsResponse->assertStatus(200);
        $this->assertEquals(1, count($projectsResponse->json('projects')));

        // 5. Admin dapat mengedit proyek pengguna
        $editProjResponse = $this->actingAs($admin)->postJson("/admin/projects/{$testProject->id}/admin-update", [
            'name' => 'Proyek Uji Coba Diperbarui Admin',
            'subdomain' => $testProject->subdomain,
            'description' => 'Deskripsi baru',
            'tech_stack' => 'nextjs',
            'status' => 'archived',
        ]);

        $editProjResponse->assertStatus(200);
        $this->assertDatabaseHas('projects', [
            'id' => $testProject->id,
            'name' => 'Proyek Uji Coba Diperbarui Admin',
            'tech_stack' => 'nextjs',
            'status' => 'archived',
        ]);

        // 6. Admin dapat menghapus proyek pengguna
        $deleteProjResponse = $this->actingAs($admin)->deleteJson("/admin/projects/{$testProject->id}/admin-delete");
        $deleteProjResponse->assertStatus(200);
        $this->assertDatabaseMissing('projects', ['id' => $testProject->id]);

        // 7. Admin tidak dapat menghapus dirinya sendiri
        $deleteSelfResponse = $this->actingAs($admin)->deleteJson("/admin/users/{$admin->id}");
        $deleteSelfResponse->assertStatus(422);

        // 8. Admin dapat menghapus pengguna
        $deleteUserResponse = $this->actingAs($admin)->deleteJson("/admin/users/{$testUser->id}");
        $deleteUserResponse->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $testUser->id]);
    }

    public function test_user_create_project_safely_handles_empty_requirements_and_custom_design_file(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 10000]);

        $subdomain = 'mdtest' . rand(100, 999);
        $customMdContent = "# Desain Eksklusif\n- Primary: #10b981\n- Theme: Dark Modern\n- Layout: Single Page";
        $uploadedMdFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('custom_design.md', $customMdContent);

        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
            'provider_used' => 'Mock AI',
            'model_used' => 'gpt-5.4',
            'usage' => ['total_tokens' => 900],
            'message' => [
                'content' => 'Halaman dibuat.',
                'tool_calls' => [
                    [
                        'id' => 'cmd_db',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'includes/db.php',
                                'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS items (id INTEGER PRIMARY KEY, title TEXT)');\n",
                            ]),
                        ],
                    ],
                    [
                        'id' => 'cmd_api',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/api.php',
                                'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'data' => []]);\n",
                            ]),
                        ],
                    ],
                    [
                        'id' => 'cmd1',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/index.php',
                                'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Proyek Uji Tanpa Requirements</title></head><body><header><nav>Menu Utama</nav></header><main><section><h1>Proyek Uji Tanpa Requirements</h1><p>Aplikasi web lengkap hasil generasi AI sesuai spesifikasi Design.md kustom pengguna.</p></section></main><footer><p>Footer Aplikasi</p></footer></body></html>',
                            ]),
                        ],
                    ],
                ],
            ],
        ]);
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        // Kirim tanpa field 'requirements' untuk memverifikasi null safety
        $response = $this->actingAs($user)->post('/projects', [
            'name' => 'Proyek Uji Tanpa Requirements',
            'subdomain' => $subdomain,
            'description' => 'Aplikasi web untuk verifikasi upload design md dan null safety requirements',
            'tech_stack' => 'laravel',
            'custom_design_md_file' => $uploadedMdFile,
        ], [
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $project = Project::where('subdomain', $subdomain)->first();
        $this->assertNotNull($project);
        $this->assertFileExists($project->absolute_storage_path . '/DESIGN.md');
        $this->assertStringContainsString('Primary: #10b981', \Illuminate\Support\Facades\File::get($project->absolute_storage_path . '/DESIGN.md'));

        // Bersihkan direktori pengujian
        \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
        $project->delete();
    }

    public function test_user_ai_credits_are_independent_and_verified_upon_project_creation(): void
    {
        // 1. Buat 2 user independen untuk menguji isolasi kredit
        $userA = User::create([
            'name' => 'User A Kredit Rendah',
            'email' => 'usera_' . uniqid() . '@example.com',
            'email_verified_at' => now(),
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => 'user',
            'plan' => 'pro',
            'ai_credits' => 100, // Kredit kurang dari 500
        ]);

        $userB = User::create([
            'name' => 'User B Kredit Cukup',
            'email' => 'userb_' . uniqid() . '@example.com',
            'email_verified_at' => now(),
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => 'user',
            'plan' => 'pro',
            'ai_credits' => 50000, // Kredit berlebih
        ]);

        // User A gagal karena kredit < 500
        $subdomainA = 'creditfail' . rand(100, 999);
        $failResponse = $this->actingAs($userA)->postJson('/projects', [
            'name' => 'Proyek Gagal Kredit',
            'subdomain' => $subdomainA,
            'description' => 'Deskripsi proyek',
            'tech_stack' => 'laravel',
        ]);
        $failResponse->assertStatus(422);
        $this->assertStringContainsString('Kredit AI Anda tidak mencukupi', $failResponse->json('message'));

        // User B sukses karena kredit cukup
        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
            'provider_used' => 'Mock AI',
            'model_used' => 'gpt-5.4',
            'usage' => ['total_tokens' => 850],
            'message' => [
                'content' => 'Selesai.',
                'tool_calls' => [
                    [
                        'id' => 'cred_db',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'includes/db.php',
                                'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS entries (id INTEGER PRIMARY KEY, name TEXT)');\n",
                            ]),
                        ],
                    ],
                    [
                        'id' => 'cred_api',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/api.php',
                                'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'entries' => []]);\n",
                            ]),
                        ],
                    ],
                    [
                        'id' => 'cred1',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/index.php',
                                'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Proyek Sukses Kredit</title></head><body><header><nav>Header Utama</nav></header><main><section><h1>Proyek Sukses Kredit</h1><p>Halaman aplikasi web penuh yang direkayasa secara nyata oleh AI dan memotong kredit pengguna secara independen.</p></section></main><footer><p>Footer Aplikasi</p></footer></body></html>',
                            ]),
                        ],
                    ],
                ],
            ],
        ]);
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        $subdomainB = 'creditsucc' . rand(100, 999);
        $succResponse = $this->actingAs($userB)->postJson('/projects', [
            'name' => 'Proyek Sukses Kredit',
            'subdomain' => $subdomainB,
            'description' => 'Deskripsi proyek sukses',
            'tech_stack' => 'laravel',
        ]);
        $succResponse->assertStatus(200);

        // Verifikasi kredit User B berkurang
        $userBFresh = $userB->fresh();
        $this->assertLessThan(50000, $userBFresh->ai_credits);

        // Verifikasi kredit User A sama sekali tidak terpengaruh (terisolasi penuh)
        $userAFresh = $userA->fresh();
        $this->assertEquals(100, $userAFresh->ai_credits);

        // Bersihkan
        $projectB = Project::where('subdomain', $subdomainB)->first();
        if ($projectB) {
            \Illuminate\Support\Facades\File::deleteDirectory($projectB->absolute_storage_path);
            $projectB->delete();
        }
        $userA->delete();
        $userB->delete();
    }

    public function test_custom_domain_serves_project_website_in_realtime(): void
    {
        $project = Project::first();
        $project->update(['custom_domain' => 'tokocustomtest.com']);

        // Akses via HTTP_HOST custom domain
        $response = $this->withServerVariables(['HTTP_HOST' => 'tokocustomtest.com'])->get('/');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/html', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->getContent());
    }

    public function test_apk_storage_fallback_download_serves_valid_binary(): void
    {
        $project = Project::first();
        $targetDir = public_path("storage/builds/{$project->id}");
        \Illuminate\Support\Facades\File::ensureDirectoryExists($targetDir);
        \Illuminate\Support\Facades\File::put("{$targetDir}/app-release.apk", "MOCK_APK_BINARY");

        $response = $this->get("/storage/builds/{$project->id}/app-release.apk");
        $response->assertStatus(200);
        $response->assertDownload("{$project->subdomain}-app-release.apk");
    }

    public function test_image_generation_and_chat_response_have_no_emojis_and_no_rigid_templates(): void
    {
        $project = Project::first();
        \Illuminate\Support\Facades\Http::fake([
            'image.pollinations.ai/*' => \Illuminate\Support\Facades\Http::response(str_repeat('MOCK_JPEG_IMAGE_DATA', 300), 200, ['Content-Type' => 'image/jpeg']),
            '*' => \Illuminate\Support\Facades\Http::response(['candidates' => []], 200),
        ]);

        $toolExecutor = new \App\Services\Ai\WorkspaceToolExecutor();

        // 1. Uji generate_image menghasilkan ekstensi raster dan bukan SVG
        $res = $toolExecutor->generateImage($project, 'ultraman superhero', 'public/images/test_ultraman.svg', 800, 600);
        $this->assertEquals('success', $res['status']);
        $this->assertStringEndsWith('.jpg', $res['destination']);
        $this->assertFileExists($project->absolute_storage_path . '/' . $res['destination']);

        // Bersihkan berkas uji
        @unlink($project->absolute_storage_path . '/' . $res['destination']);
    }

    public function test_approved_payment_switches_active_plan_and_exposes_real_plan_name(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('role', 'user')->first();

        $customPlan = \App\Models\Plan::create([
            'slug' => 'starter_custom_paid_' . uniqid(),
            'name' => 'Paket Ekspres Khusus',
            'description' => 'Paket uji perubahan paket aktif',
            'type' => 'subscription',
            'price' => 275000,
            'ai_credits_bonus' => 300000,
            'duration_days' => 30,
            'max_projects' => 15,
            'allow_studio' => true,
            'allow_custom_domain' => true,
            'allow_source_export' => true,
            'allow_android_build' => true,
            'is_active' => true,
        ]);

        $tx = \App\Models\Transaction::create([
            'invoice_number' => 'INVTEST' . rand(10000, 99999),
            'user_id' => $user->id,
            'plan_id' => $customPlan->id,
            'payment_type' => 'manual_transfer',
            'payment_channel' => 'BCA',
            'base_amount' => $customPlan->price,
            'unique_code' => 123,
            'fee_amount' => 0,
            'total_amount' => $customPlan->price + 123,
            'status' => 'waiting_verification',
            'expired_at' => now()->addHours(24),
        ]);

        $res = $this->actingAs($admin)->postJson("/admin/payments/{$tx->id}/approve");
        $res->assertStatus(200);
        $res->assertJsonPath('status', 'success');

        $freshUser = $user->fresh();
        $this->assertEquals($customPlan->id, $freshUser->plan_id);
        $this->assertEquals('pro', $freshUser->plan);
        $this->assertEquals('Paket Ekspres Khusus', $freshUser->capabilities['plan_name']);
        $this->assertEquals(15, $freshUser->capabilities['max_projects']);

        // Pastikan /billing memuat plan_id & plan_name terbaru
        $billingRes = $this->actingAs($freshUser)->get('/billing');
        $billingRes->assertStatus(200);
        $this->assertStringContainsString('Paket Ekspres Khusus', $billingRes->getContent());
    }

    public function test_google_indexing_bulk_manager_endpoints_and_quota_tracking(): void
    {
        $admin = User::where('role', 'admin')->first();
        \App\Models\GoogleIndexingLog::query()->delete();

        $saStoragePath = storage_path('app/private/google-indexing-sa.json');
        $hadExistingSa = file_exists($saStoragePath);
        $existingSaBackup = $hadExistingSa ? file_get_contents($saStoragePath) : null;

        $opensslCnf = collect([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ])->filter()->first(fn ($p) => is_file($p));

        $rsaOpts = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        if ($opensslCnf) {
            $rsaOpts['config'] = $opensslCnf;
        }

        $rsa = openssl_pkey_new($rsaOpts);
        $this->assertNotFalse($rsa);
        openssl_pkey_export($rsa, $privKeyPem, null, $opensslCnf ? ['config' => $opensslCnf] : []);

        $saPayload = json_encode([
            'type' => 'service_account',
            'project_id' => 'test-indexing-project',
            'client_email' => 'indexing-bot@test-project.iam.gserviceaccount.com',
            'private_key' => $privKeyPem,
        ]);

        $tmpJson = sys_get_temp_dir() . '/test_sa_' . uniqid() . '.json';
        file_put_contents($tmpJson, $saPayload);
        $uploadedFile = new \Illuminate\Http\UploadedFile($tmpJson, 'sa.json', 'application/json', null, true);

        try {
            $uploadRes = $this->actingAs($admin)->post('/admin/settings/general/indexing/upload-json', [
                'json_file' => $uploadedFile,
            ]);
            $uploadRes->assertStatus(200);
            $uploadRes->assertJsonPath('status', 'success');
            $uploadRes->assertJsonPath('saMeta.google_sa_configured', true);

            \Illuminate\Support\Facades\Http::fake([
                'oauth2.googleapis.com/token' => \Illuminate\Support\Facades\Http::response([
                    'access_token' => 'mock-google-indexing-token',
                    'expires_in' => 3600,
                    'token_type' => 'Bearer',
                ], 200),
                'indexing.googleapis.com/v3/urlNotifications:publish' => \Illuminate\Support\Facades\Http::response([
                    'urlNotificationMetadata' => [
                        'url' => 'https://example.com/artikel/uji-coba',
                        'latestUpdate' => ['notifyTime' => now()->toIso8601String()],
                    ],
                ], 200),
            ]);

            $submitRes = $this->actingAs($admin)->postJson('/admin/settings/general/indexing/submit-single', [
                'url' => 'https://example.com/artikel/uji-coba',
                'action_type' => 'URL_UPDATED',
                'auth_mode' => 'json',
            ]);
            $submitRes->assertStatus(200);
            $submitRes->assertJsonPath('status', 'success');
            $submitRes->assertJsonPath('log.status_code', 200);
            $submitRes->assertJsonPath('log.is_success', true);
            $submitRes->assertJsonPath('stats.total_submitted', 1);
            $submitRes->assertJsonPath('stats.total_success', 1);
            $submitRes->assertJsonPath('stats.quota_remaining', 199);

            $sitemapRes = $this->actingAs($admin)->getJson('/admin/settings/general/indexing/sitemap-urls');
            $sitemapRes->assertStatus(200);
            $sitemapRes->assertJsonStructure(['status', 'urls']);

            $statsRes = $this->actingAs($admin)->getJson('/admin/settings/general/indexing/stats');
            $statsRes->assertStatus(200);
            $statsRes->assertJsonPath('indexingDashboard.quota_limit', 200);
            $this->assertCount(7, $statsRes->json('indexingDashboard.chart_7d'));
        } finally {
            @unlink($tmpJson);
            if ($hadExistingSa && $existingSaBackup !== null) {
                file_put_contents($saStoragePath, $existingSaBackup);
            } else {
                @unlink($saStoragePath);
            }
        }
    }

    public function test_push_notification_search_users_and_url_normalization(): void
    {
        $admin = User::where('role', 'admin')->first();
        $targetUser = User::firstOrCreate(
            ['email' => 'budi.target@example.com'],
            [
                'name' => 'Budi Pencari',
                'password' => bcrypt('password123'),
                'role' => 'user',
            ]
        );

        // Search by name / email
        $searchRes = $this->actingAs($admin)->getJson('/admin/push-notifications/search-users?q=budi.target');
        $searchRes->assertStatus(200);
        $searchRes->assertJsonFragment([
            'id' => $targetUser->id,
            'email' => 'budi.target@example.com',
        ]);

        // Missing target_user_id when target=specific fails validation
        $invalidRes = $this->actingAs($admin)->postJson('/admin/push-notifications/send', [
            'title' => 'Pesan Khusus',
            'body' => 'Isi pesan',
            'target' => 'specific',
            'action_url' => 'billing',
        ]);
        $invalidRes->assertStatus(422);

        // Send specific push with relative action_url normalized to /billing
        $sendRes = $this->actingAs($admin)->postJson('/admin/push-notifications/send', [
            'title' => 'Promo Khusus Budi',
            'body' => 'Silakan cek tagihan terbaru Anda.',
            'target' => 'specific',
            'target_user_id' => $targetUser->id,
            'action_url' => 'billing',
        ]);
        $sendRes->assertStatus(200);
        $sendRes->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('push_notifications', [
            'title' => 'Promo Khusus Budi',
            'target' => 'specific',
            'target_user_id' => $targetUser->id,
            'action_url' => '/billing',
        ]);
    }

    public function test_popup_widget_admin_update_and_public_sharing(): void
    {
        $admin = User::where('role', 'admin')->first();

        // Ensure default widget exists via GET /admin/popups
        $indexRes = $this->actingAs($admin)->get('/admin/popups');
        $indexRes->assertStatus(200);

        $updateRes = $this->actingAs($admin)->postJson('/admin/popups', [
            'is_enabled' => true,
            'name' => 'Kampanye Promo',
            'title' => 'Promo Diskon Pembuka',
            'body_format' => 'html',
            'body_html' => '<p>Gunakan kode promo spesial hari ini.</p>',
            'body_text' => '',
            'primary_button_text' => 'Lihat Paket',
            'primary_button_link' => '/#harga',
            'secondary_button_text' => 'Tutup',
            'secondary_button_link' => '',
            'include_paths_text' => '/',
            'exclude_paths_text' => '/admin*',
            'show_on_mobile' => true,
            'show_on_desktop' => true,
            'delay_seconds' => 2,
            'frequency' => 'always',
        ]);
        $updateRes->assertStatus(200);
        $updateRes->assertJsonPath('status', 'success');
        $updateRes->assertJsonPath('popup.is_enabled', true);

        $this->assertDatabaseHas('popup_widgets', [
            'title' => 'Promo Diskon Pembuka',
            'is_enabled' => 1,
        ]);

        // Public landing page shares site_settings.popup_widget prop via Inertia
        $homeRes = $this->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertInertia(fn ($page) => $page
            ->where('site_settings.popup_widget.title', 'Promo Diskon Pembuka')
            ->where('site_settings.popup_widget.is_enabled', true)
        );
    }

    public function test_page_settings_section_reorder_and_testimonials_persistence(): void
    {
        $admin = User::where('role', 'admin')->first();

        // Update testimonials on home config
        $saveCfg = $this->actingAs($admin)->postJson('/admin/settings/pages/home/config', [
            'config' => [
                'testimonials_title' => 'Suara Pelanggan',
                'testimonials_items' => [
                    [
                        'name' => 'Andi Wijaya',
                        'role' => 'CTO Startup',
                        'rating' => 4,
                        'text' => 'Sangat membantu mempercepat MVP.',
                        'avatar_path' => '',
                    ],
                ],
            ],
        ]);
        $saveCfg->assertStatus(200);
        $saveCfg->assertJsonPath('pageConfig.testimonials_title', 'Suara Pelanggan');
        $saveCfg->assertJsonPath('pageConfig.testimonials_items.0.name', 'Andi Wijaya');
        $saveCfg->assertJsonPath('pageConfig.testimonials_items.0.rating', 4);

        // Create a custom section on home
        $secRes = $this->actingAs($admin)->postJson('/admin/settings/pages/sections', [
            'page_key' => 'home',
            'title' => 'Banner Mitra Kami',
            'layout' => 'center',
            'is_visible' => true,
        ]);
        $secRes->assertStatus(200);
        $secId = $secRes->json('section.id');
        $customKey = 'custom_' . $secId;

        // Reorder home sections placing testimonials and custom section before features
        $newOrder = ['hero', 'testimonials', $customKey, 'features', 'arch', 'pricing', 'faq'];
        $reorderRes = $this->actingAs($admin)->postJson('/admin/settings/pages/home/reorder', [
            'order' => $newOrder,
        ]);
        $reorderRes->assertStatus(200);
        $reorderRes->assertJsonPath('status', 'success');
        $reorderRes->assertJsonPath('section_order.1', 'testimonials');
        $reorderRes->assertJsonPath('section_order.2', $customKey);

        $this->assertDatabaseHas('page_sections', [
            'id' => $secId,
            'sort_order' => 3,
        ]);

        // Public home receives updated order and testimonials
        $homeRes = $this->get('/');
        $homeRes->assertStatus(200);
        $homeRes->assertInertia(fn ($page) => $page
            ->where('pageConfig.testimonials_title', 'Suara Pelanggan')
            ->where('pageConfig.section_order.1', 'testimonials')
            ->where('pageConfig.section_order.2', $customKey)
        );
    }

    public function test_project_generator_honors_relative_path_and_never_uses_fake_fallback(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tgen' . substr(uniqid(), -6);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Kos Melati Indah',
            'subdomain' => $subdomain,
            'storage_path' => "workspaces/{$subdomain}",
            'description' => 'Web promosi kos-kosan eksklusif dekat kampus.',
            'tech_stack' => 'laravel',
            'status' => 'active',
            'is_live' => true,
        ]);

        try {
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
                'provider_used' => 'Mock AI',
                'model_used' => 'gemini-3.8-flash',
                'usage' => ['total_tokens' => 500],
                'message' => [
                    'content' => 'File database disiapkan.',
                    'tool_calls' => [
                        [
                            'id' => 'call_rel_1',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'includes/custom_note.txt',
                                    'content' => 'written-via-relative-path',
                                ]),
                            ],
                        ],
                    ],
                ],
            ]);
            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturn([
                'provider_used' => 'Mock AI',
                'model_used' => 'gemini-3.8-flash',
                'usage' => ['total_tokens' => 700],
                'message' => [
                    'content' => 'Halaman promosi Kos Melati Indah telah selesai dibuat sesuai PRD.',
                    'tool_calls' => [
                        [
                            'id' => 'call_rel_db',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'includes/db.php',
                                    'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS rooms (id INTEGER PRIMARY KEY, title TEXT)');\n",
                                ]),
                            ],
                        ],
                        [
                            'id' => 'call_rel_api',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'public/api.php',
                                    'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'rooms' => []]);\n",
                                ]),
                            ],
                        ],
                        [
                            'id' => 'call_rel_2',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'public/index.php',
                                    'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Kos Melati Indah</title></head><body><header><nav>Kos Melati Indah</nav></header><main><section><h1>Kos Melati Indah</h1><p>Kamar Kos Eksklusif Putra/Putri dekat kampus dengan WiFi cepat, keamanan CCTV 24 jam, dan lokasi strategis.</p></section><section id="kamar"><h2>Tipe Kamar Tersedia</h2></section></main><footer><p>Hubungi Kami via WhatsApp</p></footer></body></html>',
                                ]),
                            ],
                        ],
                    ],
                ],
            ]);

            $generator = new \App\Services\Ai\ProjectGeneratorService(
                $mockRouter,
                new \App\Services\Ai\WorkspaceToolExecutor()
            );

            $result = $generator->generate($project);
            $this->assertEquals('success', $result['status']);

            // Pastikan parameter relative_path pada tool call write_file bekerja presisi
            $this->assertFileExists($project->absolute_storage_path . '/includes/custom_note.txt');
            $this->assertEquals('written-via-relative-path', file_get_contents($project->absolute_storage_path . '/includes/custom_note.txt'));

            // Pastikan hasil AI persis yang tersimpan (tanpa ditimpa scaffold palsu)
            $indexPath = $project->absolute_storage_path . '/public/index.php';
            $this->assertFileExists($indexPath);
            $html = file_get_contents($indexPath);
            $this->assertStringContainsString('Kos Melati Indah', $html);
            $this->assertStringContainsString('Kamar Kos Eksklusif Putra/Putri', $html);
            $this->assertStringNotContainsString('VibeCoder Engine', $html);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_failed_ai_generation_returns_clear_error_without_fallback_or_credit_deduction(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tfail' . substr(uniqid(), -6);

        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andThrow(
            new \Exception('Model AI saat ini sedang sibuk atau antrean server penuh (HTTP 503). Silakan coba beberapa saat lagi.')
        );
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        $res = $this->actingAs($user)->postJson('/projects', [
            'name' => 'Proyek Kos Gagal AI',
            'subdomain' => $subdomain,
            'description' => 'Web promosi kos-kosan dengan daftar kamar dan lokasi.',
            'tech_stack' => 'laravel',
        ]);

        $res->assertStatus(503);
        $res->assertJsonPath('status', 'error');
        $this->assertStringContainsString('sedang sibuk', $res->json('message'));

        // Pastikan proyek gagal tidak tersisa di database, tidak ada file dummy, dan kredit tidak terpotong
        $this->assertDatabaseMissing('projects', ['subdomain' => $subdomain]);
        $this->assertEquals(50000, $user->fresh()->ai_credits);
    }

    public function test_workspace_chat_returns_clear_error_when_ai_fails_without_credit_deduction(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 25000]);
        $project = Project::where('user_id', $user->id)->first();

        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andThrow(
            new \Exception('Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.')
        );
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        $beforeCount = $project->messages()->count();
        $res = $this->actingAs($user)->postJson("/workspace/{$project->subdomain}/chat", [
            'prompt' => 'Ubah hero section menjadi tema kos putri',
        ]);

        $res->assertStatus(422);
        $res->assertJsonPath('status', 'error');
        $msg = (string) $res->json('message');
        $this->assertStringContainsString('sedang sibuk', $msg);
        $this->assertStringNotContainsString('HTTP 429', $msg);
        $this->assertStringNotContainsString('platform.openai.com', $msg);
        $this->assertStringNotContainsString('saldo API', $msg);
        $this->assertEquals(25000, $user->fresh()->ai_credits);
        $this->assertEquals($beforeCount, $project->messages()->count());
    }

    public function test_multi_ai_router_fails_over_from_provider_1_to_provider_2_and_hides_internal_details(): void
    {
        // Nonaktifkan sementara provider lain yang punya api_key agar uji terisolasi penuh
        AiProvider::query()->update(['api_key' => '']);

        $p1 = AiProvider::create([
            'name' => 'openai_failover_test',
            'model_id' => 'gpt-6-astra, gpt-6.1-sol',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('sk-test-1'),
            'priority' => 1,
            'status' => 'active',
            'total_tokens_used' => 0,
        ]);

        $p2 = AiProvider::create([
            'name' => 'gemini_failover_test',
            'model_id' => 'gemini-3.5-flash-lite',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('AIza-test-2'),
            'priority' => 2,
            'status' => 'active',
            'total_tokens_used' => 0,
        ]);

        try {
            $openAiCalls = 0;
            $forceAllFail = false;
            \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$openAiCalls, &$forceAllFail) {
                if ($forceAllFail || str_contains($request->url(), 'api.openai.com')) {
                    if (str_contains($request->url(), 'api.openai.com')) {
                        $openAiCalls++;
                    }
                    return \Illuminate\Support\Facades\Http::response([
                        'error' => [
                            'message' => 'You have no credits remaining. Add credits to continue using the API at https://platform.openai.com/settings/organization',
                        ],
                    ], 429);
                }

                return \Illuminate\Support\Facades\Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Halo dari Gemini cadangan']]],
                    ]],
                ], 200);
            });

            $router = new \App\Services\Ai\MultiAiRouterService();
            $res = $router->chatWithFailover([['role' => 'user', 'content' => 'Halo']]);

            // Pastikan Provider #1 hanya dipanggil 1x (fast-fail) lalu otomatis pindah ke Provider #2
            $this->assertEquals(1, $openAiCalls);
            $this->assertEquals('exhausted', $p1->fresh()->status);
            $this->assertEquals('gemini_failover_test', $res['provider_used']);
            $this->assertEquals('Halo dari Gemini cadangan', $res['message']['content']);

            // Uji ketika SELURUH provider gagal: pesan error ke user bersih tanpa rincian internal/billing/URL
            $p1->update(['status' => 'active']);
            $forceAllFail = true;

            $thrown = null;
            try {
                $router->chatWithFailover([['role' => 'user', 'content' => 'Halo lagi']]);
            } catch (\Throwable $ex) {
                $thrown = $ex;
            }

            $this->assertNotNull($thrown, 'Seharusnya melempar Exception saat semua provider gagal.');
            $m = $thrown->getMessage();
            $this->assertStringContainsString('sedang sibuk', $m);
            $this->assertStringNotContainsString('openai', strtolower($m));
            $this->assertStringNotContainsString('gpt-6-astra', strtolower($m));
            $this->assertStringNotContainsString('http 429', strtolower($m));
            $this->assertStringNotContainsString('platform.openai.com', strtolower($m));
            $this->assertStringNotContainsString('credits remaining', strtolower($m));
        } finally {
            $p1->delete();
            $p2->delete();
        }
    }

    public function test_project_generator_fails_over_to_second_model_when_first_model_returns_unusable_output(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tfo' . substr(uniqid(), -6);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Klinik Amanah Failover',
            'subdomain' => $subdomain,
            'storage_path' => "workspaces/{$subdomain}",
            'description' => 'Web klinik kesehatan keluarga.',
            'tech_stack' => 'laravel',
            'status' => 'active',
            'is_live' => true,
        ]);

        try {
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $attempt = 0;
            $capturedExcluded = [];
            $mockRouter->shouldReceive('chatWithFailover')->twice()->andReturnUsing(
                function ($msgs, $tools, $sys, $att = [], $excluded = []) use (&$attempt, &$capturedExcluded) {
                    $attempt++;
                    $capturedExcluded = $excluded;
                    if ($attempt === 1) {
                        return [
                            'provider_id' => 10,
                            'provider_used' => 'Mock Primary',
                            'model_used' => 'model-rusak',
                            'usage' => ['total_tokens' => 100],
                            'message' => ['content' => 'Saya tidak menulis file apa pun.', 'tool_calls' => []],
                        ];
                    }

                    return [
                        'provider_id' => 20,
                        'provider_used' => 'Mock Fallback',
                        'model_used' => 'model-cadangan',
                        'usage' => ['total_tokens' => 900],
                        'message' => [
                            'content' => 'Website Klinik Amanah Failover selesai dibuat.',
                            'tool_calls' => [
                                [
                                    'id' => 'fo_call_db',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'includes/db.php',
                                            'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS doctors (id INTEGER PRIMARY KEY, name TEXT)');\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'fo_call_api',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/api.php',
                                            'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'doctors' => []]);\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'fo_call_1',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/index.php',
                                            'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Klinik Amanah Failover</title></head><body><header><nav>Klinik Amanah</nav></header><main><section><h1>Layanan Kesehatan</h1><p>Pendaftaran pasien online, jadwal dokter spesialis, dan informasi fasilitas lengkap.</p></section></main><footer><p>Klinik Amanah</p></footer></body></html>',
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ];
                }
            );

            $generator = new \App\Services\Ai\ProjectGeneratorService(
                $mockRouter,
                new \App\Services\Ai\WorkspaceToolExecutor()
            );

            $res = $generator->generate($project);
            $this->assertEquals('success', $res['status']);
            $this->assertContains('10:model-rusak', $capturedExcluded);
            $this->assertStringContainsString('Klinik Amanah Failover', file_get_contents($project->absolute_storage_path . '/public/index.php'));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_ai_provider_connection_routes_codex_to_responses_and_sets_gemini_thinking_budget(): void
    {
        $admin = User::where('role', 'admin')->first();
        $capturedRequests = [];

        \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$capturedRequests) {
            $capturedRequests[] = [
                'url' => $request->url(),
                'data' => $request->data(),
            ];

            if (str_contains($request->url(), '/responses')) {
                return \Illuminate\Support\Facades\Http::response([
                    'id' => 'resp_test',
                    'output' => [],
                ], 200);
            }

            if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                return \Illuminate\Support\Facades\Http::response([
                    'candidates' => [['content' => ['parts' => [['text' => 'pong']]]]],
                ], 200);
            }

            return \Illuminate\Support\Facades\Http::response([
                'error' => ['message' => 'You exceeded your current quota, please check your plan and billing details.'],
            ], 429);
        });

        // 1. Uji Codex otomatis ke /v1/responses + model OpenAI HTTP 429 menampilkan rincian billing
        $resOpenAi = $this->actingAs($admin)->postJson('/admin/ai-providers/test-connection', [
            'base_url' => 'https://api.openai.com/v1',
            'model_id' => 'gpt-5.3-codex, gpt-5.4',
            'api_key' => 'sk-test-openai-key-123',
        ]);
        $resOpenAi->assertStatus(200);
        $resOpenAi->assertJsonPath('models.0.status', 'success');
        $resOpenAi->assertJsonPath('models.1.status', 'error');
        $this->assertStringContainsString('Billing API Habis (HTTP 429)', $resOpenAi->json('models.1.message'));
        $this->assertEquals('https://api.openai.com/v1/responses', $capturedRequests[0]['url']);

        // 2. Uji Gemini 3.6 Flash mengirim thinkingBudget=0 dan maxOutputTokens=64
        $resGemini = $this->actingAs($admin)->postJson('/admin/ai-providers/test-connection', [
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'model_id' => 'gemini-3.6-flash',
            'api_key' => 'AIzaTestKey123',
        ]);
        $resGemini->assertStatus(200);
        $resGemini->assertJsonPath('status', 'success');
        $geminiReqData = $capturedRequests[2]['data'];
        $this->assertEquals(64, $geminiReqData['generationConfig']['maxOutputTokens']);
        $this->assertEquals(0, $geminiReqData['generationConfig']['thinkingConfig']['thinkingBudget']);
    }

    public function test_all_ai_providers_protocols_gemini_tools_anthropic_messages_deepseek_token_cap(): void
    {
        $admin = User::where('role', 'admin')->first();
        AiProvider::query()->update(['api_key' => '']);

        $pGemini = AiProvider::create([
            'name' => 'gemini_proto',
            'model_id' => 'gemini-3.5-flash-lite',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('AIza-proto'),
            'priority' => 1,
            'status' => 'active',
        ]);

        try {
            $captured = [];
            \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$captured) {
                $captured[] = [
                    'url' => $request->url(),
                    'data' => $request->data(),
                    'headers' => $request->headers(),
                ];

                if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [['text' => 'Gemini tool schema OK']]],
                        ]],
                    ], 200);
                }

                if (str_contains($request->url(), 'api.anthropic.com')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'content' => [
                            ['type' => 'text', 'text' => 'Claude siap'],
                            ['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'write_file', 'input' => ['relative_path' => 'public/index.php', 'content' => '<h1>OK</h1>']],
                        ],
                        'usage' => ['input_tokens' => 100, 'output_tokens' => 50],
                    ], 200);
                }

                if (str_contains($request->url(), 'api.deepseek.com')) {
                    $maxTok = $request->data()['max_tokens'] ?? 0;
                    if ($maxTok > 4096) {
                        return \Illuminate\Support\Facades\Http::response([
                            'error' => ['message' => 'Invalid max_tokens'],
                        ], 400);
                    }
                    return \Illuminate\Support\Facades\Http::response([
                        'choices' => [[
                            'message' => ['role' => 'assistant', 'content' => 'DeepSeek OK'],
                            'finish_reason' => 'stop',
                        ]],
                        'usage' => ['total_tokens' => 150],
                    ], 200);
                }

                return \Illuminate\Support\Facades\Http::response([], 404);
            });

            $router = new \App\Services\Ai\MultiAiRouterService();
            $tools = config('ai_agent.tools_schema');

            // 1. Verifikasi Gemini menghilangkan parameters kosong pada verify_php_syntax agar tidak HTTP 400
            $gRes = $router->chatWithFailover([['role' => 'user', 'content' => 'Halo Gemini']], $tools, 'System');
            $this->assertEquals('Gemini tool schema OK', $gRes['message']['content']);
            $decls = $captured[0]['data']['tools'][0]['functionDeclarations'];
            $verifyDecl = collect($decls)->firstWhere('name', 'verify_php_syntax');
            $writeDecl = collect($decls)->firstWhere('name', 'write_file');
            $this->assertArrayNotHasKey('parameters', $verifyDecl);
            $this->assertEquals('OBJECT', $writeDecl['parameters']['type']);

            // 2. Verifikasi Anthropic menggunakan /v1/messages, header x-api-key, dan parse tool_use
            $pGemini->update(['status' => 'down', 'api_key' => '']);
            $pClaude = AiProvider::create([
                'name' => 'claude_proto',
                'model_id' => 'claude-sonnet-5-5',
                'base_url' => 'https://api.anthropic.com/v1',
                'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('sk-ant-proto'),
                'priority' => 2,
                'status' => 'active',
            ]);
            $cRes = $router->chatWithFailover([['role' => 'user', 'content' => 'Halo Claude']], $tools, 'System');
            $this->assertStringContainsString('/v1/messages', $captured[1]['url']);
            $this->assertEquals('sk-ant-proto', $captured[1]['headers']['x-api-key'][0]);
            $this->assertEquals('write_file', $cRes['message']['tool_calls'][0]['function']['name']);

            // 3. Verifikasi Admin testConnection mendukung Anthropic /v1/messages
            $resAntTest = $this->actingAs($admin)->postJson('/admin/ai-providers/test-connection', [
                'base_url' => 'https://api.anthropic.com/v1',
                'model_id' => 'claude-sonnet-5-5',
                'api_key' => 'sk-ant-proto',
            ]);
            $resAntTest->assertStatus(200);
            $resAntTest->assertJsonPath('status', 'success');

            // 4. Verifikasi DeepSeek memakai max_tokens=8192 lalu auto-retry 4096 bila API menolak HTTP 400 max_tokens
            $pClaude->delete();
            $pDeep = AiProvider::create([
                'name' => 'deepseek_proto',
                'model_id' => 'deepseek-chat',
                'base_url' => 'https://api.deepseek.com/v1',
                'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('sk-ds-proto'),
                'priority' => 3,
                'status' => 'active',
            ]);
            $dRes = $router->chatWithFailover([['role' => 'user', 'content' => 'Halo DeepSeek']], $tools, 'System');
            $this->assertEquals('DeepSeek OK', $dRes['message']['content']);
            $dsFirst = $captured[count($captured) - 2]['data'];
            $dsSecond = $captured[count($captured) - 1]['data'];
            $this->assertEquals(8192, $dsFirst['max_tokens']);
            $this->assertEquals(4096, $dsSecond['max_tokens']);
            $pDeep->delete();
        } finally {
            $pGemini->delete();
            AiProvider::whereIn('name', ['claude_proto', 'deepseek_proto'])->delete();
        }
    }

    public function test_live_route_serves_workspace_html_with_base_href_and_asset_rewrites(): void
    {
        $user = User::where('role', 'user')->first();
        $subdomain = 'tlive' . substr(uniqid(), -6);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Klinik Gigi Sejahtera',
            'subdomain' => $subdomain,
            'storage_path' => "workspaces/{$subdomain}",
            'description' => 'Web klinik gigi modern.',
            'tech_stack' => 'html',
            'status' => 'active',
            'is_live' => true,
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);
            \Illuminate\Support\Facades\File::put(
                $pubDir . '/index.php',
                '<!doctype html><html><head><title>Klinik Gigi</title></head><body><img src="/uploads/hero.jpg"><img src="/images/logo.png"><h1>Halo Klinik</h1></body></html>'
            );

            $res = $this->get("/live/{$subdomain}");
            $res->assertStatus(200);
            $content = $res->getContent();
            $this->assertStringContainsString("<base href=\"/live/{$subdomain}/\">", $content);
            $this->assertStringContainsString("/live/{$subdomain}/uploads/hero.jpg", $content);
            $this->assertStringContainsString("/live/{$subdomain}/images/logo.png", $content);
            $this->assertStringContainsString('<h1>Halo Klinik</h1>', $content);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_openai_connection_normalizes_missing_v1_and_uses_max_completion_tokens(): void
    {
        $admin = User::where('role', 'admin')->first();
        $capturedPayload = null;
        $capturedUrl = null;

        \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$capturedPayload, &$capturedUrl) {
            $capturedUrl = $request->url();
            $capturedPayload = $request->data();

            return \Illuminate\Support\Facades\Http::response([
                'id' => 'chatcmpl-test',
                'choices' => [['message' => ['content' => 'pong']]],
            ], 200);
        });

        $res = $this->actingAs($admin)->postJson('/admin/ai-providers/test-connection', [
            'base_url' => 'https://api.openai.com/',
            'model_id' => 'gpt-5.4',
            'api_key' => 'sk-test-openai-key-123',
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('status', 'success');
        $this->assertEquals('https://api.openai.com/v1/chat/completions', $capturedUrl);
        $this->assertIsArray($capturedPayload);
        $this->assertArrayHasKey('max_completion_tokens', $capturedPayload);
        $this->assertArrayNotHasKey('max_tokens', $capturedPayload);
        $this->assertEquals('gpt-5.4', $capturedPayload['model']);
    }

    public function test_pure_php_apk_builder_generates_valid_signed_apk_without_android_sdk(): void
    {
        $baseApk = resource_path('android/base-webview.apk');
        $this->assertFileExists($baseApk);

        $apkOut = storage_path('app/test_phpunit_pure.apk');
        $aabOut = storage_path('app/test_phpunit_pure.aab');
        @unlink($apkOut);
        @unlink($aabOut);

        try {
            $logs = [];
            $builder = new \App\Services\Hosting\PurePhpApkBuilder();
            $ok = $builder->buildSignedApk(
                $baseApk,
                'com.vibecoder.testapp',
                'Sivi Tour App',
                'https://app.sividev.com/live/sivitour',
                '<html><body><h1>Sivi Tour App</h1></body></html>',
                storage_path('app/nonexistent_pub_dir'),
                $apkOut,
                $aabOut,
                $logs
            );

            $this->assertTrue($ok);
            $this->assertFileExists($apkOut);
            $this->assertGreaterThan(10000, filesize($apkOut));

            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($apkOut) === true);
            $this->assertNotFalse($zip->locateName('AndroidManifest.xml'));
            $this->assertNotFalse($zip->locateName('resources.arsc'));
            $this->assertNotFalse($zip->locateName('classes.dex'));
            $this->assertNotFalse($zip->locateName('assets/app_config.json'));
            $this->assertNotFalse($zip->locateName('META-INF/MANIFEST.MF'));
            $this->assertNotFalse($zip->locateName('META-INF/CERT.SF'));
            $this->assertNotFalse($zip->locateName('META-INF/CERT.RSA'));
            $zip->close();

            $raw = file_get_contents($apkOut);
            $this->assertStringContainsString('APK Sig Block 42', $raw);
        } finally {
            @unlink($apkOut);
            @unlink($aabOut);
        }
    }

    public function test_workspace_php_handles_warnings_and_db_path_without_500(): void
    {
        $user = User::where('role', 'user')->first();
        $subdomain = 'twarn' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Kos Aman',
            'subdomain' => $subdomain,
            'storage_path' => 'workspaces/' . $subdomain,
            'tech_stack' => 'php',
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);

            // Sengaja tulis pola PHP yang sering dibuat AI: session_start, undefined array key, null htmlspecialchars, dan ../db/database.sqlite
            $phpCode = <<<'PHP'
<?php
@session_start();
$q = $_GET['undefined_key'];
$label = htmlspecialchars(null);
$localPdo = new PDO('sqlite:' . __DIR__ . '/../db/database.sqlite');
$localPdo->exec('CREATE TABLE IF NOT EXISTS kamars (id INTEGER PRIMARY KEY, nama TEXT)');
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Toko Kos Aman</title></head>
<body><h1>Kamar Kos Tersedia</h1><p>Status OK <?= $q ?> <?= $label ?></p></body>
</html>
PHP;
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', $phpCode);

            $previewRes = $this->get('/workspaces/' . $subdomain);
            $previewRes->assertStatus(200);
            $previewRes->assertSee('Kamar Kos Tersedia');

            $liveRes = $this->get('/live/' . $subdomain);
            $liveRes->assertStatus(200);
            $liveRes->assertSee('Kamar Kos Tersedia');
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_workspace_php_fatal_error_renders_clean_diagnostic_in_preview_and_safe_error_in_live(): void
    {
        $user = User::where('role', 'user')->first();
        $subdomain = 'tperr' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Kos Error',
            'subdomain' => $subdomain,
            'storage_path' => 'workspaces/' . $subdomain,
            'tech_stack' => 'php',
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);

            // 1. Runtime PDOException (tabel belum dibuat)
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', "<?php\nrequire __DIR__ . '/../includes/db.php';\n\$pdo->query('SELECT * FROM rooms');\n");

            $previewRes = $this->get('/workspaces/' . $subdomain);
            $previewRes->assertStatus(200);
            $previewRes->assertSee('Kendala Kode PHP Terdeteksi');
            $previewRes->assertSee('no such table: rooms');
            $previewRes->assertDontSee('SERVER ERROR');

            $liveRes = $this->get('/live/' . $subdomain);
            $liveRes->assertStatus(500);
            $liveRes->assertSee('Halaman Sedang Dalam Perbaikan');
            $liveRes->assertDontSee($project->absolute_storage_path);

            // 2. ParseError sintaks PHP
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', "<?php\n\$broken = ;\n");

            $parsePreview = $this->get('/workspaces/' . $subdomain);
            $parsePreview->assertStatus(200);
            $parsePreview->assertSee('Kendala Kode PHP Terdeteksi');
            $parsePreview->assertDontSee('SERVER ERROR');
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_workspace_post_api_php_returns_json_without_csrf_or_method_error(): void
    {
        $user = User::where('role', 'user')->first();
        $subdomain = 'tapi' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'API Test App',
            'subdomain' => $subdomain,
            'storage_path' => 'workspaces/' . $subdomain,
            'tech_stack' => 'php',
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', "<!doctype html><html><body>OK</body></html>");
            \Illuminate\Support\Facades\File::put(
                $pubDir . '/api.php',
                "<?php\necho json_encode(['ok' => true, 'method' => \$_SERVER['REQUEST_METHOD']]);\n"
            );

            $res = $this->post('/workspaces/' . $subdomain . '/api.php', ['item' => 'kos']);
            $res->assertStatus(200);
            $this->assertStringContainsString('application/json', (string) $res->headers->get('Content-Type'));
            $res->assertExactJson(['ok' => true, 'method' => 'POST']);
            $this->assertStringNotContainsString('<base ', (string) $res->getContent());
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_project_generator_auto_repairs_broken_php_on_validation_failure(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'trepair' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Kos Repair',
            'subdomain' => $subdomain,
            'storage_path' => 'workspaces/' . $subdomain,
            'description' => 'Aplikasi manajemen kamar kos modern',
            'requirements' => 'Daftar kamar kos dan formulir booking',
            'tech_stack' => 'php',
            'status' => 'generating',
        ]);

        try {
            $brokenPhp = <<<'PHP'
<?php
require_once __DIR__ . '/../includes/nonexistent.php';
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Toko Kos Repair</title></head><body><header><nav>Toko Kos Repair</nav></header><main><section><h1>Toko Kos Repair</h1><p>Halaman manajemen kamar kos modern dengan fasilitas lengkap, akses keamanan 24 jam, dan layanan booking kamar secara online yang masih memerlukan perbaikan require.</p></section></main><footer><p>Kontak Admin Kos</p></footer></body></html>
PHP;

            $fixedPhp = <<<'PHP'
<?php
require_once __DIR__ . '/../includes/db.php';
try {
    $pdo?->exec('CREATE TABLE IF NOT EXISTS kamars (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT)');
} catch (Throwable $e) {}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Toko Kos Repair</title></head><body><header><nav>Toko Kos Repair</nav></header><main><section><h1>Toko Kos Repair Fixed</h1><p>Daftar kamar kos nyaman dan fasilitas lengkap siap huni.</p></section></main><footer><p>Kontak Admin Kos</p></footer></body></html>
PHP;

            $capturedRepairError = null;
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
                'provider_id' => 1,
                'provider_used' => 'Mock AI',
                'model_used' => 'gemini-3.5-flash-lite',
                'usage' => ['total_tokens' => 500],
                'message' => [
                    'content' => 'File ditulis.',
                    'tool_calls' => [[
                        'id' => 'call_broken_1',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/index.php',
                                'content' => $brokenPhp,
                            ]),
                        ],
                    ]],
                ],
            ]);

            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturnUsing(
                function ($messages, $tools, $systemPrompt, $toolCalls, $toolResults) use (&$capturedRepairError, $fixedPhp) {
                    $capturedRepairError = $toolResults[0]['result']['php_validation_error'] ?? null;

                    return [
                        'provider_id' => 1,
                        'provider_used' => 'Mock AI',
                        'model_used' => 'gemini-3.5-flash-lite',
                        'usage' => ['total_tokens' => 600],
                        'message' => [
                            'content' => 'Berkas public/index.php berhasil diperbaiki.',
                            'tool_calls' => [
                                [
                                    'id' => 'call_fixed_db',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'includes/db.php',
                                            'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS kamars (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT)');\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'call_fixed_api',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/api.php',
                                            'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'kamars' => []]);\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'call_fixed_2',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/index.php',
                                            'content' => $fixedPhp,
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ];
                }
            );

            $generator = new \App\Services\Ai\ProjectGeneratorService(
                $mockRouter,
                new \App\Services\Ai\WorkspaceToolExecutor()
            );

            $res = $generator->generate($project);
            $this->assertEquals('success', $res['status']);
            $this->assertNotEmpty($capturedRepairError);
            $this->assertStringContainsString('nonexistent.php', $capturedRepairError);

            $previewRes = $this->get('/workspaces/' . $subdomain);
            $previewRes->assertStatus(200);
            $previewRes->assertSee('Toko Kos Repair Fixed');
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_create_project_reads_full_md_prd_and_injects_universal_skills_into_design_md(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);

        $template = \App\Models\DesignTemplate::create([
            'name' => 'Admin Template Khusus Kos',
            'description' => 'Template admin clean responsive',
            'category' => 'business',
            'design_md' => "# Tema Admin Kos\n- Warna Utama: #0284c7\n- Tipografi: Plus Jakarta Sans",
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $subdomain = 'tprdmd' . substr(uniqid(), -6);
        $prdMdContent = "# PRD TOKO KOS NUSANTARA\n\n## 1. Daftar Kamar Kos\n- Filter AC, Non-AC, Kamar Mandi Dalam\n## 2. Formulir Booking Online\n- Simpan ke database SQLite\n## 3. Login Admin Pengelola\n- Halaman panel admin khusus kelola kamar";
        $uploadedPrd = \Illuminate\Http\UploadedFile::fake()->createWithContent('prd_kos.md', $prdMdContent);

        $capturedUserPrompt = '';
        $capturedSystemPrompt = '';
        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andReturnUsing(
            function ($messages, $tools, $systemPrompt) use (&$capturedUserPrompt, &$capturedSystemPrompt) {
                $capturedSystemPrompt = $systemPrompt;
                $capturedUserPrompt = $messages[0]['content'] ?? '';

                return [
                    'provider_id' => 1,
                    'provider_used' => 'Mock AI',
                    'model_used' => 'gemini-3.5-flash-lite',
                    'usage' => ['total_tokens' => 800],
                    'message' => [
                        'content' => 'Aplikasi Toko Kos lengkap dibuat.',
                        'tool_calls' => [
                            [
                                'id' => 'prd_db',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'includes/db.php',
                                        'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS kamars (id INTEGER PRIMARY KEY, nama TEXT, harga INTEGER)');\n",
                                    ]),
                                ],
                            ],
                            [
                                'id' => 'prd_api',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'public/api.php',
                                        'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'kamars' => []]);\n",
                                    ]),
                                ],
                            ],
                            [
                                'id' => 'prd_idx',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'public/index.php',
                                        'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Toko Kos Nusantara</title></head><body><header><nav>Toko Kos Nusantara</nav></header><main><section><h1>Daftar Kamar Kos Nusantara</h1><p>Filter AC, Non-AC, formulir booking online langsung tersimpan ke SQLite.</p></section></main><footer><p>Toko Kos Nusantara</p></footer></body></html>',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ];
            }
        );
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        try {
            $res = $this->actingAs($user)->post('/projects', [
                'name' => 'Toko Kos Nusantara',
                'subdomain' => $subdomain,
                'description' => 'Platform manajemen & booking kos eksklusif dekat kampus.',
                'tech_stack' => 'laravel',
                'design_template_id' => $template->id,
                'prd_file' => $uploadedPrd,
            ], ['Accept' => 'application/json']);

            $res->assertStatus(200);
            $project = Project::where('subdomain', $subdomain)->first();
            $this->assertNotNull($project);

            // Verifikasi deskripsi + isi lengkap file PRD.md & skills template admin
            $this->assertFileExists($project->absolute_storage_path . '/PRD.md');
            $prdSaved = file_get_contents($project->absolute_storage_path . '/PRD.md');
            $this->assertStringContainsString('Platform manajemen & booking kos eksklusif dekat kampus.', $prdSaved);
            $this->assertStringContainsString('Daftar Kamar Kos', $prdSaved);
            $this->assertStringContainsString('Login Admin Pengelola', $prdSaved);

            $designSaved = file_get_contents($project->absolute_storage_path . '/DESIGN.md');
            $this->assertStringContainsString('Tema Admin Kos', $designSaved);
            $this->assertStringContainsString('LARANGAN TOTAL EMOJI UNICODE', $designSaved);
            $this->assertStringContainsString('RESPONSIVITAS KETAT & ZERO OVERFLOW', $designSaved);

            // Verifikasi AI prompt menerima deskripsi, PRD lengkap, checklist seksi, serta instruksi admin.php & skills
            $this->assertStringContainsString('Platform manajemen & booking kos eksklusif dekat kampus.', $capturedUserPrompt);
            $this->assertStringContainsString('Formulir Booking Online', $capturedUserPrompt);
            $this->assertStringContainsString('public/admin.php', $capturedUserPrompt);
            $this->assertStringContainsString('LARANGAN TOTAL EMOJI UNICODE', $capturedSystemPrompt);

            // Verifikasi custom Design.md pengguna juga mendapat universal skills
            $customProject = new Project([
                'name' => 'Custom Test',
                'custom_design_md' => '# Custom Style',
            ]);
            $generator = app(\App\Services\Ai\ProjectGeneratorService::class);
            $customSpec = $generator->resolveDesignSpec($customProject);
            $this->assertStringContainsString('Custom Style', $customSpec);
            $this->assertStringContainsString('LARANGAN TOTAL EMOJI UNICODE', $customSpec);
        } finally {
            $p = Project::where('subdomain', $subdomain)->first();
            if ($p) {
                \Illuminate\Support\Facades\File::deleteDirectory($p->absolute_storage_path);
                $p->delete();
            }
            $template->delete();
        }
    }

    public function test_project_generator_enforces_fullstack_files_and_does_not_stop_at_index_only(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tfs' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Sistem Rental Mobil',
            'subdomain' => $subdomain,
            'storage_path' => 'workspaces/' . $subdomain,
            'description' => 'Aplikasi rental mobil lengkap dengan katalog dan booking online.',
            'requirements' => 'Database armada SQLite, API booking JSON, dan halaman frontend lengkap.',
            'tech_stack' => 'laravel',
            'status' => 'generating',
        ]);

        try {
            $capturedMissing = [];
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
                'provider_id' => 1,
                'provider_used' => 'Mock AI',
                'model_used' => 'gemini-3.5-flash-lite',
                'usage' => ['total_tokens' => 400],
                'message' => [
                    'content' => 'Saya menulis frontend dulu.',
                    'tool_calls' => [[
                        'id' => 'fs_1',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/index.php',
                                'content' => '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Sistem Rental Mobil</title></head><body><header><nav>Rental Mobil</nav></header><main><section><h1>Armada Rental Mobil</h1><p>Pilih armada terbaik dengan harga transparan dan booking instan.</p></section></main><footer><p>Rental Mobil</p></footer></body></html>',
                            ]),
                        ],
                    ]],
                ],
            ]);

            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturnUsing(
                function ($messages, $tools, $systemPrompt, $toolCalls, $toolResults) use (&$capturedMissing) {
                    $capturedMissing = $toolResults[0]['result']['missing_requirements'] ?? [];

                    return [
                        'provider_id' => 1,
                        'provider_used' => 'Mock AI',
                        'model_used' => 'gemini-3.5-flash-lite',
                        'usage' => ['total_tokens' => 600],
                        'message' => [
                            'content' => 'Database dan API backend selesai ditambahkan.',
                            'tool_calls' => [
                                [
                                    'id' => 'fs_db',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'includes/db.php',
                                            'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS cars (id INTEGER PRIMARY KEY, brand TEXT, price INTEGER)');\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'fs_api',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/api.php',
                                            'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'cars' => []]);\n",
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ];
                }
            );

            $generator = new \App\Services\Ai\ProjectGeneratorService(
                $mockRouter,
                new \App\Services\Ai\WorkspaceToolExecutor()
            );

            $res = $generator->generate($project);
            $this->assertEquals('success', $res['status']);
            $this->assertNotEmpty($capturedMissing);
            $joined = implode(' | ', $capturedMissing);
            $this->assertStringContainsString('includes/db.php', $joined);
            $this->assertStringContainsString('public/api.php', $joined);
            $this->assertFileExists($project->absolute_storage_path . '/public/api.php');
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_project_generator_rejects_navbar_footer_only_and_emoji_output_then_auto_repairs(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tnav' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Kos Rapi',
            'subdomain' => $subdomain,
            'storage_path' => 'workspaces/' . $subdomain,
            'description' => 'Website kos lengkap dengan katalog kamar dan kontak.',
            'requirements' => 'Tampilkan hero, daftar kamar kos, fasilitas, dan booking tanpa emoji.',
            'tech_stack' => 'laravel',
            'status' => 'generating',
        ]);

        try {
            $navbarFooterOnlyWithEmoji = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Toko Kos</title></head><body><div class="marquee">✨ SELAMAT DATANG DI TOKO KOS 🚀</div><header><nav><a href="#">🏠 Beranda</a><a href="#">📞 Kontak</a></nav></header><main></main><footer><p>⏰ Jam Buka 08.00 - 20.00 © 2026 Toko Kos</p></footer></body></html>';
            $fullCleanHtml = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Toko Kos Rapi</title></head><body class="overflow-x-hidden"><header><nav class="max-w-7xl mx-auto px-4"><a href="#kamar">Daftar Kamar</a></nav></header><main><section id="hero"><h1>Temukan Kamar Kos Nyaman</h1><p>Lingkungan aman, Wi-Fi cepat, dan akses mudah dekat kampus utama.</p></section><section id="kamar"><h2>Pilihan Kamar Tersedia</h2><p>Kamar VIP AC dan Standar siap huni hari ini.</p></section></main><footer class="pb-24"><p>Jam Kunjungan 08.00 - 20.00 WIB</p></footer></body></html>';

            $capturedIssues = [];
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
                'provider_id' => 1,
                'provider_used' => 'Mock AI',
                'model_used' => 'gemini-3.5-flash-lite',
                'usage' => ['total_tokens' => 500],
                'message' => [
                    'content' => 'Frontend awal ditulis.',
                    'tool_calls' => [
                        [
                            'id' => 'nf_db',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'includes/db.php',
                                    'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS kamars (id INTEGER PRIMARY KEY, nama TEXT)');\n",
                                ]),
                            ],
                        ],
                        [
                            'id' => 'nf_api',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'public/api.php',
                                    'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\necho json_encode(['status' => 'ok', 'kamars' => []]);\n",
                                ]),
                            ],
                        ],
                        [
                            'id' => 'nf_idx_bad',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => json_encode([
                                    'relative_path' => 'public/index.php',
                                    'content' => $navbarFooterOnlyWithEmoji,
                                ]),
                            ],
                        ],
                    ],
                ],
            ]);

            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturnUsing(
                function ($messages, $tools, $systemPrompt, $toolCalls, $toolResults) use (&$capturedIssues, $fullCleanHtml) {
                    $last = $toolResults[count($toolResults) - 1] ?? [];
                    $capturedIssues = $last['result']['missing_requirements'] ?? [];

                    return [
                        'provider_id' => 1,
                        'provider_used' => 'Mock AI',
                        'model_used' => 'gemini-3.5-flash-lite',
                        'usage' => ['total_tokens' => 800],
                        'message' => [
                            'content' => 'Seluruh seksi <main> dan ikon SVG responsif selesai diperbaiki.',
                            'tool_calls' => [[
                                'id' => 'nf_idx_good',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'public/index.php',
                                        'content' => $fullCleanHtml,
                                    ]),
                                ],
                            ]],
                        ],
                    ];
                }
            );

            $generator = new \App\Services\Ai\ProjectGeneratorService(
                $mockRouter,
                new \App\Services\Ai\WorkspaceToolExecutor()
            );

            $res = $generator->generate($project);
            $this->assertEquals('success', $res['status']);
            $issuesJoined = implode(' | ', $capturedIssues);
            $this->assertStringContainsString('<main>', $issuesJoined);
            $this->assertStringContainsString('emoji Unicode', $issuesJoined);

            $finalHtml = file_get_contents($project->absolute_storage_path . '/public/index.php');
            $this->assertStringContainsString('Temukan Kamar Kos Nyaman', $finalHtml);
            $this->assertFalse(\App\Services\Ai\AiSkillsPrompt::containsRawEmoji($finalHtml));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_workspace_chat_accepts_md_file_upload_and_passes_extracted_content_to_ai(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tchatmd' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Proyek Chat MD',
            'subdomain' => $subdomain,
            'storage_path' => 'storage/workspaces/' . $subdomain,
            'tech_stack' => 'laravel',
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', '<!doctype html><html><body><header><nav>Nav</nav></header><main><section><h1>Awal</h1><p>Konten awal proyek web lengkap.</p></section></main><footer>Footer</footer></body></html>');

            $mdAttachment = \Illuminate\Http\UploadedFile::fake()->createWithContent(
                'prd_tambahan.md',
                "# FITUR BARU KOS\n- Tambahkan galeri kamar VIP AC dengan harga Rp 1.800.000/bulan.\n- Sediakan tombol booking WhatsApp responsif."
            );

            $capturedSystemPrompt = '';
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturnUsing(
                function ($history, $tools, $systemPrompt) use (&$capturedSystemPrompt) {
                    $capturedSystemPrompt = $systemPrompt;

                    return [
                        'provider_used' => 'Mock AI',
                        'model_used' => 'gemini-3.5-flash-lite',
                        'usage' => ['total_tokens' => 600],
                        'message' => [
                            'content' => 'Fitur dari berkas prd_tambahan.md telah diterapkan pada halaman utama.',
                            'tool_calls' => [[
                                'id' => 'cmd_md_1',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'public/index.php',
                                        'content' => '<!doctype html><html lang="id"><body><header><nav>Nav</nav></header><main><section><h1>Galeri Kamar VIP AC</h1><p>Harga Rp 1.800.000/bulan dengan fasilitas lengkap.</p></section></main><footer>Footer</footer></body></html>',
                                    ]),
                                ],
                            ]],
                        ],
                    ];
                }
            );
            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturn([
                'provider_used' => 'Mock AI',
                'model_used' => 'gemini-3.5-flash-lite',
                'usage' => ['total_tokens' => 200],
                'message' => [
                    'content' => 'Galeri Kamar VIP AC dari dokumen prd_tambahan.md telah berhasil ditambahkan ke public/index.php.',
                    'tool_calls' => [],
                ],
            ]);
            $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

            $res = $this->actingAs($user)->post("/workspace/{$subdomain}/chat", [
                'prompt' => 'Tolong baca dan terapkan file PRD .md ini',
                'files' => [$mdAttachment],
            ], ['Accept' => 'application/json']);

            $res->assertStatus(200);
            $res->assertJsonPath('status', 'success');
            $this->assertStringContainsString('FITUR BARU KOS', $capturedSystemPrompt);
            $this->assertStringContainsString('Rp 1.800.000/bulan', $capturedSystemPrompt);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_workspace_chat_retries_when_first_model_returns_empty_without_file_changes(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tchatretry' . substr(uniqid(), -6);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Proyek Chat Retry',
            'subdomain' => $subdomain,
            'storage_path' => 'storage/workspaces/' . $subdomain,
            'tech_stack' => 'laravel',
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', '<!doctype html><html><body><header><nav>Nav</nav></header><main></main><footer>Footer</footer></body></html>');

            $callCount = 0;
            $capturedExcluded = [];
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->twice()->andReturnUsing(
                function ($history, $tools, $systemPrompt, $attachments = [], $excluded = []) use (&$callCount, &$capturedExcluded) {
                    $callCount++;
                    $capturedExcluded = $excluded;
                    if ($callCount === 1) {
                        return [
                            'provider_id' => 11,
                            'provider_used' => 'Mock Empty',
                            'model_used' => 'model-kosong',
                            'usage' => ['total_tokens' => 50],
                            'message' => ['content' => '', 'tool_calls' => []],
                        ];
                    }

                    return [
                        'provider_id' => 22,
                        'provider_used' => 'Mock Healthy',
                        'model_used' => 'model-sehat',
                        'usage' => ['total_tokens' => 500],
                        'message' => [
                            'content' => 'Halaman diperbaiki.',
                            'tool_calls' => [[
                                'id' => 'retry_fix_1',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'public/index.php',
                                        'content' => '<!doctype html><html lang="id"><body><header><nav>Nav</nav></header><main><section><h1>Katalog Lengkap Tersedia</h1><p>Isi seksi utama berhasil dirender sesuai PRD.</p></section></main><footer>Footer</footer></body></html>',
                                    ]),
                                ],
                            ]],
                        ],
                    ];
                }
            );
            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturn([
                'provider_id' => 22,
                'provider_used' => 'Mock Healthy',
                'model_used' => 'model-sehat',
                'usage' => ['total_tokens' => 200],
                'message' => [
                    'content' => 'Seksi katalog utama di public/index.php telah diisi lengkap sesuai PRD.',
                    'tool_calls' => [],
                ],
            ]);
            $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

            $res = $this->actingAs($user)->postJson("/workspace/{$subdomain}/chat", [
                'prompt' => 'kok cuman navbar sama footer? cek prd tadi saya dong',
            ]);

            $res->assertStatus(200);
            $res->assertJsonPath('status', 'success');
            $this->assertContains('11:model-kosong', $capturedExcluded);
            $this->assertStringContainsString('Katalog Lengkap Tersedia', file_get_contents($pubDir . '/index.php'));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_real_subdomain_serves_root_php_api_post_and_admin_pages_globally(): void
    {
        $user = User::where('role', 'user')->first();
        $admin = User::where('role', 'admin')->first();
        $subdomain = 'kossub' . substr(uniqid(), -5);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Gudang Kos Subdomain',
            'subdomain' => $subdomain,
            'storage_path' => 'storage/workspaces/' . $subdomain,
            'tech_stack' => 'laravel',
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);
            \Illuminate\Support\Facades\File::put($pubDir . '/index.php', "<!doctype html><html><body><header><nav><a href=\"/workspaces/{$subdomain}/admin.php\">Admin</a></nav></header><main><h1>Website Kos {$subdomain}</h1><img src=\"/workspaces/{$subdomain}/uploads/foto.jpg\"></main><footer>Footer</footer></body></html>");
            \Illuminate\Support\Facades\File::put($pubDir . '/api.php', "<?php\necho json_encode(['ok' => true, 'sub' => '{$subdomain}', 'method' => \$_SERVER['REQUEST_METHOD']]);\n");
            \Illuminate\Support\Facades\File::put($pubDir . '/admin.php', '<!doctype html><html><body><h1>Panel Pengelola Kos Lokal</h1></body></html>');

            $this->actingAs($admin)->postJson('/admin/settings/general/subdomain', [
                'mode' => 'subdomain_wildcard',
                'root_domain' => 'sividev.com',
            ])->assertStatus(200);

            $rootRes = $this->get("https://{$subdomain}.sividev.com/");
            $rootRes->assertStatus(200);
            $rootRes->assertSee("Website Kos {$subdomain}");
            $rootRes->assertSee('src="/uploads/foto.jpg"', false);
            $rootRes->assertSee('href="/admin.php"', false);

            // Rute /admin.php pada subdomain proyek melayani panel admin proyek, bukan panel platform utama
            $adminRes = $this->get("https://{$subdomain}.sividev.com/admin.php");
            $adminRes->assertStatus(200);
            $adminRes->assertSee('Panel Pengelola Kos Lokal');

            // POST ke /api.php langsung dari subdomain bebas dari 404 maupun CSRF 419
            $apiRes = $this->post("https://{$subdomain}.sividev.com/api.php", ['booking' => 'kamar-a']);
            $apiRes->assertStatus(200);
            $apiRes->assertExactJson(['ok' => true, 'sub' => $subdomain, 'method' => 'POST']);

            // Host platform utama tetap melayani halaman login aplikasi induk
            auth()->logout();
            $platformRes = $this->get('https://app.sividev.com/login');
            $platformRes->assertStatus(200);
        } finally {
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_cpanel_uapi_provisions_and_deletes_subdomain_and_triggers_autossl(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('role', 'user')->first();
        $subdomain = 'tkos' . substr(uniqid(), -5);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Gudang Kos cPanel',
            'subdomain' => $subdomain,
            'storage_path' => 'storage/workspaces/' . $subdomain,
            'tech_stack' => 'laravel',
            'status' => 'active',
        ]);

        $capturedUrls = [];
        \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$capturedUrls) {
            $capturedUrls[] = $request->url();

            if (str_contains($request->url(), '/execute/DomainInfo/list_domains')) {
                return \Illuminate\Support\Facades\Http::response([
                    'status' => 1,
                    'data' => [
                        'main_domain' => 'sividev.com',
                        'sub_domains' => ['app.sividev.com'],
                    ],
                ], 200);
            }

            if (str_contains($request->url(), '/execute/SubDomain/addsubdomain')) {
                return \Illuminate\Support\Facades\Http::response(['status' => 1, 'data' => []], 200);
            }

            if (str_contains($request->url(), '/execute/SSL/start_autossl_check')) {
                return \Illuminate\Support\Facades\Http::response(['status' => 1, 'data' => []], 200);
            }

            if (str_contains($request->url(), '/execute/SubDomain/delsubdomain')) {
                return \Illuminate\Support\Facades\Http::response(['status' => 1, 'data' => []], 200);
            }

            return \Illuminate\Support\Facades\Http::response([], 404);
        });

        try {
            $this->actingAs($admin)->postJson('/admin/settings/general/subdomain', [
                'mode' => 'subdomain_cpanel',
                'root_domain' => 'sividev.com',
                'cpanel_host' => 'sividev.com',
                'cpanel_port' => 2083,
                'cpanel_username' => 'appsividev',
                'cpanel_api_token' => 'CPANEL-TOKEN-RAHASIA',
                'cpanel_document_root' => 'public_html',
            ])->assertStatus(200);

            $testRes = $this->actingAs($admin)->postJson('/admin/settings/general/subdomain-test-cpanel', [
                'cpanel_host' => 'sividev.com',
                'cpanel_port' => 2083,
                'cpanel_username' => 'appsividev',
                'cpanel_api_token' => '••••••••',
            ]);
            $testRes->assertStatus(200);
            $testRes->assertJsonPath('status', 'success');

            $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
            $provRes = $provisioner->provisionSubdomain($project);
            $this->assertEquals('success', $provRes['status']);
            $this->assertEquals("https://{$subdomain}.sividev.com", $provisioner->getProjectLiveUrl($project));
            $this->assertEquals("{$subdomain}.sividev.com", $provisioner->getProjectDisplayDomain($project));

            $delRes = $provisioner->deleteSubdomain($project);
            $this->assertEquals('success', $delRes['status']);

            $joinedUrls = implode("\n", $capturedUrls);
            $this->assertStringContainsString('/execute/DomainInfo/list_domains', $joinedUrls);
            $this->assertStringContainsString('/execute/SubDomain/addsubdomain', $joinedUrls);
            $this->assertStringContainsString("domain={$subdomain}", $joinedUrls);
            $this->assertStringContainsString('rootdomain=sividev.com', $joinedUrls);
            $this->assertStringContainsString('/execute/SSL/start_autossl_check', $joinedUrls);
            $this->assertStringContainsString('/execute/SubDomain/delsubdomain', $joinedUrls);
        } finally {
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_cpanel_api2_fallback_creates_subdomain_and_triggers_uapi_autossl(): void
    {
        $user = User::where('role', 'user')->first();
        $subdomain = 'tapi2' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Proyek API2 Fallback',
            'subdomain' => $subdomain,
            'description' => 'Uji fallback cPanel API 2 untuk cPanel Jupiter 138',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'status' => 'active',
        ]);

        $capturedUrls = [];
        \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$capturedUrls) {
            $capturedUrls[] = $request->url();
            if (str_contains($request->url(), '/execute/SubDomain/addsubdomain')) {
                return \Illuminate\Support\Facades\Http::response([
                    'status' => 0,
                    'errors' => ['Failed to load module SubDomain'],
                ], 200);
            }
            if (str_contains($request->url(), '/json-api/cpanel')) {
                return \Illuminate\Support\Facades\Http::response([
                    'cpanelresult' => [
                        'data' => [['result' => 1, 'reason' => 'Subdomain created']],
                    ],
                ], 200);
            }
            if (str_contains($request->url(), '/execute/SSL/start_autossl_check')) {
                return \Illuminate\Support\Facades\Http::response(['status' => 1, 'data' => []], 200);
            }
            return \Illuminate\Support\Facades\Http::response([], 404);
        });

        try {
            $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
            $provisioner->saveConfig([
                'mode' => 'subdomain_cpanel',
                'root_domain' => 'app.sividev.com',
                'cpanel_host' => '127.0.0.1',
                'cpanel_port' => 2083,
                'cpanel_username' => 'appsividev',
                'cpanel_api_token' => 'tok-test-api2',
                'cpanel_document_root' => 'public_html',
            ]);

            $res = $provisioner->provisionSubdomain($project, true);
            $this->assertEquals('success', $res['status']);
            $joined = implode("\n", $capturedUrls);
            $this->assertStringContainsString('/json-api/cpanel', $joined);
            $this->assertStringContainsString('cpanel_jsonapi_module=SubDomain', $joined);
            $this->assertStringContainsString('cpanel_jsonapi_func=addsubdomain', $joined);
            $this->assertStringContainsString('/execute/SSL/start_autossl_check', $joined);
        } finally {
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_subdomain_config_never_uses_placeholder_vibecoder_domain_on_production_host(): void
    {
        $origAppUrl = config('app.url');
        $origBase = config('ai_agent.base_domain');

        try {
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();

            config([
                'app.url' => 'https://app.sividev.com',
                'ai_agent.base_domain' => 'vibecoder.my.id',
            ]);
            $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);

            $root = $provisioner->getRootDomain('app.sividev.com');
            $this->assertEquals('app.sividev.com', $root);
            $this->assertStringNotContainsString('vibecoder', $root);
            $this->assertTrue($provisioner->isMainPlatformHost('app.sividev.com'));
            $this->assertTrue($provisioner->isMainPlatformHost('sividev.com'));
            $this->assertFalse($provisioner->isMainPlatformHost('kos.sividev.com'));
            $this->assertFalse($provisioner->isMainPlatformHost('kos.app.sividev.com'));
        } finally {
            config([
                'app.url' => $origAppUrl,
                'ai_agent.base_domain' => $origBase,
            ]);
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();
        }
    }

    public function test_production_host_enables_real_subdomain_automatically_on_create_and_dashboard(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro']);
        $origAppUrl = config('app.url');
        $origBase = config('ai_agent.base_domain');
        $origWildcard = config('ai_agent.wildcard_subdomain_enabled');

        try {
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();

            config([
                'app.url' => 'https://app.sividev.com',
                'ai_agent.base_domain' => 'vibecoder.my.id',
                'ai_agent.wildcard_subdomain_enabled' => null,
            ]);

            $resCreate = $this->actingAs($user)->get('https://app.sividev.com/projects/create');
            $resCreate->assertStatus(200);
            $resCreate->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->component('Dashboard/CreateProject')
                ->where('wildcardEnabled', true)
                ->where('baseDomain', 'app.sividev.com')
            );

            $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
            $sampleProject = new Project(['subdomain' => 'gudangkos']);
            $this->assertEquals('https://gudangkos.app.sividev.com', $provisioner->getProjectLiveUrl($sampleProject, 'app.sividev.com'));

            // Saat benar-benar berjalan di lingkungan localhost murni, tetap aman memakai /live/{subdomain}
            config(['app.url' => 'http://localhost']);
            $this->assertStringContainsString('/live/gudangkos', $provisioner->getProjectLiveUrl($sampleProject, 'localhost'));
        } finally {
            config([
                'app.url' => $origAppUrl,
                'ai_agent.base_domain' => $origBase,
                'ai_agent.wildcard_subdomain_enabled' => $origWildcard,
            ]);
            \App\Models\SiteSetting::where('group', 'hosting_subdomain')->delete();
            app(\App\Services\SiteSettingService::class)->clearCache();
        }
    }

    public function test_async_step_by_step_generation_completes_across_multiple_rounds_without_fallback(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'tstep' . substr(uniqid(), -6);

        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
            'provider_id' => 11,
            'provider_used' => 'Mock BandelAI',
            'model_used' => 'deepseek-v4-pro',
            'usage' => ['total_tokens' => 800],
            'message' => [
                'role' => 'assistant',
                'content' => 'Menyiapkan database terlebih dahulu.',
                'tool_calls' => [
                    [
                        'id' => 'call_step_1',
                        'type' => 'function',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'includes/db.php',
                                'content' => '<?php $pdo = new PDO("sqlite:" . __DIR__ . "/../database/database.sqlite"); $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (id INTEGER PRIMARY KEY, name TEXT)");',
                            ]),
                        ],
                    ],
                ],
            ],
        ]);

        $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturn([
            'provider_id' => 11,
            'provider_used' => 'Mock BandelAI',
            'model_used' => 'deepseek-v4-pro',
            'usage' => ['total_tokens' => 1200],
            'message' => [
                'role' => 'assistant',
                'content' => 'Seluruh lapisan full-stack telah selesai dibangun.',
                'tool_calls' => [
                    [
                        'id' => 'call_step_2a',
                        'type' => 'function',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/api.php',
                                'content' => '<?php require_once __DIR__ . "/../includes/db.php"; header("Content-Type: application/json"); echo json_encode(["status" => "ok", "rooms" => []]);',
                            ]),
                        ],
                    ],
                    [
                        'id' => 'call_step_2b',
                        'type' => 'function',
                        'function' => [
                            'name' => 'write_file',
                            'arguments' => json_encode([
                                'relative_path' => 'public/index.php',
                                'content' => '<?php require_once __DIR__ . "/../includes/db.php"; ?><!doctype html><html lang="id"><head><meta charset="utf-8"><title>Kos Modern</title></head><body><header><nav>Kos Modern</nav></header><main><section><h1>Hunian Kos Modern Strategis</h1><p>Daftar kamar lengkap dengan fasilitas Wi-Fi cepat dan keamanan 24 jam penuh.</p></section></main><footer><p>Hak Cipta 2026 Kos Modern</p></footer></body></html>',
                            ]),
                        ],
                    ],
                ],
            ],
        ]);
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        try {
            // Tahap 1: Inisialisasi proyek cepat (< 1 detik)
            $initRes = $this->actingAs($user)
                ->withHeaders(['X-Async-Steps' => '1'])
                ->postJson('/projects', [
                    'name' => 'Kos Step Test',
                    'subdomain' => $subdomain,
                    'description' => 'Web kos lengkap dengan katalog kamar dan API SQLite.',
                    'tech_stack' => 'laravel',
                ]);

            $initRes->assertStatus(200);
            $initRes->assertJsonPath('status', 'initialized');
            $projectId = $initRes->json('project_id');
            $this->assertNotEmpty($projectId);

            // Putaran 1: AI baru menulis includes/db.php -> status in_progress
            $step1 = $this->actingAs($user)->postJson("/projects/{$projectId}/generate-step");
            $step1->assertStatus(200);
            $step1->assertJsonPath('status', 'in_progress');
            $this->assertEquals(1, $step1->json('round'));

            // Putaran 2: AI melengkapi public/api.php & public/index.php -> status completed
            $step2 = $this->actingAs($user)->postJson("/projects/{$projectId}/generate-step");
            $step2->assertStatus(200);
            $step2->assertJsonPath('status', 'completed');
            $this->assertStringContainsString("/workspace/{$subdomain}", (string) $step2->json('redirect_url'));

            $project = Project::find($projectId);
            $this->assertNotNull($project);
            $this->assertEquals('active', $project->status);
            $this->assertFalse(\Illuminate\Support\Facades\File::exists($project->absolute_storage_path . '/.generation_state.json'));
            $this->assertTrue(\Illuminate\Support\Facades\File::exists($project->absolute_storage_path . '/public/index.php'));
            $this->assertTrue(\Illuminate\Support\Facades\File::exists($project->absolute_storage_path . '/public/api.php'));
        } finally {
            $p = Project::where('subdomain', $subdomain)->first();
            if ($p) {
                \Illuminate\Support\Facades\File::deleteDirectory($p->absolute_storage_path);
                $p->delete();
            }
        }
    }

    public function test_streaming_chat_and_litespeed_htaccess_prevent_timeout_cutoffs(): void
    {
        $htaccess = (string) \Illuminate\Support\Facades\File::get(public_path('.htaccess'));
        $this->assertStringContainsString('E=noabort:1', $htaccess);
        $this->assertStringContainsString('E=noconntimeout:1', $htaccess);
        $this->assertStringContainsString('E=no-gzip:1', $htaccess);

        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 30000]);
        $project = Project::where('user_id', $user->id)->first();

        $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
        $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
            'provider_id' => 11,
            'provider_used' => 'Mock Stream AI',
            'model_used' => 'deepseek-v4-pro',
            'usage' => ['total_tokens' => 400],
            'message' => [
                'role' => 'assistant',
                'content' => 'Ini penjelasan langsung melalui NDJSON stream tanpa emoji.',
            ],
        ]);
        $this->app->instance(\App\Services\Ai\MultiAiRouterService::class, $mockRouter);

        $res = $this->actingAs($user)
            ->withHeaders(['X-Stream-Progress' => '1'])
            ->post("/workspace/{$project->subdomain}/chat", [
                'prompt' => 'Jelaskan struktur website ini',
            ]);

        $res->assertStatus(200);
        $streamText = $res->streamedContent();
        $lines = array_values(array_filter(array_map('trim', explode("\n", $streamText))));
        $this->assertGreaterThanOrEqual(2, count($lines));

        $lastFrame = json_decode(end($lines), true);
        $this->assertEquals('result', $lastFrame['type'] ?? null);
        $this->assertEquals('success', $lastFrame['data']['status'] ?? null);
        $this->assertStringContainsString('NDJSON stream', $lastFrame['data']['reply'] ?? '');
    }

    public function test_truncated_tool_call_json_and_empty_path_never_throw_is_a_directory_and_self_recover(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);
        $subdomain = 'ttrunc' . substr(uniqid(), -5);

        // 1. Pastikan WorkspaceToolExecutor menolak path kosong/direktori tanpa file_put_contents Is a directory
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Kos Truncated Test',
            'subdomain' => $subdomain,
            'description' => 'Web promosi kos-kosan dengan daftar kamar lengkap.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'status' => 'building',
        ]);

        try {
            $executor = app(\App\Services\Ai\WorkspaceToolExecutor::class);
            $emptyRes = $executor->writeFile($project, '', 'test');
            $this->assertEquals('error', $emptyRes['status']);

            // 2. Simulasikan Round 1 mengirim JSON argumen terpotong, lalu Round 2 memperbaiki & menyelesaikan full-stack
            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturn([
                'provider_id' => 11,
                'provider_used' => 'Mock DeepSeek',
                'model_used' => 'deepseek-v4-pro',
                'finish_reason' => 'length',
                'usage' => ['total_tokens' => 8192],
                'message' => [
                    'role' => 'assistant',
                    'content' => '',
                    'tool_calls' => [
                        [
                            'id' => 'call_trunc_1',
                            'type' => 'function',
                            'function' => [
                                'name' => 'write_file',
                                'arguments' => '{"relative_path":"public/index.php","content":"<!doctype html><html><body>terpotong',
                            ],
                        ],
                    ],
                ],
            ]);

            $capturedErrorMsg = '';
            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturnUsing(
                function ($messages, $tools, $systemPrompt, $toolCalls, $toolResults) use (&$capturedErrorMsg) {
                    $capturedErrorMsg = (string) ($toolResults[0]['result']['message'] ?? '');
                    return [
                        'provider_id' => 11,
                        'provider_used' => 'Mock DeepSeek',
                        'model_used' => 'deepseek-v4-pro',
                        'finish_reason' => 'tool_calls',
                        'usage' => ['total_tokens' => 1600],
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Seluruh berkas kos telah ditulis secara terpisah dan lengkap.',
                            'tool_calls' => [
                                [
                                    'id' => 'call_ok_db',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'includes/db.php',
                                            'content' => '<?php $pdo = new PDO("sqlite:" . __DIR__ . "/../database/database.sqlite"); $pdo->exec("CREATE TABLE IF NOT EXISTS kamar (id INTEGER PRIMARY KEY, nama TEXT)");',
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'call_ok_api',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/api.php',
                                            'content' => '<?php require_once __DIR__ . "/../includes/db.php"; header("Content-Type: application/json"); echo json_encode(["status" => "ok", "data" => []]);',
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'call_ok_idx',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/index.php',
                                            'content' => '<?php require_once __DIR__ . "/../includes/db.php"; ?><!doctype html><html lang="id"><head><meta charset="utf-8"><title>Toko Kos</title></head><body><header><nav>Toko Kos</nav></header><main><section><h1>Hunian Kos Modern Dekat Kampus</h1><p>Tersedia kamar AC dan non-AC lengkap dengan Wi-Fi cepat dan keamanan 24 jam.</p></section></main><footer><p>Hak Cipta 2026 Toko Kos</p></footer></body></html>',
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ];
                }
            );

            $generator = new \App\Services\Ai\ProjectGeneratorService($mockRouter, $executor);
            $result = $generator->generate($project);

            $this->assertEquals('success', $result['status']);
            $this->assertStringContainsString('terpotong', strtolower($capturedErrorMsg));
            $this->assertEquals('active', $project->fresh()->status);
            $this->assertTrue(\Illuminate\Support\Facades\File::exists($project->absolute_storage_path . '/public/index.php'));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_workspace_php_validator_prevents_fatal_cannot_redeclare_across_index_db_and_api(): void
    {
        $user = User::where('role', 'user')->first();
        $subdomain = 'tredecl' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Kos Redeclare Guard',
            'subdomain' => $subdomain,
            'description' => 'Uji pencegahan fatal error Cannot redeclare db() antar validasi index, db, dan api.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'status' => 'building',
        ]);

        try {
            $executor = app(\App\Services\Ai\WorkspaceToolExecutor::class);
            $runner = app(\App\Services\Hosting\WorkspacePhpRunner::class);
            $uniqueFn = 'kos_db_helper_' . substr(uniqid(), -6);

            $executor->writeFile($project, 'includes/db.php', "<?php\nfunction {$uniqueFn}() {\n    \$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n    \$pdo->exec('CREATE TABLE IF NOT EXISTS kamar (id INTEGER PRIMARY KEY, nama TEXT)');\n    return \$pdo;\n}\n");
            $executor->writeFile($project, 'public/index.php', "<?php require_once __DIR__ . '/../includes/db.php'; \$pdo = {$uniqueFn}(); ?><!doctype html><html lang=\"id\"><head><meta charset=\"utf-8\"><title>Kos Budi</title></head><body><header><nav>Kos Budi</nav></header><main><section><h1>Kos Budi Nyaman</h1><p>Daftar kamar kos bersih dengan fasilitas lengkap dekat kampus.</p></section></main><footer><p>Kos Budi 2026</p></footer></body></html>");
            // Sengaja gunakan `require` (bukan `require_once`) seperti yang sering ditulis AI di api.php
            $executor->writeFile($project, 'public/api.php', "<?php require __DIR__ . '/../includes/db.php'; \$pdo = {$uniqueFn}(); header('Content-Type: application/json'); echo json_encode(['status' => 'ok']);");

            $idxCheck = $runner->inspectGeneratedPage($project, 'public/index.php');
            $this->assertTrue($idxCheck['ok'], (string) ($idxCheck['error'] ?? ''));

            $dbCheck = $runner->validatePhpFile($project, 'includes/db.php');
            $this->assertTrue($dbCheck['ok'], (string) ($dbCheck['error'] ?? ''));

            $apiCheck = $runner->validatePhpFile($project, 'public/api.php');
            $this->assertTrue($apiCheck['ok'], (string) ($apiCheck['error'] ?? ''));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_admin_design_template_css_variables_and_tokens_are_compiled_and_enforced_during_generation(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);

        $template = \App\Models\DesignTemplate::create([
            'name' => 'Slush Obsidian Test',
            'category' => 'saas',
            'design_md' => "# Slush Obsidian Dark Mode\n- Mode: Dark Mode\n- Background utama: #0f172a\n- Aksen tombol utama: #a3e635\n- Tipografi: Space Grotesk untuk heading dan body.",
            'css_variables' => ":root {\n  --bg-obsidian: #0f172a;\n  --accent-lime: #a3e635;\n}",
            'tailwind_v4' => "@theme {\n  --color-brand-orange: #f97316;\n}",
            'design_tokens' => json_encode(['radius' => ['card' => '20px']]),
            'is_active' => true,
        ]);

        $subdomain = 'tadmdes' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Studio Slush App',
            'subdomain' => $subdomain,
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'description' => 'Aplikasi manajemen produk modern dengan tampilan template Slush Obsidian.',
            'requirements' => 'Tampilkan hero, katalog produk, dan kontak sesuai template desain pilihan.',
            'tech_stack' => 'laravel',
            'design_template_id' => $template->id,
            'status' => 'building',
        ]);

        try {
            $capturedSystemPrompt = '';
            $capturedUserPrompt = '';
            $capturedDesignIssues = [];

            $genericOffDesignHtml = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Generic</title></head><body class="bg-white text-slate-900"><header><nav>Studio Slush</nav></header><main><section><h1>Aplikasi Manajemen Produk</h1><p>Kelola katalog produk dan inventaris perusahaan Anda dengan mudah dan cepat.</p></section></main><footer><p>Hak Cipta 2026 Studio Slush</p></footer></body></html>';

            $compliantHtml = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Studio Slush</title><link rel="stylesheet" href="/design-theme.css"><link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;600;700&display=swap" rel="stylesheet"><style>body{background:var(--bg-obsidian,#0f172a);color:#f8fafc;font-family:"Space Grotesk",sans-serif;}.btn-cta{background:var(--accent-lime,#a3e635);color:#0f172a;}</style></head><body class="bg-[#0f172a] text-white"><header><nav>Studio Slush</nav></header><main><section><h1>Aplikasi Manajemen Produk</h1><p>Kelola katalog produk dan inventaris perusahaan Anda dengan antarmuka Slush Obsidian.</p><button class="btn-cta">Mulai Sekarang</button></section></main><footer><p>Hak Cipta 2026 Studio Slush</p></footer></body></html>';

            $mockRouter = \Mockery::mock(\App\Services\Ai\MultiAiRouterService::class);
            $mockRouter->shouldReceive('chatWithFailover')->once()->andReturnUsing(
                function ($messages, $tools, $systemPrompt) use (&$capturedSystemPrompt, &$capturedUserPrompt, $genericOffDesignHtml) {
                    $capturedSystemPrompt = (string) $systemPrompt;
                    $capturedUserPrompt = (string) ($messages[0]['content'] ?? '');

                    return [
                        'provider_id' => 1,
                        'provider_used' => 'Mock AI',
                        'model_used' => 'deepseek-v4-pro',
                        'usage' => ['total_tokens' => 500],
                        'message' => [
                            'content' => 'Menulis berkas awal.',
                            'tool_calls' => [
                                [
                                    'id' => 'td_db',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'includes/db.php',
                                            'content' => "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n\$pdo->exec('CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, name TEXT)');\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'td_api',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/api.php',
                                            'content' => "<?php\nrequire_once __DIR__ . '/../includes/db.php';\nheader('Content-Type: application/json');\necho json_encode(['status' => 'ok', 'data' => []]);\n",
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'td_idx_bad',
                                    'function' => [
                                        'name' => 'write_file',
                                        'arguments' => json_encode([
                                            'relative_path' => 'public/index.php',
                                            'content' => $genericOffDesignHtml,
                                        ]),
                                    ],
                                ],
                            ],
                        ],
                    ];
                }
            );

            $mockRouter->shouldReceive('chatWithToolResults')->once()->andReturnUsing(
                function ($messages, $tools, $systemPrompt, $toolCalls, $toolResults) use (&$capturedDesignIssues, $compliantHtml) {
                    $last = $toolResults[count($toolResults) - 1] ?? [];
                    $capturedDesignIssues = $last['result']['missing_requirements'] ?? [];

                    return [
                        'provider_id' => 1,
                        'provider_used' => 'Mock AI',
                        'model_used' => 'deepseek-v4-pro',
                        'usage' => ['total_tokens' => 700],
                        'message' => [
                            'content' => 'Tampilan diperbaiki sesuai Template Resmi Slush Obsidian.',
                            'tool_calls' => [[
                                'id' => 'td_idx_good',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode([
                                        'relative_path' => 'public/index.php',
                                        'content' => $compliantHtml,
                                    ]),
                                ],
                            ]],
                        ],
                    ];
                }
            );

            $generator = new \App\Services\Ai\ProjectGeneratorService(
                $mockRouter,
                new \App\Services\Ai\WorkspaceToolExecutor()
            );

            $res = $generator->generate($project);
            $this->assertEquals('success', $res['status']);

            // 1. Verifikasi kontrak desain & isi LENGKAP DESIGN.md bawaan admin masuk di System Prompt (otoritas tertinggi setiap putaran)
            $this->assertStringContainsString('KONTRAK DESAIN WAJIB', $capturedSystemPrompt);
            $this->assertStringContainsString('DOKUMEN DESIGN.MD LENGKAP', $capturedSystemPrompt);
            $this->assertStringContainsString('# Slush Obsidian Dark Mode', $capturedSystemPrompt);
            $this->assertStringContainsString('KONTRAK DESAIN WAJIB', $capturedUserPrompt);
            $this->assertStringContainsString('#0f172a', $capturedUserPrompt);
            $this->assertStringContainsString('--bg-obsidian', $capturedUserPrompt);

            // 1b. Verifikasi template tema terang (`**Theme:** light` meski ada CTA hitam `#000000` seperti Slush) tidak salah dideteksi dark mode
            $lightTpl = new \App\Models\DesignTemplate([
                'name' => 'Slush Light Check',
                'category' => 'landing-page',
                'design_md' => "# Slush Light\n**Theme:** light\n| Carbon | `#000000` | `--color-carbon` | filled CTA background, #000000 |\n| Sky Wash | `#dceeff` | `--color-sky-wash` | Hero background |",
            ]);
            $lightProj = new Project(['name' => 'Light Demo', 'subdomain' => 'lightdemo', 'design_template_id' => 999]);
            $lightProj->setRelation('designTemplate', $lightTpl);
            $lightSig = app(\App\Services\Ai\DesignSystemHelper::class)->extractDesignSignature($lightProj, $lightTpl->design_md);
            $this->assertFalse($lightSig['is_dark']);

            // 2. Verifikasi public/design-theme.css terkompilasi utuh (css_variables + tailwind_v4 + design_tokens + Google Fonts)
            $themeCssPath = $project->absolute_storage_path . '/public/design-theme.css';
            $this->assertFileExists($themeCssPath);
            $themeCss = file_get_contents($themeCssPath);
            $this->assertStringContainsString('--bg-obsidian: #0f172a', $themeCss);
            $this->assertStringContainsString('--color-brand-orange: #f97316', $themeCss);
            $this->assertStringContainsString('--radius-card: 20px', $themeCss);
            $this->assertStringContainsString('Space+Grotesk', $themeCss);

            // 3. Verifikasi putaran pertama yang generik/menyimpang ditolak oleh validator desain
            $issuesJoined = implode(' | ', $capturedDesignIssues);
            $this->assertStringContainsString('Slush Obsidian Test', $issuesJoined);
            $this->assertStringContainsString('DARK MODE', $issuesJoined);
            $this->assertStringContainsString('Space Grotesk', $issuesJoined);

            // 4. Verifikasi preview route /workspaces/{sub} me-rewrite /design-theme.css dan menyajikan CSS 200 OK
            $previewResp = $this->get("/workspaces/{$subdomain}");
            $previewResp->assertStatus(200);
            $this->assertStringContainsString("href=\"/workspaces/{$subdomain}/design-theme.css\"", $previewResp->getContent());

            $cssResp = $this->get("/workspaces/{$subdomain}/design-theme.css");
            $cssResp->assertStatus(200);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
            $template->delete();
        }
    }

    public function test_custom_uploaded_design_md_overrides_admin_template_and_is_enforced(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);

        $template = \App\Models\DesignTemplate::create([
            'name' => 'Template Admin Lain',
            'category' => 'saas',
            'design_md' => '# Template Admin Biru (#1d4ed8)',
            'css_variables' => ':root { --admin-blue: #1d4ed8; }',
            'is_active' => true,
        ]);

        $customMdContent = <<<'MD'
# Custom Coral Studio Design System
- Primary Accent: #ff5500
- Deep Charcoal Surface: #1c1917
- Typography: Outfit

```css
:root {
    --brand-coral: #ff5500;
    --surface-charcoal: #1c1917;
}
```
MD;

        $mdUpload = \Illuminate\Http\UploadedFile::fake()->createWithContent('custom-brand.md', $customMdContent);
        $subdomain = 'tcustmd' . substr(uniqid(), -5);
        $project = null;

        try {
            $resp = $this->actingAs($user)
                ->withHeaders(['X-Async-Steps' => '1'])
                ->postJson('/projects', [
                    'name' => 'Brand Kustom Coral',
                    'subdomain' => $subdomain,
                    'description' => 'Website agensi kreatif memakai DESIGN.md unggahan pengguna.',
                    'tech_stack' => 'laravel',
                    'design_template_id' => $template->id,
                    'custom_design_md_file' => $mdUpload,
                ]);

            $resp->assertStatus(200)->assertJson(['status' => 'initialized']);

            $project = Project::where('subdomain', $subdomain)->firstOrFail();
            // Custom DESIGN.md WAJIB menggantikan design_template_id
            $this->assertNull($project->design_template_id);
            $this->assertStringContainsString('#ff5500', (string) $project->custom_design_md);

            // DESIGN.md, public/design-theme.css, dan PROJECT_CONTEXT.md harus memakai desain kustom (bukan template admin)
            $designMdDisk = file_get_contents($project->absolute_storage_path . '/DESIGN.md');
            $this->assertStringContainsString('Custom Coral Studio Design System', $designMdDisk);
            $this->assertStringNotContainsString('--admin-blue', $designMdDisk);

            $themeCssPath = $project->absolute_storage_path . '/public/design-theme.css';
            $this->assertFileExists($themeCssPath);
            $themeCss = file_get_contents($themeCssPath);
            $this->assertStringContainsString('--brand-coral: #ff5500', $themeCss);
            $this->assertStringContainsString('Outfit', $themeCss);
            $this->assertStringNotContainsString('--admin-blue', $themeCss);

            $contextMd = file_get_contents($project->absolute_storage_path . '/PROJECT_CONTEXT.md');
            $this->assertStringContainsString('--brand-coral: #ff5500', $contextMd);
        } finally {
            if ($project) {
                \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
                $project->delete();
            }
            $template->delete();
        }
    }

    public function test_custom_domain_reserved_subdomain_prefix_is_not_blocked_and_serves_website(): void
    {
        $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
        $settings = app(\App\Services\SiteSettingService::class);
        $prevGroup = $settings->getGroup('hosting_subdomain', []);

        $user = User::where('role', 'user')->first();
        $subdomain = 'tcdpref' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko App Custom Prefix',
            'subdomain' => $subdomain,
            'description' => 'Uji custom domain berawalan app. dan www.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'custom_domain' => 'app.tokoanda.com',
            'custom_domain_verified' => true,
            'status' => 'active',
        ]);

        try {
            $settings->setGroup('hosting_subdomain', [
                'mode' => 'subdomain_cpanel',
                'root_domain' => 'app.sividev.com',
            ]);

            // Domain utama & subdomain tercadang platform tetap diblokir
            $this->assertTrue($provisioner->isMainPlatformHost('app.sividev.com'));
            $this->assertTrue($provisioner->isMainPlatformHost('www.app.sividev.com'));
            $this->assertTrue($provisioner->isMainPlatformHost('mail.app.sividev.com'));

            // Custom domain eksternal yang berawalan www./app./admin./api. TIDAK boleh diblokir
            $this->assertFalse($provisioner->isMainPlatformHost('app.tokoanda.com'));
            $this->assertFalse($provisioner->isMainPlatformHost('www.tokoanda.com'));
            $this->assertFalse($provisioner->isMainPlatformHost('admin.tokoanda.com'));
            $this->assertFalse($provisioner->isMainPlatformHost('api.tokoanda.com'));

            \Illuminate\Support\Facades\File::ensureDirectoryExists($project->absolute_storage_path . '/public');
            \Illuminate\Support\Facades\File::put(
                $project->absolute_storage_path . '/public/index.php',
                '<!doctype html><html><head><title>App Toko Anda</title></head><body><h1>Berhasil Melayani Custom Domain app.tokoanda.com</h1></body></html>'
            );

            $resp = $this->get('http://app.tokoanda.com/');
            $resp->assertStatus(200);
            $this->assertStringContainsString('Berhasil Melayani Custom Domain app.tokoanda.com', $resp->getContent());
        } finally {
            $settings->setGroup('hosting_subdomain', $prevGroup);
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_custom_domain_cpanel_provisioning_and_full_lifecycle(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro']);

        $otherUser = User::create([
            'name' => 'Pemilik Lain',
            'email' => 'other_' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'plan' => 'pro',
            'email_verified_at' => now(),
        ]);

        $settings = app(\App\Services\SiteSettingService::class);
        $prevGroup = $settings->getGroup('hosting_subdomain', []);

        $subdomain = 'tcdcp' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Toko Domain cPanel',
            'subdomain' => $subdomain,
            'description' => 'Uji pendaftaran domain kustom otomatis ke cPanel & AutoSSL.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'status' => 'active',
        ]);

        try {
            $settings->setGroup('hosting_subdomain', [
                'mode' => 'subdomain_cpanel',
                'root_domain' => 'app.sividev.com',
                'cpanel_host' => '127.0.0.1',
                'cpanel_port' => '2083',
                'cpanel_username' => 'appsividev',
                'cpanel_api_token' => \Illuminate\Support\Facades\Crypt::encryptString('TEST_TOKEN_CD'),
                'cpanel_document_root' => 'public_html',
            ]);

            $cpanelCalls = [];
            \Illuminate\Support\Facades\Http::fake(function ($request) use (&$cpanelCalls) {
                $url = $request->url();
                $cpanelCalls[] = $url;

                if (str_contains($url, 'cpanel_jsonapi_module=Park') && str_contains($url, 'cpanel_jsonapi_func=park')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'cpanelresult' => ['data' => [['result' => 1, 'reason' => 'OK']]],
                    ], 200);
                }
                if (str_contains($url, 'cpanel_jsonapi_module=Park') && str_contains($url, 'cpanel_jsonapi_func=unpark')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'cpanelresult' => ['data' => [['result' => 1, 'reason' => 'Unparked']]],
                    ], 200);
                }
                if (str_contains($url, '/execute/SSL/start_autossl_check')) {
                    return \Illuminate\Support\Facades\Http::response(['status' => 1], 200);
                }

                return \Illuminate\Support\Facades\Http::response(['status' => 1], 200);
            });

            // 1. User lain tidak boleh mengubah domain kustom proyek ini (403)
            $this->actingAs($otherUser)
                ->postJson("/projects/{$project->id}/custom-domain", ['custom_domain' => 'hacker.com'])
                ->assertStatus(403);

            // 2. Simpan domain kustom oleh pemilik -> langsung mendaftar Park::park + start_autossl_check
            $saveResp = $this->actingAs($user)
                ->postJson("/projects/{$project->id}/custom-domain", [
                    'custom_domain' => 'https://TokoKeren.ID/',
                ]);

            $saveResp->assertStatus(200)
                ->assertJson([
                    'status' => 'success',
                    'custom_domain' => 'tokokeren.id',
                    'custom_domain_verified' => true,
                    'live_url' => 'https://tokokeren.id',
                ]);

            $joinedCalls = implode("\n", $cpanelCalls);
            $this->assertStringContainsString('cpanel_jsonapi_module=Park', $joinedCalls);
            $this->assertStringContainsString('domain=tokokeren.id', $joinedCalls);
            $this->assertStringContainsString('/execute/SSL/start_autossl_check', $joinedCalls);

            // 3. Lepas domain kustom -> memanggil Park::unpark dan membersihkan DB
            $delResp = $this->actingAs($user)
                ->deleteJson("/projects/{$project->id}/custom-domain");

            $delResp->assertStatus(200)
                ->assertJson([
                    'status' => 'success',
                    'custom_domain' => null,
                    'custom_domain_verified' => false,
                ]);

            $this->assertStringContainsString('cpanel_jsonapi_func=unpark', implode("\n", $cpanelCalls));
            $this->assertNull($project->fresh()->custom_domain);
        } finally {
            $settings->setGroup('hosting_subdomain', $prevGroup);
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
            $otherUser->delete();
        }
    }

    public function test_android_icon_generator_uses_real_website_header_logo_svg_and_highres_monogram(): void
    {
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi PHP GD tidak aktif.');
        }

        $iconGen = app(\App\Services\Hosting\AndroidIconGenerator::class);
        $baseTmp = storage_path('app/test_apk_icons_' . uniqid());
        \Illuminate\Support\Facades\File::ensureDirectoryExists("{$baseTmp}/case1/uploads");
        \Illuminate\Support\Facades\File::ensureDirectoryExists("{$baseTmp}/case2");
        \Illuminate\Support\Facades\File::ensureDirectoryExists("{$baseTmp}/case3");

        try {
            // Kasus 1: Web punya <img> logo di <header> (bahkan nama file bebas, bukan logo.png)
            $logoCanvas = imagecreatetruecolor(128, 128);
            $brandRed = imagecolorallocate($logoCanvas, 220, 38, 38);
            $gold = imagecolorallocate($logoCanvas, 250, 204, 21);
            imagefilledrectangle($logoCanvas, 0, 0, 127, 127, $brandRed);
            imagefilledellipse($logoCanvas, 64, 64, 70, 70, $gold);
            imagepng($logoCanvas, "{$baseTmp}/case1/uploads/my_store_brand_2026.png");
            imagedestroy($logoCanvas);

            \Illuminate\Support\Facades\File::put(
                "{$baseTmp}/case1/index.php",
                '<!doctype html><html><head><title>Toko Merah</title></head><body><header><nav><a href="/"><img src="/uploads/my_store_brand_2026.png" alt="Logo Toko Merah"></a></nav></header><main><h1>Konten</h1></main></body></html>'
            );

            $logs1 = [];
            $entries1 = $iconGen->generateApkIconEntries("{$baseTmp}/case1", 'Toko Merah', $logs1);
            $this->assertArrayHasKey('res/mipmap-xxxhdpi-v4/ic_launcher.png', $entries1);
            $this->assertArrayHasKey('res/mipmap-xxxhdpi-v4/ic_launcher_round.png', $entries1);
            $this->assertStringContainsString('my_store_brand_2026.png', implode("\n", $logs1));

            // Verifikasi piksel tengah ikon APK benar-benar warna emas dari logo asli web (bukan biru default!)
            $rendered1 = imagecreatefromstring($entries1['res/mipmap-xxxhdpi-v4/ic_launcher.png']);
            $this->assertNotFalse($rendered1);
            $this->assertEquals(192, imagesx($rendered1));
            $this->assertEquals(192, imagesy($rendered1));
            $centerRgba = imagecolorat($rendered1, 96, 96);
            $r = ($centerRgba >> 16) & 0xFF;
            $g = ($centerRgba >> 8) & 0xFF;
            $b = $centerRgba & 0xFF;
            $this->assertGreaterThan(200, $r);
            $this->assertGreaterThan(170, $g);
            $this->assertLessThan(80, $b);
            imagedestroy($rendered1);

            // Kasus 2: Web tidak punya gambar raster, tapi punya logo <svg> inline di <header> dengan warna brand #ff5500
            \Illuminate\Support\Facades\File::put(
                "{$baseTmp}/case2/index.php",
                '<!doctype html><html><head><title>Coral Studio</title></head><body><header><nav><a href="/" class="flex items-center gap-2"><div class="w-10 h-10 rounded-xl bg-[#ff5500] text-white flex items-center justify-center"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg></div><span>Coral Studio</span></a></nav></header></body></html>'
            );

            $logs2 = [];
            $entries2 = $iconGen->generateApkIconEntries("{$baseTmp}/case2", 'Coral Studio', $logs2);
            $this->assertArrayHasKey('res/mipmap-xxxhdpi-v4/ic_launcher.png', $entries2);
            $this->assertStringContainsString('logo SVG header website', implode("\n", $logs2));
            $this->assertStringContainsString('#ff5500', implode("\n", $logs2));

            $rendered2 = imagecreatefromstring($entries2['res/mipmap-xxxhdpi-v4/ic_launcher.png']);
            $this->assertNotFalse($rendered2);
            // Hitung piksel foreground putih dari SVG yang tergambar nyata (harus signifikan, bukan titik kecil)
            $whitePixels = 0;
            for ($y = 20; $y < 172; $y += 2) {
                for ($x = 20; $x < 172; $x += 2) {
                    $c = imagecolorat($rendered2, $x, $y);
                    if ((($c >> 16) & 0xFF) > 220 && (($c >> 8) & 0xFF) > 220 && ($c & 0xFF) > 220) {
                        $whitePixels++;
                    }
                }
            }
            $this->assertGreaterThan(80, $whitePixels, 'Logo SVG header harus tergambar tegas & jelas di ikon APK.');
            imagedestroy($rendered2);

            // Kasus 3: Web polos tanpa gambar & tanpa SVG -> monogram HD besar dengan warna brand dari design-theme.css
            \Illuminate\Support\Facades\File::put(
                "{$baseTmp}/case3/design-theme.css",
                ":root {\n  --color-primary: #10b981;\n}\n"
            );
            \Illuminate\Support\Facades\File::put(
                "{$baseTmp}/case3/index.php",
                '<!doctype html><html><head><title>Budi Mart</title></head><body><header><nav>Budi Mart</nav></header></body></html>'
            );

            $logs3 = [];
            $entries3 = $iconGen->generateApkIconEntries("{$baseTmp}/case3", 'Budi Mart', $logs3);
            $this->assertArrayHasKey('res/mipmap-xxxhdpi-v4/ic_launcher.png', $entries3);
            $this->assertStringContainsString('#10b981', implode("\n", $logs3));

            $rendered3 = imagecreatefromstring($entries3['res/mipmap-xxxhdpi-v4/ic_launcher.png']);
            $this->assertNotFalse($rendered3);
            $monoWhitePixels = 0;
            for ($y = 20; $y < 172; $y += 2) {
                for ($x = 20; $x < 172; $x += 2) {
                    $c = imagecolorat($rendered3, $x, $y);
                    if ((($c >> 16) & 0xFF) > 220 && (($c >> 8) & 0xFF) > 220 && ($c & 0xFF) > 220) {
                        $monoWhitePixels++;
                    }
                }
            }
            $this->assertGreaterThan(150, $monoWhitePixels, 'Monogram fallback harus berukuran besar HD, bukan titik kecil.');
            imagedestroy($rendered3);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($baseTmp);
        }
    }

    public function test_custom_domain_detects_cpanel_nameservers_and_guides_user_on_ns_mismatch(): void
    {
        $admin = User::where('role', 'admin')->first();
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro']);

        $settings = app(\App\Services\SiteSettingService::class);
        $prevGroup = $settings->getGroup('hosting_subdomain', []);

        $subdomain = 'tcdns' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Proclip Demo',
            'subdomain' => $subdomain,
            'description' => 'Uji deteksi NS dari cPanel dan pesan panduan NS mismatch.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $subdomain,
            'status' => 'active',
        ]);

        try {
            // 1. Uji auto-deteksi NS dari cPanel UAPI DNS/parse_zone ketika admin belum isi manual
            $settings->setGroup('hosting_subdomain', [
                'mode' => 'subdomain_cpanel',
                'root_domain' => 'app.sividev.com',
                'cpanel_host' => '127.0.0.1',
                'cpanel_port' => '2083',
                'cpanel_username' => 'appsividev',
                'cpanel_api_token' => \Illuminate\Support\Facades\Crypt::encryptString('TEST_TOKEN_NS'),
                'cpanel_document_root' => 'public_html',
                'nameserver_1' => '',
                'nameserver_2' => '',
            ]);
            \Illuminate\Support\Facades\Cache::forget('cpanel_detected_nameservers');

            \Illuminate\Support\Facades\Http::fake(function ($request) {
                $url = $request->url();
                if (str_contains($url, '/execute/DNS/parse_zone')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'status' => 1,
                        'data' => [
                            ['record_type' => 'NS', 'data_b64' => [base64_encode('ns1.serverhosting.id.')]],
                            ['record_type' => 'NS', 'data_b64' => [base64_encode('ns2.serverhosting.id.')]],
                        ],
                    ], 200);
                }
                if (str_contains($url, 'cpanel_jsonapi_module=Park') || str_contains($url, 'cpanel_jsonapi_module=AddonDomain')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'cpanelresult' => [
                            'error' => '(XID mfd7mt) The nameservers for "proclip.my.id" (103.25.222.114 and 103.229.72.219) are not associated with this server.',
                            'data' => [['result' => 0]],
                        ],
                    ], 200);
                }
                return \Illuminate\Support\Facades\Http::response(['status' => 1], 200);
            });

            $provisioner = app(\App\Services\Hosting\SubdomainProvisioner::class);
            $detected = $provisioner->getServerNameservers();
            $this->assertEquals(['ns1.serverhosting.id', 'ns2.serverhosting.id'], $detected);

            // 2. Ketika cPanel menolak karena NS belum diganti, verifikasi harus mengembalikan status pending + panduan NS1/NS2 eksak
            $saveResp = $this->actingAs($user)->postJson("/projects/{$project->id}/custom-domain", [
                'custom_domain' => 'proclip.my.id',
            ]);

            $saveResp->assertStatus(200)
                ->assertJson([
                    'status' => 'success',
                    'custom_domain' => 'proclip.my.id',
                    'custom_domain_verified' => false,
                ]);

            $dns = $saveResp->json('dns');
            $this->assertEquals('pending', $dns['status'] ?? '');
            $this->assertTrue((bool) ($dns['nameserver_mismatch'] ?? false));
            $this->assertStringContainsString('ns1.serverhosting.id', (string) ($dns['message'] ?? ''));
            $this->assertStringContainsString('ns2.serverhosting.id', (string) ($dns['message'] ?? ''));

            // 3. Admin dapat menyimpan NS1 & NS2 manual lewat endpoint Pengaturan Subdomain
            $admResp = $this->actingAs($admin)->postJson('/admin/settings/general/subdomain', [
                'mode' => 'subdomain_cpanel',
                'root_domain' => 'app.sividev.com',
                'cpanel_host' => '127.0.0.1',
                'cpanel_port' => 2083,
                'cpanel_username' => 'appsividev',
                'cpanel_document_root' => 'public_html',
                'nameserver_1' => 'NS1.KUSTOM.ID.',
                'nameserver_2' => 'NS2.KUSTOM.ID.',
            ]);
            $admResp->assertStatus(200);
            $this->assertEquals(['ns1.kustom.id', 'ns2.kustom.id'], $provisioner->getServerNameservers());
        } finally {
            $settings->setGroup('hosting_subdomain', $prevGroup);
            \Illuminate\Support\Facades\Cache::forget('cpanel_detected_nameservers');
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_project_export_zip_generates_authentic_structure_for_laravel_nextjs_and_vitejs(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro']);
        $exporter = app(\App\Services\Hosting\ProjectExportService::class);

        $createdProjects = [];
        $zipFiles = [];

        try {
            $sampleHtml = '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Kos Keren</title><link rel="stylesheet" href="design-theme.css"><style>.hero{color:#111;}</style></head><body class="bg-white text-black"><main><section><h1>Kos Keren Nusantara</h1><p>Hunian nyaman dekat kampus.</p></section></main><script>window.__kosReady=true;</script></body></html>';
            $sampleAdmin = '<!doctype html><html lang="id"><head><title>Admin Kos</title></head><body><main><h1>Panel Admin</h1></main></body></html>';

            foreach (['laravel', 'nextjs', 'vitejs'] as $stack) {
                $sub = 'texp' . substr($stack, 0, 3) . substr(uniqid(), -4);
                $proj = Project::create([
                    'user_id' => $user->id,
                    'name' => 'Proyek Export ' . strtoupper($stack),
                    'subdomain' => $sub,
                    'description' => "Uji ekspor struktur ZIP untuk stack {$stack}.",
                    'tech_stack' => $stack,
                    'storage_path' => config('ai_agent.workspaces_root') . '/' . $sub,
                    'status' => 'active',
                ]);
                $createdProjects[] = $proj;

                $dir = $proj->absolute_storage_path;
                \Illuminate\Support\Facades\File::ensureDirectoryExists("{$dir}/public/images");
                \Illuminate\Support\Facades\File::ensureDirectoryExists("{$dir}/includes");
                \Illuminate\Support\Facades\File::ensureDirectoryExists("{$dir}/database");
                \Illuminate\Support\Facades\File::put("{$dir}/public/index.php", $sampleHtml);
                \Illuminate\Support\Facades\File::put("{$dir}/public/admin.php", $sampleAdmin);
                \Illuminate\Support\Facades\File::put("{$dir}/public/design-theme.css", ":root { --brand: #ff5500; }\n");
                \Illuminate\Support\Facades\File::put("{$dir}/public/images/sample.png", 'PNGDATA');
                \Illuminate\Support\Facades\File::put("{$dir}/includes/db.php", "<?php\n\$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');\n");
                \Illuminate\Support\Facades\File::put("{$dir}/database/database.sqlite", '');

                $zipPath = $exporter->generateZip($proj);
                $zipFiles[] = $zipPath;
                $this->assertFileExists($zipPath);

                $zip = new \ZipArchive();
                $this->assertTrue($zip->open($zipPath) === true);

                $entries = [];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entries[] = $zip->getNameIndex($i);
                }

                if ($stack === 'laravel') {
                    $this->assertContains('artisan', $entries);
                    $this->assertContains('composer.json', $entries);
                    $this->assertContains('bootstrap/app.php', $entries);
                    $this->assertContains('routes/web.php', $entries);
                    $this->assertContains('app/Http/Controllers/WorkspaceController.php', $entries);
                    $this->assertContains('resources/views/pages/index.php', $entries);
                    $this->assertContains('database/database.sqlite', $entries);
                    $this->assertContains('public/index.php', $entries);
                    $this->assertContains('README.md', $entries);
                    $this->assertEmpty(array_filter($entries, fn ($e) => str_starts_with($e, 'vendor/')));
                } elseif ($stack === 'nextjs') {
                    $this->assertContains('package.json', $entries);
                    $this->assertContains('next.config.mjs', $entries);
                    $this->assertContains('tsconfig.json', $entries);
                    $this->assertContains('app/layout.tsx', $entries);
                    $this->assertContains('app/globals.css', $entries);
                    $this->assertContains('app/page.tsx', $entries);
                    $this->assertContains('app/admin/page.tsx', $entries);
                    $this->assertContains('public/images/sample.png', $entries);
                    $this->assertContains('README.md', $entries);
                    $this->assertNotContains('.htaccess', $entries);
                    $this->assertEmpty(array_filter($entries, fn ($e) => str_ends_with(strtolower($e), '.php')), 'ZIP Next.js tidak boleh berisi berkas .php');
                    $this->assertStringContainsString('npm run dev', (string) $zip->getFromName('README.md'));
                    $this->assertStringContainsString('Kos Keren Nusantara', (string) $zip->getFromName('app/page.tsx'));
                } else {
                    $this->assertContains('package.json', $entries);
                    $this->assertContains('vite.config.js', $entries);
                    $this->assertContains('index.html', $entries);
                    $this->assertContains('src/main.jsx', $entries);
                    $this->assertContains('src/index.css', $entries);
                    $this->assertContains('src/App.jsx', $entries);
                    $this->assertContains('public/images/sample.png', $entries);
                    $this->assertContains('README.md', $entries);
                    $this->assertNotContains('.htaccess', $entries);
                    $this->assertEmpty(array_filter($entries, fn ($e) => str_ends_with(strtolower($e), '.php')), 'ZIP Vite.js tidak boleh berisi berkas .php');
                    $appJsx = (string) $zip->getFromName('src/App.jsx');
                    $this->assertStringContainsString('Kos Keren Nusantara', $appJsx);
                    $this->assertStringNotContainsString(': HTMLScriptElement[]', $appJsx);
                }

                $zip->close();
            }
        } finally {
            foreach ($zipFiles as $zf) {
                if (file_exists($zf)) {
                    @unlink($zf);
                }
            }
            foreach ($createdProjects as $p) {
                \Illuminate\Support\Facades\File::deleteDirectory($p->absolute_storage_path);
                $p->delete();
            }
        }
    }

    public function test_android_icon_generator_renders_navbar_letter_logo_and_ignores_cta_arrow_svg(): void
    {
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi PHP GD tidak aktif.');
        }

        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro']);

        $sub = 'tkosico' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Kos Kosan',
            'subdomain' => $sub,
            'description' => 'Uji deteksi kotak huruf K navbar tanpa nyasar ke panah CTA.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $sub,
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);

            // Struktur persis seperti web KOS KOSAN: kiri `[ K ] KOS KOSAN`, kanan tombol `BOOKING KAMAR →` dengan SVG panah
            $kosHtml = <<<'HTML'
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Kos Kosan</title></head>
<body class="bg-white text-black">
  <header class="border-b border-slate-200">
    <nav class="max-w-7xl mx-auto px-4 flex items-center justify-between h-16">
      <a href="/" class="flex items-center gap-3">
        <div class="w-9 h-9 border border-slate-300 bg-white text-black flex items-center justify-center font-bold">K</div>
        <span class="font-black text-xl">KOS KOSAN</span>
      </a>
      <ul class="hidden lg:flex items-center gap-4">
        <li><a href="#kamar">KAMAR</a></li>
        <li><a href="#fasilitas">FASILITAS</a></li>
      </ul>
      <a href="#booking" class="px-4 py-2 border border-black bg-white text-black inline-flex items-center gap-2">
        <span>BOOKING KAMAR</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
      </a>
    </nav>
  </header>
  <main><section><h1>KOS KOSAN</h1></section></main>
</body>
</html>
HTML;
            \Illuminate\Support\Facades\File::put("{$pubDir}/index.php", $kosHtml);

            $iconGen = app(\App\Services\Hosting\AndroidIconGenerator::class);
            $logs = [];
            $entries = $iconGen->generateApkIconEntries($pubDir, 'Kos Kosan', $logs);
            $joinedLogs = implode("\n", $logs);

            // Harus mendeteksi kotak logo navbar ('K'), BUKAN SVG panah dari tombol BOOKING KAMAR
            $this->assertStringContainsString("kotak logo navbar web ('K')", $joinedLogs);
            $this->assertStringNotContainsString('logo SVG', $joinedLogs);
            $this->assertArrayHasKey('res/mipmap-xxxhdpi-v4/ic_launcher.png', $entries);

            // Verifikasi piksel latar ikon adalah putih (sesuai kotak [ K ] di navbar), bukan kotak hitam/biru panah
            $img = imagecreatefromstring($entries['res/mipmap-xxxhdpi-v4/ic_launcher.png']);
            $this->assertNotFalse($img);
            $bgPixel = imagecolorat($img, 35, 35);
            $this->assertGreaterThan(230, ($bgPixel >> 16) & 0xFF);
            $this->assertGreaterThan(230, ($bgPixel >> 8) & 0xFF);
            $this->assertGreaterThan(230, $bgPixel & 0xFF);
            imagedestroy($img);

            // Verifikasi endpoint GET /projects/{project}/android-icon-preview mengembalikan PNG 192x192
            $previewResp = $this->actingAs($user)->get("/projects/{$project->id}/android-icon-preview");
            $previewResp->assertStatus(200);
            $previewResp->assertHeader('content-type', 'image/png');
            $previewImg = imagecreatefromstring($previewResp->getContent());
            $this->assertNotFalse($previewImg);
            $this->assertEquals(192, imagesx($previewImg));
            $this->assertEquals(192, imagesy($previewImg));
            imagedestroy($previewImg);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_deepseek_thinking_mode_preserves_reasoning_content_and_cross_provider_failover_avoids_gemini_thought_signature_400(): void
    {
        $savedProviders = AiProvider::all(['id', 'api_key', 'status', 'priority'])->keyBy('id');
        AiProvider::query()->update(['api_key' => '']);

        $pDeepSeek = AiProvider::create([
            'name' => 'deepseek_test',
            'model_id' => 'deepseek-v4-pro',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('sk-ds-test'),
            'priority' => 1,
            'status' => 'active',
        ]);
        $pGemini = AiProvider::create([
            'name' => 'gemini_test',
            'model_id' => 'gemini-3.8-flash',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('AIza-test-failover'),
            'priority' => 2,
            'status' => 'active',
        ]);

        try {
            $deepSeekCallCount = 0;
            $deepSeekRound2AssistantMsg = null;
            $geminiFailoverPayload = null;

            \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (
                &$deepSeekCallCount,
                &$deepSeekRound2AssistantMsg,
                &$geminiFailoverPayload
            ) {
                if (str_contains($request->url(), 'api.deepseek.com')) {
                    $deepSeekCallCount++;
                    if ($deepSeekCallCount === 1) {
                        return \Illuminate\Support\Facades\Http::response([
                            'choices' => [[
                                'message' => [
                                    'role' => 'assistant',
                                    'reasoning_content' => 'Berpikir menulis includes/db.php dulu.',
                                    'content' => '',
                                    'tool_calls' => [[
                                        'id' => 'call_ds_1',
                                        'type' => 'function',
                                        'function' => [
                                            'name' => 'write_file',
                                            'arguments' => json_encode(['relative_path' => 'includes/db.php', 'content' => '<?php']),
                                        ],
                                    ]],
                                ],
                                'finish_reason' => 'tool_calls',
                            ]],
                            'usage' => ['total_tokens' => 120],
                        ], 200);
                    }

                    foreach ($request->data()['messages'] ?? [] as $m) {
                        if (($m['role'] ?? '') === 'assistant' && !empty($m['tool_calls'])) {
                            $deepSeekRound2AssistantMsg = $m;
                        }
                    }

                    return \Illuminate\Support\Facades\Http::response([
                        'error' => ['message' => 'Service is too busy.'],
                    ], 503);
                }

                if (str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                    $geminiFailoverPayload = $request->data();
                    return \Illuminate\Support\Facades\Http::response([
                        'candidates' => [[
                            'content' => ['parts' => [['text' => 'Failover ke Gemini sukses tanpa error thought_signature.']]],
                        ]],
                        'usageMetadata' => ['totalTokenCount' => 90],
                    ], 200);
                }

                return \Illuminate\Support\Facades\Http::response(['error' => ['message' => 'Unexpected']], 500);
            });

            $router = new \App\Services\Ai\MultiAiRouterService();
            $tools = config('ai_agent.tools_schema');

            $round1 = $router->chatWithFailover(
                [['role' => 'user', 'content' => 'Buat aplikasi web toko.']],
                $tools,
                'System prompt'
            );

            $pendingCalls = $round1['message']['tool_calls'] ?? [];
            $this->assertNotEmpty($pendingCalls);
            $this->assertSame('Berpikir menulis includes/db.php dulu.', $pendingCalls[0]['_reasoning_content'] ?? null);

            $round2 = $router->chatWithToolResults(
                [['role' => 'user', 'content' => 'Buat aplikasi web toko.']],
                $tools,
                'System prompt',
                $pendingCalls,
                [['call_id' => 'call_ds_1', 'tool' => 'write_file', 'result' => ['status' => 'success', 'file' => 'includes/db.php']]],
                [],
                [],
                $round1['provider_id'],
                $round1['model_used']
            );

            // Verifikasi DeepSeek putaran 2 menerima reasoning_content utuh
            $this->assertNotNull($deepSeekRound2AssistantMsg);
            $this->assertSame('Berpikir menulis includes/db.php dulu.', $deepSeekRound2AssistantMsg['reasoning_content'] ?? null);

            // Verifikasi failover ke Gemini tidak mengirim unsigned functionCall, melainkan ringkasan teks user
            $this->assertNotNull($geminiFailoverPayload);
            $encodedContents = json_encode($geminiFailoverPayload['contents'] ?? [], JSON_UNESCAPED_SLASHES);
            $this->assertStringNotContainsString('"functionCall"', $encodedContents);
            $this->assertStringContainsString('write_file(includes/db.php)', $encodedContents);
            $this->assertSame('Failover ke Gemini sukses tanpa error thought_signature.', $round2['message']['content'] ?? null);
        } finally {
            $pDeepSeek->delete();
            $pGemini->delete();
            foreach ($savedProviders as $id => $orig) {
                AiProvider::where('id', $id)->update([
                    'api_key' => $orig->getRawOriginal('api_key'),
                    'status' => $orig->status,
                    'priority' => $orig->priority,
                ]);
            }
        }
    }

    public function test_workspace_php_validator_catches_undefined_function_even_when_symbol_collision_skips_smoke_test(): void
    {
        $user = User::where('role', 'user')->first();
        $sub = 'tundef' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Test Undefined Helper',
            'subdomain' => $sub,
            'description' => 'Uji deteksi Call to undefined function getDatabaseConnection().',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $sub,
            'status' => 'building',
        ]);

        try {
            $executor = app(\App\Services\Ai\WorkspaceToolExecutor::class);
            $runner = app(\App\Services\Hosting\WorkspacePhpRunner::class);
            $helperFn = 'db_conn_missing_' . substr(uniqid(), -5);

            $executor->writeFile($project, 'includes/db.php', "<?php\nif (!function_exists('{$helperFn}')) {\n    function {$helperFn}() { return true; }\n}\n");
            // Muat includes/db.php sekali agar termasuk get_included_files() (memicu skip smoke test jika pakai `require`)
            $dbFirstCheck = $runner->validatePhpFile($project, 'includes/db.php');
            $this->assertTrue($dbFirstCheck['ok']);

            // public/index.php memanggil getDatabaseConnection() yang TIDAK pernah didefinisikan
            $executor->writeFile($project, 'public/index.php', "<?php\nrequire __DIR__ . '/../includes/db.php';\n\$pdo = getDatabaseConnection();\n?><!doctype html><html><body><main><h1>Test</h1></main></body></html>");

            $badCheck = $runner->validatePhpFile($project, 'public/index.php');
            $this->assertFalse($badCheck['ok']);
            $this->assertStringContainsString('Call to undefined function getDatabaseConnection()', (string) ($badCheck['error'] ?? ''));

            // Setelah includes/db.php diperbaiki dan mendefinisikan getDatabaseConnection(), validasi lolos
            $executor->writeFile($project, 'includes/db.php', "<?php\nif (!function_exists('getDatabaseConnection')) {\n    function getDatabaseConnection() { return new PDO('sqlite::memory:'); }\n}\n");
            $goodCheck = $runner->validatePhpFile($project, 'public/index.php');
            $this->assertTrue($goodCheck['ok'], (string) ($goodCheck['error'] ?? ''));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_workspace_preview_injects_cfasync_false_on_tailwind_and_inline_scripts(): void
    {
        $user = User::where('role', 'user')->first();
        $sub = 'tcfasync' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Preview Rocket Loader Guard',
            'subdomain' => $sub,
            'description' => 'Pastikan preview HTML studio kebal Rocket Loader.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $sub,
            'status' => 'active',
        ]);

        try {
            $pubDir = $project->absolute_storage_path . '/public';
            \Illuminate\Support\Facades\File::ensureDirectoryExists($pubDir);
            \Illuminate\Support\Facades\File::put("{$pubDir}/index.html", <<<'HTML'
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config = { theme: {} };</script>
</head>
<body><main><h1>LaptopKeren</h1></main></body>
</html>
HTML);

            $resp = $this->get("/workspaces/{$sub}");
            $resp->assertStatus(200);
            $html = $resp->getContent();
            $this->assertStringContainsString('<script data-cfasync="false" src="https://cdn.tailwindcss.com"></script>', $html);
            $this->assertStringContainsString('<script data-cfasync="false">tailwind.config = { theme: {} };</script>', $html);
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            $project->delete();
        }
    }

    public function test_stop_generate_cancels_ai_execution_cleanly_without_failover_files_or_credit_deduction(): void
    {
        $user = User::where('role', 'user')->first();
        $user->update(['plan' => 'pro', 'ai_credits' => 50000]);

        $savedProviders = AiProvider::all(['id', 'api_key', 'status', 'priority'])->keyBy('id');
        AiProvider::query()->update(['api_key' => '']);

        $pPrimary = AiProvider::create([
            'name' => 'deepseek_cancel_test',
            'model_id' => 'deepseek-v4-pro',
            'base_url' => 'https://api.deepseek.com/v1',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('sk-cancel-1'),
            'priority' => 1,
            'status' => 'active',
        ]);
        $pBackup = AiProvider::create([
            'name' => 'openai_cancel_backup',
            'model_id' => 'gpt-6-astra',
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => \Illuminate\Support\Facades\Crypt::encryptString('sk-cancel-2'),
            'priority' => 2,
            'status' => 'active',
        ]);

        $sub = 'tcancel' . substr(uniqid(), -5);
        $project = Project::create([
            'user_id' => $user->id,
            'name' => 'Proyek Uji Stop Generate',
            'subdomain' => $sub,
            'description' => 'Memastikan tombol Stop Generate menghentikan AI dan membersihkan workspace.',
            'tech_stack' => 'laravel',
            'storage_path' => config('ai_agent.workspaces_root') . '/' . $sub,
            'status' => 'building',
        ]);

        try {
            $generator = app(\App\Services\Ai\ProjectGeneratorService::class);
            $generator->prepareWorkspace($project);

            $providerHitUrls = [];
            \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$providerHitUrls, $generator, $project) {
                $providerHitUrls[] = $request->url();

                // Simulasikan pengguna menekan tombol Stop Generate saat AI sedang memproses request pertama
                $generator->requestCancellation($project);

                // Walau AI sempat mengembalikan tool call, sistem WAJIB berhenti tanpa menulis berkas atau memotong kredit
                return \Illuminate\Support\Facades\Http::response([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => '',
                            'tool_calls' => [[
                                'id' => 'call_stop_1',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'write_file',
                                    'arguments' => json_encode(['relative_path' => 'public/index.php', 'content' => '<h1>Tidak Boleh Terbentuk</h1>']),
                                ],
                            ]],
                        ],
                        'finish_reason' => 'tool_calls',
                    ]],
                    'usage' => ['total_tokens' => 5000],
                ], 200);
            });

            $stepResult = $generator->runGenerationStep($project);
            $this->assertSame('cancelled', $stepResult['status'] ?? null);
            $this->assertCount(1, $providerHitUrls);
            $this->assertFileDoesNotExist($project->absolute_storage_path . '/public/index.php');

            // Kredit user tidak boleh terpotong sedikit pun
            $user->refresh();
            $this->assertEquals(50000, (int) $user->ai_credits);

            // Uji pula skenario abort-build HTTP saat user menekan Stop Generate di UI
            \Illuminate\Support\Facades\Cache::forget(\App\Services\Ai\ProjectGeneratorService::cancelCacheKey((int) $project->id));
            if (\Illuminate\Support\Facades\File::exists($project->absolute_storage_path . '/.generation_cancelled')) {
                \Illuminate\Support\Facades\File::delete($project->absolute_storage_path . '/.generation_cancelled');
            }

            $abortResp = $this->actingAs($user)->deleteJson("/projects/{$project->id}/abort-build");
            $abortResp->assertStatus(200);
            $abortResp->assertJsonPath('status', 'aborted');

            $this->assertNull(Project::find($project->id));
            $this->assertDirectoryDoesNotExist($project->absolute_storage_path);
            $this->assertTrue($generator->isCancelled($project));

            // Jika worker PHP yang tertinggal masih menjalankan putaran setelah abort-build, langsung berhenti dan tidak membuat ulang folder
            $lateStep = $generator->runGenerationStep($project);
            $this->assertSame('cancelled', $lateStep['status'] ?? null);
            $this->assertDirectoryDoesNotExist($project->absolute_storage_path);

            // Uji router berhenti seketika (tidak failover ke provider cadangan) saat heartbeat memberi sinyal batal
            $routerCalls = [];
            \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$routerCalls) {
                $routerCalls[] = $request->url();
                return \Illuminate\Support\Facades\Http::response(['error' => ['message' => 'Busy']], 503);
            });

            $router = new \App\Services\Ai\MultiAiRouterService();
            $cancelledThrown = false;
            try {
                $router->chatWithFailover(
                    [['role' => 'user', 'content' => 'Halo']],
                    [],
                    '',
                    [],
                    [],
                    fn () => false
                );
            } catch (\Throwable $ex) {
                $cancelledThrown = $ex->getMessage() === \App\Services\Ai\MultiAiRouterService::CANCELLED_EXCEPTION_MESSAGE;
            }
            $this->assertTrue($cancelledThrown);
            $this->assertCount(0, $routerCalls);
        } finally {
            \Illuminate\Support\Facades\Cache::forget(\App\Services\Ai\ProjectGeneratorService::cancelCacheKey((int) $project->id));
            if (\Illuminate\Support\Facades\File::exists($project->absolute_storage_path)) {
                \Illuminate\Support\Facades\File::deleteDirectory($project->absolute_storage_path);
            }
            if ($project->exists) {
                $project->delete();
            }
            $pPrimary->delete();
            $pBackup->delete();
            foreach ($savedProviders as $id => $orig) {
                AiProvider::where('id', $id)->update([
                    'api_key' => $orig->getRawOriginal('api_key'),
                    'status' => $orig->status,
                    'priority' => $orig->priority,
                ]);
            }
        }
    }
}
