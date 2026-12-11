import React, { useState, useMemo, useRef } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import Modal from '../../Components/Modal';
import axios from 'axios';
import {
    Sparkles,
    ArrowRight,
    ArrowLeft,
    Check,
    Palette,
    Layers,
    Code2,
    FileText,
    UploadCloud,
    CheckCircle2,
    AlertCircle,
    Loader2,
    Image as ImageIcon,
    ThumbsUp,
    ThumbsDown,
    Zap,
    Cpu,
    Database,
    Shield,
    Globe,
    ExternalLink,
    Video,
    Film,
    Square,
} from 'lucide-react';

const isVideoUrl = (url = '') => {
    if (!url || typeof url !== 'string') return false;
    return /\.(mp4|webm|mov)(\?.*)?$/i.test(url) || url.startsWith('data:video/') || (url.startsWith('blob:') && url.includes('video'));
};

export default function CreateProject({ templates = [], baseDomain = '', userCredits = 0, wildcardEnabled = false }) {
    // Current Wizard Step: 1 | 2 | 3 | 4
    const [currentStep, setCurrentStep] = useState(1);

    // Step 1: Info Proyek
    const [name, setName] = useState('');
    const [subdomain, setSubdomain] = useState('');
    const [description, setDescription] = useState('');
    const [requirements, setRequirements] = useState('');
    const [prdFile, setPrdFile] = useState(null);
    const [prdFileName, setPrdFileName] = useState('');

    // Step 2: Pilih Desain
    const [selectedTemplateId, setSelectedTemplateId] = useState(
        templates.length > 0 ? templates[0].id : null
    );
    const [isCustomDesign, setIsCustomDesign] = useState(false);
    const [customDesignMd, setCustomDesignMd] = useState('');
    const [customDesignMdFile, setCustomDesignMdFile] = useState(null);
    const [customDesignMdFileName, setCustomDesignMdFileName] = useState('');
    const customMdFileInputRef = useRef(null);
    const [customScreenshotFile, setCustomScreenshotFile] = useState(null);
    const [customScreenshotPreview, setCustomScreenshotPreview] = useState(null);
    const [viewingDesignMd, setViewingDesignMd] = useState(null);

    // Step 3: Pilih Stack (laravel | nextjs | vitejs)
    const [selectedStack, setSelectedStack] = useState('laravel');

    // Step 4: Generation State & Progress Telemetry
    const [isGenerating, setIsGenerating] = useState(false);
    const [isStopping, setIsStopping] = useState(false);
    const [generationProgress, setGenerationProgress] = useState(0);
    const [currentTaskLabel, setCurrentTaskLabel] = useState('');
    const [errorMsg, setErrorMsg] = useState(null);
    const [cancelNotice, setCancelNotice] = useState(null);
    const stopRequestedRef = useRef(false);
    const activeAbortControllerRef = useRef(null);
    const abortUrlRef = useRef(null);

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    // Analisis Cerdas untuk Merekomendasikan Stack Terbaik Sesuai Deskripsi & PRD
    const stackRecommendation = useMemo(() => {
        const textToAnalyze = `${name} ${description} ${requirements}`.toLowerCase();

        const laravelKeywords = ['toko', 'kasir', 'pos', 'manajemen', 'admin', 'database', 'sql', 'crud', 'keuangan', 'transaksi', 'inventaris', 'produk', 'order', 'gudang', 'backend'];
        const nextKeywords = ['blog', 'portal', 'berita', 'artikel', 'seo', 'konten', 'media', 'publikasi', 'publik', 'landing', 'ssr', 'ranking'];
        const viteKeywords = ['spa', 'cepat', 'interaktif', 'alat', 'tool', 'kalkulator', 'game', 'portofolio', 'reaktif', 'client', 'animasi', 'utilitas'];

        let laravelScore = 0;
        let nextScore = 0;
        let viteScore = 0;

        laravelKeywords.forEach((kw) => { if (textToAnalyze.includes(kw)) laravelScore += 2; });
        nextKeywords.forEach((kw) => { if (textToAnalyze.includes(kw)) nextScore += 2; });
        viteKeywords.forEach((kw) => { if (textToAnalyze.includes(kw)) viteScore += 2; });

        if (nextScore > laravelScore && nextScore > viteScore) {
            return {
                stack: 'nextjs',
                reason: 'Aplikasi Anda berorientasi pada konten, SEO, dan keterbacaan publik tinggi. Next.js menyediakan Server-Side Rendering (SSR) optimal.',
            };
        } else if (viteScore > laravelScore && viteScore > nextScore) {
            return {
                stack: 'vitejs',
                reason: 'Aplikasi Anda membutuhkan interaktivitas klien super cepat dan performa instan tanpa beban server berat. Vite.js adalah pilihan ideal.',
            };
        } else {
            return {
                stack: 'laravel',
                reason: 'Aplikasi Anda memiliki kebutuhan relasi data, tabel dinamis, dan sistem backend yang kuat. Laravel MVC & SQLite PDO adalah fondasi paling kokoh.',
            };
        }
    }, [name, description, requirements]);

    const handlePrdFileChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setPrdFile(file);
            setPrdFileName(file.name);
        }
    };

    const handleCustomScreenshotChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setCustomScreenshotFile(file);
            setCustomScreenshotPreview(URL.createObjectURL(file));
        }
    };

    const handleCustomMdFileUpload = (e) => {
        const file = e.target.files?.[0];
        if (file) {
            setCustomDesignMdFile(file);
            setCustomDesignMdFileName(file.name);
            const reader = new FileReader();
            reader.onload = (event) => {
                setCustomDesignMd(event.target.result || '');
            };
            reader.readAsText(file);
        }
    };

    const handleNextStep1 = (e) => {
        e.preventDefault();
        if (!name.trim() || !description.trim()) {
            setErrorMsg('Harap lengkapi nama dan deskripsi aplikasi.');
            return;
        }
        setErrorMsg(null);
        setCurrentStep(2);
    };

    const handleNextStep2 = () => {
        if (!isCustomDesign && !selectedTemplateId && templates.length > 0) {
            setErrorMsg('Silakan pilih salah satu template desain atau unggah desain kustom Anda.');
            return;
        }
        if (isCustomDesign && !customDesignMd.trim() && !customDesignMdFile && !customScreenshotFile) {
            setErrorMsg('Harap masukkan spesifikasi Design.md (ketik atau unggah berkas .md) atau unggah tangkapan layar desain kustom Anda.');
            return;
        }
        setErrorMsg(null);
        // Otomatis arahkan pilihan stack ke rekomendasi AI jika belum diubah manual
        if (stackRecommendation?.stack) {
            setSelectedStack(stackRecommendation.stack);
        }
        setCurrentStep(3);
    };

    const handleNextStep3 = () => {
        setErrorMsg(null);
        setCurrentStep(4);
    };

    // Pembaca stream NDJSON untuk satu putaran generasi AI (anti-timeout Cloudflare 524)
    const executeGenerationStepStream = async (stepUrl, onFrame, signal = undefined) => {
        const res = await fetch(stepUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'X-Stream-Progress': '1',
                'Accept': 'application/x-ndjson, application/json',
            },
            credentials: 'same-origin',
            signal,
        });

        const contentType = (res.headers.get('content-type') || '').toLowerCase();

        // Jika server atau proxy mengembalikan JSON biasa (error validasi / 503 / non-stream)
        if (contentType.includes('application/json')) {
            const data = await res.json();
            return { httpStatus: res.status, data };
        }

        // Jika proxy mengembalikan halaman HTML error (mis. 502/524/500)
        if (!res.ok && !contentType.includes('ndjson')) {
            return { httpStatus: res.status, data: null };
        }

        if (!res.body) {
            const rawText = await res.text();
            const lines = rawText.split('\n').map((l) => l.trim()).filter(Boolean);
            let finalResult = null;
            for (const line of lines) {
                try {
                    const frame = JSON.parse(line);
                    if (onFrame) onFrame(frame);
                    if (frame.type === 'result') {
                        finalResult = { httpStatus: frame.http_status || res.status, data: frame.data };
                    }
                } catch {}
            }
            return finalResult || { httpStatus: res.status, data: null };
        }

        const reader = res.body.getReader();
        const decoder = new TextDecoder();
        let buffer = '';
        let finalResult = null;

        while (true) {
            const { value, done } = await reader.read();
            if (done) break;
            buffer += decoder.decode(value, { stream: true });

            const lines = buffer.split('\n');
            buffer = lines.pop() || '';

            for (const rawLine of lines) {
                const trimmed = rawLine.trim();
                if (!trimmed) continue;
                try {
                    const frame = JSON.parse(trimmed);
                    if (onFrame) onFrame(frame);
                    if (frame.type === 'result') {
                        finalResult = { httpStatus: frame.http_status || res.status, data: frame.data };
                    }
                } catch {}
            }
        }

        if (buffer.trim()) {
            try {
                const frame = JSON.parse(buffer.trim());
                if (onFrame) onFrame(frame);
                if (frame.type === 'result') {
                    finalResult = { httpStatus: frame.http_status || res.status, data: frame.data };
                }
            } catch {}
        }

        return finalResult || { httpStatus: res.status, data: null };
    };

    // Menghentikan generasi AI secara langsung di sisi klien & server
    const handleStopGeneration = async () => {
        if (!isGenerating || isStopping) return;
        stopRequestedRef.current = true;
        setIsStopping(true);
        setCurrentTaskLabel('Menghentikan proses AI dan membersihkan ruang kerja sementara...');

        if (activeAbortControllerRef.current) {
            try {
                activeAbortControllerRef.current.abort();
            } catch {}
        }

        const pendingAbortUrl = abortUrlRef.current;
        if (pendingAbortUrl) {
            abortUrlRef.current = null;
            try {
                await fetch(pendingAbortUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                });
            } catch {}
        }
    };

    // Eksekusi Pembangkitan AI Satu Klik (Bertahap + Streaming Heartbeat, Anti-Timeout cPanel & Cloudflare)
    const handleStartGeneration = async () => {
        stopRequestedRef.current = false;
        abortUrlRef.current = null;
        setIsStopping(false);
        setIsGenerating(true);
        setErrorMsg(null);
        setCancelNotice(null);
        setGenerationProgress(8);
        setCurrentTaskLabel('Menginisialisasi ruang kerja dan membaca seluruh dokumen PRD...');

        const formData = new FormData();
        formData.append('name', name);
        if (subdomain.trim()) {
            formData.append('subdomain', subdomain.trim());
        }
        formData.append('description', description);
        if (requirements.trim()) {
            formData.append('requirements', requirements.trim());
        }
        formData.append('tech_stack', selectedStack);

        if (!isCustomDesign && selectedTemplateId) {
            formData.append('design_template_id', selectedTemplateId);
        } else if (isCustomDesign) {
            if (customDesignMd.trim()) {
                formData.append('custom_design_md', customDesignMd.trim());
            }
            if (customDesignMdFile) {
                formData.append('custom_design_md_file', customDesignMdFile);
            }
            if (customScreenshotFile) {
                formData.append('custom_design_screenshot', customScreenshotFile);
            }
        }

        if (prdFile) {
            formData.append('prd_file', prdFile);
        }

        const token = getCsrfToken();
        if (token) {
            formData.append('_token', token);
        }

        let abortUrl = null;

        try {
            // Tahap 1: Inisialisasi proyek & unggah PRD (< 1 detik)
            const initController = new AbortController();
            activeAbortControllerRef.current = initController;
            const initRes = await axios.post('/projects', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Async-Steps': '1',
                    'Accept': 'application/json',
                },
                withCredentials: true,
                timeout: 0,
                signal: initController.signal,
            });
            activeAbortControllerRef.current = null;

            // Jika server langsung mengembalikan hasil sinkron (kompatibilitas)
            if (initRes.data?.status === 'success') {
                setGenerationProgress(100);
                setCurrentTaskLabel('Aplikasi web berhasil direkayasa oleh AI! Mengalihkan ke studio ruang kerja...');
                setTimeout(() => {
                    const targetUrl = initRes.data.redirect_url || '/dashboard';
                    if (initRes.data.redirect_url) {
                        const sep = targetUrl.includes('?') ? '&' : '?';
                        window.location.href = `${targetUrl}${sep}newly_created=1`;
                    } else {
                        window.location.href = targetUrl;
                    }
                }, 800);
                return;
            }

            const stepUrl = initRes.data?.step_url;
            abortUrl = initRes.data?.abort_url || null;
            abortUrlRef.current = abortUrl;

            if (stopRequestedRef.current) {
                if (abortUrlRef.current) {
                    const pendingAbortUrl = abortUrlRef.current;
                    abortUrlRef.current = null;
                    try {
                        await fetch(pendingAbortUrl, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                            credentials: 'same-origin',
                        });
                    } catch {}
                }
                setIsGenerating(false);
                setIsStopping(false);
                setGenerationProgress(0);
                setCurrentTaskLabel('');
                setCancelNotice('Pembuatan proyek oleh AI dihentikan oleh Anda. Ruang kerja sementara sudah dibersihkan dan tidak ada kredit AI yang terpotong.');
                return;
            }

            if (!stepUrl) {
                throw new Error('Server tidak mengembalikan alamat langkah generasi AI.');
            }

            setGenerationProgress(18);
            setCurrentTaskLabel(`Mengirimkan PRD & desain ke model AI (${selectedStack.toUpperCase()})...`);

            // Tahap 2: Jalankan putaran generasi AI bertahap sampai 100% selesai tanpa batas waktu kaku
            let completedData = null;
            let currentBaseLabel = `AI sedang menyusun struktur full-stack, basis data SQLite, API, dan halaman PRD (${selectedStack.toUpperCase()})...`;
            let stepIndex = 0;
            const maxSafetySteps = 60;

            while (stepIndex < maxSafetySteps) {
                if (stopRequestedRef.current) {
                    throw Object.assign(new Error('Generation stopped by user'), { name: 'AbortError' });
                }

                stepIndex++;
                let stepOutcome = null;
                let transientRetries = 0;

                while (transientRetries <= 2) {
                    if (stopRequestedRef.current) {
                        throw Object.assign(new Error('Generation stopped by user'), { name: 'AbortError' });
                    }
                    try {
                        const stepController = new AbortController();
                        activeAbortControllerRef.current = stepController;
                        stepOutcome = await executeGenerationStepStream(stepUrl, (frame) => {
                            if (frame.type === 'heartbeat' && typeof frame.elapsed === 'number' && !stopRequestedRef.current) {
                                setCurrentTaskLabel(`${currentBaseLabel} (${frame.elapsed} detik)`);
                            }
                        }, stepController.signal);
                        activeAbortControllerRef.current = null;

                        if (stepOutcome?.data) {
                            break;
                        }

                        if (stopRequestedRef.current) {
                            throw Object.assign(new Error('Generation stopped by user'), { name: 'AbortError' });
                        }

                        // Jika respons kosong / putus jaringan sesaat (mis. 502/524), coba ulang putaran dari state tersimpan
                        transientRetries++;
                        if (transientRetries <= 2) {
                            setCurrentTaskLabel('Menyambung ulang putaran generasi AI dari progres terakhir...');
                            await new Promise((r) => setTimeout(r, 1500));
                        }
                    } catch (streamErr) {
                        activeAbortControllerRef.current = null;
                        if (stopRequestedRef.current || streamErr?.name === 'AbortError') {
                            throw streamErr;
                        }
                        transientRetries++;
                        if (transientRetries > 2) {
                            throw streamErr;
                        }
                        setCurrentTaskLabel('Koneksi terganggu sesaat, melanjutkan putaran generasi AI...');
                        await new Promise((r) => setTimeout(r, 1500));
                    }
                }

                const stepData = stepOutcome?.data;
                if (!stepData) {
                    throw new Error('Koneksi ke server terputus saat AI sedang membangun aplikasi. Silakan coba kembali.');
                }

                if (stepData.status === 'cancelled') {
                    abortUrl = null;
                    abortUrlRef.current = null;
                    setIsGenerating(false);
                    setIsStopping(false);
                    setGenerationProgress(0);
                    setCurrentTaskLabel('');
                    setCancelNotice(stepData.message || 'Pembuatan proyek oleh AI dihentikan oleh Anda. Ruang kerja sementara sudah dibersihkan.');
                    return;
                }

                if (stepData.status === 'completed') {
                    completedData = stepData;
                    break;
                }

                if (stepData.status === 'failed' || stepData.status === 'error') {
                    abortUrl = null; // Sudah dibersihkan oleh backend
                    abortUrlRef.current = null;
                    setIsGenerating(false);
                    setIsStopping(false);
                    setErrorMsg(stepData.message || 'Layanan AI sedang sibuk atau mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.');
                    return;
                }

                // status === 'in_progress'
                const roundNum = stepData.round || stepIndex;
                const writtenCount = Array.isArray(stepData.files_written) ? stepData.files_written.length : 0;
                const computedPct = Math.min(92, 22 + roundNum * 12 + writtenCount * 3);
                setGenerationProgress(computedPct);
                currentBaseLabel = stepData.progress_label || `Putaran ${roundNum}: AI sedang membangun & memverifikasi berkas full-stack...`;
                setCurrentTaskLabel(currentBaseLabel);
            }

            if (!completedData) {
                throw new Error('Proses generasi AI melebihi batas langkah aman. Silakan coba kembali.');
            }

            abortUrl = null;
            abortUrlRef.current = null;
            setGenerationProgress(100);
            setCurrentTaskLabel('Aplikasi web berhasil direkayasa penuh oleh AI! Mengalihkan ke studio ruang kerja...');

            setTimeout(() => {
                if (completedData.redirect_url) {
                    const sep = completedData.redirect_url.includes('?') ? '&' : '?';
                    window.location.href = `${completedData.redirect_url}${sep}newly_created=1`;
                } else {
                    router.visit('/dashboard');
                }
            }, 900);
        } catch (err) {
            activeAbortControllerRef.current = null;

            // Bersihkan proyek berstatus building jika gagal/dibatalkan di sisi klien
            const pendingAbortUrl = abortUrlRef.current || abortUrl;
            if (pendingAbortUrl) {
                abortUrlRef.current = null;
                try {
                    await fetch(pendingAbortUrl, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                    });
                } catch {}
            }

            setIsGenerating(false);
            setIsStopping(false);

            if (stopRequestedRef.current || err?.name === 'AbortError' || axios.isCancel?.(err)) {
                setGenerationProgress(0);
                setCurrentTaskLabel('');
                setCancelNotice('Pembuatan proyek oleh AI dihentikan oleh Anda. Ruang kerja sementara sudah dibersihkan dan tidak ada kredit AI yang terpotong.');
                return;
            }

            let msg = '';
            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                msg = 'Koneksi internet Anda sedang bermasalah atau terputus. Silakan periksa koneksi internet Anda lalu coba kembali.';
            } else if (err?.response?.data?.message) {
                msg = err.response.data.message;
            } else if (err?.response?.status >= 500) {
                msg = 'Layanan web sedang mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.';
            } else if (err?.message && !String(err.message).includes('Network Error')) {
                msg = err.message;
            } else {
                msg = 'Koneksi internet Anda sedang bermasalah atau terputus. Silakan periksa koneksi internet Anda lalu coba kembali.';
            }
            setErrorMsg(msg);
        }
    };

    return (
        <DashboardLayout activeTab="projects" pageTitle="Inisialisasi Proyek Baru">
            <Head title="Buat Aplikasi Baru | VibeCoder AI" />

            <div className="max-w-4xl mx-auto space-y-6">
                {/* Bilah Kembali ke Dasbor */}
                <div className="flex items-center justify-between">
                    <Link
                        href="/dashboard"
                        className="inline-flex items-center space-x-1.5 text-xs font-bold text-slate-600 hover:text-slate-900 transition py-1.5 px-3 rounded-button hover:bg-white border border-transparent hover:border-slate-200"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        <span>Kembali ke Dasbor</span>
                    </Link>

                    <div className="flex items-center space-x-3">
                        <div className="hidden sm:inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-honk-blue text-xs font-bold">
                            <Zap className="w-3.5 h-3.5 text-amber-500 fill-amber-500" />
                            <span>Kredit AI Anda: {Number(userCredits).toLocaleString()}</span>
                        </div>
                        <div className="text-xs font-semibold text-slate-500">
                            Langkah {currentStep} dari 4
                        </div>
                    </div>
                </div>

                {/* Indikator Wizard Multi-Langkah */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-4 shadow-soft">
                    <div className="grid grid-cols-4 gap-2 text-center text-xs">
                        {/* Step 1 */}
                        <div
                            className={`flex flex-col items-center space-y-1.5 p-2 rounded-xl transition ${
                                currentStep === 1
                                    ? 'bg-blue-50 text-honk-blue font-bold border border-blue-200'
                                    : currentStep > 1
                                    ? 'text-emerald-700 font-semibold'
                                    : 'text-slate-400'
                            }`}
                        >
                            <div
                                className={`w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold ${
                                    currentStep === 1
                                        ? 'bg-honk-blue text-white shadow-soft'
                                        : currentStep > 1
                                        ? 'bg-emerald-600 text-white'
                                        : 'bg-slate-100 text-slate-500'
                                }`}
                            >
                                {currentStep > 1 ? <Check className="w-4 h-4" /> : '1'}
                            </div>
                            <span className="hidden sm:inline">1. Info Aplikasi</span>
                        </div>

                        {/* Step 2 */}
                        <div
                            className={`flex flex-col items-center space-y-1.5 p-2 rounded-xl transition ${
                                currentStep === 2
                                    ? 'bg-blue-50 text-honk-blue font-bold border border-blue-200'
                                    : currentStep > 2
                                    ? 'text-emerald-700 font-semibold'
                                    : 'text-slate-400'
                            }`}
                        >
                            <div
                                className={`w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold ${
                                    currentStep === 2
                                        ? 'bg-honk-blue text-white shadow-soft'
                                        : currentStep > 2
                                        ? 'bg-emerald-600 text-white'
                                        : 'bg-slate-100 text-slate-500'
                                }`}
                            >
                                {currentStep > 2 ? <Check className="w-4 h-4" /> : '2'}
                            </div>
                            <span className="hidden sm:inline">2. Pilih Desain</span>
                        </div>

                        {/* Step 3 */}
                        <div
                            className={`flex flex-col items-center space-y-1.5 p-2 rounded-xl transition ${
                                currentStep === 3
                                    ? 'bg-blue-50 text-honk-blue font-bold border border-blue-200'
                                    : currentStep > 3
                                    ? 'text-emerald-700 font-semibold'
                                    : 'text-slate-400'
                            }`}
                        >
                            <div
                                className={`w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold ${
                                    currentStep === 3
                                        ? 'bg-honk-blue text-white shadow-soft'
                                        : currentStep > 3
                                        ? 'bg-emerald-600 text-white'
                                        : 'bg-slate-100 text-slate-500'
                                }`}
                            >
                                {currentStep > 3 ? <Check className="w-4 h-4" /> : '3'}
                            </div>
                            <span className="hidden sm:inline">3. Stack Bahasa</span>
                        </div>

                        {/* Step 4 */}
                        <div
                            className={`flex flex-col items-center space-y-1.5 p-2 rounded-xl transition ${
                                currentStep === 4
                                    ? 'bg-blue-50 text-honk-blue font-bold border border-blue-200'
                                    : 'text-slate-400'
                            }`}
                        >
                            <div
                                className={`w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold ${
                                    currentStep === 4
                                        ? 'bg-honk-blue text-white shadow-soft'
                                        : 'bg-slate-100 text-slate-500'
                                }`}
                            >
                                4
                            </div>
                            <span className="hidden sm:inline">4. Rekayasa AI</span>
                        </div>
                    </div>
                </div>

                {errorMsg && (
                    <div className="p-4 rounded-[12px] bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center space-x-2 shadow-soft">
                        <AlertCircle className="w-4 h-4 text-rose-600 flex-shrink-0" />
                        <span>{errorMsg}</span>
                    </div>
                )}

                {cancelNotice && (
                    <div className="p-4 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold flex items-center space-x-2 shadow-soft">
                        <AlertCircle className="w-4 h-4 text-amber-600 flex-shrink-0" />
                        <span>{cancelNotice}</span>
                    </div>
                )}

                {/* ===================== LANGKAH 1: INFO PROYEK & PRD ===================== */}
                {currentStep === 1 && (
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 sm:p-8 shadow-soft space-y-6">
                        <div className="border-b border-slate-100 pb-4">
                            <h2 className="text-xl font-black text-slate-900 tracking-tight flex items-center space-x-2">
                                <Sparkles className="w-5 h-5 text-honk-blue" />
                                <span>Informasi Aplikasi Web & Dokumen PRD</span>
                            </h2>
                            <p className="text-xs text-slate-500 mt-1">
                                Berikan gambaran ide aplikasi yang ingin Anda bangun. Anda dapat menuliskan kebutuhan secara mandiri atau melampirkan berkas PRD (Product Requirement Document).
                            </p>
                        </div>

                        <form onSubmit={handleNextStep1} className="space-y-5 text-xs">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Nama Aplikasi Web <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        value={name}
                                        onChange={(e) => setName(e.target.value)}
                                        placeholder="Contoh: Toko Online Budi, Kasir Retail, Portal Berita"
                                        required
                                        className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-sm text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                </div>

                                <div>
                                    <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Subdomain Ruang Kerja (Opsional)
                                    </label>
                                    <div className="flex rounded-button overflow-hidden border border-slate-300 bg-slate-50 focus-within:bg-white focus-within:border-honk-blue">
                                        <input
                                            type="text"
                                            value={subdomain}
                                            onChange={(e) =>
                                                setSubdomain(e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, ''))
                                            }
                                            placeholder="tokobudi"
                                            className="w-full p-3 bg-transparent text-sm text-slate-900 focus:outline-none font-mono"
                                        />
                                        <span className="px-3 flex items-center bg-slate-100 text-slate-500 font-mono text-xs border-l border-slate-200">
                                            .{baseDomain || 'domainanda.com'}
                                        </span>
                                    </div>
                                    <p className="text-[11px] text-slate-400 mt-1">
                                        Biarkan kosong untuk menghasilkan subdomain acak otomatis.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Deskripsi Singkat Aplikasi <span className="text-rose-500">*</span>
                                </label>
                                <textarea
                                    rows={3}
                                    value={description}
                                    onChange={(e) => setDescription(e.target.value)}
                                    placeholder="Jelaskan tujuan web ini, target pengguna, dan apa saja yang dapat dilakukan pengunjung pada web Anda..."
                                    required
                                    className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition leading-relaxed"
                                />
                            </div>

                            <div>
                                <div className="flex items-center justify-between mb-1.5">
                                    <label className="block font-bold uppercase tracking-wider text-slate-700">
                                        Kebutuhan Fitur & Spesifikasi Teknis (Ketik PRD Bebas)
                                    </label>
                                    <span className="text-[11px] text-slate-400 font-mono">Bisa diketik bebas</span>
                                </div>
                                <textarea
                                    rows={5}
                                    value={requirements}
                                    onChange={(e) => setRequirements(e.target.value)}
                                    placeholder="Contoh:&#10;- Halaman utama menampilkan katalog produk top-up game&#10;- Ada filter kategori game (Mobile Legends, Free Fire, Genshin)&#10;- Formulir input ID pemain dan pilihan nominal diamond&#10;- Sistem simulasi checkout dan riwayat transaksi tersimpan di database"
                                    className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition leading-relaxed font-mono"
                                />
                            </div>

                            {/* Opsi Unggah Berkas Dokumen PRD */}
                            <div className="p-4 bg-slate-50 border border-slate-200 rounded-[12px] space-y-2">
                                <label className="block font-bold uppercase tracking-wider text-slate-700">
                                    Atau Unggah Berkas PRD Dokumen (.txt, .md, .pdf, .docx)
                                </label>
                                <div className="flex items-center space-x-3">
                                    <label className="cursor-pointer inline-flex items-center space-x-2 px-4 py-2 bg-white hover:bg-slate-100 border border-slate-300 rounded-button text-slate-700 font-bold transition shadow-sm">
                                        <UploadCloud className="w-4 h-4 text-honk-blue" />
                                        <span>Unggah Dokumen PRD</span>
                                        <input
                                            type="file"
                                            accept=".txt,.md,.markdown,.pdf,.doc,.docx"
                                            onChange={handlePrdFileChange}
                                            className="hidden"
                                        />
                                    </label>
                                    {prdFileName && (
                                        <span className="text-xs font-mono font-bold text-honk-blue bg-blue-50 px-3 py-1.5 rounded border border-blue-200 truncate max-w-xs">
                                            {prdFileName}{prdFile?.size ? ` (${Math.max(1, Math.round(prdFile.size / 1024))} KB)` : ''}
                                        </span>
                                    )}
                                </div>
                                <p className="text-[11px] text-slate-500">
                                    Kecerdasan buatan akan mengekstrak isi dokumen PRD untuk merekayasa skema basis data dan fungsionalitas secara otomatis.
                                </p>
                            </div>

                            <div className="pt-4 flex items-center justify-end border-t border-slate-100">
                                <button
                                    type="submit"
                                    className="inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                                >
                                    <span>Lanjut ke Pilihan Desain</span>
                                    <ArrowRight className="w-4 h-4" />
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                {/* ===================== LANGKAH 2: PILIH DESAIN ===================== */}
                {currentStep === 2 && (
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 sm:p-8 shadow-soft space-y-6">
                        <div className="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h2 className="text-xl font-black text-slate-900 tracking-tight flex items-center space-x-2">
                                    <Palette className="w-5 h-5 text-honk-blue" />
                                    <span>Pilih Gaya & Desain Antarmuka</span>
                                </h2>
                                <p className="text-xs text-slate-500 mt-1">
                                    Pilih template desain yang disediakan oleh Administrator atau unggah spesifikasi Design.md / tangkapan layar referensi Anda sendiri.
                                </p>
                            </div>

                            <div className="flex items-center space-x-2">
                                <button
                                    type="button"
                                    onClick={() => setIsCustomDesign(false)}
                                    className={`px-3 py-1.5 rounded-button text-xs font-bold transition ${
                                        !isCustomDesign
                                            ? 'bg-honk-blue text-white shadow-soft'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    }`}
                                >
                                    Template Web
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setIsCustomDesign(true)}
                                    className={`px-3 py-1.5 rounded-button text-xs font-bold transition ${
                                        isCustomDesign
                                            ? 'bg-honk-blue text-white shadow-soft'
                                            : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                    }`}
                                >
                                    Desain Kustom Saya
                                </button>
                            </div>
                        </div>

                        {/* Mode A: Pilihan Template Desain Admin */}
                        {!isCustomDesign && (
                            <div className="space-y-4">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    {templates.map((tpl) => (
                                        <div
                                            key={tpl.id}
                                            onClick={() => setSelectedTemplateId(tpl.id)}
                                            className={`cursor-pointer rounded-[16px] border-2 overflow-hidden transition shadow-soft flex flex-col justify-between ${
                                                selectedTemplateId === tpl.id
                                                    ? 'border-honk-blue ring-2 ring-blue-100 bg-blue-50/20'
                                                    : 'border-slate-200 hover:border-slate-300 bg-white'
                                            }`}
                                        >
                                            <div>
                                                {/* Screenshot / Video Preview */}
                                                <div className="h-44 bg-slate-900 border-b border-slate-100 relative overflow-hidden flex items-center justify-center">
                                                    {tpl.screenshot_path ? (
                                                        isVideoUrl(tpl.screenshot_path) ? (
                                                            <video
                                                                src={tpl.screenshot_path}
                                                                autoPlay
                                                                loop
                                                                muted
                                                                playsInline
                                                                className="w-full h-full object-cover object-top"
                                                            />
                                                        ) : (
                                                            <img
                                                                src={tpl.screenshot_path}
                                                                alt={tpl.name}
                                                                className="w-full h-full object-cover object-top"
                                                            />
                                                        )
                                                    ) : (
                                                        <div className="flex flex-col items-center space-y-1 text-slate-400">
                                                            <ImageIcon className="w-8 h-8 stroke-1" />
                                                            <span className="text-[10px] font-semibold">Gaya Desain Terkurasi</span>
                                                        </div>
                                                    )}

                                                    <div className="absolute top-2.5 left-2.5 flex items-center space-x-1.5">
                                                        <span className="text-[10px] font-bold uppercase px-2.5 py-0.5 rounded-button bg-white/95 text-slate-800 border border-slate-200 shadow-sm">
                                                            {tpl.category}
                                                        </span>
                                                        {tpl.screenshot_path && isVideoUrl(tpl.screenshot_path) && (
                                                            <span className="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded-full bg-slate-900/80 text-sky-400 border border-white/20 flex items-center space-x-1">
                                                                <Video className="w-2.5 h-2.5" />
                                                                <span>Video</span>
                                                            </span>
                                                        )}
                                                    </div>

                                                    {selectedTemplateId === tpl.id && (
                                                        <div className="absolute top-2.5 right-2.5 w-6 h-6 rounded-full bg-honk-blue text-white flex items-center justify-center shadow-md">
                                                            <Check className="w-4 h-4" />
                                                        </div>
                                                    )}
                                                </div>

                                                <div className="p-4 space-y-2">
                                                    <h3 className="font-extrabold text-sm text-slate-900">
                                                        {tpl.name}
                                                    </h3>
                                                    <p className="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                                        {tpl.description || 'Spesifikasi tata letak estetika terstandarisasi.'}
                                                    </p>
                                                </div>
                                            </div>

                                            <div className="p-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                                <button
                                                    type="button"
                                                    onClick={(e) => {
                                                        e.stopPropagation();
                                                        setViewingDesignMd(tpl);
                                                    }}
                                                    className="text-honk-blue font-bold hover:underline flex items-center space-x-1"
                                                >
                                                    <FileText className="w-3.5 h-3.5" />
                                                    <span>Lihat Design.md</span>
                                                </button>
                                                <span className="text-slate-400 font-mono">Tersedia Siap Pakai</span>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* Mode B: Unggah Desain Kustom Sendiri */}
                        {isCustomDesign && (
                            <div className="p-6 bg-slate-50 border border-slate-200 rounded-[16px] space-y-5 text-xs">
                                <div>
                                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-1.5">
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Spesifikasi Design.md (Ketik atau Unggah Berkas .md)
                                        </label>
                                        <div className="flex items-center space-x-2">
                                            <input
                                                type="file"
                                                ref={customMdFileInputRef}
                                                accept=".md,.txt,.markdown"
                                                onChange={handleCustomMdFileUpload}
                                                className="hidden"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => customMdFileInputRef.current?.click()}
                                                className="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-300 rounded-button text-xs font-bold text-slate-700 transition shadow-sm"
                                            >
                                                <UploadCloud className="w-3.5 h-3.5 text-honk-blue" />
                                                <span>Unggah File Design.md</span>
                                            </button>
                                            {customDesignMdFileName && (
                                                <span className="text-[11px] font-mono text-emerald-700 bg-emerald-50 px-2 py-1 rounded border border-emerald-200 flex items-center space-x-1">
                                                    <CheckCircle2 className="w-3.5 h-3.5" />
                                                    <span className="truncate max-w-[140px]">{customDesignMdFileName}</span>
                                                </span>
                                            )}
                                        </div>
                                    </div>
                                    <textarea
                                        rows={8}
                                        value={customDesignMd}
                                        onChange={(e) => setCustomDesignMd(e.target.value)}
                                        placeholder={`# Desain Sistem Kustom Saya\n- Warna: #008fff, #111827\n- Tema: Gelap / Modern Ramping\n- Tata Letak: Sidebar kiri, kartu katalog 3 kolom, animasi halus`}
                                        className="w-full p-3 font-mono text-xs bg-white border border-slate-300 rounded-button text-slate-900 focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition leading-relaxed"
                                    />
                                    <p className="text-[11px] text-slate-500 mt-1">
                                        Anda dapat mengetik spesifikasi markdown langsung, atau mengunggah berkas .md / .txt di atas.
                                    </p>
                                </div>

                                <div>
                                    <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Unggah Tangkapan Layar Contoh Web yang Anda Inginkan (Screenshot Referensi)
                                    </label>
                                    <div className="flex items-center space-x-4">
                                        <label className="cursor-pointer inline-flex items-center space-x-2 px-4 py-2 bg-white hover:bg-slate-100 border border-slate-300 rounded-button text-slate-700 font-bold transition shadow-sm">
                                            <UploadCloud className="w-4 h-4 text-honk-blue" />
                                            <span>Pilih Berkas Gambar...</span>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                onChange={handleCustomScreenshotChange}
                                                className="hidden"
                                            />
                                        </label>
                                        {customScreenshotPreview && (
                                            <img
                                                src={customScreenshotPreview}
                                                alt="Preview"
                                                className="w-20 h-14 object-cover rounded-xl border border-slate-300 shadow-sm"
                                            />
                                        )}
                                        <span className="text-[11px] text-slate-500">Mendukung format PNG, JPG, WebP</span>
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="pt-4 flex items-center justify-between border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setCurrentStep(1)}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider transition"
                            >
                                <ArrowLeft className="w-4 h-4" />
                                <span>Sebelumnya</span>
                            </button>
                            <button
                                type="button"
                                onClick={handleNextStep2}
                                className="inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                            >
                                <span>Lanjut ke Pilihan Stack</span>
                                <ArrowRight className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                )}

                {/* ===================== LANGKAH 3: PILIH STACK TEKNOLOGI ===================== */}
                {currentStep === 3 && (
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 sm:p-8 shadow-soft space-y-6">
                        <div className="border-b border-slate-100 pb-4">
                            <h2 className="text-xl font-black text-slate-900 tracking-tight flex items-center space-x-2">
                                <Code2 className="w-5 h-5 text-honk-blue" />
                                <span>Pilih Stack Bahasa & Kerangka Kerja</span>
                            </h2>
                            <p className="text-xs text-slate-500 mt-1">
                                Pilih bahasa dan teknologi yang Anda inginkan. Kecerdasan buatan akan menghasilkan kode sumber arsitektur penuh (full-stack) sesuai pilihan Anda, lengkap dan dapat diunduh.
                            </p>
                        </div>

                        {/* Banner Rekomendasi Cerdas AI */}
                        {stackRecommendation && (
                            <div className="p-4 rounded-[14px] bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 flex items-start space-x-3 shadow-soft">
                                <div className="w-8 h-8 rounded-button bg-honk-blue text-white flex items-center justify-center flex-shrink-0 mt-0.5 shadow-soft">
                                    <Sparkles className="w-4 h-4" />
                                </div>
                                <div>
                                    <div className="flex items-center space-x-2">
                                        <h4 className="font-extrabold text-sm text-slate-900">
                                            Rekomendasi Cerdas AI untuk Proyek Anda
                                        </h4>
                                        <span className="text-[10px] font-mono font-bold uppercase px-2 py-0.5 rounded-full bg-honk-blue text-white">
                                            {stackRecommendation.stack.toUpperCase()}
                                        </span>
                                    </div>
                                    <p className="text-xs text-slate-600 mt-1 leading-relaxed">
                                        {stackRecommendation.reason}
                                    </p>
                                </div>
                            </div>
                        )}

                        {/* 3 Kartu Pilihan Stack: Laravel, Next.js, Vite.js */}
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                            {/* 1. Laravel */}
                            <div
                                onClick={() => setSelectedStack('laravel')}
                                className={`cursor-pointer rounded-[16px] border-2 p-5 transition shadow-soft flex flex-col justify-between relative ${
                                    selectedStack === 'laravel'
                                        ? 'border-honk-blue ring-2 ring-blue-100 bg-blue-50/20'
                                        : 'border-slate-200 hover:border-slate-300 bg-white'
                                }`}
                            >
                                {stackRecommendation?.stack === 'laravel' && (
                                    <div className="absolute -top-3 left-4 bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full shadow-sm flex items-center space-x-1">
                                        <Zap className="w-3 h-3" />
                                        <span>Rekomendasi Terbaik</span>
                                    </div>
                                )}

                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <div className="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center font-black text-lg border border-red-100">
                                            L
                                        </div>
                                        <div
                                            className={`w-5 h-5 rounded-full border-2 flex items-center justify-center ${
                                                selectedStack === 'laravel'
                                                    ? 'border-honk-blue bg-honk-blue text-white'
                                                    : 'border-slate-300'
                                            }`}
                                        >
                                            {selectedStack === 'laravel' && <Check className="w-3 h-3" />}
                                        </div>
                                    </div>

                                    <div>
                                        <h3 className="font-extrabold text-base text-slate-900">Laravel</h3>
                                        <p className="text-[11px] text-slate-500 font-mono font-semibold">
                                            PHP 8.3 & SQLite PDO MVC
                                        </p>
                                    </div>

                                    <p className="text-xs text-slate-600 leading-relaxed">
                                        Kerangka kerja web berbasis PHP dengan arsitektur Model-View-Controller (MVC) yang lengkap dan siap skala.
                                    </p>

                                    {/* Kelebihan */}
                                    <div className="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                                        <div className="font-bold text-slate-800 flex items-center space-x-1">
                                            <ThumbsUp className="w-3.5 h-3.5 text-emerald-600" />
                                            <span>Kelebihan:</span>
                                        </div>
                                        <ul className="text-[11px] text-slate-600 space-y-1 pl-4 list-disc">
                                            <li>Basis data SQLite PDO terisolasi langsung aktif</li>
                                            <li>Struktur MVC rapi: Controllers, Views, Models</li>
                                            <li>Sangat mudah di-deploy ke shared hosting / cPanel</li>
                                        </ul>
                                    </div>

                                    {/* Kekurangan */}
                                    <div className="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                                        <div className="font-bold text-slate-800 flex items-center space-x-1">
                                            <ThumbsDown className="w-3.5 h-3.5 text-rose-500" />
                                            <span>Kekurangan:</span>
                                        </div>
                                        <ul className="text-[11px] text-slate-600 space-y-1 pl-4 list-disc">
                                            <li>Sedikit lebih tradisional dibanding frontend murni SPA</li>
                                        </ul>
                                    </div>
                                </div>

                                <div className="mt-4 pt-3 border-t border-slate-100 text-[10px] font-mono text-slate-500 font-semibold">
                                    Cocok untuk: Toko online, Kasir POS, Portal Database
                                </div>
                            </div>

                            {/* 2. Next.js */}
                            <div
                                onClick={() => setSelectedStack('nextjs')}
                                className={`cursor-pointer rounded-[16px] border-2 p-5 transition shadow-soft flex flex-col justify-between relative ${
                                    selectedStack === 'nextjs'
                                        ? 'border-honk-blue ring-2 ring-blue-100 bg-blue-50/20'
                                        : 'border-slate-200 hover:border-slate-300 bg-white'
                                }`}
                            >
                                {stackRecommendation?.stack === 'nextjs' && (
                                    <div className="absolute -top-3 left-4 bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full shadow-sm flex items-center space-x-1">
                                        <Zap className="w-3 h-3" />
                                        <span>Rekomendasi Terbaik</span>
                                    </div>
                                )}

                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <div className="w-10 h-10 rounded-xl bg-black text-white flex items-center justify-center font-black text-sm">
                                            N
                                        </div>
                                        <div
                                            className={`w-5 h-5 rounded-full border-2 flex items-center justify-center ${
                                                selectedStack === 'nextjs'
                                                    ? 'border-honk-blue bg-honk-blue text-white'
                                                    : 'border-slate-300'
                                            }`}
                                        >
                                            {selectedStack === 'nextjs' && <Check className="w-3 h-3" />}
                                        </div>
                                    </div>

                                    <div>
                                        <h3 className="font-extrabold text-base text-slate-900">Next.js</h3>
                                        <p className="text-[11px] text-slate-500 font-mono font-semibold">
                                            React 18 & App Router SSR
                                        </p>
                                    </div>

                                    <p className="text-xs text-slate-600 leading-relaxed">
                                        Framework React modern terpopuler di dunia untuk rendering server-side dan performa SEO terbaik.
                                    </p>

                                    {/* Kelebihan */}
                                    <div className="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                                        <div className="font-bold text-slate-800 flex items-center space-x-1">
                                            <ThumbsUp className="w-3.5 h-3.5 text-emerald-600" />
                                            <span>Kelebihan:</span>
                                        </div>
                                        <ul className="text-[11px] text-slate-600 space-y-1 pl-4 list-disc">
                                            <li>Server-Side Rendering (SSR) & indeks mesin pencari SEO</li>
                                            <li>Ekosistem React komponen terlengkap di industri</li>
                                            <li>Routing berbasis direktori modern (App Router)</li>
                                        </ul>
                                    </div>

                                    {/* Kekurangan */}
                                    <div className="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                                        <div className="font-bold text-slate-800 flex items-center space-x-1">
                                            <ThumbsDown className="w-3.5 h-3.5 text-rose-500" />
                                            <span>Kekurangan:</span>
                                        </div>
                                        <ul className="text-[11px] text-slate-600 space-y-1 pl-4 list-disc">
                                            <li>Memerlukan lingkungan Node.js aktif untuk server penuh</li>
                                        </ul>
                                    </div>
                                </div>

                                <div className="mt-4 pt-3 border-t border-slate-100 text-[10px] font-mono text-slate-500 font-semibold">
                                    Cocok untuk: Portal Berita, Blog, Media Publikasi, Landing Page
                                </div>
                            </div>

                            {/* 3. Vite.js */}
                            <div
                                onClick={() => setSelectedStack('vitejs')}
                                className={`cursor-pointer rounded-[16px] border-2 p-5 transition shadow-soft flex flex-col justify-between relative ${
                                    selectedStack === 'vitejs'
                                        ? 'border-honk-blue ring-2 ring-blue-100 bg-blue-50/20'
                                        : 'border-slate-200 hover:border-slate-300 bg-white'
                                }`}
                            >
                                {stackRecommendation?.stack === 'vitejs' && (
                                    <div className="absolute -top-3 left-4 bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full shadow-sm flex items-center space-x-1">
                                        <Zap className="w-3 h-3" />
                                        <span>Rekomendasi Terbaik</span>
                                    </div>
                                )}

                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <div className="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-black text-lg border border-purple-100">
                                            V
                                        </div>
                                        <div
                                            className={`w-5 h-5 rounded-full border-2 flex items-center justify-center ${
                                                selectedStack === 'vitejs'
                                                    ? 'border-honk-blue bg-honk-blue text-white'
                                                    : 'border-slate-300'
                                            }`}
                                        >
                                            {selectedStack === 'vitejs' && <Check className="w-3 h-3" />}
                                        </div>
                                    </div>

                                    <div>
                                        <h3 className="font-extrabold text-base text-slate-900">Vite.js</h3>
                                        <p className="text-[11px] text-slate-500 font-mono font-semibold">
                                            React Single Page App (SPA)
                                        </p>
                                    </div>

                                    <p className="text-xs text-slate-600 leading-relaxed">
                                        Build tool frontend generasi berikutnya dengan hot-module replacement instan dan performa interaktivitas kilat.
                                    </p>

                                    {/* Kelebihan */}
                                    <div className="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                                        <div className="font-bold text-slate-800 flex items-center space-x-1">
                                            <ThumbsUp className="w-3.5 h-3.5 text-emerald-600" />
                                            <span>Kelebihan:</span>
                                        </div>
                                        <ul className="text-[11px] text-slate-600 space-y-1 pl-4 list-disc">
                                            <li>Sangat ringan, waktu loading halaman awal super cepat</li>
                                            <li>Frontend SPA murni tanpa konfigurasi server yang rumit</li>
                                            <li>Dapat diunggah langsung ke static CDN mana pun</li>
                                        </ul>
                                    </div>

                                    {/* Kekurangan */}
                                    <div className="space-y-1.5 pt-2 border-t border-slate-100 text-xs">
                                        <div className="font-bold text-slate-800 flex items-center space-x-1">
                                            <ThumbsDown className="w-3.5 h-3.5 text-rose-500" />
                                            <span>Kekurangan:</span>
                                        </div>
                                        <ul className="text-[11px] text-slate-600 space-y-1 pl-4 list-disc">
                                            <li>Perlu konfigurasi ekstra jika menginginkan SEO lanjutan</li>
                                        </ul>
                                    </div>
                                </div>

                                <div className="mt-4 pt-3 border-t border-slate-100 text-[10px] font-mono text-slate-500 font-semibold">
                                    Cocok untuk: Web Interaktif, Alat Kalkulator, Game Web, Utilitas
                                </div>
                            </div>
                        </div>

                        <div className="pt-4 flex items-center justify-between border-t border-slate-100">
                            <button
                                type="button"
                                onClick={() => setCurrentStep(2)}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider transition"
                            >
                                <ArrowLeft className="w-4 h-4" />
                                <span>Sebelumnya</span>
                            </button>
                            <button
                                type="button"
                                onClick={handleNextStep3}
                                className="inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                            >
                                <span>Lanjut ke Konfirmasi</span>
                                <ArrowRight className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                )}

                {/* ===================== LANGKAH 4: KONFIRMASI & REKAYASA AI SATU KLIK ===================== */}
                {currentStep === 4 && (
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 sm:p-8 shadow-soft space-y-6">
                        <div className="border-b border-slate-100 pb-4">
                            <h2 className="text-xl font-black text-slate-900 tracking-tight flex items-center space-x-2">
                                <Sparkles className="w-5 h-5 text-honk-blue" />
                                <span>Konfirmasi & Rekayasa Otomatis Satu Klik</span>
                            </h2>
                            <p className="text-xs text-slate-500 mt-1">
                                Periksa kembali konfigurasi proyek Anda. Klik tombol di bawah untuk merekayasa seluruh aplikasi web secara utuh dan lengkap seketika.
                            </p>
                        </div>

                        {/* Rangkuman Konfigurasi */}
                        <div className="p-5 rounded-[14px] bg-slate-50 border border-slate-200/90 space-y-3 text-xs">
                            <h3 className="font-extrabold text-slate-900 text-sm border-b border-slate-200 pb-2">
                                Rangkuman Spesifikasi Aplikasi
                            </h3>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <span className="text-slate-400 block font-semibold text-[11px]">Nama Aplikasi:</span>
                                    <span className="font-bold text-slate-900 text-sm">{name}</span>
                                </div>
                                <div>
                                    <span className="text-slate-400 block font-semibold text-[11px]">URL Publik / Subdomain:</span>
                                    <span className="font-mono text-honk-blue font-bold text-xs">
                                        {wildcardEnabled && baseDomain
                                            ? `https://${subdomain || 'otomatis'}.${baseDomain}`
                                            : `${baseDomain ? baseDomain + '/' : ''}live/${subdomain || 'otomatis'}`}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-slate-400 block font-semibold text-[11px]">Stack Teknologi:</span>
                                    <span className="font-bold text-slate-900 uppercase font-mono">
                                        {selectedStack}
                                    </span>
                                </div>
                                <div>
                                    <span className="text-slate-400 block font-semibold text-[11px]">Pilihan Desain:</span>
                                    <span className="font-bold text-slate-900">
                                        {isCustomDesign
                                            ? 'Desain Kustom Unggahan Pengguna'
                                            : templates.find((t) => t.id === selectedTemplateId)?.name || 'Default Clean'}
                                    </span>
                                </div>
                            </div>

                            <div className="pt-2 border-t border-slate-200/80">
                                <span className="text-slate-400 block font-semibold text-[11px]">Deskripsi:</span>
                                <p className="text-slate-700 leading-relaxed mt-0.5">{description}</p>
                            </div>
                        </div>

                        {/* Area Generator Progress Telemetry saat Sedang Membangun */}
                        {isGenerating && (
                            <div className="p-6 rounded-[16px] bg-blue-50/60 border border-blue-200 space-y-4 shadow-soft">
                                <div className="flex items-center justify-between text-xs font-bold text-honk-blue">
                                    <span className="flex items-center space-x-2">
                                        <Loader2 className="w-4 h-4 animate-spin text-honk-blue" />
                                        <span>Proses Rekayasa AI Full-Stack Sedang Berjalan...</span>
                                    </span>
                                    <span className="font-mono">{generationProgress}%</span>
                                </div>

                                <div className="w-full bg-blue-200/70 h-2.5 rounded-full overflow-hidden">
                                    <div
                                        className="bg-honk-blue h-full rounded-full transition-all duration-500 ease-out"
                                        style={{ width: `${generationProgress}%` }}
                                    ></div>
                                </div>

                                <p className="text-xs text-slate-700 font-mono text-center animate-pulse">
                                    {currentTaskLabel}
                                </p>
                            </div>
                        )}

                        <div className="pt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                            <button
                                type="button"
                                disabled={isGenerating}
                                onClick={() => setCurrentStep(3)}
                                className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider transition disabled:opacity-50"
                            >
                                <ArrowLeft className="w-4 h-4" />
                                <span>Sebelumnya</span>
                            </button>
                            {isGenerating ? (
                                <div className="flex flex-wrap items-center gap-3">
                                    <div className="inline-flex items-center space-x-2 px-5 py-3 rounded-button bg-blue-100 text-honk-blue font-extrabold text-xs uppercase tracking-wider">
                                        <Loader2 className="w-4 h-4 animate-spin" />
                                        <span>{isStopping ? 'Menghentikan AI...' : 'Sedang Merekasaya Aplikasi...'}</span>
                                    </div>
                                    <button
                                        type="button"
                                        disabled={isStopping}
                                        onClick={handleStopGeneration}
                                        className="inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-rose-600 text-white hover:bg-rose-700 font-extrabold text-xs uppercase tracking-wider transition shadow-elevated disabled:opacity-60"
                                    >
                                        <Square className="w-3.5 h-3.5 fill-current" />
                                        <span>{isStopping ? 'Menghentikan...' : 'Stop Generate'}</span>
                                    </button>
                                </div>
                            ) : (
                                <button
                                    type="button"
                                    onClick={handleStartGeneration}
                                    className="inline-flex items-center space-x-2.5 px-8 py-3.5 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-extrabold text-xs uppercase tracking-wider transition shadow-elevated hover:scale-[1.02]"
                                >
                                    <Sparkles className="w-4 h-4 text-honk-yellow" />
                                    <span>Mulai Rekayasa AI Sekarang (1 Klik Jadi)</span>
                                </button>
                            )}
                        </div>
                    </div>
                )}
            </div>

            {/* Modal Pratinjau Spesifikasi Design.md */}
            <Modal
                isOpen={!!viewingDesignMd}
                onClose={() => setViewingDesignMd(null)}
                title={`Spesifikasi Design.md: ${viewingDesignMd?.name}`}
                maxWidth="max-w-2xl"
            >
                <div className="space-y-4 text-xs">
                    <div className="p-4 bg-slate-900 text-slate-200 rounded-[12px] font-mono whitespace-pre-wrap leading-relaxed max-h-96 overflow-y-auto border border-slate-800">
                        {viewingDesignMd?.design_md}
                    </div>
                    <div className="flex justify-end pt-2">
                        <button
                            onClick={() => setViewingDesignMd(null)}
                            className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-button transition"
                        >
                            Tutup Pratinjau
                        </button>
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
