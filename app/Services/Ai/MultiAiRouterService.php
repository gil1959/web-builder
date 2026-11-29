<?php

namespace App\Services\Ai;

use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use Exception;

class MultiAiRouterService
{
    public function chatWithFailover(array $messages, array $tools = [], string $systemPrompt = '', array $attachments = []): array
    {
        $providers = AiProvider::where(function ($q) {
                $q->where('status', 'active')
                  ->orWhere(function ($q2) {
                      $q2->where('status', 'rate_limited')
                         ->where(function ($q3) {
                             $q3->whereNull('cooldown_until')
                                ->orWhere('cooldown_until', '<=', now());
                         });
                  });
            })
            ->whereNotNull('api_key')
            ->where('api_key', '!=', '')
            ->orderBy('priority', 'asc')
            ->get();

        if ($providers->isEmpty()) {
            throw new Exception("Seluruh provider AI sedang tidak aktif, kehabisan kuota, atau kunci API belum dikonfigurasi di dasbor admin.");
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

                $apiKey = $provider->decrypted_api_key;
                if (!empty($apiKey)) {
                    $models = array_values(array_filter(array_map('trim', explode(',', (string) $provider->model_id))));
                    if (empty($models)) {
                        $models = [$provider->model_id];
                    }

                    $isGemini = str_contains(strtolower($provider->base_url), 'generativelanguage.googleapis.com');

                    // Gunakan hanya model-model yang dikonfigurasi secara eksplisit oleh pengguna
                    $lastResponse = null;
                    $lastException = null;

                    foreach ($models as $currentModel) {
                        try {
                            // 1. Jika Google Gemini, panggil API Asli generateContent dengan x-goog-api-key dan multimodal
                            if ($isGemini) {
                                try {
                                    $nativeEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent?key=" . urlencode($apiKey);
                                    $contents = [];
                                    $sysParts = [];
                                    $msgCount = count($formattedMessages);
                                    foreach ($formattedMessages as $idx => $msg) {
                                        if ($msg['role'] === 'system') {
                                            $sysParts[] = ['text' => $msg['content']];
                                        } else {
                                            $parts = [['text' => $msg['content']]];
                                            // Tambahkan visual multimodal attachment jika ini pesan user terakhir
                                            if ($msg['role'] === 'user' && $idx === ($msgCount - 1) && !empty($attachments)) {
                                                foreach ($attachments as $att) {
                                                    if (!empty($att['base64']) && !empty($att['mime_type']) && str_starts_with($att['mime_type'], 'image/')) {
                                                        $parts[] = [
                                                            'inlineData' => [
                                                                'mimeType' => $att['mime_type'],
                                                                'data' => $att['base64'],
                                                            ],
                                                        ];
                                                    }
                                                }
                                            }

                                            $contents[] = [
                                                'role' => $msg['role'] === 'user' ? 'user' : 'model',
                                                'parts' => $parts,
                                            ];
                                        }
                                    }

                                    // Untuk pembuatan web riil & coding di studio, berikan performa AI penuh tanpa pemangkasan daya nalar (Full Reasoning)
                                    $genConfig = [
                                        'temperature' => 0.2,
                                        'maxOutputTokens' => 16384,
                                    ];

                                    $geminiPayload = [
                                        'contents' => $contents,
                                        'generationConfig' => $genConfig,
                                    ];
                                    if (!empty($sysParts)) {
                                        $geminiPayload['systemInstruction'] = ['parts' => $sysParts];
                                    }
                                    if (!empty($tools)) {
                                        $geminiPayload['tools'] = [
                                            [
                                                'functionDeclarations' => array_map(function ($tool) {
                                                    return [
                                                        'name' => $tool['name'],
                                                        'description' => $tool['description'],
                                                        'parameters' => [
                                                             'type' => 'OBJECT',
                                                             'properties' => array_map(function ($prop) {
                                                                 $pArray = (array) $prop;
                                                                 return [
                                                                     'type' => strtoupper($pArray['type'] ?? 'STRING'),
                                                                     'description' => $pArray['description'] ?? '',
                                                                 ];
                                                             }, (array) ($tool['input_schema']['properties'] ?? [])),
                                                             'required' => $tool['input_schema']['required'] ?? [],
                                                        ],
                                                    ];
                                                }, $tools),
                                            ],
                                        ];
                                    }

                                    $response = Http::withoutVerifying()
                                        ->withHeaders([
                                            'x-goog-api-key' => $apiKey,
                                        ])
                                        ->withOptions([
                                            'force_ip_resolve' => 'v4',
                                            'curl' => [
                                                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                                                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                            ],
                                        ])
                                        ->timeout(180)
                                        ->post($nativeEndpoint, $geminiPayload);

                                    if ($response->successful()) {
                                        $data = $response->json();
                                        $candidate = $data['candidates'][0] ?? null;
                                        if ($candidate) {
                                            $parts = $candidate['content']['parts'] ?? [];
                                            $text = '';
                                            $extractedToolCalls = [];

                                            foreach ($parts as $part) {
                                                if (!empty($part['text'])) {
                                                    $text .= $part['text'];
                                                }
                                                if (!empty($part['functionCall'])) {
                                                    $fnName = $part['functionCall']['name'] ?? '';
                                                    $fnArgs = $part['functionCall']['args'] ?? [];
                                                    $extractedToolCalls[] = [
                                                        'id' => 'call_' . uniqid(),
                                                        'type' => 'function',
                                                        'function' => [
                                                            'name' => $fnName,
                                                            'arguments' => json_encode($fnArgs),
                                                        ],
                                                    ];
                                                }
                                            }

                                            if (!empty($text) || !empty($extractedToolCalls)) {
                                                $totalTokens = $data['usageMetadata']['totalTokenCount'] ?? 1500;
                                                $provider->increment('total_tokens_used', $totalTokens);
                                                $provider->update([
                                                    'status' => 'active',
                                                    'last_checked_at' => now(),
                                                    'last_error' => null,
                                                    'cooldown_until' => null,
                                                ]);

                                                $msgPayload = [
                                                    'role' => 'assistant',
                                                    'content' => !empty($text) ? $text : '',
                                                ];
                                                if (!empty($extractedToolCalls)) {
                                                    $msgPayload['tool_calls'] = $extractedToolCalls;
                                                }

                                                return [
                                                    'provider_used' => $provider->name,
                                                    'model_used'    => $currentModel,
                                                    'message'       => $msgPayload,
                                                    'finish_reason' => !empty($extractedToolCalls) ? 'tool_calls' : 'stop',
                                                    'usage'         => ['total_tokens' => $totalTokens],
                                                ];
                                            }
                                        }
                                    }
                                    $lastResponse = $response;
                                } catch (\Throwable $ne) {
                                    // Native error atau timeout, lanjut coba format OpenAI
                                }
                            }

                            // 2. Endpoint Standar format OpenAI kompatibel
                            $normalizedBase = $this->normalizeBaseUrl($provider->base_url);
                            $openAiPayload = $this->buildOpenAiChatPayload($currentModel, $formattedMessages, $tools);
                            $endpoint = rtrim($normalizedBase, '/') . '/chat/completions';
                            if ($isGemini) {
                                $endpoint .= (str_contains($endpoint, '?') ? '&' : '?') . 'key=' . urlencode($apiKey);
                            }
                            $requestHttp = Http::withoutVerifying()
                                ->withOptions([
                                    'force_ip_resolve' => 'v4',
                                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                                ])
                                ->withToken($apiKey)
                                ->timeout(180);

                            if ($isGemini) {
                                $requestHttp = $requestHttp->withHeaders(['x-goog-api-key' => $apiKey]);
                            }

                            $response = $requestHttp->post($endpoint, $openAiPayload);

                            if ($response->successful()) {
                                $data = $response->json();
                                $totalTokens = $data['usage']['total_tokens'] ?? 1000;
                                $provider->increment('total_tokens_used', $totalTokens);
                                $provider->update([
                                    'status' => 'active',
                                    'last_checked_at' => now(),
                                    'last_error' => null,
                                    'cooldown_until' => null,
                                ]);

                                return [
                                    'provider_used' => $provider->name,
                                    'model_used'    => $currentModel,
                                    'message'       => $data['choices'][0]['message'],
                                    'finish_reason' => $data['choices'][0]['finish_reason'] ?? 'stop',
                                    'usage'         => $data['usage'] ?? ['total_tokens' => $totalTokens],
                                ];
                            }

                            $lastResponse = $response;
                        } catch (\Throwable $modelException) {
                            $lastException = $modelException;
                            // Model gagal atau timeout, jangan hentikan loop! Teruskan ke model failover berikutnya
                            continue;
                        }
                    }

                    // Jika seluruh model dalam provider ini tidak merespons
                    if ($lastResponse) {
                        $this->handleProviderFailure($provider, $lastResponse->status(), $lastResponse->body());
                    } elseif ($lastException) {
                        $provider->update([
                            'status' => 'active',
                            'last_checked_at' => now(),
                            'last_error' => $lastException->getMessage(),
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                $provider->update([
                    'status' => 'active',
                    'last_checked_at' => now(),
                    'last_error' => $e->getMessage(),
                ]);
            }
        }

        throw new Exception("Seluruh cadangan AI gagal merespons.");
    }

    /**
     * Lanjutkan conversation setelah tool execution — kirim function result kembali ke AI
     * agar AI bisa mengambil tindakan berikutnya (misalnya patch_file setelah save_uploaded_image).
     */
    public function chatWithToolResults(
        array $messages,
        array $tools,
        string $systemPrompt,
        array $pendingToolCalls,
        array $toolResults,
        array $attachments = []
    ): array {
        $providers = AiProvider::where(function ($q) {
                $q->where('status', 'active')
                  ->orWhere(function ($q2) {
                      $q2->where('status', 'rate_limited')
                         ->where(function ($q3) {
                             $q3->whereNull('cooldown_until')
                                ->orWhere('cooldown_until', '<=', now());
                         });
                  });
            })
            ->whereNotNull('api_key')
            ->where('api_key', '!=', '')
            ->orderBy('priority', 'asc')
            ->get();

        if ($providers->isEmpty()) {
            throw new Exception("Seluruh provider AI sedang tidak aktif.");
        }

        foreach ($providers as $provider) {
            try {
                $apiKey = $provider->decrypted_api_key;
                if (empty($apiKey)) continue;

                $isGemini = str_contains(strtolower($provider->base_url), 'generativelanguage.googleapis.com');
                $models = array_values(array_filter(array_map('trim', explode(',', (string) $provider->model_id))));
                if (empty($models)) $models = [$provider->model_id];

                foreach ($models as $currentModel) {
                    try {
                        if ($isGemini) {
                            // Bangun ulang contents dengan: system + history + tool_call + tool_result
                            $contents = [];
                            $sysParts = [];

                            foreach ($messages as $msg) {
                                if ($msg['role'] === 'system') {
                                    $sysParts[] = ['text' => $msg['content']];
                                } else {
                                    $contents[] = [
                                        'role' => $msg['role'] === 'user' ? 'user' : 'model',
                                        'parts' => [['text' => $msg['content']]],
                                    ];
                                }
                            }

                            // Tambahkan giliran AI yang panggil tool (function call)
                            $modelParts = [];
                            foreach ($pendingToolCalls as $tc) {
                                $fnName = $tc['function']['name'] ?? '';
                                $fnArgs = is_string($tc['function']['arguments'] ?? '')
                                    ? json_decode($tc['function']['arguments'], true)
                                    : ($tc['function']['arguments'] ?? []);
                                $modelParts[] = ['functionCall' => ['name' => $fnName, 'args' => $fnArgs]];
                            }
                            if (!empty($modelParts)) {
                                $contents[] = ['role' => 'model', 'parts' => $modelParts];
                            }

                            // Tambahkan hasil eksekusi tool (function response)
                            $userToolParts = [];
                            foreach ($toolResults as $tr) {
                                $userToolParts[] = [
                                    'functionResponse' => [
                                        'name' => $tr['tool'],
                                        'response' => [
                                            'name' => $tr['tool'],
                                            'content' => $tr['result'],
                                        ],
                                    ],
                                ];
                            }
                            if (!empty($userToolParts)) {
                                $contents[] = ['role' => 'function', 'parts' => $userToolParts];
                            }

                            $nativeEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent?key=" . urlencode($apiKey);

                            $geminiPayload = [
                                'contents' => $contents,
                                'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 16384],
                            ];
                            if (!empty($sysParts)) {
                                $geminiPayload['systemInstruction'] = ['parts' => $sysParts];
                            }
                            if (!empty($tools)) {
                                $geminiPayload['tools'] = [[
                                    'functionDeclarations' => array_map(function ($tool) {
                                        return [
                                            'name' => $tool['name'],
                                            'description' => $tool['description'],
                                            'parameters' => [
                                                'type' => 'OBJECT',
                                                'properties' => array_map(function ($prop) {
                                                    $pArray = (array) $prop;
                                                    return ['type' => strtoupper($pArray['type'] ?? 'STRING'), 'description' => $pArray['description'] ?? ''];
                                                }, (array) ($tool['input_schema']['properties'] ?? [])),
                                                'required' => $tool['input_schema']['required'] ?? [],
                                            ],
                                        ];
                                    }, $tools),
                                ]];
                            }

                            $response = \Illuminate\Support\Facades\Http::withoutVerifying()
                                ->withHeaders(['x-goog-api-key' => $apiKey])
                                ->withOptions(['force_ip_resolve' => 'v4', 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1]])
                                ->timeout(180)
                                ->post($nativeEndpoint, $geminiPayload);

                            if ($response->successful()) {
                                $data = $response->json();
                                $candidate = $data['candidates'][0] ?? null;
                                if ($candidate) {
                                    $parts = $candidate['content']['parts'] ?? [];
                                    $text = '';
                                    $extractedToolCalls = [];

                                    foreach ($parts as $part) {
                                        if (!empty($part['text'])) $text .= $part['text'];
                                        if (!empty($part['functionCall'])) {
                                            $fnName = $part['functionCall']['name'] ?? '';
                                            $fnArgs = $part['functionCall']['args'] ?? [];
                                            $extractedToolCalls[] = [
                                                'id' => 'call_' . uniqid(),
                                                'type' => 'function',
                                                'function' => ['name' => $fnName, 'arguments' => json_encode($fnArgs)],
                                            ];
                                        }
                                    }

                                    if (!empty($text) || !empty($extractedToolCalls)) {
                                        $totalTokens = $data['usageMetadata']['totalTokenCount'] ?? 500;
                                        $provider->increment('total_tokens_used', $totalTokens);
                                        $msgPayload = ['role' => 'assistant', 'content' => $text ?: ''];
                                        if (!empty($extractedToolCalls)) $msgPayload['tool_calls'] = $extractedToolCalls;
                                        return [
                                            'provider_used' => $provider->name,
                                            'model_used' => $currentModel,
                                            'message' => $msgPayload,
                                            'finish_reason' => !empty($extractedToolCalls) ? 'tool_calls' : 'stop',
                                            'usage' => ['total_tokens' => $totalTokens],
                                        ];
                                    }
                                }
                            }
                        }

                        // Fallback ke endpoint format OpenAI kompatibel untuk tool results
                        $openaiMessages = $messages;
                        $openaiMessages[] = [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => $pendingToolCalls,
                        ];
                        foreach ($toolResults as $tr) {
                            $openaiMessages[] = [
                                'role' => 'tool',
                                'tool_call_id' => $tr['call_id'] ?? ('call_' . uniqid()),
                                'content' => is_string($tr['result']) ? $tr['result'] : json_encode($tr['result']),
                            ];
                        }

                        $normalizedBase = $this->normalizeBaseUrl($provider->base_url);
                        $payload = $this->buildOpenAiChatPayload($currentModel, $openaiMessages, $tools);

                        $endpoint = rtrim($normalizedBase, '/') . '/chat/completions';
                        if ($isGemini) {
                            $endpoint .= (str_contains($endpoint, '?') ? '&' : '?') . 'key=' . urlencode($apiKey);
                        }

                        $requestHttp = \Illuminate\Support\Facades\Http::withoutVerifying()
                            ->withOptions(['force_ip_resolve' => 'v4', 'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                            ->withToken($apiKey)
                            ->timeout(180);

                        if ($isGemini) {
                            $requestHttp = $requestHttp->withHeaders(['x-goog-api-key' => $apiKey]);
                        }

                        $response = $requestHttp->post($endpoint, $payload);
                        if ($response->successful()) {
                            $data = $response->json();
                            $choice = $data['choices'][0] ?? null;
                            if ($choice) {
                                $totalTokens = $data['usage']['total_tokens'] ?? 500;
                                $provider->increment('total_tokens_used', $totalTokens);
                                return [
                                    'provider_used' => $provider->name,
                                    'model_used' => $currentModel,
                                    'message' => $choice['message'],
                                    'finish_reason' => $choice['finish_reason'] ?? 'stop',
                                    'usage' => $data['usage'] ?? ['total_tokens' => $totalTokens],
                                ];
                            }
                        }
                    } catch (\Throwable $e) {
                        continue;
                    }
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        throw new Exception("Seluruh cadangan AI gagal merespons pada tool result round.");
    }

    private function handleProviderFailure(AiProvider $provider, int $status, string $body): void
    {
        $lower = strtolower($body);
        if ($status === 401 || $status === 403) {
            $provider->update([
                'status' => 'down',
                'last_error' => "Kunci API tidak valid atau akses ditolak (HTTP {$status})",
                'last_checked_at' => now(),
            ]);
            return;
        }

        if ($status === 402 || str_contains($lower, 'insufficient_quota') || str_contains($lower, 'insufficient balance')) {
            $provider->update([
                'status' => 'exhausted',
                'last_error' => "Saldo atau kuota API telah habis: " . substr($body, 0, 200),
                'last_checked_at' => now(),
            ]);
            return;
        }

        // Untuk 503 (Server Beban Tinggi) atau 429 (Rate Limit): jangan blokir hingga bermenit-menit!
        $provider->update([
            'status' => 'rate_limited',
            'cooldown_until' => now()->addSeconds(10), // Hanya jeda singkat 10 detik
            'last_error' => "HTTP {$status}: " . substr($body, 0, 150),
            'last_checked_at' => now(),
        ]);
    }

    private function normalizeBaseUrl(string $baseUrl): string
    {
        $clean = rtrim(trim($baseUrl), '/');
        if ($clean === '') {
            return $clean;
        }
        $lower = strtolower($clean);
        if (
            !preg_match('#/v\d+(beta)?(/openai)?$#i', $clean)
            && (
                str_contains($lower, 'api.openai.com')
                || str_contains($lower, 'api.deepseek.com')
                || str_contains($lower, 'api.anthropic.com')
                || str_contains($lower, 'api.x.ai')
                || str_contains($lower, 'api.mistral.ai')
            )
        ) {
            return $clean . '/v1';
        }
        return $clean;
    }

    private function buildOpenAiChatPayload(string $model, array $messages, array $tools = []): array
    {
        $lower = strtolower($model);
        $isNewOrReasoning = str_starts_with($lower, 'gpt-6')
            || str_starts_with($lower, 'gpt-5')
            || str_starts_with($lower, 'o1')
            || str_starts_with($lower, 'o3')
            || str_starts_with($lower, 'o4')
            || str_contains($lower, 'codex');

        $payload = [
            'model' => $model,
            'messages' => $messages,
        ];

        if ($isNewOrReasoning) {
            $payload['max_completion_tokens'] = 16384;
        } else {
            $payload['temperature'] = 0.2;
            $payload['max_tokens'] = 8192;
        }

        if (!empty($tools)) {
            $payload['tools'] = $this->formatOpenAiTools($tools);
            $payload['tool_choice'] = 'auto';
        }

        return $payload;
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

