# TECHNICAL REQUIREMENT DOCUMENT (TRD) & ENGINEERING GUIDE: PLATFORM AI APP BUILDER & AUTO-HOSTING PaaS (WITH ANDROID WEBVIEW BUILDER)

> **Dokumen Panduan Tim Developer (Full-Stack & DevOps Engineer)**
> Dokumen ini adalah spesifikasi teknis lengkap (*Single Source of Truth*) untuk pengembangan platform SaaS AI Web Builder secara manual. Tim developer wajib mengikuti standar arsitektur, struktur direktori, skema database, logika bisnis, serta *Acceptance Criteria* pada setiap sprint pengerjaan di bawah ini.

---

## 1. RINGKASAN EKSEKUTIF & ARSITEKTUR SISTEM

Platform ini memungkinkan pengguna membuat aplikasi web *full-stack* melalui instruksi *chat* (Bahasa Indonesia). Setiap aplikasi yang berhasil dibuat langsung aktif (*live*) secara instan menggunakan **Wildcard Subdomain** (`https://{subdomain}.domainutama.com`). Pengguna yang berlangganan **Paket PRO** dapat menghubungkan **Custom Domain** milik sendiri, mengunduh (*export*) seluruh *source code* beserta database SQLite untuk dipindahkan ke *hosting*/cPanel mandiri, serta mengkompilasi aplikasi mereka menjadi **APK & AAB (Android App Bundle)** dengan *Custom Package Name*.

### A. Tech Stack Utama (Control Plane / Aplikasi Utama)
* **Backend Framework:** Laravel 11 (PHP 8.3)
* **Frontend Workspace & Dashboard:** React.js (via Inertia.js) + Tailwind CSS + Lucide Icons
* **Database Utama:** MySQL 8.0 / MariaDB
* **Multi-AI Failover Engine:** OpenAI-Compatible Unified Router (**DeepSeek V3** $\rightarrow$ **Gemini 2.5 Flash** $\rightarrow$ **GPT-4o-mini**)
* **Sistem Pembayaran:** Integrasi Ganda — **TriPay Payment Gateway** (Otomatis via Callback/Webhook) & **Transfer Bank Manual** (3 Digit Kode Unik + Upload Bukti Transfer + Approval Admin)
* **Android Compiler Pipeline:** Dockerized Capacitor Engine (Node.js + Android SDK / Gradle)

### B. Tech Stack Target Aplikasi User (User App Plane / Sandbox)
* **Arsitektur Aplikasi User:** PHP 8.3 Native + SQLite3 (PDO) + Tailwind CSS (CDN) + Alpine.js
* **Penyimpanan Terisolasi:** `/var/www/workspaces/{subdomain}/`
* **Web Server & Auto-SSL:** Caddy Server (On-Demand TLS untuk Wildcard Subdomain & Custom Domain) + Dedicated PHP-FPM Sandbox Pool (`www-sandbox`)

---

## 2. STANDAR KODE & STRUKTUR DIREKTORI PROYEK

Seluruh modul logika bisnis wajib dipisahkan ke dalam *Service Classes* di bawah folder `app/Services` agar *Controller* tetap ramping dan mudah diuji (*testable*).

