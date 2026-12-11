<?php

namespace App\Services\Ai;

use App\Models\AiProvider;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class MultiAiRouterService
{
    public const CANCELLED_EXCEPTION_MESSAGE = 'GENERATION_CANCELLED_BY_USER';

    public function chatWithFailover(
        array $messages,
        array $tools = [],
        string $systemPrompt = '',
        array $attachments = [],
        array $excludedModels = [],
        ?callable $onHeartbeat = null
    ): array {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $providers = $this->getOrderedCandidateProviders();

        if ($providers->isEmpty()) {
            throw new Exception('Layanan AI sedang tidak tersedia untuk sementara waktu. Silakan coba kembali beberapa saat lagi.');
        }

        $formattedMessages = [];
        if (!empty($systemPrompt)) {
            $formattedMessages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $formattedMessages = array_merge($formattedMessages, $messages);

        $attemptErrors = [];

        foreach ($providers as $provider) {
            try {
                if ($provider->status === 'rate_limited') {
                    $provider->update(['status' => 'active', 'cooldown_until' => null]);
                }

                $apiKey = $provider->decrypted_api_key;
                if (empty($apiKey)) {
                    $attemptErrors[] = [
                        'provider' => $provider->name,
                        'model' => (string) $provider->model_id,
                        'status' => 401,
                        'message' => 'Kunci API kosong.',
                    ];
                    continue;
                }

                $models = array_values(array_filter(array_map('trim', explode(',', (string) $provider->model_id))));
                if (empty($models)) {
                    $models = [(string) $provider->model_id];
                }

                $isGemini = str_contains(strtolower((string) $provider->base_url), 'generativelanguage.googleapis.com');
                $isAnthropic = str_contains(strtolower((string) $provider->base_url), 'api.anthropic.com');
                $lastResponse = null;
                $lastException = null;
                $handledFailure = false;

                foreach ($models as $currentModel) {
                    $this->throwIfCancelled($onHeartbeat);
                    if ($this->isModelExcluded($provider->id, $currentModel, $excludedModels)) {
                        continue;
                    }

                    try {
                        // 1. Anthropic Claude Native API (/v1/messages)
                        if ($isAnthropic) {
                            $anthropicResult = $this->callAnthropicNative(
                                $provider,
                                $apiKey,
                                $currentModel,
                                $formattedMessages,
                                $tools,
                                $attachments,
                                [],
                                [],
                                $onHeartbeat
                            );

                            if ($anthropicResult['ok']) {
                                return $anthropicResult['result'];
                            }

                            $lastResponse = $anthropicResult['response'] ?? null;
                            $lastException = $anthropicResult['exception'] ?? null;

                            if ($lastResponse) {
                                $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $lastResponse);
                                if ($this->isAccountLevelFailure($lastResponse->status(), $lastResponse->body())) {
                                    $this->handleProviderFailure($provider, $lastResponse->status(), $lastResponse->body());
                                    $handledFailure = true;
                                    break;
                                }
                            } elseif ($lastException) {
                                $this->throwIfCancelled($onHeartbeat, $lastException);
                                $attemptErrors[] = $this->extractExceptionErrorInfo($provider->name, $currentModel, $lastException);
                            }
                            $this->throwIfCancelled($onHeartbeat);
                            continue;
                        }

                        // 2. Google Gemini Native API
                        if ($isGemini) {
                            $nativeResult = $this->callGeminiNative(
                                $provider,
                                $apiKey,
                                $currentModel,
                                $formattedMessages,
                                $tools,
                                $attachments,
                                $onHeartbeat
                            );

                            if ($nativeResult['ok']) {
                                return $nativeResult['result'];
                            }

                            $lastResponse = $nativeResult['response'] ?? null;
                            $lastException = $nativeResult['exception'] ?? null;

                            if ($lastResponse) {
                                $errInfo = $this->extractHttpErrorInfo($provider->name, $currentModel, $lastResponse);
                                $attemptErrors[] = $errInfo;
                                if ($this->isAccountLevelFailure($lastResponse->status(), $lastResponse->body())) {
                                    $this->handleProviderFailure($provider, $lastResponse->status(), $lastResponse->body());
                                    $handledFailure = true;
                                    break;
                                }
                                if (in_array($errInfo['status'], [400, 404, 429, 503], true)) {
                                    continue;
                                }
                            } elseif ($lastException) {
                                $this->throwIfCancelled($onHeartbeat, $lastException);
                                $attemptErrors[] = $this->extractExceptionErrorInfo($provider->name, $currentModel, $lastException);
                                continue;
                            }
                            $this->throwIfCancelled($onHeartbeat);
                        }

                        // 3. OpenAI / OpenAI-Compatible Endpoints (termasuk /responses khusus Codex di api.openai.com)
                        $normalizedBase = $this->normalizeBaseUrl((string) $provider->base_url);

                        if ($this->isOpenAiResponsesOnlyModel($currentModel, $normalizedBase)) {
                            $respResult = $this->callOpenAiResponsesEndpoint(
                                $provider,
                                $normalizedBase,
                                $apiKey,
                                $currentModel,
                                $formattedMessages,
                                $tools,
                                $systemPrompt,
                                $onHeartbeat
                            );
                            if ($respResult['ok']) {
                                return $respResult['result'];
                            }
                            $lastResponse = $respResult['response'] ?? null;
                            if ($lastResponse) {
                                $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $lastResponse);
                                if ($this->isAccountLevelFailure($lastResponse->status(), $lastResponse->body())) {
                                    $this->handleProviderFailure($provider, $lastResponse->status(), $lastResponse->body());
                                    $handledFailure = true;
                                    break;
                                }
                            }
                            continue;
                        }

                        $openAiMessages = $this->attachOpenAiImages($formattedMessages, $attachments, $normalizedBase);
                        $openAiPayload = $this->buildOpenAiChatPayload($currentModel, $openAiMessages, $tools, $normalizedBase);
                        $endpoint = rtrim($normalizedBase, '/') . '/chat/completions';
                        if ($isGemini) {
                            $endpoint .= (str_contains($endpoint, '?') ? '&' : '?') . 'key=' . urlencode($apiKey);
                        }

                        $requestHttp = $this->buildAiHttpClient($onHeartbeat)
                            ->withToken($apiKey);

                        if ($isGemini) {
                            $requestHttp = $requestHttp->withHeaders(['x-goog-api-key' => $apiKey]);
                        }
                        if (str_contains(strtolower($normalizedBase), 'openrouter.ai')) {
                            $requestHttp = $requestHttp->withHeaders([
                                'HTTP-Referer' => config('app.url', 'https://app.sividev.com'),
                                'X-Title' => config('app.name', 'VibeCoder PaaS'),
                            ]);
                        }

                        $response = $requestHttp->post($endpoint, $openAiPayload);

                        // Jika model ternyata mewajibkan /v1/responses, alihkan otomatis
                        if (!$response->successful() && in_array($response->status(), [400, 404], true) && str_contains(strtolower($response->body()), 'v1/responses')) {
                            $respResult = $this->callOpenAiResponsesEndpoint(
                                $provider,
                                $normalizedBase,
                                $apiKey,
                                $currentModel,
                                $formattedMessages,
                                $tools,
                                $systemPrompt,
                                $onHeartbeat
                            );
                            if ($respResult['ok']) {
                                return $respResult['result'];
                            }
                            $lastResponse = $respResult['response'] ?? $response;
                            $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $lastResponse);
                            if ($this->isAccountLevelFailure($lastResponse->status(), $lastResponse->body())) {
                                $this->handleProviderFailure($provider, $lastResponse->status(), $lastResponse->body());
                                $handledFailure = true;
                                break;
                            }
                            continue;
                        }

                        if ($response->status() === 400) {
                            $response = $this->retryOpenAiCompatibleOn400($requestHttp, $endpoint, $openAiPayload, $response);
                        }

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
                                'provider_id'   => $provider->id,
                                'provider_used' => $provider->name,
                                'model_used'    => $currentModel,
                                'message'       => $this->attachToolCallMetadata($data['choices'][0]['message']),
                                'finish_reason' => $data['choices'][0]['finish_reason'] ?? 'stop',
                                'usage'         => $data['usage'] ?? ['total_tokens' => $totalTokens],
                            ];
                        }

                        $lastResponse = $response;
                        $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $response);
                        if ($this->isAccountLevelFailure($response->status(), $response->body())) {
                            $this->handleProviderFailure($provider, $response->status(), $response->body());
                            $handledFailure = true;
                            break;
                        }
                    } catch (\Throwable $modelException) {
                        $this->throwIfCancelled($onHeartbeat, $modelException);
                        $lastException = $modelException;
                        $attemptErrors[] = $this->extractExceptionErrorInfo($provider->name, $currentModel, $modelException);
                        continue;
                    }
                }

                if (!$handledFailure && $lastResponse) {
                    $this->handleProviderFailure($provider, $lastResponse->status(), $lastResponse->body());
                } elseif (!$handledFailure && $lastException) {
                    $provider->update([
                        'status' => 'active',
                        'last_checked_at' => now(),
                        'last_error' => substr($lastException->getMessage(), 0, 200),
                    ]);
                }
            } catch (\Throwable $e) {
                $this->throwIfCancelled($onHeartbeat, $e);
                $attemptErrors[] = $this->extractExceptionErrorInfo($provider->name, (string) $provider->model_id, $e);
                $provider->update([
                    'status' => 'active',
                    'last_checked_at' => now(),
                    'last_error' => substr($e->getMessage(), 0, 200),
                ]);
            }
        }

        throw new Exception($this->formatExhaustedErrorMessage($attemptErrors));
    }

    /**
     * Lanjutkan conversation setelah tool execution — kirim function result kembali ke AI.
     */
    public function chatWithToolResults(
        array $messages,
        array $tools,
        string $systemPrompt,
        array $pendingToolCalls,
        array $toolResults,
        array $attachments = [],
        array $excludedModels = [],
        ?int $preferredProviderId = null,
        ?string $preferredModel = null,
        ?callable $onHeartbeat = null
    ): array {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $providers = $this->getOrderedCandidateProviders();

        if ($providers->isEmpty()) {
            throw new Exception('Layanan AI sedang tidak tersedia untuk sementara waktu. Silakan periksa konfigurasi Provider AI di panel Admin.');
        }

        // Prioritaskan provider & model yang berhasil pada putaran sebelumnya agar konteks tool tetap konsisten
        if ($preferredProviderId !== null) {
            $providers = $providers->sortByDesc(fn (AiProvider $p) => $p->id === $preferredProviderId ? 1 : 0)->values();
        }

        $attemptErrors = [];
        $sanitizedPendingCalls = array_map(function ($tc) {
            unset($tc['_gemini_part'], $tc['_gemini_model_parts'], $tc['_reasoning_content'], $tc['_assistant_content']);
            return $tc;
        }, $pendingToolCalls);

        // Ekstrak metadata thinking-mode DeepSeek & thoughtSignature Gemini bila seluruh tool call memilikinya
        $hasReasoningContent = false;
        $reasoningContent = '';
        $assistantContent = null;
        $geminiModelParts = [];
        $geminiCallCount = 0;

        foreach ($pendingToolCalls as $idx => $tc) {
            if (array_key_exists('_reasoning_content', $tc) && $tc['_reasoning_content'] !== null) {
                $hasReasoningContent = true;
                if ($reasoningContent === '') {
                    $reasoningContent = (string) $tc['_reasoning_content'];
                }
            }
            if ($assistantContent === null && array_key_exists('_assistant_content', $tc) && $tc['_assistant_content'] !== null) {
                $assistantContent = (string) $tc['_assistant_content'];
            }
            if ($idx === 0 && !empty($tc['_gemini_model_parts']) && is_array($tc['_gemini_model_parts'])) {
                $geminiModelParts = $tc['_gemini_model_parts'];
            }
            if (!empty($tc['_gemini_part']) && is_array($tc['_gemini_part'])) {
                $geminiCallCount++;
            }
        }

        $hasGeminiNativeParts = !empty($pendingToolCalls)
            && (!empty($geminiModelParts) || $geminiCallCount === count($pendingToolCalls));

        foreach ($providers as $provider) {
            try {
                $apiKey = $provider->decrypted_api_key;
                if (empty($apiKey)) {
                    continue;
                }

                $isGemini = str_contains(strtolower((string) $provider->base_url), 'generativelanguage.googleapis.com');
                $isAnthropic = str_contains(strtolower((string) $provider->base_url), 'api.anthropic.com');
                $models = array_values(array_filter(array_map('trim', explode(',', (string) $provider->model_id))));
                if (empty($models)) {
                    $models = [(string) $provider->model_id];
                }

                if ($preferredProviderId === $provider->id && $preferredModel !== null && $preferredModel !== '' && in_array($preferredModel, $models, true)) {
                    $models = array_values(array_unique(array_merge([$preferredModel], $models)));
                }

                foreach ($models as $currentModel) {
                    $this->throwIfCancelled($onHeartbeat);
                    if ($this->isModelExcluded($provider->id, $currentModel, $excludedModels)) {
                        continue;
                    }
                    try {
                        if ($isAnthropic) {
                            $msgWithSystem = $messages;
                            if (trim($systemPrompt) !== '') {
                                array_unshift($msgWithSystem, ['role' => 'system', 'content' => $systemPrompt]);
                            }
                            $anthropicResult = $this->callAnthropicNative(
                                $provider,
                                $apiKey,
                                $currentModel,
                                $msgWithSystem,
                                $tools,
                                $attachments,
                                $sanitizedPendingCalls,
                                $toolResults,
                                $onHeartbeat
                            );
                            if ($anthropicResult['ok']) {
                                return $anthropicResult['result'];
                            }
                            if (!empty($anthropicResult['exception'])) {
                                $this->throwIfCancelled($onHeartbeat, $anthropicResult['exception']);
                            }
                            if (!empty($anthropicResult['response'])) {
                                $respA = $anthropicResult['response'];
                                $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $respA);
                                if ($this->isAccountLevelFailure($respA->status(), $respA->body())) {
                                    $this->handleProviderFailure($provider, $respA->status(), $respA->body());
                                    break;
                                }
                            }
                            $this->throwIfCancelled($onHeartbeat);
                            continue;
                        }

                        if ($isGemini) {
                            $buildGeminiContents = function (bool $useNativeFunctionParts) use ($messages, $pendingToolCalls, $toolResults, $geminiModelParts, $sanitizedPendingCalls): array {
                                $contents = [];
                                $sysParts = [];

                                foreach ($messages as $msg) {
                                    $role = $msg['role'] ?? 'user';
                                    $text = (string) ($msg['content'] ?? '');
                                    if ($role === 'system') {
                                        continue;
                                    }
                                    $geminiRole = $role === 'user' ? 'user' : 'model';
                                    $lastIdx = count($contents) - 1;
                                    if ($lastIdx >= 0 && ($contents[$lastIdx]['role'] ?? '') === $geminiRole) {
                                        $contents[$lastIdx]['parts'][] = ['text' => $text];
                                    } else {
                                        $contents[] = [
                                            'role' => $geminiRole,
                                            'parts' => [['text' => $text]],
                                        ];
                                    }
                                }

                                if ($useNativeFunctionParts) {
                                    $modelParts = $geminiModelParts;
                                    if (empty($modelParts)) {
                                        foreach ($pendingToolCalls as $tc) {
                                            if (!empty($tc['_gemini_part']) && is_array($tc['_gemini_part'])) {
                                                $modelParts[] = $tc['_gemini_part'];
                                            }
                                        }
                                    }
                                    if (!empty($modelParts)) {
                                        $contents[] = ['role' => 'model', 'parts' => $modelParts];
                                    }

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
                                        $contents[] = ['role' => 'user', 'parts' => $userToolParts];
                                    }
                                } else {
                                    // Failover lintas-provider: konversi tool call tanpa thoughtSignature menjadi ringkasan teks user
                                    $summaryText = $this->formatFlattenedToolResultsMessage($sanitizedPendingCalls, $toolResults);
                                    $lastIdx = count($contents) - 1;
                                    if ($lastIdx >= 0 && ($contents[$lastIdx]['role'] ?? '') === 'user') {
                                        $contents[$lastIdx]['parts'][] = ['text' => $summaryText];
                                    } else {
                                        $contents[] = [
                                            'role' => 'user',
                                            'parts' => [['text' => $summaryText]],
                                        ];
                                    }
                                }

                                return [$contents, $sysParts];
                            };

                            $sysParts = [];
                            if (trim($systemPrompt) !== '') {
                                $sysParts[] = ['text' => $systemPrompt];
                            } else {
                                foreach ($messages as $m) {
                                    if (($m['role'] ?? '') === 'system' && trim((string) ($m['content'] ?? '')) !== '') {
                                        $sysParts[] = ['text' => (string) $m['content']];
                                        break;
                                    }
                                }
                            }

                            [$contents] = $buildGeminiContents($hasGeminiNativeParts);

                            $nativeEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent?key=" . urlencode($apiKey);

                            $geminiPayload = [
                                'contents' => $contents,
                                'generationConfig' => [
                                    'temperature' => 0.2,
                                    'maxOutputTokens' => $this->resolveGeminiMaxOutputTokens($currentModel),
                                ],
                            ];
                            if (!empty($sysParts)) {
                                $geminiPayload['systemInstruction'] = ['parts' => $sysParts];
                            }
                            if (!empty($tools)) {
                                $decls = $this->buildGeminiFunctionDeclarations($tools);
                                if (!empty($decls)) {
                                    $geminiPayload['tools'] = [['functionDeclarations' => $decls]];
                                }
                            }

                            $geminiReq = $this->buildAiHttpClient($onHeartbeat, [
                                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                ])
                                ->withHeaders(['x-goog-api-key' => $apiKey]);

                            $response = $geminiReq->post($nativeEndpoint, $geminiPayload);

                            if ($response->status() === 400 && (str_contains(strtolower($response->body()), 'maxoutputtokens') || str_contains(strtolower($response->body()), 'max_output_tokens'))) {
                                $geminiPayload['generationConfig']['maxOutputTokens'] = 8192;
                                $response = $geminiReq->post($nativeEndpoint, $geminiPayload);
                            }

                            if ($response->status() === 400 && $hasGeminiNativeParts && str_contains(strtolower($response->body()), 'thought_signature')) {
                                [$flattenedContents] = $buildGeminiContents(false);
                                $geminiPayload['contents'] = $flattenedContents;
                                $response = $geminiReq->post($nativeEndpoint, $geminiPayload);
                            }

                            if ($response->successful()) {
                                $parsed = $this->parseGeminiCandidate($provider, $currentModel, $response->json());
                                if ($parsed !== null) {
                                    return $parsed;
                                }
                            } else {
                                $errInfo = $this->extractHttpErrorInfo($provider->name, $currentModel, $response);
                                $attemptErrors[] = $errInfo;
                                if ($this->isAccountLevelFailure($response->status(), $response->body())) {
                                    $this->handleProviderFailure($provider, $response->status(), $response->body());
                                    break;
                                }
                                if (in_array($errInfo['status'], [400, 404, 429, 503], true)) {
                                    continue;
                                }
                            }
                        }

                        // Endpoint OpenAI kompatibel (termasuk DeepSeek thinking mode & /responses untuk Codex)
                        $normalizedBase = $this->normalizeBaseUrl((string) $provider->base_url);
                        $isDeepSeekProvider = str_contains(strtolower($normalizedBase), 'deepseek.com');

                        if ($isDeepSeekProvider && !$hasReasoningContent) {
                            // Failover lintas-provider ke DeepSeek tanpa reasoning_content: konversi ke kelanjutan teks terstruktur
                            $openaiMessages = $this->appendFlattenedOpenAiContinuation($messages, $sanitizedPendingCalls, $toolResults);
                        } else {
                            $openaiMessages = $messages;
                            $assistantTurn = [
                                'role' => 'assistant',
                                'content' => $assistantContent,
                                'tool_calls' => $sanitizedPendingCalls,
                            ];
                            if ($hasReasoningContent) {
                                $assistantTurn['reasoning_content'] = $reasoningContent;
                            }
                            $openaiMessages[] = $assistantTurn;
                            foreach ($toolResults as $tr) {
                                $openaiMessages[] = [
                                    'role' => 'tool',
                                    'tool_call_id' => $tr['call_id'] ?? ('call_' . uniqid()),
                                    'content' => is_string($tr['result']) ? $tr['result'] : json_encode($tr['result']),
                                ];
                            }
                        }

                        if ($this->isOpenAiResponsesOnlyModel($currentModel, $normalizedBase)) {
                            $respResult = $this->callOpenAiResponsesEndpoint(
                                $provider,
                                $normalizedBase,
                                $apiKey,
                                $currentModel,
                                $openaiMessages,
                                $tools,
                                $systemPrompt,
                                $onHeartbeat
                            );
                            if ($respResult['ok']) {
                                return $respResult['result'];
                            }
                            if (!empty($respResult['response'])) {
                                $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $respResult['response']);
                                if ($this->isAccountLevelFailure($respResult['response']->status(), $respResult['response']->body())) {
                                    $this->handleProviderFailure($provider, $respResult['response']->status(), $respResult['response']->body());
                                    break;
                                }
                            }
                            continue;
                        }

                        $payload = $this->buildOpenAiChatPayload($currentModel, $openaiMessages, $tools, $normalizedBase);
                        $endpoint = rtrim($normalizedBase, '/') . '/chat/completions';
                        if ($isGemini) {
                            $endpoint .= (str_contains($endpoint, '?') ? '&' : '?') . 'key=' . urlencode($apiKey);
                        }

                        $requestHttp = $this->buildAiHttpClient($onHeartbeat)
                            ->withToken($apiKey);

                        if ($isGemini) {
                            $requestHttp = $requestHttp->withHeaders(['x-goog-api-key' => $apiKey]);
                        }
                        if (str_contains(strtolower($normalizedBase), 'openrouter.ai')) {
                            $requestHttp = $requestHttp->withHeaders([
                                'HTTP-Referer' => config('app.url', 'https://app.sividev.com'),
                                'X-Title' => config('app.name', 'VibeCoder PaaS'),
                            ]);
                        }

                        $response = $requestHttp->post($endpoint, $payload);

                        if (!$response->successful() && in_array($response->status(), [400, 404], true) && str_contains(strtolower($response->body()), 'v1/responses')) {
                            $respResult = $this->callOpenAiResponsesEndpoint(
                                $provider,
                                $normalizedBase,
                                $apiKey,
                                $currentModel,
                                $openaiMessages,
                                $tools,
                                $systemPrompt,
                                $onHeartbeat
                            );
                            if ($respResult['ok']) {
                                return $respResult['result'];
                            }
                            $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $respResult['response'] ?? $response);
                            continue;
                        }

                        if ($response->status() === 400) {
                            $response = $this->retryOpenAiCompatibleOn400($requestHttp, $endpoint, $payload, $response);
                        }

                        if ($response->successful()) {
                            $data = $response->json();
                            $choice = $data['choices'][0] ?? null;
                            if ($choice) {
                                $totalTokens = $data['usage']['total_tokens'] ?? 500;
                                $provider->increment('total_tokens_used', $totalTokens);
                                return [
                                    'provider_id' => $provider->id,
                                    'provider_used' => $provider->name,
                                    'model_used' => $currentModel,
                                    'message' => $this->attachToolCallMetadata($choice['message']),
                                    'finish_reason' => $choice['finish_reason'] ?? 'stop',
                                    'usage' => $data['usage'] ?? ['total_tokens' => $totalTokens],
                                ];
                            }
                        } else {
                            $attemptErrors[] = $this->extractHttpErrorInfo($provider->name, $currentModel, $response);
                            if ($this->isAccountLevelFailure($response->status(), $response->body())) {
                                $this->handleProviderFailure($provider, $response->status(), $response->body());
                                break;
                            }
                        }
                    } catch (\Throwable $e) {
                        $this->throwIfCancelled($onHeartbeat, $e);
                        $attemptErrors[] = $this->extractExceptionErrorInfo($provider->name, $currentModel, $e);
                        continue;
                    }
                }
            } catch (\Throwable $e) {
                $this->throwIfCancelled($onHeartbeat, $e);
                $attemptErrors[] = $this->extractExceptionErrorInfo($provider->name, (string) $provider->model_id, $e);
                continue;
            }
        }

        throw new Exception($this->formatExhaustedErrorMessage($attemptErrors));
    }

    private function callGeminiNative(
        AiProvider $provider,
        string $apiKey,
        string $currentModel,
        array $formattedMessages,
        array $tools,
        array $attachments,
        ?callable $onHeartbeat = null
    ): array {
        try {
            $nativeEndpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent?key=" . urlencode($apiKey);
            $contents = [];
            $sysParts = [];
            $msgCount = count($formattedMessages);

            foreach ($formattedMessages as $idx => $msg) {
                if (($msg['role'] ?? '') === 'system') {
                    $sysParts[] = ['text' => (string) ($msg['content'] ?? '')];
                } else {
                    $parts = [['text' => (string) ($msg['content'] ?? '')]];
                    if (($msg['role'] ?? '') === 'user' && $idx === ($msgCount - 1) && !empty($attachments)) {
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

                    $geminiRole = ($msg['role'] ?? '') === 'user' ? 'user' : 'model';
                    $lastIdx = count($contents) - 1;
                    if ($lastIdx >= 0 && ($contents[$lastIdx]['role'] ?? '') === $geminiRole) {
                        $contents[$lastIdx]['parts'] = array_merge($contents[$lastIdx]['parts'], $parts);
                    } else {
                        $contents[] = [
                            'role' => $geminiRole,
                            'parts' => $parts,
                        ];
                    }
                }
            }

            $geminiPayload = [
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => $this->resolveGeminiMaxOutputTokens($currentModel),
                ],
            ];
            if (!empty($sysParts)) {
                $geminiPayload['systemInstruction'] = ['parts' => $sysParts];
            }
            if (!empty($tools)) {
                $decls = $this->buildGeminiFunctionDeclarations($tools);
                if (!empty($decls)) {
                    $geminiPayload['tools'] = [['functionDeclarations' => $decls]];
                }
            }

            $geminiReq = $this->buildAiHttpClient($onHeartbeat, [
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                ])
                ->withHeaders(['x-goog-api-key' => $apiKey]);

            $response = $geminiReq->post($nativeEndpoint, $geminiPayload);

            if ($response->status() === 400 && (str_contains(strtolower($response->body()), 'maxoutputtokens') || str_contains(strtolower($response->body()), 'max_output_tokens'))) {
                $geminiPayload['generationConfig']['maxOutputTokens'] = 8192;
                $response = $geminiReq->post($nativeEndpoint, $geminiPayload);
            }

            if ($response->successful()) {
                $parsed = $this->parseGeminiCandidate($provider, $currentModel, $response->json());
                if ($parsed !== null) {
                    return ['ok' => true, 'result' => $parsed];
                }
            }

            return ['ok' => false, 'response' => $response];
        } catch (\Throwable $ne) {
            return ['ok' => false, 'exception' => $ne];
        }
    }

    private function parseGeminiCandidate(AiProvider $provider, string $currentModel, ?array $data): ?array
    {
        $candidate = $data['candidates'][0] ?? null;
        if (!$candidate) {
            return null;
        }

        $parts = $candidate['content']['parts'] ?? [];
        $text = '';
        $extractedToolCalls = [];

        foreach ($parts as $part) {
            if (!empty($part['text']) && empty($part['thought'])) {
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
                    '_gemini_part' => $part,
                ];
            }
        }

        if (!empty($extractedToolCalls)) {
            $extractedToolCalls[0]['_gemini_model_parts'] = $parts;
        }

        if ($text === '' && empty($extractedToolCalls)) {
            return null;
        }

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
            'content' => $text,
        ];
        if (!empty($extractedToolCalls)) {
            $msgPayload['tool_calls'] = $extractedToolCalls;
        }

        return [
            'provider_id'   => $provider->id,
            'provider_used' => $provider->name,
            'model_used'    => $currentModel,
            'message'       => $msgPayload,
            'finish_reason' => !empty($extractedToolCalls) ? 'tool_calls' : 'stop',
            'usage'         => ['total_tokens' => $totalTokens],
        ];
    }

    private function resolveGeminiMaxOutputTokens(string $model): int
    {
        $lower = strtolower($model);
        if (str_contains($lower, 'gemma')) {
            return 16384;
        }
        return 32768;
    }

    private function buildGeminiFunctionDeclarations(array $tools): array
    {
        return array_values(array_map(function ($tool) {
            $decl = [
                'name' => $tool['name'],
                'description' => $tool['description'] ?? '',
            ];

            $rawProps = (array) ($tool['input_schema']['properties'] ?? []);
            if (!empty($rawProps)) {
                $formattedProps = [];
                foreach ($rawProps as $propName => $propVal) {
                    $pArray = (array) $propVal;
                    $entry = [
                        'type' => strtoupper((string) ($pArray['type'] ?? 'STRING')),
                    ];
                    if (!empty($pArray['description'])) {
                        $entry['description'] = (string) $pArray['description'];
                    }
                    $formattedProps[$propName] = $entry;
                }

                $params = [
                    'type' => 'OBJECT',
                    'properties' => $formattedProps,
                ];
                $required = array_values(array_filter((array) ($tool['input_schema']['required'] ?? [])));
                if (!empty($required)) {
                    $params['required'] = $required;
                }
                $decl['parameters'] = $params;
            }

            return $decl;
        }, $tools));
    }

    private function callAnthropicNative(
        AiProvider $provider,
        string $apiKey,
        string $model,
        array $messages,
        array $tools = [],
        array $attachments = [],
        array $pendingToolCalls = [],
        array $toolResults = [],
        ?callable $onHeartbeat = null
    ): array {
        try {
            $systemText = '';
            $anthropicMessages = [];
            $msgCount = count($messages);

            foreach ($messages as $idx => $msg) {
                $role = $msg['role'] ?? 'user';
                $content = (string) ($msg['content'] ?? '');
                if ($role === 'system') {
                    $systemText .= ($systemText !== '' ? "\n\n" : '') . $content;
                    continue;
                }

                $mappedRole = $role === 'user' ? 'user' : 'assistant';
                if ($mappedRole === 'user' && $idx === ($msgCount - 1) && !empty($attachments) && empty($pendingToolCalls)) {
                    $blocks = [['type' => 'text', 'text' => $content]];
                    foreach ($attachments as $att) {
                        if (!empty($att['base64']) && !empty($att['mime_type']) && str_starts_with($att['mime_type'], 'image/')) {
                            $blocks[] = [
                                'type' => 'image',
                                'source' => [
                                    'type' => 'base64',
                                    'media_type' => $att['mime_type'],
                                    'data' => $att['base64'],
                                ],
                            ];
                        }
                    }
                    $anthropicMessages[] = ['role' => 'user', 'content' => $blocks];
                } else {
                    $anthropicMessages[] = ['role' => $mappedRole, 'content' => $content];
                }
            }

            if (!empty($pendingToolCalls)) {
                $assistantBlocks = [];
                foreach ($pendingToolCalls as $tc) {
                    $fnArgs = is_string($tc['function']['arguments'] ?? '')
                        ? (json_decode($tc['function']['arguments'], true) ?? [])
                        : ($tc['function']['arguments'] ?? []);
                    $assistantBlocks[] = [
                        'type' => 'tool_use',
                        'id' => $tc['id'] ?? ('toolu_' . uniqid()),
                        'name' => $tc['function']['name'] ?? '',
                        'input' => empty($fnArgs) ? new \stdClass() : $fnArgs,
                    ];
                }
                $anthropicMessages[] = ['role' => 'assistant', 'content' => $assistantBlocks];

                $toolResultBlocks = [];
                foreach ($toolResults as $tr) {
                    $toolResultBlocks[] = [
                        'type' => 'tool_result',
                        'tool_use_id' => $tr['call_id'] ?? ('toolu_' . uniqid()),
                        'content' => is_string($tr['result']) ? $tr['result'] : json_encode($tr['result']),
                    ];
                }
                $anthropicMessages[] = ['role' => 'user', 'content' => $toolResultBlocks];
            }

            $normalizedBase = $this->normalizeBaseUrl((string) $provider->base_url);
            $endpoint = rtrim($normalizedBase, '/') . '/messages';

            $payload = [
                'model' => $model,
                'max_tokens' => 8192,
                'temperature' => 0.2,
                'messages' => $anthropicMessages,
            ];
            if ($systemText !== '') {
                $payload['system'] = $systemText;
            }
            if (!empty($tools)) {
                $payload['tools'] = array_map(function ($t) {
                    return [
                        'name' => $t['name'],
                        'description' => $t['description'] ?? '',
                        'input_schema' => $t['input_schema'],
                    ];
                }, $tools);
            }

            $http = $this->buildAiHttpClient($onHeartbeat)
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'Content-Type' => 'application/json',
                ]);

            $response = $http->post($endpoint, $payload);

            if ($response->status() === 400 && str_contains(strtolower($response->body()), 'max_tokens')) {
                $payload['max_tokens'] = 4096;
                $response = $http->post($endpoint, $payload);
            }

            if (!$response->successful()) {
                return ['ok' => false, 'response' => $response];
            }

            $data = $response->json();
            $text = '';
            $extractedToolCalls = [];
            foreach ($data['content'] ?? [] as $block) {
                $type = $block['type'] ?? '';
                if ($type === 'text' && !empty($block['text'])) {
                    $text .= $block['text'];
                } elseif ($type === 'tool_use') {
                    $extractedToolCalls[] = [
                        'id' => $block['id'] ?? ('toolu_' . uniqid()),
                        'type' => 'function',
                        'function' => [
                            'name' => $block['name'] ?? '',
                            'arguments' => json_encode($block['input'] ?? []),
                        ],
                    ];
                }
            }

            $inputTokens = (int) ($data['usage']['input_tokens'] ?? 500);
            $outputTokens = (int) ($data['usage']['output_tokens'] ?? 500);
            $totalTokens = $inputTokens + $outputTokens;

            $provider->increment('total_tokens_used', $totalTokens);
            $provider->update([
                'status' => 'active',
                'last_checked_at' => now(),
                'last_error' => null,
                'cooldown_until' => null,
            ]);

            $msgPayload = [
                'role' => 'assistant',
                'content' => $text,
            ];
            if (!empty($extractedToolCalls)) {
                $msgPayload['tool_calls'] = $extractedToolCalls;
            }

            return [
                'ok' => true,
                'result' => [
                    'provider_id'   => $provider->id,
                    'provider_used' => $provider->name,
                    'model_used'    => $model,
                    'message'       => $msgPayload,
                    'finish_reason' => !empty($extractedToolCalls) ? 'tool_calls' : 'stop',
                    'usage'         => ['total_tokens' => $totalTokens],
                ],
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'exception' => $e];
        }
    }

    private function retryOpenAiCompatibleOn400($requestHttp, string $endpoint, array $payload, Response $response): Response
    {
        $lower = strtolower($response->body());
        $retryPayload = $payload;
        $changed = false;

        if (str_contains($lower, 'temperature') && isset($retryPayload['temperature'])) {
            unset($retryPayload['temperature']);
            $changed = true;
        }
        if (str_contains($lower, 'max_tokens') || str_contains($lower, 'max_completion_tokens')) {
            if (isset($retryPayload['max_tokens']) && str_contains($lower, 'max_completion_tokens')) {
                $retryPayload['max_completion_tokens'] = min((int) $retryPayload['max_tokens'], 16384);
                unset($retryPayload['max_tokens'], $retryPayload['temperature']);
                $changed = true;
            } elseif (isset($retryPayload['max_tokens']) && (int) $retryPayload['max_tokens'] > 16384) {
                $retryPayload['max_tokens'] = 16384;
                $changed = true;
            } elseif (isset($retryPayload['max_tokens']) && (int) $retryPayload['max_tokens'] > 8192) {
                $retryPayload['max_tokens'] = 8192;
                $changed = true;
            } elseif (isset($retryPayload['max_tokens']) && (int) $retryPayload['max_tokens'] > 4096) {
                $retryPayload['max_tokens'] = 4096;
                $changed = true;
            } elseif (isset($retryPayload['max_completion_tokens']) && (int) $retryPayload['max_completion_tokens'] > 16384) {
                $retryPayload['max_completion_tokens'] = 16384;
                $changed = true;
            } elseif (isset($retryPayload['max_completion_tokens']) && (int) $retryPayload['max_completion_tokens'] > 8192) {
                $retryPayload['max_completion_tokens'] = 8192;
                $changed = true;
            }
        }
        if (str_contains($lower, 'reasoning_content') && isset($retryPayload['messages']) && is_array($retryPayload['messages'])) {
            $retryPayload['messages'] = $this->flattenUnsignedToolMessagesInPayload($retryPayload['messages']);
            $changed = true;
        }
        if (!str_contains($lower, 'reasoning_content') && (str_contains($lower, 'tool') || str_contains($lower, 'function')) && isset($retryPayload['tools'])) {
            unset($retryPayload['tools'], $retryPayload['tool_choice']);
            $changed = true;
        }
        if (
            (str_contains($lower, 'image') || str_contains($lower, 'vision') || str_contains($lower, 'multimodal') || str_contains($lower, 'image_url') || str_contains($lower, 'must be a string'))
            && isset($retryPayload['messages']) && is_array($retryPayload['messages'])
        ) {
            $stripped = false;
            foreach ($retryPayload['messages'] as $idx => $msg) {
                if (isset($msg['content']) && is_array($msg['content'])) {
                    $textParts = [];
                    foreach ($msg['content'] as $part) {
                        if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                            $textParts[] = (string) $part['text'];
                        }
                    }
                    $retryPayload['messages'][$idx]['content'] = implode("\n", $textParts);
                    $stripped = true;
                }
            }
            if ($stripped) {
                $changed = true;
            }
        }

        if ($changed) {
            $retryResp = $requestHttp->post($endpoint, $retryPayload);
            if ($retryResp->status() === 400 && isset($retryPayload['max_tokens']) && (int) $retryPayload['max_tokens'] > 8192) {
                $retryPayload['max_tokens'] = 8192;
                $retryResp = $requestHttp->post($endpoint, $retryPayload);
            }
            if ($retryResp->status() === 400 && isset($retryPayload['max_tokens']) && (int) $retryPayload['max_tokens'] > 4096) {
                $retryPayload['max_tokens'] = 4096;
                return $requestHttp->post($endpoint, $retryPayload);
            }
            return $retryResp;
        }

        return $response;
    }

    private function callOpenAiResponsesEndpoint(
        AiProvider $provider,
        string $normalizedBase,
        string $apiKey,
        string $model,
        array $messages,
        array $tools = [],
        string $systemPrompt = '',
        ?callable $onHeartbeat = null
    ): array {
        $inputItems = [];
        $resolvedInstructions = trim($systemPrompt);

        foreach ($messages as $m) {
            $role = $m['role'] ?? 'user';
            if ($role === 'system') {
                if ($resolvedInstructions === '') {
                    $resolvedInstructions = trim((string) ($m['content'] ?? ''));
                }
                continue;
            }
            if ($role === 'tool') {
                $inputItems[] = [
                    'type' => 'function_call_output',
                    'call_id' => $m['tool_call_id'] ?? ('call_' . uniqid()),
                    'output' => (string) ($m['content'] ?? ''),
                ];
                continue;
            }
            if ($role === 'assistant' && !empty($m['tool_calls']) && is_array($m['tool_calls'])) {
                foreach ($m['tool_calls'] as $tc) {
                    $inputItems[] = [
                        'type' => 'function_call',
                        'call_id' => $tc['id'] ?? ('call_' . uniqid()),
                        'name' => $tc['function']['name'] ?? '',
                        'arguments' => is_string($tc['function']['arguments'] ?? '')
                            ? $tc['function']['arguments']
                            : json_encode($tc['function']['arguments'] ?? []),
                    ];
                }
                continue;
            }
            $inputItems[] = [
                'role' => $role === 'assistant' ? 'assistant' : 'user',
                'content' => (string) ($m['content'] ?? ''),
            ];
        }

        $payload = [
            'model' => $model,
            'input' => $inputItems,
            'max_output_tokens' => 32768,
        ];
        if ($resolvedInstructions !== '') {
            $payload['instructions'] = $resolvedInstructions;
        }
        if (!empty($tools)) {
            $payload['tools'] = array_map(fn($t) => [
                'type' => 'function',
                'name' => $t['name'],
                'description' => $t['description'],
                'parameters' => $t['input_schema'],
            ], $tools);
            $payload['tool_choice'] = 'auto';
        }

        $endpoint = rtrim($normalizedBase, '/') . '/responses';
        $response = $this->buildAiHttpClient($onHeartbeat)
            ->withToken($apiKey)
            ->post($endpoint, $payload);

        if (!$response->successful()) {
            return ['ok' => false, 'response' => $response];
        }

        $data = $response->json();
        $text = '';
        $extractedToolCalls = [];

        foreach ($data['output'] ?? [] as $item) {
            $type = $item['type'] ?? '';
            if ($type === 'message') {
                foreach ($item['content'] ?? [] as $part) {
                    if (in_array($part['type'] ?? '', ['output_text', 'text'], true) && !empty($part['text'])) {
                        $text .= $part['text'];
                    }
                }
            } elseif ($type === 'function_call') {
                $extractedToolCalls[] = [
                    'id' => $item['call_id'] ?? $item['id'] ?? ('call_' . uniqid()),
                    'type' => 'function',
                    'function' => [
                        'name' => $item['name'] ?? '',
                        'arguments' => is_string($item['arguments'] ?? '')
                            ? $item['arguments']
                            : json_encode($item['arguments'] ?? []),
                    ],
                ];
            }
        }

        if ($text === '' && !empty($data['output_text'])) {
            $text = (string) $data['output_text'];
        }

        $totalTokens = $data['usage']['total_tokens'] ?? 1000;
        $provider->increment('total_tokens_used', $totalTokens);
        $provider->update([
            'status' => 'active',
            'last_checked_at' => now(),
            'last_error' => null,
            'cooldown_until' => null,
        ]);

        $msgPayload = [
            'role' => 'assistant',
            'content' => $text,
        ];
        if (!empty($extractedToolCalls)) {
            $msgPayload['tool_calls'] = $extractedToolCalls;
        }

        return [
            'ok' => true,
            'result' => [
                'provider_id'   => $provider->id,
                'provider_used' => $provider->name,
                'model_used'    => $model,
                'message'       => $msgPayload,
                'finish_reason' => !empty($extractedToolCalls) ? 'tool_calls' : 'stop',
                'usage'         => ['total_tokens' => $totalTokens],
            ],
        ];
    }

    private function extractHttpErrorInfo(string $providerName, string $model, Response $response): array
    {
        $status = $response->status();
        $jsonMsg = trim((string) ($response->json('error.message') ?? ''));
        $snippet = $jsonMsg !== '' ? $jsonMsg : trim(substr(strip_tags($response->body()), 0, 220));

        return [
            'provider' => $providerName,
            'model' => $model,
            'status' => $status,
            'message' => $snippet,
        ];
    }

    private function extractExceptionErrorInfo(string $providerName, string $model, \Throwable $e): array
    {
        return [
            'provider' => $providerName,
            'model' => $model,
            'status' => 0,
            'message' => trim($e->getMessage()),
        ];
    }

    /**
     * Membangun HTTP client tanpa batas timeout generasi (timeout=0) dengan connectTimeout 30 detik
     * serta dukungan heartbeat cURL berkala agar proxy Cloudflare (batas idle 100s) tidak memutus koneksi.
     */
    private function buildAiHttpClient(?callable $onHeartbeat = null, array $extraCurl = [])
    {
        $curlOpts = array_replace([
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT => 0,
        ], $extraCurl);

        if ($onHeartbeat !== null) {
            $lastBeat = microtime(true);
            $lastAbortProbe = microtime(true);
            $curlOpts[CURLOPT_NOPROGRESS] = false;
            $curlOpts[CURLOPT_PROGRESSFUNCTION] = static function () use ($onHeartbeat, &$lastBeat, &$lastAbortProbe): int {
                $now = microtime(true);
                if (($now - $lastBeat) >= 8.0) {
                    $lastBeat = $now;
                    $lastAbortProbe = $now;
                    try {
                        if ($onHeartbeat(false) === false) {
                            return 1;
                        }
                    } catch (\Throwable $e) {
                        if ($e->getMessage() === self::CANCELLED_EXCEPTION_MESSAGE) {
                            return 1;
                        }
                    }
                } elseif (($now - $lastAbortProbe) >= 0.6) {
                    $lastAbortProbe = $now;
                    try {
                        if ($onHeartbeat(true) === false) {
                            return 1;
                        }
                    } catch (\Throwable $e) {
                        if ($e->getMessage() === self::CANCELLED_EXCEPTION_MESSAGE) {
                            return 1;
                        }
                    }
                }
                return 0;
            };
        }

        return Http::withoutVerifying()
            ->connectTimeout(30)
            ->timeout(0)
            ->withOptions([
                'force_ip_resolve' => 'v4',
                'curl' => $curlOpts,
            ]);
    }

    private function throwIfCancelled(?callable $onHeartbeat, ?\Throwable $e = null): void
    {
        if ($e !== null) {
            if ($e->getMessage() === self::CANCELLED_EXCEPTION_MESSAGE) {
                throw $e;
            }
            $msgLower = strtolower($e->getMessage());
            if ($onHeartbeat !== null && (str_contains($msgLower, 'curl error 42') || str_contains($msgLower, 'aborted by callback'))) {
                if ($onHeartbeat(true) === false) {
                    throw new Exception(self::CANCELLED_EXCEPTION_MESSAGE, 0, $e);
                }
            }
        }

        if ($onHeartbeat !== null) {
            try {
                if ($onHeartbeat(true) === false) {
                    throw new Exception(self::CANCELLED_EXCEPTION_MESSAGE);
                }
            } catch (\Throwable $hbErr) {
                if ($hbErr->getMessage() === self::CANCELLED_EXCEPTION_MESSAGE) {
                    throw $hbErr;
                }
            }
        }
    }

    private function formatExhaustedErrorMessage(array $attemptErrors): string
    {
        if (!empty($attemptErrors)) {
            Log::warning('MultiAiRouterService: seluruh provider/model gagal merespons.', [
                'attempts' => $attemptErrors,
            ]);
        }

        if (empty($attemptErrors)) {
            return 'Layanan AI sedang tidak tersedia untuk sementara waktu. Silakan coba kembali beberapa saat lagi.';
        }

        return 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.';
    }

    private function getOrderedCandidateProviders(): Collection
    {
        $allWithKey = AiProvider::whereNotNull('api_key')
            ->where('api_key', '!=', '')
            ->orderBy('priority', 'asc')
            ->get();

        $primary = $allWithKey->filter(function (AiProvider $p) {
            if ($p->status === 'active') {
                return true;
            }
            if ($p->status === 'rate_limited' && ($p->cooldown_until === null || $p->cooldown_until <= now())) {
                return true;
            }
            return false;
        });

        $fallback = $allWithKey->reject(function (AiProvider $p) use ($primary) {
            if ($primary->contains('id', $p->id)) {
                return true;
            }
            // Jangan ulangi provider yang baru saja kehabisan saldo dalam 5 menit terakhir
            if ($p->status === 'exhausted' && $p->last_checked_at && $p->last_checked_at->gt(now()->subMinutes(5))) {
                return true;
            }
            return false;
        });

        return $primary->concat($fallback)->values();
    }

    private function isModelExcluded(int $providerId, string $model, array $excludedModels): bool
    {
        if (empty($excludedModels)) {
            return false;
        }
        return in_array("{$providerId}:{$model}", $excludedModels, true)
            || in_array($model, $excludedModels, true);
    }

    private function isAccountLevelFailure(int $status, string $body): bool
    {
        if (in_array($status, [401, 402, 403], true)) {
            return true;
        }
        $lower = strtolower($body);
        return str_contains($lower, 'no credits remaining')
            || str_contains($lower, 'add credits')
            || str_contains($lower, 'insufficient_quota')
            || str_contains($lower, 'exceeded your current quota')
            || str_contains($lower, 'insufficient balance')
            || str_contains($lower, 'api_key_invalid')
            || str_contains($lower, 'invalid api key');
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

        if (
            $status === 402
            || str_contains($lower, 'no credits remaining')
            || str_contains($lower, 'add credits')
            || str_contains($lower, 'exceeded your current quota')
            || str_contains($lower, 'insufficient_quota')
            || str_contains($lower, 'insufficient balance')
        ) {
            $provider->update([
                'status' => 'exhausted',
                'last_error' => "Saldo atau kuota API telah habis: " . substr($body, 0, 200),
                'last_checked_at' => now(),
            ]);
            return;
        }

        // Untuk 503 (Server Beban Tinggi) atau 429 (Rate Limit): jangan blokir hingga bermenit-menit
        $provider->update([
            'status' => 'rate_limited',
            'cooldown_until' => now()->addSeconds(10),
            'last_error' => "HTTP {$status}: " . substr($body, 0, 150),
            'last_checked_at' => now(),
        ]);
    }

    private function isOpenAiResponsesOnlyModel(string $model, string $baseUrl = ''): bool
    {
        $u = strtolower($baseUrl);
        if ($u !== '' && !str_contains($u, 'api.openai.com')) {
            return false;
        }
        return str_contains(strtolower($model), 'codex');
    }

    private function normalizeBaseUrl(string $baseUrl): string
    {
        $clean = rtrim(trim($baseUrl), '/');
        if ($clean === '') {
            return $clean;
        }
        $lower = strtolower($clean);
        if (str_contains($lower, 'api.groq.com') && preg_match('#^https?://api\.groq\.com/openai$#i', $clean)) {
            return $clean . '/v1';
        }
        if (str_contains($lower, 'openrouter.ai') && preg_match('#^https?://openrouter\.ai/api$#i', $clean)) {
            return $clean . '/v1';
        }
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

    private function attachOpenAiImages(array $messages, array $attachments, string $baseUrl): array
    {
        if (empty($attachments) || empty($messages)) {
            return $messages;
        }

        // DeepSeek API saat ini bersifat text-only; hindari round-trip 400 untuk image_url
        if (str_contains(strtolower($baseUrl), 'deepseek.com')) {
            return $messages;
        }

        $imageParts = [];
        foreach ($attachments as $att) {
            if (!empty($att['base64']) && !empty($att['mime_type']) && str_starts_with((string) $att['mime_type'], 'image/')) {
                $imageParts[] = [
                    'type' => 'image_url',
                    'image_url' => [
                        'url' => 'data:' . $att['mime_type'] . ';base64,' . $att['base64'],
                    ],
                ];
            }
        }

        if (empty($imageParts)) {
            return $messages;
        }

        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? '') === 'user' && is_string($messages[$i]['content'] ?? null)) {
                $messages[$i]['content'] = array_merge(
                    [['type' => 'text', 'text' => (string) $messages[$i]['content']]],
                    $imageParts
                );
                break;
            }
        }

        return $messages;
    }

    private function buildOpenAiChatPayload(string $model, array $messages, array $tools = [], string $baseUrl = ''): array
    {
        $lower = strtolower($model);
        $u = strtolower($baseUrl);
        $isOfficialOpenAi = $u === '' || str_contains($u, 'api.openai.com');

        $isOpenAiNewOrReasoning = $isOfficialOpenAi && (
            str_starts_with($lower, 'gpt-6')
            || str_starts_with($lower, 'gpt-5')
            || str_starts_with($lower, 'o1')
            || str_starts_with($lower, 'o3')
            || str_starts_with($lower, 'o4')
            || str_contains($lower, 'codex')
        );

        $payload = [
            'model' => $model,
            'messages' => $messages,
        ];

        if ($isOpenAiNewOrReasoning) {
            $payload['max_completion_tokens'] = 32768;
        } else {
            $payload['temperature'] = 0.2;
            $isDeepSeekLegacy8k = str_contains($u, 'deepseek.com') && !str_contains($lower, 'v4') && !str_contains($lower, 'reasoner');
            $isHardCapped8k = $isDeepSeekLegacy8k || str_contains($u, 'groq.com');
            $payload['max_tokens'] = $isHardCapped8k ? 8192 : 32768;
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

    /**
     * Menyematkan metadata reasoning/content ke elemen pertama `tool_calls` agar putaran berikutnya
     * dapat meneruskan `reasoning_content` ke DeepSeek thinking mode maupun membedakan panggilan lintas-provider.
     */
    private function attachToolCallMetadata(array $message): array
    {
        if (empty($message['tool_calls']) || !is_array($message['tool_calls'])) {
            return $message;
        }

        $firstKey = array_key_first($message['tool_calls']);
        if ($firstKey === null) {
            return $message;
        }

        if (array_key_exists('reasoning_content', $message) && $message['reasoning_content'] !== null) {
            $message['tool_calls'][$firstKey]['_reasoning_content'] = (string) $message['reasoning_content'];
        }
        if (array_key_exists('content', $message) && $message['content'] !== null) {
            $message['tool_calls'][$firstKey]['_assistant_content'] = (string) $message['content'];
        }

        return $message;
    }

    private function formatFlattenedToolResultsMessage(array $toolCalls, array $toolResults): string
    {
        $lines = [
            'Ringkasan eksekusi tool pada putaran sebelumnya (dialihkan dari model sebelumnya agar konteks berlanjut dengan aman):',
        ];

        $callsById = [];
        foreach ($toolCalls as $tc) {
            $id = (string) ($tc['id'] ?? '');
            if ($id !== '') {
                $callsById[$id] = $tc;
            }
        }

        foreach ($toolResults as $idx => $tr) {
            $toolName = (string) ($tr['tool'] ?? 'tool');
            $callId = (string) ($tr['call_id'] ?? '');
            $call = ($callId !== '' && isset($callsById[$callId])) ? $callsById[$callId] : ($toolCalls[$idx] ?? null);
            $targetPath = '';
            if (is_array($call)) {
                $rawArgs = $call['function']['arguments'] ?? '';
                $decoded = is_array($rawArgs) ? $rawArgs : json_decode((string) $rawArgs, true);
                if (is_array($decoded)) {
                    $targetPath = (string) ($decoded['relative_path'] ?? $decoded['path'] ?? $decoded['file'] ?? '');
                }
            }
            $label = $targetPath !== '' ? "{$toolName}({$targetPath})" : $toolName;
            $rawRes = is_string($tr['result'] ?? null)
                ? (string) $tr['result']
                : (string) json_encode($tr['result'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $truncatedRes = mb_substr($rawRes, 0, 1500, 'UTF-8');
            $lines[] = "- {$label} => {$truncatedRes}";
        }

        $lines[] = 'Lanjutkan langsung memanggil `write_file` / `patch_file` bila masih ada berkas atau perbaikan yang dibutuhkan, atau berikan ringkasan akhir jika semua sudah lengkap.';

        return implode("\n", $lines);
    }

    private function appendFlattenedOpenAiContinuation(array $messages, array $toolCalls, array $toolResults): array
    {
        $summaryText = $this->formatFlattenedToolResultsMessage($toolCalls, $toolResults);
        $lastIdx = count($messages) - 1;
        if ($lastIdx >= 0 && ($messages[$lastIdx]['role'] ?? '') === 'user' && is_string($messages[$lastIdx]['content'] ?? null)) {
            $messages[$lastIdx]['content'] .= "\n\n" . $summaryText;
            return $messages;
        }

        $messages[] = [
            'role' => 'user',
            'content' => $summaryText,
        ];

        return $messages;
    }

    private function flattenUnsignedToolMessagesInPayload(array $messages): array
    {
        $flattened = [];
        $count = count($messages);

        for ($i = 0; $i < $count; $i++) {
            $msg = $messages[$i];
            if (($msg['role'] ?? '') === 'assistant' && !empty($msg['tool_calls']) && !array_key_exists('reasoning_content', $msg)) {
                $pendingCalls = is_array($msg['tool_calls']) ? $msg['tool_calls'] : [];
                $toolResults = [];
                while (($i + 1) < $count && ($messages[$i + 1]['role'] ?? '') === 'tool') {
                    $i++;
                    $toolMsg = $messages[$i];
                    $callId = (string) ($toolMsg['tool_call_id'] ?? '');
                    $toolName = 'tool';
                    foreach ($pendingCalls as $pc) {
                        if (($pc['id'] ?? '') === $callId) {
                            $toolName = (string) ($pc['function']['name'] ?? 'tool');
                            break;
                        }
                    }
                    $toolResults[] = [
                        'call_id' => $callId,
                        'tool' => $toolName,
                        'result' => (string) ($toolMsg['content'] ?? ''),
                    ];
                }

                $flattened = $this->appendFlattenedOpenAiContinuation($flattened, $pendingCalls, $toolResults);
                continue;
            }

            $flattened[] = $msg;
        }

        return $flattened;
    }
}
