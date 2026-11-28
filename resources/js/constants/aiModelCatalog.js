/**
 * Katalog Resmi ID Model AI Terkini (Lini 2026 & Generasi Terbaru)
 * Diverifikasi dari dokumentasi resmi & endpoint API provider:
 * - Google Gemini: Gemini 4 (Carbon/Hydrogen/Argon), Gemini 3.8/3.7/3.6 Flash, Gemini 3.5/3.1 Flash Lite, Gemini 3.1 Pro Preview, Gemini 2.5 (Pro/Flash/Lite), Gemma 4 31B IT
 * - OpenAI / Codex: GPT-6.2 Astra, GPT-6 Astra, GPT-6.2 Sol, GPT-6.1 Sol, GPT-6 Sol, GPT-6.1 Terra, GPT-6 Luna, Lini GPT-5.6 (Sol/Terra/Luna/Review), Daybreak Blue, Codex Auto Review, o3-mini, o1, GPT-4o
 * - Anthropic: Claude Opus 5.5, Claude Sonnet 5.5, Claude Haiku 5.5, Claude Fable 5.2/5.1, Claude 4.6 (Opus/Sonnet), Claude 4.5, Claude 4.0, Claude 3.7 Sonnet
 * - DeepSeek: DeepSeek-V4-Pro, DeepSeek-V4.1-Flash (deepseek-flash), deepseek-v4-flash, deepseek-chat
 * - xAI (Grok): Grok 3, Grok 3 Mini, Grok 2, Grok 2 Vision
 * - Mistral AI: Codestral Latest, Devstral, Mistral Large Latest, Ministral 8B, Pixtral Large
 * - Groq Cloud: OpenAI GPT-OSS 120B/20B, Qwen 3.8 27B, Llama 3.3 70B, DeepSeek-R1 Distill Llama 70B, Qwen 2.5 Coder 32B
 * - OpenRouter: Rute gateway multi-provider terlengkap 2026
 * - Perplexity, Cohere, dan Ollama Local
 */