```text
├── app/
│   ├── Console/Commands/
│   │   └── CheckExpiredSubscriptions.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── AiProviderController.php
│   │   │   │   ├── BankAccountController.php
│   │   │   │   └── ManualPaymentApprovalController.php
│   │   │   ├── Api/
│   │   │   │   ├── CaddyTlsVerifyController.php
│   │   │   │   └── TripayWebhookController.php
│   │   │   ├── BillingController.php
│   │   │   ├── CustomDomainController.php
│   │   │   ├── ProjectController.php
│   │   │   ├── ProjectExportController.php
│   │   │   └── WorkspaceChatController.php
│   │   └── Middleware/
│   │       ├── EnsureAdminRole.php
│   │       ├── EnsureProPlan.php
│   │       └── EnsureSufficientAiCredits.php
│   ├── Models/
│   │   ├── AiProvider.php
│   │   ├── BankAccount.php
│   │   ├── Plan.php
│   │   ├── Project.php
│   │   ├── ProjectMessage.php
│   │   ├── Transaction.php
│   │   └── User.php
│   └── Services/
│       ├── Ai/
│       │   ├── AiAgentService.php
│       │   ├── MultiAiRouterService.php
│       │   └── WorkspaceToolExecutor.php
│       ├── Hosting/
│       │   ├── AndroidBuildService.php      # Modul kompilasi APK & AAB Capacitor
│       │   ├── CustomDomainManager.php
│       │   ├── ProjectExportService.php
│       │   └── WorkspaceProvisioner.php
│       └── Payment/
│           ├── ManualBankTransferService.php
│           └── TripayPaymentService.php
├── config/
│   ├── ai_agent.php
│   └── tripay.php
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── AiProviderSeeder.php
│       ├── BankAccountSeeder.php
│       └── PlanSeeder.php
└── resources/
    └── js/
        ├── Pages/
        │   ├── Dashboard/
        │   │   ├── Index.jsx
        │   │   ├── Billing.jsx
        │   │   └── DomainSettings.jsx
        │   ├── Workspace/
        │   │   └── Builder.jsx          # Split-screen: Chat Kiri + Live Preview & Android Exporter Kanan
        │   └── Admin/
        │       ├── Payments.jsx         # Verifikasi Transfer Bank Manual
        │       └── AiProviders.jsx      # Monitoring Kuota & Rotasi Key AI
```

---

## 3. SKEMA DATABASE LENGKAP (DDL / MIGRATIONS)

Developer wajib mengimplementasikan seluruh tabel berikut beserta penambahan kolom Android Build pada tabel `projects`:

```sql
-- 1. Tabel users
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    plan ENUM('starter', 'pro') DEFAULT 'starter',
    pro_expires_at TIMESTAMP NULL,
    ai_credits BIGINT DEFAULT 50000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Tabel plans (Paket Langganan & Top-Up Kredit)
CREATE TABLE plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) UNIQUE NOT NULL,           -- 'starter-lifetime', 'pro-monthly', 'topup-100k'
    name VARCHAR(100) NOT NULL,
    type ENUM('subscription', 'one_time', 'credit_topup') NOT NULL,
    price BIGINT NOT NULL,                      -- Dalam Rupiah (contoh: 100000)
    ai_credits_bonus BIGINT DEFAULT 0,
    duration_days INT NULL,                     -- NULL jika lifetime/topup, 30 untuk bulanan
    allow_custom_domain BOOLEAN DEFAULT FALSE,
    allow_source_export BOOLEAN DEFAULT FALSE,
    allow_android_build BOOLEAN DEFAULT FALSE,  -- Hak akses fitur APK & AAB
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Tabel ai_providers (Multi-AI Failover Pool)
CREATE TABLE ai_providers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,                  -- 'deepseek', 'gemini', 'openai'
    model_id VARCHAR(100) NOT NULL,             -- 'deepseek-chat', 'gemini-2.5-flash', 'gpt-4o-mini'
    base_url VARCHAR(255) NOT NULL,
    api_key TEXT NOT NULL,                      -- Disimpan terenkripsi menggunakan Laravel Crypt
    priority INT DEFAULT 1,                     -- 1 = Utama, 2 = Cadangan 1, 3 = Cadangan 2
    status ENUM('active', 'exhausted', 'rate_limited', 'down') DEFAULT 'active',
    cooldown_until TIMESTAMP NULL,
    total_tokens_used BIGINT DEFAULT 0,
    last_error TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 4. Tabel projects (Aplikasi Hasil Generate User + Kolom Android Build)
CREATE TABLE projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    subdomain VARCHAR(100) UNIQUE NOT NULL,     -- contoh: 'kasirbudi'
    custom_domain VARCHAR(255) UNIQUE NULL,     -- contoh: 'kasirbudi.com'
    custom_domain_verified BOOLEAN DEFAULT FALSE,
    storage_path VARCHAR(255) NOT NULL,         -- '/var/www/workspaces/kasirbudi'
    status ENUM('building', 'active', 'suspended') DEFAULT 'building',
    -- Kolom Android WebView Exporter
    android_package_name VARCHAR(150) DEFAULT 'com.vibecoder.app',
    android_app_name VARCHAR(100) NULL,
    apk_file_path VARCHAR(255) NULL,
    aab_file_path VARCHAR(255) NULL,
    build_status ENUM('idle', 'building', 'success', 'failed') DEFAULT 'idle',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Tabel project_messages (Histori Chat & Pemotongan Kredit)
CREATE TABLE project_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    role ENUM('user', 'assistant', 'tool') NOT NULL,
    content LONGTEXT NULL,
    tool_calls JSON NULL,
    tool_call_id VARCHAR(100) NULL,
    provider_used VARCHAR(50) NULL,
    tokens_used INT DEFAULT 0,
    credits_deducted INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- 6. Tabel bank_accounts (Daftar Rekening Bank Manual Admin)
CREATE TABLE bank_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(50) NOT NULL,             -- 'BCA', 'Mandiri', 'BRI', 'BNI'
    account_number VARCHAR(50) NOT NULL,
    account_holder VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 7. Tabel transactions (Pembayaran via TriPay & Transfer Bank Manual)
CREATE TABLE transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL, -- 'INV-20261109-XXXX'
    user_id BIGINT UNSIGNED NOT NULL,
    plan_id BIGINT UNSIGNED NOT NULL,
    payment_type ENUM('tripay', 'manual_transfer') NOT NULL,
    payment_channel VARCHAR(50) NOT NULL,       -- 'QRIS', 'BRIVA', 'BCAVA', atau 'MANUAL_BCA'
    tripay_reference VARCHAR(100) NULL,
    bank_account_id BIGINT UNSIGNED NULL,
    base_amount BIGINT NOT NULL,
    unique_code INT DEFAULT 0,                  -- 3 digit kode unik (101-999)
    fee_amount BIGINT DEFAULT 0,
    total_amount BIGINT NOT NULL,
    payment_proof_path VARCHAR(255) NULL,
    status ENUM('unpaid', 'waiting_verification', 'paid', 'expired', 'failed', 'rejected') DEFAULT 'unpaid',
    admin_notes TEXT NULL,
    paid_at TIMESTAMP NULL,
    expired_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT
);
```

---

## 4. SPESIFIKASI TEKNIS BACKEND & LOGIKA BISNIS

### 4.1. Konfigurasi AI Agent (`config/ai_agent.php`)
```php
<?php

return [
    'workspaces_root' => env('WORKSPACES_ROOT_PATH', '/var/www/workspaces'),
    'custom_domains_root' => env('CUSTOM_DOMAINS_ROOT_PATH', '/var/www/custom_domains'),
    'base_domain' => env('APP_PREVIEW_DOMAIN', 'vibecoder.my.id'),

    'system_prompt' => <<<PROMPT
You are an elite Full-Stack AI Web Developer Agent. You build complete, working, modern web applications directly inside the user's isolated workspace.

STRICT ARCHITECTURE RULES:
1. Stack: PHP 8.3+ Native, SQLite3 (PDO), Tailwind CSS (via CDN `<script src="https://cdn.tailwindcss.com"></script>`), Alpine.js (`<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>`).
2. Folder Structure:
   - `public/index.php` (Main UI & Frontend Router)
   - `public/api.php` (Backend JSON API handler)
   - `includes/db.php` (SQLite PDO Connection & Auto-Migration `CREATE TABLE IF NOT EXISTS`)
   - `db/database.sqlite` (SQLite file created automatically)
3. Self-Initializing Database: Always initialize tables and seed sample data inside `includes/db.php` using `CREATE TABLE IF NOT EXISTS` so the app works immediately upon first load.
4. Security: Use PDO prepared statements exclusively. Never use `exec`, `shell_exec`, `system`, or `passthru`.
5. Token Efficiency: Use `patch_file` when modifying existing files. Always run `verify_php_syntax` before completing your turn.
PROMPT,

    'tools_schema' => [
        [
            'name' => 'write_file',
            'description' => 'Create or overwrite a file in the project workspace.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'relative_path' => ['type' => 'string'],
                    'content' => ['type' => 'string'],
                ],
                'required' => ['relative_path', 'content'],
            ],
        ],
        [
            'name' => 'patch_file',
            'description' => 'Replace a specific block of code inside an existing file.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'relative_path' => ['type' => 'string'],
                    'search_block' => ['type' => 'string'],
                    'replace_block' => ['type' => 'string'],
                ],
                'required' => ['relative_path', 'search_block', 'replace_block'],
            ],
        ],
        [
            'name' => 'execute_sqlite',
            'description' => 'Execute a SQL query directly on db/database.sqlite.',
            'input_schema' => [
                'type' => 'object',
                'properties' => ['sql' => ['type' => 'string']],
                'required' => ['sql'],
            ],
        ],
        [
            'name' => 'verify_php_syntax',
            'description' => 'Run PHP syntax linter across all PHP files in the workspace.',
            'input_schema' => ['type' => 'object', 'properties' => (object)[]],
        ],
    ],
];
```

