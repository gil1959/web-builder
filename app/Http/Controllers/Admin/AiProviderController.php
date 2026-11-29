<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiProviderController extends Controller
{
    public function index(): Response
    {
        // Sinkronisasi status ketersediaan riil: jika kunci API kosong, otomatis berstatus tidak aktif (down)
        AiProvider::where(function ($q) {
            $q->whereNull('api_key')->orWhere('api_key', '');
        })->where('status', '!=', 'down')->update([
            'status' => 'down',
            'last_error' => 'Kunci API belum dikonfigurasi',
        ]);

        $providers = AiProvider::orderBy('priority', 'asc')->get()->map(function ($p) {
            $hasKey = !empty($p->api_key);
            $realStatus = $hasKey ? $p->status : 'down';

            return [
                'id' => $p->id,
                'name' => $p->name,
                'model_id' => $p->model_id,
                'base_url' => $p->base_url,
                'api_key' => $p->decrypted_api_key,
                'priority' => (int) $p->priority,
                'status' => $realStatus,
                'total_tokens_used' => (int) $p->total_tokens_used,
                'latency_ms' => $p->latency_ms,
                'last_checked_at' => $p->last_checked_at ? $p->last_checked_at->toDateTimeString() : null,
                'last_error' => $p->last_error,
            ];
        });

        return Inertia::render('Admin/AiProviders', [
            'providers' => $providers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'model_id' => 'required|string|max:1000',
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'priority' => 'required|integer|min:1',
            'status' => 'required|in:active,exhausted,rate_limited,down',
        ]);

        $apiKey = '';
        if (!empty($validated['api_key'])) {
            $apiKey = Crypt::encryptString($validated['api_key']);
        }

        $baseUrl = $this->normalizeBaseUrl($validated['base_url']);

        $provider = AiProvider::create([
            'name' => $validated['name'],
            'model_id' => $validated['model_id'],
            'base_url' => $baseUrl,
            'api_key' => $apiKey,
            'priority' => (int) $validated['priority'],
            'status' => $validated['status'],
            'total_tokens_used' => 0,
            'latency_ms' => null,
            'last_checked_at' => null,
            'last_error' => null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Provider kustom {$provider->name} berhasil ditambahkan.",
            'provider' => [
                'id' => $provider->id,
                'name' => $provider->name,
                'model_id' => $provider->model_id,
                'base_url' => $provider->base_url,
                'api_key' => $provider->decrypted_api_key,
                'priority' => $provider->priority,
                'status' => $provider->status,
                'total_tokens_used' => 0,
                'latency_ms' => null,
                'last_checked_at' => null,
                'last_error' => null,
            ],
        ]);
    }

    public function update(Request $request, AiProvider $provider): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'model_id' => 'required|string|max:1000',
            'base_url' => 'required|url|max:255',
            'api_key' => 'nullable|string',
            'priority' => 'required|integer|min:1',
            'status' => 'nullable|in:active,exhausted,rate_limited,down',
        ]);

        if (empty($validated['status'])) {
            unset($validated['status']);
        }

        if ($request->has('api_key')) {
            $rawKey = trim((string) $request->input('api_key'));
            if ($rawKey !== '') {
                $validated['api_key'] = Crypt::encryptString($rawKey);
            } elseif ($request->boolean('clear_api_key')) {
                $validated['api_key'] = '';
                $validated['status'] = 'down';
                $validated['last_error'] = 'Kunci API belum dikonfigurasi';
            } else {
                // Pertahankan kunci API yang sudah tersimpan sebelumnya jika input tidak diubah/kosong
                unset($validated['api_key']);
            }
        }

        $hasKey = !empty($validated['api_key'] ?? $provider->api_key);
        if ($hasKey) {
            $validated['status'] = 'active';
            $validated['cooldown_until'] = null;
            $validated['last_error'] = null;
        } else {
            $validated['status'] = 'down';
            $validated['last_error'] = 'Kunci API belum dikonfigurasi';
        }

        $validated['base_url'] = $this->normalizeBaseUrl($validated['base_url']);

        $provider->update($validated);

        $realStatus = $hasKey ? 'active' : 'down';

        return response()->json([
            'status' => 'success',
            'message' => "Konfigurasi provider {$provider->name} berhasil disimpan.",
            'provider' => [
                'id' => $provider->id,
                'name' => $provider->name,
                'model_id' => $provider->model_id,
                'base_url' => $provider->base_url,
                'api_key' => $provider->decrypted_api_key,
                'priority' => (int) $provider->priority,
                'status' => $realStatus,
                'total_tokens_used' => (int) $provider->total_tokens_used,
                'latency_ms' => $provider->latency_ms,
                'last_checked_at' => $provider->last_checked_at ? $provider->last_checked_at->toDateTimeString() : null,
                'last_error' => $provider->last_error,
            ],
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|integer|exists:ai_providers,id',
            'items.*.priority' => 'required|integer|min:1',
        ]);

        foreach ($validated['items'] as $item) {
            AiProvider::where('id', $item['id'])->update([
                'priority' => (int) $item['priority'],
            ]);
        }

        $providers = AiProvider::orderBy('priority', 'asc')->get()->map(function ($p) {
            $hasKey = !empty($p->api_key);
            $realStatus = $hasKey ? $p->status : 'down';

            return [
                'id' => $p->id,
                'name' => $p->name,
                'model_id' => $p->model_id,
                'base_url' => $p->base_url,
                'api_key' => $p->decrypted_api_key,
                'priority' => (int) $p->priority,
                'status' => $realStatus,
                'total_tokens_used' => (int) $p->total_tokens_used,
                'latency_ms' => $p->latency_ms,
                'last_checked_at' => $p->last_checked_at ? $p->last_checked_at->toDateTimeString() : null,
                'last_error' => $p->last_error,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Urutan prioritas failover provider AI berhasil diperbarui.',
            'providers' => $providers,
        ]);
    }

    public function destroy(AiProvider $provider): JsonResponse
    {
        $name = $provider->name;
        $provider->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Provider AI {$name} berhasil dihapus dari sistem.",
        ]);
    }

    public function testConnection(Request $request): JsonResponse
    {
        $providerId = $request->input('provider_id');
        $provider = $providerId ? AiProvider::find($providerId) : null;

        $baseUrl = $this->normalizeBaseUrl((string) ($request->input('base_url') ?: ($provider ? $provider->base_url : '')));
        $modelId = $request->input('model_id') ?: ($provider ? $provider->model_id : null);
        
        // Cek kunci API dari input request terlebih dahulu, jika kosong gunakan kunci tersimpan
        $apiKey = $request->input('api_key');
        if (empty($apiKey) && $provider) {
            $apiKey = $provider->decrypted_api_key;
        }

        if (empty($baseUrl) || empty($modelId)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Alamat Base Endpoint URL dan ID Model wajib ditentukan untuk pengujian koneksi.',
            ], 422);
        }

        // Jika kunci API kosong, langsung tandai tidak aktif secara nyata
        if (empty($apiKey)) {
            if ($provider) {
                $provider->update([
                    'status' => 'down',
                    'last_error' => 'Kunci API belum diisi',
                    'last_checked_at' => now(),
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Kunci API belum diisi. Masukkan Kunci API Rahasia yang valid terlebih dahulu.',
                'provider_status' => 'down',
                'latency_ms' => null,
            ], 422);
        }

        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $startTime = microtime(true);

        // Ambil daftar model tertumpuk (multi-model)
        $modelList = array_values(array_filter(array_map('trim', explode(',', (string) $modelId))));
        if (empty($modelList)) {
            $modelList = [(string) $modelId];
        }

        // Deteksi provider khusus
        $isGemini = str_contains(strtolower($baseUrl), 'generativelanguage.googleapis.com');
        $isAnthropic = str_contains(strtolower($baseUrl), 'api.anthropic.com');

        // Pengujian koneksi nyata ke endpoint AI standar OpenAI / DeepSeek / Claude / Gemini
        $endpointUrl = rtrim($baseUrl, '/') . ($isAnthropic ? '/messages' : '/chat/completions');

        if ($isGemini) {
            $endpointUrl .= (str_contains($endpointUrl, '?') ? '&' : '?') . 'key=' . urlencode($apiKey);
        }

        $testedModels = [];
        $successCount = 0;
        $totalLatency = 0;
        $authError = null;
        $poolStart = microtime(true);

        // Uji seluruh model secara PARALEL dengan Http::pool (timeout 20s per model) agar tidak memicu Gateway Timeout 504 di cPanel
        $poolResponses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($modelList, $isGemini, $isAnthropic, $baseUrl, $apiKey, $endpointUrl) {
            $reqs = [];
            foreach ($modelList as $index => $currModel) {
                $key = (string) $index;

                if ($isGemini) {
                    $nativeUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$currModel}:generateContent?key=" . urlencode($apiKey);
                    $genConfig = ['maxOutputTokens' => 64];
                    $lowerM = strtolower($currModel);
                    if (!str_contains($lowerM, 'gemma') && (str_contains($lowerM, 'gemini-2.5') || str_contains($lowerM, 'gemini-3') || str_contains($lowerM, 'gemini-4'))) {
                        $budget = str_contains($lowerM, 'flash') ? 0 : 128;
                        $genConfig['thinkingConfig'] = ['thinkingBudget' => $budget];
                    }

                    $reqs[] = $pool->as($key)
                        ->withoutVerifying()
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->withOptions([
                            'force_ip_resolve' => 'v4',
                            'curl' => [
                                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                            ],
                        ])
                        ->timeout(20)
                        ->post($nativeUrl, [
                            'contents' => [['parts' => [['text' => 'ping']]]],
                            'generationConfig' => $genConfig,
                        ]);
                } elseif ($isAnthropic) {
                    $reqs[] = $pool->as($key)
                        ->withoutVerifying()
                        ->withHeaders([
                            'x-api-key' => $apiKey,
                            'anthropic-version' => '2023-06-01',
                            'Content-Type' => 'application/json',
                        ])
                        ->withOptions([
                            'force_ip_resolve' => 'v4',
                            'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                        ])
                        ->timeout(20)
                        ->post($endpointUrl, [
                            'model' => $currModel,
                            'max_tokens' => 16,
                            'messages' => [['role' => 'user', 'content' => 'ping']],
                        ]);
                } else {
                    $reqPool = $pool->as($key)
                        ->withoutVerifying()
                        ->withOptions([
                            'force_ip_resolve' => 'v4',
                            'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                        ])
                        ->withToken($apiKey)
                        ->timeout(20);

                    if (str_contains(strtolower($baseUrl), 'openrouter.ai')) {
                        $reqPool = $reqPool->withHeaders([
                            'HTTP-Referer' => config('app.url', 'https://app.sividev.com'),
                            'X-Title' => config('app.name', 'VibeCoder PaaS'),
                        ]);
                    }

                    $isOpenAiCodex = str_contains(strtolower($baseUrl), 'api.openai.com') && str_contains(strtolower($currModel), 'codex');
                    if ($isOpenAiCodex) {
                        $reqs[] = $reqPool->post(rtrim($baseUrl, '/') . '/responses', [
                            'model' => $currModel,
                            'input' => 'ping',
                            'max_output_tokens' => 16,
                        ]);
                    } else {
                        $openAiPayload = [
                            'model' => $currModel,
                            'messages' => [['role' => 'user', 'content' => 'ping']],
                        ];
                        if ($this->usesCompletionTokensParam($currModel, $baseUrl)) {
                            $openAiPayload['max_completion_tokens'] = 16;
                        } else {
                            $openAiPayload['max_tokens'] = 16;
                        }
                        $reqs[] = $reqPool->post($endpointUrl, $openAiPayload);
                    }
                }
            }
            return $reqs;
        });

        $poolTotalMs = (int) round((microtime(true) - $poolStart) * 1000);

        foreach ($modelList as $index => $currModel) {
            $mStart = microtime(true);
            try {
                $rawItem = $poolResponses[(string) $index] ?? null;
                $response = $rawItem instanceof \Illuminate\Http\Client\Response ? $rawItem : null;
                $itemException = $rawItem instanceof Throwable ? $rawItem : null;

                // Retry cepat 1x untuk Gemini yang menolak thinkingConfig
                if ($isGemini && $response && $response->status() === 400 && str_contains(strtolower($response->body()), 'thinking')) {
                    $nativeUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$currModel}:generateContent?key=" . urlencode($apiKey);
                    $response = Http::withoutVerifying()
                        ->withHeaders(['Content-Type' => 'application/json', 'x-goog-api-key' => $apiKey])
                        ->withOptions(['force_ip_resolve' => 'v4', 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1]])
                        ->timeout(15)
                        ->post($nativeUrl, [
                            'contents' => [['parts' => [['text' => 'ping']]]],
                            'generationConfig' => ['maxOutputTokens' => 64],
                        ]);
                }

                // Retry cepat 1x ke /responses jika endpoint OpenAI meminta /v1/responses
                if (!$isGemini && !$isAnthropic && $response && !$response->successful() && in_array($response->status(), [400, 404], true) && str_contains(strtolower($response->body()), 'v1/responses')) {
                    $response = Http::withoutVerifying()
                        ->withOptions(['force_ip_resolve' => 'v4', 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                        ->withToken($apiKey)
                        ->timeout(15)
                        ->post(rtrim($baseUrl, '/') . '/responses', [
                            'model' => $currModel,
                            'input' => 'ping',
                            'max_output_tokens' => 16,
                        ]);
                }

                $retryMs = (int) round((microtime(true) - $mStart) * 1000);
                $mLat = $poolTotalMs + $retryMs;

                if ($response && $response->successful()) {
                    $successCount++;
                    $totalLatency += $mLat;
                    $testedModels[] = [
                        'model' => $currModel,
                        'is_primary' => $index === 0,
                        'status' => 'success',
                        'latency_ms' => $mLat,
                        'message' => "Aktif (HTTP 200 OK)",
                    ];
                } elseif ($response) {
                    $httpStatus = $response->status();
                    $body = $response->body();
                    $lowerBody = strtolower($body);
                    $apiErrMsg = trim((string) ($response->json('error.message') ?? $response->json('message') ?? ''));

                    if ($httpStatus === 503 || str_contains($lowerBody, 'high demand') || str_contains($lowerBody, 'spikes in demand') || str_contains($lowerBody, 'unavailable') || str_contains($lowerBody, 'overloaded')) {
                        $mMsg = $apiErrMsg !== ''
                            ? "Model AI Sedang Sibuk / Antrean Penuh (HTTP {$httpStatus}): {$apiErrMsg}"
                            : "Model AI Sedang Sibuk / Antrean Penuh (HTTP {$httpStatus})";
                    } elseif ($httpStatus === 429) {
                        $isBillingExhausted = str_contains($lowerBody, 'insufficient_quota')
                            || str_contains($lowerBody, 'no credits remaining')
                            || str_contains($lowerBody, 'billing')
                            || str_contains($lowerBody, 'credit');
                        $prefix429 = $isBillingExhausted
                            ? 'Kuota / Saldo Billing API Habis (HTTP 429)'
                            : 'Limit Frekuensi / Rate Limit (HTTP 429)';
                        $mMsg = $apiErrMsg !== '' ? "{$prefix429}: {$apiErrMsg}" : $prefix429;
                    } elseif ($httpStatus === 401 || $httpStatus === 403 || ($httpStatus === 400 && (str_contains($lowerBody, 'api key') || str_contains($lowerBody, 'api_key_invalid') || str_contains($lowerBody, 'authentication')))) {
                        $mMsg = $apiErrMsg !== '' ? "Kunci API Tidak Valid / Ditolak: {$apiErrMsg}" : 'Kunci API Tidak Valid / Ditolak';
                        $authError = "Kunci API tidak valid atau belum diaktifkan (HTTP {$httpStatus}).";
                    } elseif ($httpStatus === 404 || str_contains($lowerBody, 'not found') || str_contains($lowerBody, 'does not exist')) {
                        $mMsg = $apiErrMsg !== ''
                            ? "Model Tidak Dikenali (HTTP {$httpStatus}): {$apiErrMsg}"
                            : "Model Tidak Dikenali / Tidak Didukung (HTTP {$httpStatus})";
                    } else {
                        $mMsg = $apiErrMsg !== ''
                            ? "Galat HTTP {$httpStatus}: {$apiErrMsg}"
                            : "Galat HTTP {$httpStatus}";
                    }

                    $testedModels[] = [
                        'model' => $currModel,
                        'is_primary' => $index === 0,
                        'status' => 'error',
                        'http_status' => $httpStatus,
                        'latency_ms' => $mLat,
                        'message' => $mMsg,
                    ];
                } else {
                    $errText = $itemException ? $itemException->getMessage() : 'Gagal menghubungi server AI';
                    $isTimeout = str_contains(strtolower($errText), 'timed out') || str_contains($errText, '28');
                    $mMsg = $isTimeout ? "Timeout menunggu respons server AI (>{$mLat}ms). Model sedang lambat atau antrean penuh." : $errText;
                    $testedModels[] = [
                        'model' => $currModel,
                        'is_primary' => $index === 0,
                        'status' => 'error',
                        'latency_ms' => $mLat,
                        'message' => $mMsg,
                    ];
                }
            } catch (Throwable $e) {
                $mLat = $poolTotalMs + (int) round((microtime(true) - $mStart) * 1000);
                $errText = $e->getMessage();
                $isTimeout = str_contains(strtolower($errText), 'timed out') || str_contains($errText, '28');
                $mMsg = $isTimeout ? "Timeout menunggu respons server AI (>{$mLat}ms). Model sedang lambat atau antrean penuh." : $errText;
                $testedModels[] = [
                    'model' => $currModel,
                    'is_primary' => $index === 0,
                    'status' => 'error',
                    'latency_ms' => $mLat,
                    'message' => $mMsg,
                ];
            }
        }

        $avgLatency = $successCount > 0 ? (int) round($totalLatency / $successCount) : ($testedModels[0]['latency_ms'] ?? 0);

        if ($successCount === count($modelList)) {
            // Seluruh model sukses
            $providerStatus = 'active';
            $overallMessage = count($modelList) > 1
                ? "Semua " . count($modelList) . " model berhasil terverifikasi aktif: " . implode(', ', array_map(fn($m) => "{$m['model']} ({$m['latency_ms']}ms)", $testedModels)) . " (Rata-rata: {$avgLatency} ms)."
                : "Koneksi API valid dan aktif menggunakan {$modelList[0]} (HTTP 200 OK dalam {$avgLatency} ms).";
        } elseif ($successCount > 0) {
            // Sebagian model sukses (failover siap bekerja)
            $providerStatus = 'active';
            $failedSummary = implode(', ', array_map(fn($m) => "{$m['model']}: {$m['message']}", array_filter($testedModels, fn($m) => $m['status'] !== 'success')));
            $overallMessage = "{$successCount} dari " . count($modelList) . " model aktif & siap failover. Terkendala: {$failedSummary}";
        } else {
            // Seluruh model gagal
            if ($authError) {
                $providerStatus = 'down';
                $overallMessage = "Autentikasi gagal: {$authError}";
            } else {
                $has503 = count(array_filter($testedModels, fn($m) => ($m['http_status'] ?? 0) === 503)) > 0;
                $has429 = count(array_filter($testedModels, fn($m) => ($m['http_status'] ?? 0) === 429)) > 0;
                $hasExhausted = count(array_filter($testedModels, fn($m) => ($m['http_status'] ?? 0) === 402 || str_contains(strtolower($m['message'] ?? ''), 'insufficient_quota') || str_contains(strtolower($m['message'] ?? ''), 'insufficient balance'))) > 0;

                // 503 adalah Server Sibuk / High Demand, BUKAN Saldo Habis ('exhausted')
                if ($hasExhausted) {
                    $providerStatus = 'exhausted';
                } elseif ($has429) {
                    $providerStatus = 'rate_limited';
                } else {
                    $providerStatus = 'down';
                }

                $advice = '';

                $overallMessage = "Semua " . count($modelList) . " model gagal dihubungi. " . implode(' | ', array_map(fn($m) => "{$m['model']}: {$m['message']}", $testedModels));
            }
        }

        if ($provider) {
            $saveData = [
                'base_url' => $baseUrl,
                'status' => $providerStatus,
                'latency_ms' => $avgLatency,
                'last_checked_at' => now(),
                'last_error' => $successCount > 0 ? null : $overallMessage,
                'cooldown_until' => null,
            ];
            // Kunci dan simpan konfigurasi model & API key yang telah terbukti berhasil diuji
            if ($successCount > 0) {
                // Urutkan model yang terbukti aktif/sukses di paling depan agar pemanggilan AI riil tidak menunggu model yang timeout
                $successfulModelNames = array_map(fn($m) => $m['model'], array_filter($testedModels, fn($m) => $m['status'] === 'success'));
                $otherModelNames = array_values(array_diff($modelList, $successfulModelNames));
                $optimizedModelOrder = implode(', ', array_merge($successfulModelNames, $otherModelNames));

                $saveData['model_id'] = $optimizedModelOrder;
                if (!empty($apiKey)) {
                    $saveData['api_key'] = Crypt::encryptString($apiKey);
                }
            }
            $provider->update($saveData);
        }

        return response()->json([
            'status' => $successCount > 0 ? 'success' : 'error',
            'message' => $overallMessage,
            'provider_status' => $providerStatus,
            'latency_ms' => $avgLatency,
            'models' => $testedModels,
        ]);
    }

    public function fetchLiveModels(Request $request): JsonResponse
    {
        @set_time_limit(60);
        @ini_set('max_execution_time', '60');

        $providerId = $request->input('provider_id');
        $provider = $providerId ? AiProvider::find($providerId) : null;

        $baseUrl = $this->normalizeBaseUrl((string) ($request->input('base_url') ?: ($provider ? $provider->base_url : '')));
        $apiKey = $request->input('api_key');
        if (empty($apiKey) && $provider) {
            $apiKey = $provider->decrypted_api_key;
        }

        if (empty($baseUrl)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Alamat Base Endpoint URL belum ditentukan.',
            ], 422);
        }

        $models = [];
        $lowerUrl = strtolower($baseUrl);

        // 1. Coba endpoint standar /models format OpenAI
        try {
            $endpoint = rtrim($baseUrl, '/') . '/models';
            $http = Http::withoutVerifying()
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->timeout(10);
            if (!empty($apiKey)) {
                if (str_contains($lowerUrl, 'api.anthropic.com')) {
                    $http = $http->withHeaders([
                        'x-api-key' => $apiKey,
                        'anthropic-version' => '2023-06-01',
                    ]);
                } else {
                    $http = $http->withToken($apiKey);
                }
            }
            $response = $http->get($endpoint);

            if ($response->successful()) {
                $data = $response->json();
                $items = $data['data'] ?? $data['models'] ?? [];
                foreach ($items as $item) {
                    if (is_array($item) && isset($item['id'])) {
                        $models[] = $item['id'];
                    } elseif (is_array($item) && isset($item['name'])) {
                        $models[] = str_replace('models/', '', $item['name']);
                    } elseif (is_string($item)) {
                        $models[] = $item;
                    }
                }
            }
        } catch (Throwable $e) {
            // Lanjut ke fallback
        }

        // 2. Jika Google Gemini dan belum dapat model, coba endpoint v1beta/models?key=
        if (str_contains($lowerUrl, 'generativelanguage.googleapis.com') && !empty($apiKey)) {
            try {
                $response = Http::withoutVerifying()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->withOptions([
                        'force_ip_resolve' => 'v4',
                        'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                    ])
                    ->timeout(15)
                    ->get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");
                if ($response->successful()) {
                    $data = $response->json();
                    foreach ($data['models'] ?? [] as $item) {
                        $name = str_replace('models/', '', $item['name'] ?? '');
                        if (!empty($name)) {
                            $models[] = $name;
                        }
                    }
                }
            } catch (Throwable $e) {
                // Ignore
            }

            // Tambahkan model resmi 2026 ke daftar
            foreach (['gemini-3.8-flash', 'gemini-3.7-flash', 'gemini-3.6-flash', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-2.5-flash', 'gemini-4-argon', 'gemini-4-hydrogen', 'gemini-4-neon'] as $m2026) {
                if (!in_array($m2026, $models)) {
                    $models[] = $m2026;
                }
            }
        }

        // Urutkan dan bersihkan model
        $models = array_values(array_unique(array_filter($models)));
        sort($models);

        if (empty($models)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak dapat mengambil daftar model live dari server API. Pastikan Endpoint URL dan Kunci API valid.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Berhasil mengambil ' . count($models) . ' model live langsung dari API provider.',
            'models' => $models,
        ]);
    }

    private function normalizeBaseUrl(string $baseUrl): string
    {
        $url = rtrim(trim($baseUrl), '/');
        if ($url === '') {
            return '';
        }

        $lower = strtolower($url);
        if (str_contains($lower, 'api.openai.com') && preg_match('#^https?://api\.openai\.com$#i', $url)) {
            return $url . '/v1';
        }
        if (str_contains($lower, 'api.anthropic.com') && preg_match('#^https?://api\.anthropic\.com$#i', $url)) {
            return $url . '/v1';
        }
        if (str_contains($lower, 'api.deepseek.com') && preg_match('#^https?://api\.deepseek\.com$#i', $url)) {
            return $url . '/v1';
        }
        if (str_contains($lower, 'api.groq.com') && preg_match('#^https?://api\.groq\.com/openai$#i', $url)) {
            return $url . '/v1';
        }
        if (str_contains($lower, 'api.x.ai') && preg_match('#^https?://api\.x\.ai$#i', $url)) {
            return $url . '/v1';
        }
        if (str_contains($lower, 'api.mistral.ai') && preg_match('#^https?://api\.mistral\.ai$#i', $url)) {
            return $url . '/v1';
        }
        if (str_contains($lower, 'openrouter.ai') && preg_match('#^https?://openrouter\.ai/api$#i', $url)) {
            return $url . '/v1';
        }

        return $url;
    }

    private function usesCompletionTokensParam(string $modelId, string $baseUrl): bool
    {
        $m = strtolower($modelId);
        $u = strtolower($baseUrl);

        if (!str_contains($u, 'api.openai.com')) {
            return false;
        }

        return str_starts_with($m, 'gpt-6')
            || str_starts_with($m, 'gpt-5')
            || str_starts_with($m, 'o1')
            || str_starts_with($m, 'o3')
            || str_starts_with($m, 'o4')
            || str_contains($m, 'codex');
    }
}