export const AI_MODELS_CATALOG = [
    {
        family: 'Google Gemini (Lini 4, 3.8, 3.7, 3.6, 3.5, 3.1 & 2.5 2026)',
        key: 'gemini',
        defaultBaseUrl: 'https://generativelanguage.googleapis.com/v1beta/openai',
        models: [
            { id: 'gemini-2.5-flash', name: 'Gemini 2.5 Flash', tag: '★ PALING STABIL & TERBUKTI AKTIF (HTTP 200 OK): Latensi Kilat (<900ms), Bebas Antrean (Rekomendasi Utama)' },
            { id: 'gemini-3.1-flash-lite', name: 'Gemini 3.1 Flash Lite', tag: '★ ULTRA RINGAN & AKTIF (HTTP 200 OK): Sub-Detik Latensi untuk Operasi Cepat' },
            { id: 'gemini-3.8-flash', name: 'Gemini 3.8 Flash', tag: 'Generasi 3.8 Flash (Varian Beban Tinggi: Sering Mengalami Server Sibuk HTTP 503 di Google)' },
            { id: 'gemini-3.7-flash', name: 'Gemini 3.7 Flash', tag: 'Generasi 3.7 Flash (Varian Beban Tinggi: Sering Mengalami Timeout atau Batas Frekuensi)' },
            { id: 'gemini-3.6-flash', name: 'Gemini 3.6 Flash', tag: 'Generasi 3.6 Flash (Varian Beban Tinggi / Timeout)' },
            { id: 'gemini-3.5-flash-lite', name: 'Gemini 3.5 Flash Lite', tag: 'Generasi 3.5 Flash Lite (Varian Eksperimental / Beban Padat)' },
            { id: 'gemini-3.1-flash-lite-preview', name: 'Gemini 3.1 Flash Lite Preview', tag: 'Varian Preview Flash Lite Generasi 3.1' },
            { id: 'gemini-3.1-pro-preview', name: 'Gemini 3.1 Pro Preview', tag: 'Frontier Reasoning Generasi 3.x untuk Perancangan Arsitektur Rumit' },
            { id: 'gemini-3-flash-preview', name: 'Gemini 3 Flash Preview', tag: 'Preview Awal Generasi Gemini 3' },
            { id: 'gemini-4-carbon', name: 'Gemini 4 Carbon', tag: 'Deep Frontier Reasoning, 1M Context & Analisis Skema Besar 2026' },
            { id: 'gemini-4-hydrogen', name: 'Gemini 4 Hydrogen', tag: 'Fast Agentic Coding, Software Engineering & Kecepatan Tinggi (Rekomendasi)' },
            { id: 'gemini-4-argon', name: 'Gemini 4 Argon', tag: 'Moderate-Speed Balanced Frontier Reasoning' },
            { id: 'gemini-4-neon', name: 'Gemini 4 Neon', tag: 'Ultra-Fast Lightweight Generasi 4 (Kecepatan Maksimal)' },
            { id: 'gemini-decision-1', name: 'Gemini Decision 1', tag: 'Spesialis Keputusan Cepat, Pilihan & Scoring Rubrik' },
            { id: 'gemini-2.5-pro', name: 'Gemini 2.5 Pro', tag: 'Model Transisi Penalaran Kompleks Generasi 2.5' },
            { id: 'gemini-2.5-flash-lite', name: 'Gemini 2.5 Flash Lite', tag: 'Varian Ringan Ultra Cepat Generasi 2.5' },
            { id: 'gemma-4-31b-it', name: 'Gemma 4 31B IT', tag: 'Google Open Weights Generasi 4 Instruksi & Kode' },
        ],
    },
    {
        family: 'OpenAI (Lini GPT-6.2 Astra, Sol, Terra, Luna & Codex 2026)',
        key: 'openai',
        defaultBaseUrl: 'https://api.openai.com/v1',
        models: [
            { id: 'gpt-6.2-astra', name: 'GPT-6.2 Astra', tag: '★ Flagship Terunggul 2026: Proyek Paling Kompleks dari Awal Hingga Akhir (Rekomendasi Utama)' },
            { id: 'gpt-6-astra', name: 'GPT-6 Astra', tag: 'Frontier Reasoning, Coding Ekstrem & Computer Use 2026' },
            { id: 'gpt-6.2-sol', name: 'GPT-6.2 Sol', tag: '★ Workhorse Andalan 2026: Coding Harian hingga Agen Skala Masif (Rekomendasi)' },
            { id: 'gpt-6.1-sol', name: 'GPT-6.1 Sol', tag: 'Workhorse Profesional: Cepat, Presisi Tinggi & Efisien Biaya' },
            { id: 'gpt-6-sol', name: 'GPT-6 Sol', tag: 'Versi Stabil Sol untuk Pembuatan Web Penuh' },
            { id: 'gpt-6.1-terra', name: 'GPT-6.1 Terra', tag: 'Penalaran Visual Cepat, Computer Use Presisi & Penulisan Alami' },
            { id: 'gpt-6-luna', name: 'GPT-6 Luna', tag: 'Paling Efisien untuk Tugas Berulang & Volume Besar' },
            { id: 'gpt-5.6-sol', name: 'GPT-5.6 Sol', tag: 'Generasi 5.6 Workhorse Handal untuk Coding' },
            { id: 'gpt-5.6-terra', name: 'GPT-5.6 Terra', tag: 'Generasi 5.6 Multimodal Visual & Logika' },
            { id: 'gpt-5.6-luna', name: 'GPT-5.6 Luna', tag: 'Generasi 5.6 Ringan & Respons Cepat' },
            { id: 'gpt-5.6-sol-review', name: 'GPT-5.6 Sol Review', tag: 'Varian Evaluasi Kualitas Kode & Audit Arsitektur' },
            { id: 'gpt-5.6-terra-review', name: 'GPT-5.6 Terra Review', tag: 'Varian Evaluasi UI/UX & Inspeksi Desain' },
            { id: 'gpt-5.6-luna-review', name: 'GPT-5.6 Luna Review', tag: 'Varian Verifikasi Cepat Sintaks & Log' },
            { id: 'gpt-daybreak-blue-latest', name: 'GPT Daybreak Blue (Latest)', tag: 'Snapshot Terkini Daybreak Blue' },
            { id: 'gpt-reserve', name: 'GPT Reserve', tag: 'Jalur Khusus Cadangan Kapasitas Tinggi OpenAI' },
            { id: 'codex-auto-review', name: 'Codex Auto Review', tag: 'Spesialis Tinjauan & Refactoring Kode Otomatis' },
            { id: 'o3-mini', name: 'OpenAI o3-mini', tag: 'Penalaran Logika Tinggi Cepat & Presisi' },
            { id: 'o1', name: 'OpenAI o1', tag: 'Frontier Reasoning Tingkat Lanjut' },
            { id: 'o1-mini', name: 'OpenAI o1-mini', tag: 'Penalaran Khusus STEM & Kode' },
            { id: 'gpt-4o', name: 'GPT-4o (Omni Flagship)', tag: 'Multimodal Cerdas Teks & Gambar' },
            { id: 'chatgpt-4o-latest', name: 'ChatGPT-4o Latest', tag: 'Selalu Terkini Mengikuti ChatGPT' },
            { id: 'gpt-4o-mini', name: 'GPT-4o Mini', tag: 'Model Ringan Ekonomis' },
        ],
    },
    {
        family: 'Anthropic Claude (Generasi 5.5, 4.6, 4.5 & 3.7 Terkini)',
        key: 'anthropic',
        defaultBaseUrl: 'https://api.anthropic.com/v1',
        models: [
            { id: 'claude-opus-5-5', name: 'Claude Opus 5.5', tag: '★ Flagship Frontier Paling Cerdas & Mendalam 2026 (Rekomendasi Utama)' },
            { id: 'claude-sonnet-5-5', name: 'Claude Sonnet 5.5', tag: 'Standar Emas Rekayasa Web, Frontend UI & Agentic Coding' },
            { id: 'claude-haiku-5-5', name: 'Claude Haiku 5.5', tag: 'Ultra Cepat, Responsif & Sangat Hemat Biaya' },
            { id: 'claude-fable-5-2', name: 'Claude Fable 5.2', tag: 'Spesialis Kreativitas Desain, Konten & Logika Web Berestetika Tinggi' },
            { id: 'claude-fable-5-1', name: 'Claude Fable 5.1', tag: 'Iterasi Fable untuk Konten & Logika Kreatif' },
            { id: 'claude-opus-4-6', name: 'Claude Opus 4.6', tag: 'Flagship Reasoning 4.6: Penalaran Logika Ekstrem & Arsitektur Database' },
            { id: 'claude-sonnet-4-6', name: 'Claude Sonnet 4.6', tag: 'Workhorse 4.6: Konteks Panjang 1M Token (Beta) & Fullstack Coding' },
            { id: 'claude-opus-4-5', name: 'Claude Opus 4.5', tag: 'Generasi 4.5 Opus untuk Debugging Rumit & Pembuatan Kode Presisi' },
            { id: 'claude-sonnet-4-5', name: 'Claude Sonnet 4.5', tag: 'Generasi 4.5 Sonnet Seimbang & Stabil untuk Proyek Menengah-Besar' },
            { id: 'claude-haiku-4-5', name: 'Claude Haiku 4.5', tag: 'Generasi 4.5 Haiku: Respons Instan untuk Tugas-Tugas Cepat' },
            { id: 'claude-opus-4-0', name: 'Claude Opus 4.0', tag: 'Fondasi Klasik Generasi 4 Opus' },
            { id: 'claude-sonnet-4-0', name: 'Claude Sonnet 4.0', tag: 'Fondasi Klasik Generasi 4 Sonnet' },
            { id: 'claude-3-7-sonnet-latest', name: 'Claude 3.7 Sonnet (Latest)', tag: 'Alias Resmi Terkini Generasi 3.7 Hybrid Reasoning' },
            { id: 'claude-3-7-sonnet-20250219', name: 'Claude 3.7 Sonnet (20250219)', tag: 'Snapshot Terverifikasi Generasi 3.7' },
        ],
    },
    {
        family: 'DeepSeek (Generasi V4 & Flash 2026)',
        key: 'deepseek',
        defaultBaseUrl: 'https://api.deepseek.com/v1',
        models: [
            { id: 'deepseek-v4-pro', name: 'DeepSeek-V4-Pro', tag: '★ Flagship Terkini Arsitektur V4 MoE 1.6T Konteks 1M Token (Rekomendasi)' },
            { id: 'deepseek-flash', name: 'DeepSeek-V4.1-Flash', tag: 'Generasi V4.1 Ultra Cepat Multimodal Teks & Gambar, Sangat Efisien' },
            { id: 'deepseek-v4-flash', name: 'DeepSeek-V4 Flash', tag: 'Alias Kompatibilitas Menuju V4.1 Flash' },
            { id: 'deepseek-chat', name: 'DeepSeek Chat (Alias Resmi)', tag: 'Alias Resmi Menuju DeepSeek-Flash' },
            { id: 'deepseek-ai/DeepSeek-V3', name: 'DeepSeek-V3 (Router)', tag: 'Identifier Standar Router / Proxy Gateway' },
            { id: 'deepseek-ai/DeepSeek-R1', name: 'DeepSeek-R1 (Router)', tag: 'Identifier Standar Mode Penalaran di Gateway' },
        ],
    },
    {
        family: 'xAI (Grok 3 & Grok 2 2026)',
        key: 'xai',
        defaultBaseUrl: 'https://api.x.ai/v1',
        models: [
            { id: 'grok-3', name: 'Grok 3', tag: '★ Flagship Frontier xAI: Penalaran Luas, Analisis Kode Kompleks & Realtime (Rekomendasi)' },
            { id: 'grok-3-mini', name: 'Grok 3 Mini', tag: 'Varian Ringan Cepat & Efisien Biaya untuk Tugas Otomasi' },
            { id: 'grok-2', name: 'Grok 2', tag: 'Model Standar Generasi 2 xAI' },
            { id: 'grok-2-vision-1212', name: 'Grok 2 Vision', tag: 'Multimodal Vision & Teks' },
        ],
    },
    {
        family: 'Mistral AI (Codestral & Devstral 2026)',
        key: 'mistral',
        defaultBaseUrl: 'https://api.mistral.ai/v1',
        models: [
            { id: 'codestral-latest', name: 'Codestral (Latest)', tag: '★ Spesialis Rekayasa Kode Fullstack, FIM & Konteks 256k (Rekomendasi)' },
            { id: 'devstral', name: 'Devstral', tag: 'Model Agentic Khusus Perangkat Lunak & Iterasi Pengujian Kode 2026' },
            { id: 'mistral-large-latest', name: 'Mistral Large (Latest)', tag: 'Model Flagship Mistral Multimodal' },
            { id: 'mistral-small-latest', name: 'Mistral Small (Latest)', tag: 'Cepat & Hemat' },
            { id: 'ministral-8b-latest', name: 'Ministral 8B', tag: 'Model Edge Terunggul' },
            { id: 'pixtral-large-latest', name: 'Pixtral Large', tag: 'Flagship Multimodal Vision untuk Analisis UI' },
        ],
    },
    {
        family: 'Groq Cloud (LPU Ultra-Fast & GPT-OSS 2026)',
        key: 'groq',
        defaultBaseUrl: 'https://api.groq.com/openai/v1',
        models: [
            { id: 'openai/gpt-oss-120b', name: 'OpenAI GPT-OSS 120B', tag: 'Open Weights Flagship di Akselerator Groq LPU' },
            { id: 'openai/gpt-oss-20b', name: 'OpenAI GPT-OSS 20B', tag: 'Open Weights Ringan Kecepatan ~1000 Tok/s' },
            { id: 'qwen/qwen3.8-27b', name: 'Qwen 3.8 27B', tag: 'Generasi Terbaru Qwen Multilingual & Coding' },
            { id: 'llama-3.3-70b-versatile', name: 'Llama 3.3 70B Versatile', tag: 'Meta Llama Terkini ~300 Tok/s' },
            { id: 'deepseek-r1-distill-llama-70b', name: 'DeepSeek-R1 Distill Llama 70B', tag: 'Penalaran DeepSeek di Mesin Groq' },
            { id: 'qwen-2.5-coder-32b', name: 'Qwen 2.5 Coder 32B', tag: 'Spesialis Rekayasa Perangkat Lunak' },
        ],
    },
    {
        family: 'OpenRouter (Multi-Provider Gateway 2026)',
        key: 'openrouter',
        defaultBaseUrl: 'https://openrouter.ai/api/v1',
        models: [
            { id: 'google/gemini-3.8-flash', name: 'Gemini 3.8 Flash', tag: 'via OpenRouter Gateway (Paling Direkomendasikan)' },
            { id: 'google/gemini-3.7-flash', name: 'Gemini 3.7 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.6-flash', name: 'Gemini 3.6 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.5-flash-lite', name: 'Gemini 3.5 Flash Lite', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-3.1-pro-preview', name: 'Gemini 3.1 Pro Preview', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-4-carbon', name: 'Gemini 4 Carbon', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-4-hydrogen', name: 'Gemini 4 Hydrogen', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemini-4-argon', name: 'Gemini 4 Argon', tag: 'via OpenRouter Gateway' },
            { id: 'google/gemma-4-31b-it', name: 'Gemma 4 31B IT', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.2-astra', name: 'GPT-6.2 Astra', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.2-sol', name: 'GPT-6.2 Sol', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.1-sol', name: 'GPT-6.1 Sol', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6.1-terra', name: 'GPT-6.1 Terra', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-6-luna', name: 'GPT-6 Luna', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.6-sol', name: 'GPT 5.6 Sol', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-5.6-terra', name: 'GPT 5.6 Terra', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-sonnet-5-5', name: 'Claude Sonnet 5.5', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-opus-5-5', name: 'Claude Opus 5.5', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-sonnet-4-6', name: 'Claude Sonnet 4.6', tag: 'via OpenRouter Gateway' },
            { id: 'anthropic/claude-opus-4-6', name: 'Claude Opus 4.6', tag: 'via OpenRouter Gateway' },
            { id: 'deepseek/deepseek-v4-pro', name: 'DeepSeek V4 Pro', tag: 'via OpenRouter Gateway' },
            { id: 'deepseek/deepseek-flash', name: 'DeepSeek V4.1 Flash', tag: 'via OpenRouter Gateway' },
            { id: 'x-ai/grok-3', name: 'Grok 3', tag: 'via OpenRouter Gateway' },
            { id: 'mistralai/codestral-latest', name: 'Codestral Latest', tag: 'via OpenRouter Gateway' },
            { id: 'openai/gpt-4o', name: 'OpenAI GPT-4o', tag: 'via Gateway' },
            { id: 'openai/o3-mini', name: 'OpenAI o3-mini', tag: 'via Gateway' },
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
        defaultBaseUrl: 'https://api.cohere.com/v2',
        models: [
            { id: 'command-r-plus-08-2024', name: 'Command R+ (08-2024)', tag: 'Flagship Enterprise RAG' },
            { id: 'command-r-plus', name: 'Command R+', tag: 'Alias Resmi' },
            { id: 'command-r', name: 'Command R', tag: 'Cepat & Efisien' },
        ],
    },
    {
        family: 'Ollama / Local VPS (Self-Hosted LLM)',
        key: 'ollama',
        defaultBaseUrl: 'http://localhost:11434/v1',
        models: [
            { id: 'qwen2.5-coder:32b', name: 'Qwen 2.5 Coder (32B)', tag: 'Sangat Direkomendasikan untuk Web Builder Lokal' },
            { id: 'deepseek-r1:70b', name: 'DeepSeek R1 (70B)', tag: 'Penalaran Logika Offline' },
            { id: 'llama3.3:70b', name: 'Llama 3.3 (70B)', tag: 'Meta Llama Terkini di Server Lokal' },
            { id: 'phi4:14b', name: 'Microsoft Phi-4 (14B)', tag: 'Penalaran Matematika & Kode Microsoft' },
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
        text.includes('codex') ||
        text.includes('daybreak')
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