### 4.2. Multi-AI Failover Router (`app/Services/Ai/MultiAiRouterService.php`)
```php
<?php

namespace App\Services\Ai;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class MultiAiRouterService
{
    public function chatWithFailover(array $messages, array $tools = [], string $systemPrompt = ''): array
    {
        $providers = AiProvider::where(function ($q) {
                $q->where('status', 'active')
                  ->orWhere(function ($q2) {
                      $q2->where('status', 'rate_limited')
                         ->where('cooldown_until', '<=', now());
                  });
            })
            ->orderBy('priority', 'asc')
            ->get();

        if ($providers->isEmpty()) {
            throw new Exception("Semua provider AI (DeepSeek, Gemini, OpenAI) sedang kehabisan kuota atau down.");
        }

        $formattedMessages = [];
        if (!empty($systemPrompt)) {
            $formattedMessages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $formattedMessages = array_merge($formattedMessages, $messages);

        foreach ($providers as $provider) {
            try {
                if ($provider->status === 'rate_limited') {
                    $provider->update(['status' => 'active', 'cooldown_until' => null]);
                }

                $payload = [
                    'model' => $provider->model_id,
                    'messages' => $formattedMessages,
                    'temperature' => 0.2,
                ];

                if (!empty($tools)) {
                    $payload['tools'] = $this->formatOpenAiTools($tools);
                    $payload['tool_choice'] = 'auto';
                }

                $response = Http::withToken($provider->decrypted_api_key)
                    ->timeout(75)
                    ->post(rtrim($provider->base_url, '/') . '/chat/completions', $payload);

                if ($response->successful()) {
                    $data = $response->json();
                    $totalTokens = $data['usage']['total_tokens'] ?? 1000;
                    $provider->increment('total_tokens_used', $totalTokens);

                    return [
                        'provider_used' => $provider->name,
                        'model_used'    => $provider->model_id,
                        'message'       => $data['choices'][0]['message'],
                        'finish_reason' => $data['choices'][0]['finish_reason'] ?? 'stop',
                        'usage'         => $data['usage'] ?? ['total_tokens' => $totalTokens],
                    ];
                }

                $this->handleProviderFailure($provider, $response->status(), $response->body());
            } catch (Exception $e) {
                $provider->update([
                    'status' => 'rate_limited',
                    'cooldown_until' => now()->addMinutes(3),
                    'last_error' => $e->getMessage(),
                ]);
            }
        }

        throw new Exception("Seluruh cadangan AI gagal merespons.");
    }

    private function handleProviderFailure(AiProvider $provider, int $status, string $body): void
    {
        $lower = strtolower($body);
        if ($status === 402 || str_contains($lower, 'insufficient_quota') || str_contains($lower, 'insufficient balance')) {
            $provider->update(['status' => 'exhausted', 'last_error' => "SALDO HABIS: " . substr($body, 0, 300)]);
            return;
        }
        $provider->update(['status' => 'rate_limited', 'cooldown_until' => now()->addMinutes(3), 'last_error' => "HTTP {$status}"]);
    }

    private function formatOpenAiTools(array $tools): array
    {
        return array_map(fn($t) => [
            'type' => 'function',
            'function' => [
                'name' => $t['name'],
                'description' => $t['description'],
                'parameters' => $t['input_schema'],
            ],
        ], $tools);
    }
}
```

