/**
 * Katalog Resmi ID Model AI Terkini (Generasi 2026)
 * Meliputi jajaran model aktif & terbaru:
 * - Google Gemini: Gemini 4 (Carbon/Hydrogen/Argon/Neon), Gemini 3.8/3.7/3.6 Flash, Gemini 3.5/3.1 Flash Lite, Gemini 3.1 Pro Preview, Gemini 2.5 (Pro/Flash/Lite), Gemma 4 31B IT
 * - OpenAI / Codex: GPT-6 (Astra/Sol/Terra/Luna), GPT-5.6 (Sol/Terra/Luna), GPT-5.4/5.3/5.2/5.1/5, Codex (/v1/responses), o4-mini & o3
 * - Anthropic: Claude 5.5 (Opus/Sonnet/Haiku), Fable 5.2/5.1, Claude 4.6 & 4.5
 * - DeepSeek: DeepSeek-V4-Pro, DeepSeek-V4.1-Flash, DeepSeek-V3/R1
 * - xAI (Grok), Mistral AI, Groq Cloud, OpenRouter, Perplexity, Cohere, dan Ollama Local
 */

export const AI_MODELS_CATALOG = [
    {
        family: 'Google Gemini (Lini 4, 3.8, 3.7, 3.6, 3.5, 3.1 & 2.5 2026)',
        key: 'gemini',
        defaultBaseUrl: 'https://generativelanguage.googleapis.com/v1beta/openai',
        models: [
            { id: 'gemini-3.8-flash', name: 'Gemini 3.8 Flash', tag: 'Generasi 3.8 Flash Berkecepatan Tinggi (Thinking Budget Teroptimasi)' },
            { id: 'gemini-3.7-flash', name: 'Gemini 3.7 Flash', tag: 'Generasi 3.7 Flash Responsif untuk Coding & UI' },
            { id: 'gemini-3.6-flash', name: 'Gemini 3.6 Flash', tag: 'Generasi 3.6 Flash Seimbang Penalaran & Kecepatan' },
            { id: 'gemini-3.5-flash-lite', name: 'Gemini 3.5 Flash Lite', tag: 'Generasi 3.5 Flash Lite Cepat & Efisien' },
            { id: 'gemini-3.1-pro-preview', name: 'Gemini 3.1 Pro Preview', tag: 'Frontier Reasoning Generasi 3.x untuk Arsitektur Kompleks' },
            { id: 'gemini-3.1-flash-lite', name: 'Gemini 3.1 Flash Lite', tag: 'Ultra Ringan & Aktif untuk Tugas Web Cepat' },
            { id: 'gemini-3.1-flash-lite-preview', name: 'Gemini 3.1 Flash Lite Preview', tag: 'Preview Flash Lite Generasi 3.1' },
            { id: 'gemini-3-flash-preview', name: 'Gemini 3 Flash Preview', tag: 'Preview Awal Generasi Gemini 3' },
            { id: 'gemini-4-carbon', name: 'Gemini 4 Carbon', tag: 'Deep Frontier Reasoning 2026 dengan Konteks Besar 1M Token' },
            { id: 'gemini-4-hydrogen', name: 'Gemini 4 Hydrogen', tag: 'Agentic Software Engineering Berkecepatan Tinggi' },
            { id: 'gemini-4-argon', name: 'Gemini 4 Argon', tag: 'Balanced Frontier Reasoning Generasi 4' },
            { id: 'gemini-4-neon', name: 'Gemini 4 Neon', tag: 'Ultra-Fast Lightweight Generasi 4' },
            { id: 'gemini-2.5-pro', name: 'Gemini 2.5 Pro', tag: 'Model Penalaran Kompleks Generasi 2.5' },
            { id: 'gemini-2.5-flash', name: 'Gemini 2.5 Flash', tag: 'Model Stabil & Kilat Generasi 2.5' },
            { id: 'gemini-2.5-flash-lite', name: 'Gemini 2.5 Flash Lite', tag: 'Varian Ringan Ultra Cepat Generasi 2.5' },
            { id: 'gemma-4-31b-it', name: 'Gemma 4 31B IT', tag: 'Google Open Weights Generasi 4 Instruksi & Kode' },
        ],
    },
    {
        family: 'OpenAI (Lini GPT-6, GPT-5.6, GPT-5.4 - GPT-5 & Codex 2026)',
        key: 'openai',
        defaultBaseUrl: 'https://api.openai.com/v1',
        models: [
            { id: 'gpt-6.2-astra', name: 'GPT-6.2 Astra', tag: 'Flagship Terunggul 2026: Proyek Kompleks End-to-End' },
            { id: 'gpt-6-astra', name: 'GPT-6 Astra', tag: 'Frontier Reasoning & Rekayasa Web Penuh 2026' },
            { id: 'gpt-6.2-sol', name: 'GPT-6.2 Sol', tag: 'Workhorse Utama 2026 untuk Coding Fullstack & Agen' },
            { id: 'gpt-6.1-sol', name: 'GPT-6.1 Sol', tag: 'Workhorse Profesional Presisi Tinggi & Efisien' },
            { id: 'gpt-6-sol', name: 'GPT-6 Sol', tag: 'Model Stabil Lini Sol Generasi 6' },
            { id: 'gpt-6.1-terra', name: 'GPT-6.1 Terra', tag: 'Penalaran Visual Cepat & UI/UX' },
            { id: 'gpt-6-terra', name: 'GPT-6 Terra', tag: 'Model Multimodal & Komputasi Antarmuka Lini Terra' },
            { id: 'gpt-6-luna', name: 'GPT-6 Luna', tag: 'Efisien Berkecepatan Tinggi Lini Luna Generasi 6' },
            { id: 'gpt-5.6-sol', name: 'GPT-5.6 Sol', tag: 'Generasi 5.6 Workhorse Andal untuk Rekayasa Kode' },
            { id: 'gpt-5.6-terra', name: 'GPT-5.6 Terra', tag: 'Generasi 5.6 Multimodal Visual & Desain Web' },
            { id: 'gpt-5.6-luna', name: 'GPT-5.6 Luna', tag: 'Generasi 5.6 Ringan & Respons Cepat' },
            { id: 'gpt-5.6-sol-review', name: 'GPT-5.6 Sol Review', tag: 'Varian Evaluasi Kualitas Kode & Arsitektur' },
            { id: 'gpt-5.6-terra-review', name: 'GPT-5.6 Terra Review', tag: 'Varian Evaluasi UI/UX & Desain' },
            { id: 'gpt-5.6-luna-review', name: 'GPT-5.6 Luna Review', tag: 'Varian Verifikasi Cepat Sintaks & Log' },
            { id: 'gpt-5.4', name: 'GPT-5.4', tag: 'Flagship Generasi 5.4 Lengkap untuk Fullstack Web & Tool Use' },
            { id: 'gpt-5.4-mini', name: 'GPT-5.4 Mini', tag: 'Cepat, Akurat & Hemat Biaya untuk Coding Harian' },
            { id: 'gpt-5.4-nano', name: 'GPT-5.4 Nano', tag: 'Ultra-Cepat & Ekonomis untuk Iterasi Cepat' },
            { id: 'gpt-5.3-codex', name: 'GPT-5.3 Codex', tag: 'Spesialis Rekayasa Kode via /v1/responses API' },
            { id: 'gpt-5.2', name: 'GPT-5.2', tag: 'Generasi 5.2 Stabil untuk Aplikasi Web Fullstack' },
            { id: 'gpt-5.2-codex', name: 'GPT-5.2 Codex', tag: 'Spesialis Coding 5.2 via /v1/responses API' },
            { id: 'gpt-5.1', name: 'GPT-5.1', tag: 'Generasi 5.1 Andal & Respons Cepat' },
            { id: 'gpt-5.1-codex', name: 'GPT-5.1 Codex', tag: 'Spesialis Coding 5.1 via /v1/responses API' },
            { id: 'gpt-5', name: 'GPT-5', tag: 'Flagship Dasar Generasi 5 OpenAI API' },
            { id: 'gpt-5-mini', name: 'GPT-5 Mini', tag: 'Varian Ringan & Hemat Generasi 5' },
            { id: 'gpt-5-nano', name: 'GPT-5 Nano', tag: 'Varian Ultra-Ringan Generasi 5' },
            { id: 'codex-mini-latest', name: 'Codex Mini (Latest)', tag: 'Model Coding Ringan Khusus via /v1/responses' },
            { id: 'o4-mini', name: 'OpenAI o4-mini', tag: 'Penalaran Logika Cepat & Arsitektur Teknis' },
            { id: 'o3-pro', name: 'OpenAI o3-pro', tag: 'Penalaran Tingkat Lanjut Kapasitas Tinggi' },
            { id: 'o3', name: 'OpenAI o3', tag: 'Model Penalaran Mendalam Generasi o3' },
        ],
    },
    {
        family: 'Anthropic Claude (Generasi 5.5, 4.6 & 4.5 2026)',
        key: 'anthropic',
        defaultBaseUrl: 'https://api.anthropic.com/v1',
        models: [
            { id: 'claude-opus-5-5', name: 'Claude Opus 5.5', tag: 'Flagship Frontier Terunggul 2026' },
            { id: 'claude-sonnet-5-5', name: 'Claude Sonnet 5.5', tag: 'Standar Emas Rekayasa Web & Agentic Coding' },
            { id: 'claude-haiku-5-5', name: 'Claude Haiku 5.5', tag: 'Ultra Cepat, Responsif & Hemat Biaya' },
            { id: 'claude-fable-5-2', name: 'Claude Fable 5.2', tag: 'Spesialis Kreativitas Desain & Konten Web' },
            { id: 'claude-fable-5-1', name: 'Claude Fable 5.1', tag: 'Iterasi Fable untuk Konten Kreatif' },
            { id: 'claude-opus-4-6', name: 'Claude Opus 4.6', tag: 'Flagship Reasoning 4.6 & Arsitektur Database' },
            { id: 'claude-sonnet-4-6', name: 'Claude Sonnet 4.6', tag: 'Workhorse 4.6 Konteks Panjang & Fullstack Coding' },
            { id: 'claude-opus-4-5', name: 'Claude Opus 4.5', tag: 'Generasi 4.5 Opus untuk Debugging Kompleks' },
            { id: 'claude-sonnet-4-5', name: 'Claude Sonnet 4.5', tag: 'Generasi 4.5 Sonnet Stabil & Seimbang' },
            { id: 'claude-haiku-4-5', name: 'Claude Haiku 4.5', tag: 'Generasi 4.5 Haiku Respons Instan' },
        ],
    },
    {
        family: 'DeepSeek (Generasi V4 & Flash 2026)',
        key: 'deepseek',
        defaultBaseUrl: 'https://api.deepseek.com/v1',
        models: [
            { id: 'deepseek-v4-pro', name: 'DeepSeek-V4-Pro', tag: 'Flagship Terkini V4 MoE Konteks 1M Token' },
            { id: 'deepseek-flash', name: 'DeepSeek-V4.1-Flash', tag: 'Generasi V4.1 Ultra Cepat Multimodal' },
            { id: 'deepseek-v4-flash', name: 'DeepSeek-V4 Flash', tag: 'Model Cepat Generasi V4' },
            { id: 'deepseek-chat', name: 'DeepSeek Chat', tag: 'Alias Resmi DeepSeek API' },
            { id: 'deepseek-ai/DeepSeek-V3', name: 'DeepSeek-V3 (Router)', tag: 'Identifier Standar Gateway Router' },
            { id: 'deepseek-ai/DeepSeek-R1', name: 'DeepSeek-R1 (Router)', tag: 'Identifier Mode Penalaran di Gateway' },
        ],
    },
    {
        family: 'xAI (Grok 3 & Grok 2 2026)',
        key: 'xai',
        defaultBaseUrl: 'https://api.x.ai/v1',
        models: [
            { id: 'grok-3', name: 'Grok 3', tag: 'Flagship xAI: Penalaran Luas & Analisis Kode' },
            { id: 'grok-3-mini', name: 'Grok 3 Mini', tag: 'Varian Ringan Cepat & Efisien' },
            { id: 'grok-2', name: 'Grok 2', tag: 'Model Standar Generasi 2 xAI' },
            { id: 'grok-2-vision-1212', name: 'Grok 2 Vision', tag: 'Multimodal Vision & Teks' },
        ],
    },
    {
        family: 'Mistral AI (Codestral & Devstral 2026)',
        key: 'mistral',
        defaultBaseUrl: 'https://api.mistral.ai/v1',
        models: [
            { id: 'codestral-latest', name: 'Codestral (Latest)', tag: 'Spesialis Rekayasa Kode Fullstack 256k Konteks' },
            { id: 'devstral', name: 'Devstral', tag: 'Model Agentic Khusus Rekayasa Perangkat Lunak 2026' },
            { id: 'mistral-large-latest', name: 'Mistral Large (Latest)', tag: 'Model Flagship Mistral Multimodal' },
            { id: 'mistral-small-latest', name: 'Mistral Small (Latest)', tag: 'Cepat & Hemat Biaya' },
            { id: 'ministral-8b-latest', name: 'Ministral 8B', tag: 'Model Ringan Berkecepatan Tinggi' },
            { id: 'pixtral-large-latest', name: 'Pixtral Large', tag: 'Flagship Multimodal Vision untuk Analisis UI' },
        ],
    },
    {
        family: 'Groq Cloud (LPU Ultra-Fast & GPT-OSS 2026)',
        key: 'groq',
        defaultBaseUrl: 'https://api.groq.com/openai/v1',
        models: [
            { id: 'openai/gpt-oss-120b', name: 'OpenAI GPT-OSS 120B', tag: 'Open Weights Flagship di Akselerator Groq LPU' },
            { id: 'openai/gpt-oss-20b', name: 'OpenAI GPT-OSS 20B', tag: 'Open Weights Ringan Kecepatan Tinggi' },
            { id: 'qwen/qwen3.8-27b', name: 'Qwen 3.8 27B', tag: 'Generasi Terbaru Qwen Multilingual & Coding' },
            { id: 'llama-3.3-70b-versatile', name: 'Llama 3.3 70B Versatile', tag: 'Meta Llama Berkecepatan Tinggi' },
            { id: 'deepseek-r1-distill-llama-70b', name: 'DeepSeek-R1 Distill Llama 70B', tag: 'Penalaran DeepSeek di Mesin Groq' },
            { id: 'qwen-2.5-coder-32b', name: 'Qwen 2.5 Coder 32B', tag: 'Spesialis Rekayasa Perangkat Lunak' },
        ],
    },
    {
        family: 'OpenRouter (Multi-Provider Gateway 2026)',
        key: 'openrouter',
        defaultBaseUrl: 'https://openrouter.ai/api/v1',
        models: [
            { id: 'google/gemini-3.8-flash', name: 'Gemini 3.8 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.7-flash', name: 'Gemini 3.7 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.6-flash', name: 'Gemini 3.6 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.5-flash-lite', name: 'Gemini 3.5 Flash Lite', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.1-pro-preview', name: 'Gemini 3.1 Pro Preview', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-4-carbon', name: 'Gemini 4 Carbon', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-4-hydrogen', name: 'Gemini 4 Hydrogen', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-4-argon', name: 'Gemini 4 Argon', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemma-4-31b-it', name: 'Gemma 4 31B IT', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.2-astra', name: 'GPT-6.2 Astra', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6-astra', name: 'GPT-6 Astra', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.2-sol', name: 'GPT-6.2 Sol', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.1-sol', name: 'GPT-6.1 Sol', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.1-terra', name: 'GPT-6.1 Terra', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6-luna', name: 'GPT-6 Luna', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.6-sol', name: 'GPT-5.6 Sol', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.6-terra', name: 'GPT-5.6 Terra', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.4', name: 'GPT-5.4', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.3-codex', name: 'GPT-5.3 Codex', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.2', name: 'GPT-5.2', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.1', name: 'GPT-5.1', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5', name: 'GPT-5', tag: 'via OpenRouter Gateway' },
            { id: 'openai/o4-mini', name: 'OpenAI o4-mini', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-sonnet-5-5', name: 'Claude Sonnet 5.5', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-opus-5-5', name: 'Claude Opus 5.5', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-sonnet-4-6', name: 'Claude Sonnet 4.6', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-opus-4-6', name: 'Claude Opus 4.6', tag: 'via OpenRouter Gateway' },
            { id: 'deepseek/deepseek-v4-pro', name: 'DeepSeek V4 Pro', tag: 'via OpenRouter Gateway' },
            { id: 'deepseek/deepseek-flash', name: 'DeepSeek V4.1 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'x-ai/grok-3', name: 'Grok 3', tag: 'via OpenRouter Gateway' },
            { id: 'mistralai/codestral-latest', name: 'Codestral Latest', tag: 'via OpenRouter Gateway' },
            { id: 'meta-llama/llama-3.3-70b-instruct', name: 'Llama 3.3 70B Instruct', tag: 'via Gateway' },
            { id: 'qwen/qwen-2.5-coder-32b-instruct', name: 'Qwen 2.5 Coder 32B', tag: 'via Gateway' },
        ],
    },
    {
        family: 'Perplexity AI',
        key: 'perplexity',
        defaultBaseUrl: 'https://api.perplexity.ai',
        models: [
            { id: 'sonar-pro', name: 'Sonar Pro', tag: 'Riset & Pencarian Online Lanjutan' },
            { id: 'sonar', name: 'Sonar', tag: 'Pencarian Web Cepat' },
            { id: 'sonar-reasoning-pro', name: 'Sonar Reasoning Pro', tag: 'Riset dengan Deep Chain-of-Thought' },
            { id: 'sonar-reasoning', name: 'Sonar Reasoning', tag: 'Penalaran Web Seimbang' },
        ],
    },
    {
        family: 'Cohere',
        key: 'cohere',
        defaultBaseUrl: 'https://api.cohere.ai/compatibility/v1',
        models: [
            { id: 'command-r-plus', name: 'Command R+', tag: 'Flagship Enterprise RAG' },
            { id: 'command-r', name: 'Command R', tag: 'Cepat & Efisien' },
        ],
    },
    {
        family: 'Ollama / Local VPS (Self-Hosted LLM)',
        key: 'ollama',
        defaultBaseUrl: 'http://localhost:11434/v1',
        models: [
            { id: 'qwen2.5-coder:32b', name: 'Qwen 2.5 Coder (32B)', tag: 'Direkomendasikan untuk Web Builder Lokal' },
            { id: 'deepseek-r1:70b', name: 'DeepSeek R1 (70B)', tag: 'Penalaran Logika Offline' },
            { id: 'llama3.3:70b', name: 'Llama 3.3 (70B)', tag: 'Meta Llama Terkini di Server Lokal' },
            { id: 'phi4:14b', name: 'Microsoft Phi-4 (14B)', tag: 'Penalaran Matematika & Kode' },
            { id: 'mistral:7b', name: 'Mistral (7B)', tag: 'Mistral Lokal Ringan' },
        ],
    },
];

/**
 * Deteksi keluarga provider dari nama atau URL endpoint
 */
export function detectProviderFamily(name = '', baseUrl = '') {
    const text = `${name} ${baseUrl}`.toLowerCase();
    if (text.includes('claude') || text.includes('anthropic')) return 'anthropic';
    if (text.includes('gemini') || text.includes('google') || text.includes('generativelanguage') || text.includes('gemma')) return 'gemini';
    if (text.includes('deepseek')) return 'deepseek';
    if (text.includes('groq')) return 'groq';
    if (text.includes('openrouter')) return 'openrouter';
    if (text.includes('grok') || text.includes('x.ai') || text.includes('xai')) return 'xai';
    if (text.includes('mistral') || text.includes('codestral') || text.includes('devstral')) return 'mistral';
    if (text.includes('perplexity') || text.includes('sonar')) return 'perplexity';
    if (text.includes('cohere')) return 'cohere';
    if (text.includes('ollama') || text.includes('11434') || text.includes('localhost')) return 'ollama';
    if (
        text.includes('openai') ||
        text.includes('gpt') ||
        text.includes('astra') ||
        text.includes('sol') ||
        text.includes('terra') ||
        text.includes('luna') ||
        text.includes('codex')
    ) {
        return 'openai';
    }
    return 'gemini';
}

/**
 * Pecah string model_id menjadi array model bersih
 */
export function parseModelStack(modelIdString = '') {
    if (!modelIdString || typeof modelIdString !== 'string') return [];
    return modelIdString
        .split(',')
        .map((s) => s.trim())
        .filter((s) => s.length > 0);
}

/**
 * Gabung array model menjadi string dipisah koma
 */
export function serializeModelStack(modelArray = []) {
    return modelArray.filter(Boolean).join(', ');
}