### 4.3. Modul Android WebView Builder (`app/Services/Hosting/AndroidBuildService.php`)
Service ini mengkompilasi aplikasi web menjadi APK & AAB menggunakan Capacitor & Gradle secara asinkron:

```php
<?php

namespace App\Services\Hosting;

use App\Models\Project;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Exception;

class AndroidBuildService
{
    public function compileAndroidApp(Project $project, string $packageName, string $appName): array
    {
        if ($project->user->plan !== 'pro') {
            throw new Exception("Fitur Build APK & AAB eksklusif untuk member paket Pro.");
        }

        $project->update([
            'build_status' => 'building',
            'android_package_name' => $packageName,
            'android_app_name' => $appName,
        ]);

        $workspaceDir = $project->storage_path;
        $androidAppDir = "{$workspaceDir}/android_build";

        if (File::exists($androidAppDir)) {
            File::deleteDirectory($androidAppDir);
        }
        File::ensureDirectoryExists($androidAppDir);

        $targetUrl = "https://{$project->subdomain}." . config('ai_agent.base_domain');

        $commands = [
            "cd {$androidAppDir} && npm init -y",
            "cd {$androidAppDir} && npm install @capacitor/core @capacitor/cli @capacitor/android",
            "cd {$androidAppDir} && npx cap init \"{$appName}\" \"{$packageName}\" --web-dir public",
        ];

        foreach ($commands as $cmd) {
            $result = Process::run($cmd);
            if (!$result->successful()) {
                $project->update(['build_status' => 'failed']);
                throw new Exception("Gagal inisialisasi Capacitor: " . $result->errorOutput());
            }
        }

        $configJson = json_encode([
            'appId' => $packageName,
            'appName' => $appName,
            'webDir' => 'public',
            'server' => [
                'url' => $targetUrl,
                'cleartext' => true
            ]
        ], JSON_PRETTY_PRINT);

        File::put("{$androidAppDir}/capacitor.config.json", $configJson);

        $buildCommands = [
            "cd {$androidAppDir} && npx cap add android",
            "cd {$androidAppDir}/android && ./gradlew assembleDebug",
            "cd {$androidAppDir}/android && ./gradlew bundleRelease",
        ];

        foreach ($buildCommands as $cmd) {
            $result = Process::run($cmd);
            if (!$result->successful()) {
                $project->update(['build_status' => 'failed']);
                throw new Exception("Gagal Gradle Build: " . $result->errorOutput());
            }
        }

        $outputApkSource = "{$androidAppDir}/android/app/build/outputs/apk/debug/app-debug.apk";
        $outputAabSource = "{$androidAppDir}/android/app/build/outputs/bundle/release/app-release.aab";

        $publicStorageDir = storage_path("app/public/builds/{$project->id}");
        File::ensureDirectoryExists($publicStorageDir);

        $apkFinalPath = "{$publicStorageDir}/app-release.apk";
        $aabFinalPath = "{$publicStorageDir}/app-release.aab";

        if (File::exists($outputApkSource)) File::copy($outputApkSource, $apkFinalPath);
        if (File::exists($outputAabSource)) File::copy($outputAabSource, $aabFinalPath);

        $project->update([
            'build_status' => 'success',
            'apk_file_path' => "builds/{$project->id}/app-release.apk",
            'aab_file_path' => "builds/{$project->id}/app-release.aab",
        ]);

        return [
            'status' => 'success',
            'apk_url' => asset("storage/builds/{$project->id}/app-release.apk"),
            'aab_url' => asset("storage/builds/{$project->id}/app-release.aab"),
        ];
    }
}
```

---

## 5. DAFTAR ENDPOINT & ROUTING (`routes/web.php` & `routes/api.php`)

| Method | URI | Controller & Action | Middleware | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/dashboard` | `ProjectController@index` | `auth` | Daftar project & sisa kredit AI |
| `POST` | `/projects` | `ProjectController@store` | `auth` | Buat project baru + provision subdomain |
| `GET` | `/workspace/{project:subdomain}` | `WorkspaceChatController@show` | `auth` | Halaman Split-Screen Builder + Android Exporter |
| `POST` | `/workspace/{project:subdomain}/chat` | `WorkspaceChatController@sendMessage` | `auth`, `sufficient.credits` | Kirim prompt ke `AiAgentService` |
| `POST` | `/projects/{project}/build-android` | `AndroidAppController@compile` | `auth`, `pro.plan` | Kompilasi APK & AAB dengan Package Name |
| `POST` | `/projects/{project}/custom-domain` | `CustomDomainController@store` | `auth`, `pro.plan` | Verifikasi DNS & pasang symlink Custom Domain |
| `GET` | `/projects/{project}/export` | `ProjectExportController@download` | `auth`, `pro.plan` | Unduh bundel `.zip` cPanel |
| `GET` | `/billing` | `BillingController@index` | `auth` | Halaman pilih paket, TriPay & Transfer Manual |
| `POST` | `/billing/checkout/tripay` | `BillingController@checkoutTripay` | `auth` | Buat transaksi TriPay |
| `POST` | `/billing/checkout/manual` | `BillingController@checkoutManual` | `auth` | Buat invoice Transfer Bank Manual + Kode Unik |
| `POST` | `/api/webhooks/tripay` | `TripayWebhookController@handle` | `api` | Webhook pembayaran otomatis TriPay |
| `GET` | `/api/internal/tls-check` | `CaddyTlsVerifyController@verify` | `api` | Endpoint verifikasi On-Demand SSL Caddy |
| `POST` | `/admin/payments/{tx}/approve` | `ManualPaymentApprovalController@approve` | `auth`, `admin` | Setujui transfer manual & aktifkan paket |

---

## 6. SPRINT PLAN & ACCEPTANCE CRITERIA

* **Sprint 1 (Hari 1–2):** Setup Laravel, Migration Database lengkap (termasuk kolom Android), dan Seeder.
* **Sprint 2 (Hari 3–5):** Multi-AI Failover Engine & Workspace Sandbox Provisioner.
* **Sprint 3 (Hari 6–8):** Frontend Workspace (Chat + Live Preview Iframe).
* **Sprint 4 (Hari 9–11):** Sistem Pembayaran TriPay & Transfer Bank Manual + Admin Panel.
* **Sprint 5 (Hari 12–14):** Modul PRO (Custom Domain, Export cPanel ZIP, dan **Android WebView Builder APK/AAB**).

---

## 7. CHECKLIST SERAH TERIMA PROYEK (UAT)
* [ ] **UAT-01:** Registrasi & kuota awal kredit AI otomatis.
* [ ] **UAT-02:** Pembuatan project langsung mengaktifkan subdomain `*.domainutama.com` dengan SSL valid.
* [ ] **UAT-03:** Chat AI berhasil menghasilkan aplikasi PHP + SQLite yang interaktif.
* [ ] **UAT-04:** Multi-AI Failover berjalan mulus saat provider utama habis saldo.
* [ ] **UAT-05:** Pembayaran TriPay & Transfer Bank Manual berfungsi normal.
* [ ] **UAT-06:** Custom Domain PRO aktif otomatis dengan Caddy TLS.
* [ ] **UAT-07:** Export ZIP cPanel berjalan sempurna tanpa konfigurasi ulang.
* [ ] **UAT-08 (Android Build):** Tombol kompilasi Android berhasil menghasilkan file `.apk` dan `.aab` sesuai *Package Name* yang dimasukkan pengguna.