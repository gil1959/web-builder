import React, { useState, useRef, useEffect } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import StatusBadge from '../../Components/StatusBadge';
import Modal from '../../Components/Modal';
import MarkdownMessage from '../../Components/MarkdownMessage';
import ReturnToAdminBanner from '../../Components/ReturnToAdminBanner';
import axios from 'axios';
import {
    ArrowLeft,
    Send,
    Bot,
    User,
    RefreshCw,
    Download,
    Smartphone,
    Globe,
    ExternalLink,
    Play,
    CheckCircle2,
    Code2,
    Loader2,
    FileText,
    Copy,
    Check,
    History,
    Sparkles,
    ShieldCheck,
    Coins,
    Monitor,
    Tablet,
    AlertTriangle,
    AlertCircle,
    Paperclip,
    Image as ImageIcon,
    X,
    Clock,
    Trash2,
} from 'lucide-react';

export default function Builder({
    project,
    messages: initialMessages = [],
    initialFiles = [],
    baseDomain = '',
    serverIp = '',
    serverNameservers = [],
    previewUrl: initialPreviewUrl = '',
    liveUrl: initialLiveUrl = '',
    displayDomain: initialDisplayDomain = '',
    wildcardEnabled = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const capabilities = user?.capabilities || {};
    const canBuildAndroid = capabilities.allow_android_build ?? (user?.plan === 'pro');
    const canUseCustomDomain = capabilities.allow_custom_domain ?? (user?.plan === 'pro');
    const canExportSource = capabilities.allow_source_export ?? (user?.plan === 'pro');
    const [isExportLockedModalOpen, setIsExportLockedModalOpen] = useState(false);
    const [isSubdomainActivationModalOpen, setIsSubdomainActivationModalOpen] = useState(false);
    const [copiedSubdomainNotice, setCopiedSubdomainNotice] = useState(false);

    const [messages, setMessages] = useState(initialMessages);
    const [prompt, setPrompt] = useState('');
    const [isStreaming, setIsStreaming] = useState(false);
    const [streamingStatus, setStreamingStatus] = useState('Sedang merekayasa kode aplikasi web Anda...');
    const [previewKey, setPreviewKey] = useState(1);
    const [activeTab, setActiveTab] = useState('preview'); // 'preview' | 'code' | 'history'
    const [currentCredits, setCurrentCredits] = useState(user?.ai_credits ?? 0);

    // Sinkronisasi sisa kredit jika props pengguna terupdate
    useEffect(() => {
        if (typeof user?.ai_credits === 'number') {
            setCurrentCredits(user.ai_credits);
        }
    }, [user?.ai_credits]);

    // Status Berkas dan Penjelajah Kode
    const [files, setFiles] = useState(initialFiles);
    const [selectedFile, setSelectedFile] = useState(
        initialFiles.length > 0 ? initialFiles[0].path : 'public/index.php'
    );
    const [fileContent, setFileContent] = useState('');
    const [isLoadingFile, setIsLoadingFile] = useState(false);
    const [isCopied, setIsCopied] = useState(false);

    // Lampiran Berkas dan Foto pada Obrolan AI
    const [attachedFiles, setAttachedFiles] = useState([]);
    const fileInputRef = useRef(null);

    const handleFileSelect = (e) => {
        const selected = Array.from(e.target.files || []);
        if (!selected.length) return;
        const mapped = selected.map((file) => ({
            file,
            id: Math.random().toString(36).substring(7),
            name: file.name,
            size: file.size,
            type: file.type,
            isImage: file.type.startsWith('image/'),
            previewUrl: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
        }));
        setAttachedFiles((prev) => [...prev, ...mapped]);
        e.target.value = '';
    };

    const removeAttachment = (id) => {
        setAttachedFiles((prev) => {
            const item = prev.find((f) => f.id === id);
            if (item && item.previewUrl) {
                URL.revokeObjectURL(item.previewUrl);
            }
            return prev.filter((f) => f.id !== id);
        });
    };

    // Dynamic Preview URL dan Display Domain (Aman HTTPS di cPanel via /live/{subdomain})
    const previewUrl = initialPreviewUrl || `/workspaces/${project.subdomain}`;
    const [fullLiveUrl, setFullLiveUrl] = useState(
        initialLiveUrl || (wildcardEnabled && baseDomain ? `https://${project.subdomain}.${baseDomain}` : `/live/${project.subdomain}`)
    );
    const [displayDomain, setDisplayDomain] = useState(
        initialDisplayDomain || (wildcardEnabled && baseDomain
            ? `${project.subdomain}.${baseDomain}`
            : `${baseDomain ? baseDomain + '/' : ''}live/${project.subdomain}`)
    );

    // Pop-up pemberitahuan aktivasi subdomain & SSL (1-3 menit) saat proyek baru pertama kali dibuka
    useEffect(() => {
        if (!wildcardEnabled || !project?.id || typeof window === 'undefined') {
            return;
        }
        const storageKey = `vc_subdomain_notice_dismissed_${project.id}`;
        const params = new URLSearchParams(window.location.search);
        const isNewlyCreatedQuery = params.get('newly_created') === '1';

        if (isNewlyCreatedQuery) {
            params.delete('newly_created');
            const cleanQuery = params.toString();
            const cleanUrl = window.location.pathname + (cleanQuery ? `?${cleanQuery}` : '') + window.location.hash;
            window.history.replaceState({}, '', cleanUrl);
        }

        let alreadyDismissed = false;
        try {
            alreadyDismissed = window.localStorage.getItem(storageKey) === '1';
        } catch {}

        const createdAtMs = project.created_at ? new Date(project.created_at).getTime() : 0;
        const isRecentlyCreated = createdAtMs > 0 && (Date.now() - createdAtMs) <= 5 * 60 * 1000;

        if (isNewlyCreatedQuery || (isRecentlyCreated && !alreadyDismissed)) {
            setIsSubdomainActivationModalOpen(true);
        }
    }, [wildcardEnabled, project?.id, project?.created_at]);

    const dismissSubdomainActivationModal = () => {
        setIsSubdomainActivationModalOpen(false);
        if (project?.id && typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(`vc_subdomain_notice_dismissed_${project.id}`, '1');
            } catch {}
        }
    };

    const handleCopyNoticeSubdomain = () => {
        if (!fullLiveUrl) return;
        navigator.clipboard?.writeText(fullLiveUrl);
        setCopiedSubdomainNotice(true);
        setTimeout(() => setCopiedSubdomainNotice(false), 2000);
    };

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    // Ekstraksi riwayat alat rekayasa berkas AI
    const extractToolHistory = (msgs) => {
        const list = [];
        msgs.forEach((m) => {
            if (m.tool_calls && Array.isArray(m.tool_calls)) {
                m.tool_calls.forEach((tc) => {
                    const func = tc.function || {};
                    let args = {};
                    try {
                        args = typeof func.arguments === 'string' ? JSON.parse(func.arguments) : func.arguments || {};
                    } catch (e) {}
                    list.push({
                        tool: func.name || 'tool_call',
                        target: args.relative_path || args.file_path || args.query || args.path || 'Operasi berkas',
                        timestamp: m.created_at ? new Date(m.created_at).toLocaleTimeString('id-ID') : 'Tersimpan',
                        status: 'success',
                    });
                });
            }
        });
        return list;
    };

    const [toolHistory, setToolHistory] = useState(extractToolHistory(initialMessages));

    const fetchFiles = async () => {
        try {
            const res = await axios.get(`/workspace/${project.subdomain}/files`, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });
            if (res.data?.status === 'success') {
                setFiles(res.data.files || []);
            }
        } catch (e) {}
    };

    const fetchFileContent = async (filePath) => {
        setIsLoadingFile(true);
        setSelectedFile(filePath);
        try {
            const res = await axios.get(`/workspace/${project.subdomain}/file-content`, {
                params: { path: filePath },
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });
            if (res.data?.status === 'success') {
                setFileContent(res.data.content || '');
            } else {
                setFileContent('Gagal memuat isi berkas.');
            }
        } catch (e) {
            setFileContent('Terjadi kesalahan saat memuat berkas.');
        } finally {
            setIsLoadingFile(false);
        }
    };

    const handleCopyCode = () => {
        if (!fileContent) return;
        navigator.clipboard.writeText(fileContent);
        setIsCopied(true);
        setTimeout(() => setIsCopied(false), 2000);
    };

    useEffect(() => {
        if (activeTab === 'code' && !fileContent && selectedFile) {
            fetchFileContent(selectedFile);
        }
    }, [activeTab]);

    // Device Preview State
    const [deviceMode, setDeviceMode] = useState('desktop'); // 'desktop' | 'tablet' | 'mobile'

    // Modal Android States
    const [isAndroidModalOpen, setIsAndroidModalOpen] = useState(false);
    const [isBuildingAndroid, setIsBuildingAndroid] = useState(false);
    const [androidPackageName, setAndroidPackageName] = useState(
        project.android_package_name || `com.vibecoder.${project.subdomain.replace(/[^a-zA-Z0-9]/g, '')}`
    );
    const [androidIconFile, setAndroidIconFile] = useState(null);
    const [androidIconPreview, setAndroidIconPreview] = useState(null);
    const [androidIconRefreshKey, setAndroidIconRefreshKey] = useState(1);
    const [androidLogs, setAndroidLogs] = useState([]);
    const [apkDownloadUrl, setApkDownloadUrl] = useState(
        project.apk_file_path ? `/projects/${project.id}/download-apk` : null
    );

    const handleAndroidIconSelect = (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        setAndroidIconFile(file);
        setAndroidIconPreview(URL.createObjectURL(file));
    };

    const handleResetAndroidIcon = () => {
        if (androidIconPreview) {
            URL.revokeObjectURL(androidIconPreview);
        }
        setAndroidIconFile(null);
        setAndroidIconPreview(null);
        setAndroidIconRefreshKey((k) => k + 1);
    };

    // Modal Domain Kustom States
    const [isDomainModalOpen, setIsDomainModalOpen] = useState(false);
    const [customDomainInput, setCustomDomainInput] = useState(project.custom_domain || '');
    const [savedCustomDomain, setSavedCustomDomain] = useState(project.custom_domain || '');
    const [isCustomDomainVerified, setIsCustomDomainVerified] = useState(Boolean(project.custom_domain_verified));
    const [domainSaving, setDomainSaving] = useState(false);
    const [isRemovingDomain, setIsRemovingDomain] = useState(false);
    const [domainMessage, setDomainMessage] = useState(null);
    const [isVerifyingDns, setIsVerifyingDns] = useState(false);
    const [dnsVerificationResult, setDnsVerificationResult] = useState(null);
    const [copiedField, setCopiedField] = useState(null);

    const copyToClipboard = (text, fieldName) => {
        if (!text) return;
        navigator.clipboard.writeText(text);
        setCopiedField(fieldName);
        setTimeout(() => setCopiedField(null), 2000);
    };

    const handleVerifyDns = async () => {
        setIsVerifyingDns(true);
        setDnsVerificationResult(null);
        setDomainMessage(null);
        try {
            const res = await axios.post(`/projects/${project.id}/verify-custom-domain`, {}, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });
            setDnsVerificationResult(res.data);
            if (typeof res.data?.custom_domain_verified === 'boolean') {
                setIsCustomDomainVerified(res.data.custom_domain_verified);
            }
            if (res.data?.live_url) {
                setFullLiveUrl(res.data.live_url);
            }
            if (res.data?.display_domain) {
                setDisplayDomain(res.data.display_domain);
            }
            if (res.data?.status === 'success') {
                setDomainMessage({ type: 'success', text: res.data.message });
            } else {
                setDomainMessage({ type: 'error', text: res.data.message });
            }
        } catch (err) {
            setDnsVerificationResult({
                status: 'failed',
                verified: false,
                message: err.response?.data?.message || 'Gagal memverifikasi catatan DNS.',
            });
        } finally {
            setIsVerifyingDns(false);
        }
    };

    const handleRemoveCustomDomain = async () => {
        setIsRemovingDomain(true);
        setDomainMessage(null);
        setDnsVerificationResult(null);
        try {
            const res = await axios.delete(`/projects/${project.id}/custom-domain`, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });
            setSavedCustomDomain('');
            setCustomDomainInput('');
            setIsCustomDomainVerified(false);
            if (res.data?.live_url) {
                setFullLiveUrl(res.data.live_url);
            }
            if (res.data?.display_domain) {
                setDisplayDomain(res.data.display_domain);
            }
            setDomainMessage({
                type: 'success',
                text: res.data?.message || 'Domain kustom berhasil dilepas.',
            });
        } catch (err) {
            setDomainMessage({
                type: 'error',
                text: err.response?.data?.message || 'Gagal melepas domain kustom.',
            });
        } finally {
            setIsRemovingDomain(false);
        }
    };

    const chatBottomRef = useRef(null);

    useEffect(() => {
        chatBottomRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages, isStreaming]);

    const handleSendMessage = async (e) => {
        e?.preventDefault();
        if ((!prompt.trim() && attachedFiles.length === 0) || isStreaming) return;

        const userPrompt = prompt.trim() || (attachedFiles.length > 0 ? 'Mohon pelajari dan terapkan berkas/foto yang saya lampirkan ini ke dalam website saya.' : '');
        const currentAttached = [...attachedFiles];

        setPrompt('');
        setAttachedFiles([]);

        const userMsg = {
            id: Date.now(),
            role: 'user',
            content: userPrompt,
            created_at: new Date().toISOString(),
            attachments: currentAttached.map((a) => ({
                name: a.name,
                size: a.size,
                mime_type: a.type,
                url: a.previewUrl,
                previewUrl: a.previewUrl,
            })),
        };
        setMessages((prev) => [...prev, userMsg]);
        setIsStreaming(true);
        setStreamingStatus('AI sedang menganalisis instruksi dan konteks proyek...');

        try {
            const formData = new FormData();
            formData.append('prompt', userPrompt);
            currentAttached.forEach((item) => {
                formData.append('files[]', item.file);
            });

            const response = await fetch(`/workspace/${project.subdomain}/chat`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Stream-Progress': '1',
                    'Accept': 'application/x-ndjson, application/json',
                },
                credentials: 'same-origin',
                body: formData,
            });

            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            let data = null;
            let lastProgressBase = 'Sedang merekayasa kode aplikasi web Anda...';

            if (contentType.includes('application/json')) {
                data = await response.json();
            } else if (response.body) {
                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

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
                            if (frame.type === 'progress' && frame.message) {
                                lastProgressBase = frame.message;
                                setStreamingStatus(frame.message);
                            } else if (frame.type === 'heartbeat' && typeof frame.elapsed === 'number') {
                                setStreamingStatus(`${lastProgressBase} (${frame.elapsed} detik)`);
                            } else if (frame.type === 'result') {
                                data = frame.data;
                            }
                        } catch {}
                    }
                }

                if (buffer.trim()) {
                    try {
                        const frame = JSON.parse(buffer.trim());
                        if (frame.type === 'result') {
                            data = frame.data;
                        }
                    } catch {}
                }
            }

            if (!data) {
                throw new Error(
                    response.status >= 500
                        ? 'Layanan web sedang mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.'
                        : 'Koneksi ke server terputus saat AI memproses permintaan. Silakan kirim ulang pesan Anda.'
                );
            }

            if (data.status === 'success') {
                const aiMsg = {
                    id: Date.now() + 1,
                    role: 'assistant',
                    content: data.reply,
                    created_at: new Date().toISOString(),
                    tokens_used: data.tokens_used,
                    provider_used: data.assistant_message?.provider_used,
                    tool_calls: data.assistant_message?.tool_calls,
                };
                setMessages((prev) => [...prev, aiMsg]);
                setPreviewKey(Date.now());
                fetchFiles();

                // Update sisa kredit secara real-time
                if (typeof data.remaining_credits === 'number') {
                    setCurrentCredits(data.remaining_credits);
                }

                if (data.tool_executions && data.tool_executions.length > 0) {
                    const newItems = data.tool_executions.map((te) => ({
                        tool: te.tool,
                        target: te.result?.file || te.result?.message || 'Operasi berkas berhasil',
                        timestamp: new Date().toLocaleTimeString('id-ID'),
                        status: te.result?.status || 'success',
                    }));
                    setToolHistory((prev) => [...newItems, ...prev]);
                }
                if (selectedFile) {
                    fetchFileContent(selectedFile);
                }
            } else {
                const errorMsg = {
                    id: Date.now() + 1,
                    role: 'assistant',
                    is_error: true,
                    provider_used: 'Pemberitahuan Sistem',
                    content: data.message || 'Layanan AI sedang mengalami gangguan sementara saat ini. Silakan coba kembali beberapa saat lagi.',
                    created_at: new Date().toISOString(),
                };
                setMessages((prev) => [...prev, errorMsg]);
            }
        } catch (err) {
            let errMsg = '';
            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                errMsg = 'Koneksi internet Anda sedang bermasalah atau terputus. Silakan periksa koneksi internet Anda lalu kirim ulang pesan Anda.';
            } else if (err?.response?.data?.message) {
                errMsg = err.response.data.message;
            } else if (err?.message && !String(err.message).includes('Failed to fetch') && !String(err.message).includes('Network Error')) {
                errMsg = err.message;
            } else {
                errMsg = 'Koneksi internet Anda sedang bermasalah atau terputus. Silakan periksa koneksi internet Anda lalu kirim ulang pesan Anda.';
            }
            const errorMsg = {
                id: Date.now() + 1,
                role: 'assistant',
                is_error: true,
                provider_used: 'Pemberitahuan Sistem',
                content: errMsg,
                created_at: new Date().toISOString(),
            };
            setMessages((prev) => [...prev, errorMsg]);
        } finally {
            setIsStreaming(false);
        }
    };

    const handleCompileAndroid = async (target = 'apk') => {
        setIsBuildingAndroid(true);
        setAndroidLogs([
            'Memulai pipeline kompilasi Android APK Engine...',
            'Mengekstrak logo asli website untuk ikon aplikasi Android...',
            `Konfigurasi nama paket: ${androidPackageName}`,
        ]);

        try {
            const formData = new FormData();
            formData.append('package_name', androidPackageName);
            formData.append('app_name', project.name);
            formData.append('target', target);
            if (androidIconFile) {
                formData.append('custom_icon', androidIconFile);
            }

            const res = await axios.post(`/projects/${project.id}/build-android`, formData, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'multipart/form-data',
                },
                withCredentials: true,
            });

            const data = res.data;

            if (data.status === 'success') {
                setAndroidLogs(
                    Array.isArray(data.logs) && data.logs.length > 0
                        ? data.logs
                        : [
                              'Kompilasi APK berhasil diselesaikan tanpa kendala.',
                              `Berkas siap diunduh: ${project.subdomain}-release.apk`,
                          ]
                );
                setApkDownloadUrl(`/projects/${project.id}/download-apk`);
                setAndroidIconRefreshKey((k) => k + 1);
            } else {
                setAndroidLogs((prev) => [
                    ...prev,
                    `Kompilasi gagal: ${data.message || 'Kesalahan pipeline build'}`,
                ]);
            }
        } catch (err) {
            setAndroidLogs((prev) => [
                ...prev,
                err.response?.data?.message || 'Terjadi galat jaringan selama proses kompilasi berlangsung.',
            ]);
        } finally {
            setIsBuildingAndroid(false);
        }
    };

    const handleSaveCustomDomain = async (e) => {
        e.preventDefault();
        setDomainSaving(true);
        setDomainMessage(null);
        setDnsVerificationResult(null);

        try {
            const res = await axios.post(`/projects/${project.id}/custom-domain`, {
                custom_domain: customDomainInput,
            }, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });

            const data = res.data;
            if (data.status === 'success') {
                const cleanSaved = data.custom_domain || customDomainInput.trim();
                setSavedCustomDomain(cleanSaved);
                setCustomDomainInput(cleanSaved);
                setIsCustomDomainVerified(Boolean(data.custom_domain_verified));
                if (data.live_url) {
                    setFullLiveUrl(data.live_url);
                }
                if (data.display_domain) {
                    setDisplayDomain(data.display_domain);
                }
                if (data.dns) {
                    setDnsVerificationResult(data.dns);
                }
                setDomainMessage({
                    type: 'success',
                    text: data.message || 'Domain kustom berhasil disimpan.',
                });
            } else {
                setDomainMessage({
                    type: 'error',
                    text: data.message || 'Gagal menyimpan domain kustom.',
                });
            }
        } catch (err) {
            setDomainMessage({
                type: 'error',
                text: err.response?.data?.message || 'Gagal menyimpan domain kustom. Periksa format domain dan koneksi Anda.',
            });
        } finally {
            setDomainSaving(false);
        }
    };

    return (
        <div className="h-screen flex flex-col bg-slate-50 text-slate-800 font-sans antialiased overflow-hidden">
            <Head title={`Studio Ruang Kerja | ${project.name}`} />
            <ReturnToAdminBanner />

            {/* Bilah Atas Ruang Kerja Bertema Terang dan Bersih */}
            <header className="h-14 bg-white border-b border-slate-200/90 px-4 flex items-center justify-between flex-shrink-0 z-20 shadow-soft">
                <div className="flex items-center space-x-3.5">
                    <Link
                        href="/dashboard"
                        className="text-slate-600 hover:text-slate-900 flex items-center space-x-1.5 text-xs font-bold py-1.5 px-2.5 rounded-button hover:bg-slate-100 transition"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        <span>Kembali</span>
                    </Link>

                    <div className="h-4 w-px bg-slate-200"></div>

                    <div className="flex items-center space-x-2">
                        <span className="font-extrabold text-slate-900 text-sm tracking-tight">{project.name}</span>
                        <span className="text-xs text-honk-blue font-mono font-bold bg-blue-50 px-2.5 py-0.5 rounded border border-blue-100 hidden sm:inline">
                            {displayDomain}
                        </span>
                    </div>

                    <StatusBadge status={project.status} />
                </div>

                {/* Tombol Aksi Bilah Atas */}
                <div className="flex items-center space-x-2">
                    {/* Kompilasi Android APK */}
                    <button
                        onClick={() => setIsAndroidModalOpen(true)}
                        className={`inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button text-xs font-bold transition shadow-soft ${
                            canBuildAndroid
                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100'
                                : 'bg-slate-100 text-slate-500 hover:bg-slate-200'
                        }`}
                    >
                        <Smartphone className="w-3.5 h-3.5" />
                        <span>Kompilasi APK</span>
                    </button>

                    {/* Domain Kustom */}
                    <button
                        onClick={() => setIsDomainModalOpen(true)}
                        className={`inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button text-xs font-bold border transition shadow-soft ${
                            canUseCustomDomain
                                ? 'bg-slate-100 text-slate-700 hover:bg-slate-200 border-slate-200'
                                : 'bg-slate-100 text-slate-400 border-slate-200 hover:bg-slate-200'
                        }`}
                    >
                        <Globe className="w-3.5 h-3.5" />
                        <span className="hidden sm:inline">Domain Kustom</span>
                    </button>

                    {/* Unduh Berkas ZIP */}
                    {canExportSource ? (
                        <a
                            href={`/projects/${project.id}/export`}
                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button text-xs font-bold transition shadow-soft bg-blue-50 text-honk-blue border border-blue-200 hover:bg-blue-100"
                            title="Unduh Berkas ZIP Sumber Kode"
                        >
                            <Download className="w-3.5 h-3.5" />
                            <span className="hidden sm:inline">Ekspor ZIP</span>
                        </a>
                    ) : (
                        <button
                            type="button"
                            onClick={() => setIsExportLockedModalOpen(true)}
                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button text-xs font-bold transition shadow-soft bg-slate-100 text-slate-400 border border-slate-200 hover:bg-slate-200"
                            title="Ekspor ZIP memerlukan paket yang mendukung unduh sumber kode"
                        >
                            <Download className="w-3.5 h-3.5" />
                            <span className="hidden sm:inline">Ekspor ZIP</span>
                        </button>
                    )}
                </div>
            </header>

            {/* Area Kerja Utama (Split Screen: Asisten AI di Kiri, Pratinjau di Kanan) */}
            <div className="flex-1 flex flex-col md:flex-row min-h-0">
                {/* Kolom Kiri: Percakapan Asisten AI */}
                <div className="w-full md:w-[420px] lg:w-[460px] bg-white border-r border-slate-200/90 flex flex-col flex-shrink-0 min-h-0 shadow-soft">
                    {/* Header Chat AI */}
                    <div className="p-3.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between text-xs">
                        <div className="flex items-center space-x-2.5">
                            <div className="w-7 h-7 rounded-button bg-honk-blue text-white flex items-center justify-center shadow-soft">
                                <Bot className="w-4 h-4" />
                            </div>
                            <div>
                                <h4 className="font-bold text-slate-900 leading-none">AI Engineering Assistant</h4>
                                <p className="text-[10px] text-slate-500 mt-0.5">Generator Full Stack PHP 8.3 dan SQLite</p>
                            </div>
                        </div>

                        <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center space-x-1">
                            <ShieldCheck className="w-3 h-3 text-emerald-600" />
                            <span>Failover Pool Siap</span>
                        </span>
                    </div>

                    {/* Daftar Pesan Percakapan */}
                    <div className="flex-1 overflow-y-auto overflow-x-hidden p-3.5 space-y-4 bg-slate-50/40 w-full min-w-0">
                        {messages.length === 0 && (
                            <div className="p-6 text-center text-xs text-slate-500 space-y-2 mt-8">
                                <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center mx-auto shadow-soft">
                                    <Sparkles className="w-5 h-5" />
                                </div>
                                <h5 className="font-bold text-slate-800 text-sm">Ruang Kerja Siap Menerima Instruksi</h5>
                                <p className="leading-relaxed text-slate-500 max-w-xs mx-auto">
                                    Tuliskan rancangan web yang ingin Anda buat, misalnya toko online, portal berita, atau kasir ritel.
                                </p>
                            </div>
                        )}

                        {messages.map((m) => {
                            const isUser = m.role === 'user';
                            return (
                                <div key={m.id} className={`flex ${isUser ? 'justify-end' : 'justify-start'} w-full min-w-0`}>
                                    {isUser ? (
                                        <div className="flex items-start space-x-2 max-w-[88%] min-w-0">
                                            <div className="bg-honk-blue text-white rounded-[14px] p-3 text-xs leading-relaxed shadow-soft font-medium break-words [overflow-wrap:anywhere] min-w-0">
                                                <div>{m.content}</div>
                                                {m.attachments && Array.isArray(m.attachments) && m.attachments.length > 0 && (
                                                    <div className="mt-2.5 pt-2 border-t border-white/20 space-y-1.5">
                                                        <div className="text-[10px] uppercase font-bold text-blue-100 flex items-center space-x-1">
                                                            <Paperclip className="w-3 h-3" />
                                                            <span>Lampiran ({m.attachments.length})</span>
                                                        </div>
                                                        <div className="flex flex-wrap gap-2">
                                                            {m.attachments.map((att, attIdx) => {
                                                                const isImg = att.mime_type?.startsWith('image/') || att.url?.match(/\.(png|jpe?g|webp|gif|svg)$/i) || att.previewUrl;
                                                                const imgSrc = att.previewUrl || att.url;
                                                                return isImg ? (
                                                                    <a
                                                                        key={attIdx}
                                                                        href={imgSrc}
                                                                        target="_blank"
                                                                        rel="noreferrer"
                                                                        className="block rounded-lg overflow-hidden border border-white/30 bg-black/20 hover:opacity-90 transition max-w-[130px]"
                                                                        title={att.name}
                                                                    >
                                                                        <img src={imgSrc} alt={att.name} className="w-full h-20 object-cover" />
                                                                        <span className="block p-1 text-[9px] truncate text-white/90 bg-black/40 text-center">{att.name}</span>
                                                                    </a>
                                                                ) : (
                                                                    <a
                                                                        key={attIdx}
                                                                        href={att.url || '#'}
                                                                        target="_blank"
                                                                        rel="noreferrer"
                                                                        className="flex items-center space-x-1.5 px-2.5 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-[11px] font-sans text-white border border-white/20 transition"
                                                                    >
                                                                        <FileText className="w-3.5 h-3.5 flex-shrink-0" />
                                                                        <span className="truncate max-w-[130px] font-medium">{att.name}</span>
                                                                    </a>
                                                                );
                                                            })}
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                            <div className="w-6 h-6 rounded-button bg-blue-100 text-honk-blue flex items-center justify-center flex-shrink-0 mt-0.5">
                                                <User className="w-3.5 h-3.5" />
                                            </div>
                                        </div>
                                    ) : (
                                        <div className="flex items-start space-x-2 w-full max-w-full min-w-0">
                                            <div className={`w-6 h-6 rounded-button flex items-center justify-center flex-shrink-0 mt-0.5 border ${m.is_error ? 'bg-rose-50 text-rose-600 border-rose-200' : 'bg-blue-50 text-honk-blue border-blue-100'}`}>
                                                <Bot className="w-3.5 h-3.5" />
                                            </div>
                                            <div className={`${m.is_error ? 'bg-rose-50 border-rose-300 text-rose-900' : 'bg-white border-slate-200/90 text-slate-800'} border rounded-[14px] p-3.5 text-xs leading-relaxed shadow-soft space-y-2.5 flex-1 min-w-0 max-w-full overflow-hidden break-words`}>
                                                <div className={`flex items-center justify-between pb-2 border-b text-[10px] ${m.is_error ? 'border-rose-200 text-rose-700' : 'border-slate-100 text-slate-500'}`}>
                                                    <span className={`font-semibold ${m.is_error ? 'text-rose-800' : 'text-slate-700'}`}>
                                                        {m.provider_used ? `Penyedia: ${m.provider_used}` : 'Multi AI Router'}
                                                    </span>
                                                    {m.tokens_used && (
                                                        <span className="font-mono bg-slate-50 px-2 py-0.5 rounded border border-slate-200 font-bold text-slate-600">
                                                            {Number(m.tokens_used).toLocaleString('id-ID')} Token
                                                        </span>
                                                    )}
                                                </div>

                                                <div className="text-slate-800 font-medium break-words [overflow-wrap:anywhere] min-w-0 max-w-full">
                                                    <MarkdownMessage content={m.content} />
                                                </div>

                                                {/* Catatan Manipulasi Berkas jika ada Tool Calls */}
                                                {m.tool_calls && Array.isArray(m.tool_calls) && m.tool_calls.length > 0 && (
                                                    <div className="pt-2 border-t border-slate-100 space-y-1.5">
                                                        <div className="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                                            Modifikasi Berkas Ruang Kerja:
                                                        </div>
                                                        <div className="space-y-1">
                                                            {m.tool_calls.map((tc, idx) => {
                                                                const func = tc.function || {};
                                                                let args = {};
                                                                try {
                                                                    args = typeof func.arguments === 'string' ? JSON.parse(func.arguments) : func.arguments || {};
                                                                } catch (e) {}
                                                                const targetName = args.relative_path || args.file_path || args.path || 'Operasi berhasil';

                                                                return (
                                                                    <div
                                                                        key={idx}
                                                                        className="flex items-center space-x-1.5 text-[11px] font-mono p-1.5 bg-slate-50 border border-slate-200 rounded text-slate-700"
                                                                    >
                                                                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" />
                                                                        <span className="font-bold text-honk-blue">{func.name}</span>
                                                                        <span className="text-slate-500 truncate">{targetName}</span>
                                                                    </div>
                                                                );
                                                            })}
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            );
                        })}

                        {isStreaming && (
                            <div className="flex items-center space-x-2 text-xs text-slate-600 bg-white p-3 rounded-[12px] border border-slate-200/90 w-fit max-w-full shadow-soft">
                                <Loader2 className="w-4 h-4 animate-spin text-honk-blue shrink-0" />
                                <span className="break-words">{streamingStatus}</span>
                            </div>
                        )}

                        <div ref={chatBottomRef} />
                    </div>

                    {/* Area Masukan Instruksi Obrolan AI */}
                    <div className="p-3 bg-white border-t border-slate-200/90">
                        {/* Hidden file input */}
                        <input
                            type="file"
                            ref={fileInputRef}
                            multiple
                            accept="image/*,.md,.markdown,.pdf,.doc,.docx,.txt,.csv,.json,.zip"
                            onChange={handleFileSelect}
                            className="hidden"
                        />

                        {/* Preview chips lampiran berkas / foto */}
                        {attachedFiles.length > 0 && (
                            <div className="flex flex-wrap gap-1.5 mb-2 p-2 bg-slate-50 border border-slate-200/90 rounded-[10px] max-h-36 overflow-y-auto">
                                {attachedFiles.map((att) => (
                                    <div
                                        key={att.id}
                                        className="flex items-center space-x-1.5 bg-white border border-slate-200 rounded-lg p-1 pr-1.5 text-xs shadow-xs"
                                    >
                                        {att.isImage ? (
                                            <img
                                                src={att.previewUrl}
                                                alt={att.name}
                                                className="w-7 h-7 object-cover rounded"
                                            />
                                        ) : (
                                            <div className="w-7 h-7 rounded bg-blue-50 text-honk-blue flex items-center justify-center flex-shrink-0">
                                                <Paperclip className="w-3.5 h-3.5" />
                                            </div>
                                        )}
                                        <div className="flex flex-col min-w-0 pr-1">
                                            <span className="text-[11px] font-medium text-slate-800 truncate max-w-[110px]">
                                                {att.name}
                                            </span>
                                            <span className="text-[9px] text-slate-400">
                                                {(att.size / 1024).toFixed(1)} KB
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => removeAttachment(att.id)}
                                            className="p-1 hover:bg-slate-100 rounded text-slate-400 hover:text-rose-500 transition"
                                            title="Hapus Lampiran"
                                        >
                                            <X className="w-3 h-3" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}

                        <form onSubmit={handleSendMessage} className="relative">
                            <textarea
                                rows={3}
                                value={prompt}
                                onChange={(e) => setPrompt(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter' && !e.shiftKey) {
                                        e.preventDefault();
                                        handleSendMessage();
                                    }
                                }}
                                placeholder="Tuliskan instruksi penambahan fitur, unggah foto/mockup, atau perbaikan kode..."
                                disabled={isStreaming}
                                className="w-full p-3 pb-8 pr-12 bg-slate-50 border border-slate-200 rounded-[12px] text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition resize-none disabled:opacity-50"
                            />

                            {/* Tombol Lampiran di Sudut Kiri Bawah Textarea */}
                            <div className="absolute left-2.5 bottom-2.5 flex items-center space-x-1">
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (fileInputRef.current) {
                                            fileInputRef.current.accept = "image/*,.md,.markdown,.pdf,.doc,.docx,.txt,.csv,.json,.zip";
                                            fileInputRef.current.click();
                                        }
                                    }}
                                    disabled={isStreaming}
                                    className="p-1.5 rounded-[6px] hover:bg-slate-200/80 text-slate-500 hover:text-honk-blue transition flex items-center space-x-1"
                                    title="Lampirkan Dokumen atau Berkas"
                                >
                                    <Paperclip className="w-3.5 h-3.5" />
                                    <span className="text-[10px] font-semibold hidden sm:inline">Berkas</span>
                                </button>
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (fileInputRef.current) {
                                            fileInputRef.current.accept = "image/*";
                                            fileInputRef.current.click();
                                        }
                                    }}
                                    disabled={isStreaming}
                                    className="p-1.5 rounded-[6px] hover:bg-blue-50 text-slate-500 hover:text-honk-blue transition flex items-center space-x-1"
                                    title="Lampirkan Foto / Mockup / Screenshot"
                                >
                                    <ImageIcon className="w-3.5 h-3.5" />
                                    <span className="text-[10px] font-semibold hidden sm:inline">Foto</span>
                                </button>
                            </div>

                            <button
                                type="submit"
                                disabled={(!prompt.trim() && attachedFiles.length === 0) || isStreaming}
                                className="absolute right-3 bottom-2.5 p-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white transition shadow-soft disabled:opacity-40"
                                title="Kirim Instruksi"
                            >
                                <Send className="w-3.5 h-3.5" />
                            </button>
                        </form>
                        <div className="flex items-center justify-between mt-2 text-[11px] text-slate-400">
                            <span>Tekan Enter untuk kirim • Mendukung upload foto, .md & dokumen</span>
                            <span className="flex items-center space-x-1 font-mono text-slate-600">
                                <Coins className="w-3 h-3 text-amber-500" />
                                <span>Sisa Kredit: {Number(currentCredits).toLocaleString('id-ID')}</span>
                            </span>
                        </div>
                    </div>
                </div>

                {/* Kolom Kanan: Pratinjau Langsung dan Penjelajah Kode Sumber */}
                <div className="flex-1 flex flex-col min-w-0 bg-slate-100/50">
                    {/* Bilah Tab Navigasi Panel Kanan Terorganisir & Rapi */}
                    <div className="h-12 bg-white border-b border-slate-200/90 px-3 sm:px-4 flex items-center justify-between text-xs flex-shrink-0 shadow-soft">
                        {/* Segmented Tab Controls */}
                        <div className="flex items-center bg-slate-100/90 p-0.5 rounded-[10px] border border-slate-200/80 space-x-0.5">
                            <button
                                onClick={() => setActiveTab('preview')}
                                className={`flex items-center space-x-1.5 px-3 py-1.5 rounded-[8px] font-bold text-xs transition ${
                                    activeTab === 'preview'
                                        ? 'bg-white text-honk-blue shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Play className="w-3.5 h-3.5 fill-current" />
                                <span>Pratinjau Langsung</span>
                            </button>

                            <button
                                onClick={() => {
                                    setActiveTab('code');
                                    if (!fileContent && files.length > 0) {
                                        fetchFileContent(selectedFile || files[0].path);
                                    }
                                }}
                                className={`flex items-center space-x-1.5 px-3 py-1.5 rounded-[8px] font-bold text-xs transition ${
                                    activeTab === 'code'
                                        ? 'bg-white text-honk-blue shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Code2 className="w-3.5 h-3.5" />
                                <span>Berkas & Kode</span>
                            </button>

                            <button
                                onClick={() => setActiveTab('history')}
                                className={`flex items-center space-x-1.5 px-3 py-1.5 rounded-[8px] font-bold text-xs transition ${
                                    activeTab === 'history'
                                        ? 'bg-white text-honk-blue shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <History className="w-3.5 h-3.5" />
                                <span>Riwayat AI</span>
                            </button>
                        </div>

                        {activeTab === 'preview' && (
                            <div className="flex items-center space-x-2">
                                {/* Device Viewport Switcher */}
                                <div className="hidden lg:flex items-center bg-slate-100/90 p-0.5 rounded-[8px] border border-slate-200/80 space-x-0.5">
                                    <button
                                        onClick={() => setDeviceMode('desktop')}
                                        className={`p-1.5 rounded-[6px] transition ${
                                            deviceMode === 'desktop'
                                                ? 'bg-white text-honk-blue shadow-xs'
                                                : 'text-slate-500 hover:text-slate-800'
                                        }`}
                                        title="Mode Desktop (Layar Penuh)"
                                    >
                                        <Monitor className="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        onClick={() => setDeviceMode('tablet')}
                                        className={`p-1.5 rounded-[6px] transition ${
                                            deviceMode === 'tablet'
                                                ? 'bg-white text-honk-blue shadow-xs'
                                                : 'text-slate-500 hover:text-slate-800'
                                        }`}
                                        title="Mode Tablet (768px)"
                                    >
                                        <Tablet className="w-3.5 h-3.5" />
                                    </button>
                                    <button
                                        onClick={() => setDeviceMode('mobile')}
                                        className={`p-1.5 rounded-[6px] transition ${
                                            deviceMode === 'mobile'
                                                ? 'bg-white text-honk-blue shadow-xs'
                                                : 'text-slate-500 hover:text-slate-800'
                                        }`}
                                        title="Mode Ponsel (390px)"
                                    >
                                        <Smartphone className="w-3.5 h-3.5" />
                                    </button>
                                </div>

                                {/* Address Pill (Klik untuk buka URL HTTPS publik /live/{subdomain}) */}
                                <a
                                    href={fullLiveUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title={`Buka situs live: ${fullLiveUrl}`}
                                    className="flex items-center space-x-1.5 font-mono text-[11px] px-2.5 py-1 rounded-[8px] bg-slate-100 hover:bg-blue-50 border border-slate-200 hover:border-honk-blue/40 text-slate-700 hover:text-honk-blue transition"
                                >
                                    <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                                    <span className="font-bold truncate max-w-[140px] sm:max-w-xs">{displayDomain}</span>
                                </a>

                                {/* Refresh Button */}
                                <button
                                    onClick={() => setPreviewKey((k) => k + 1)}
                                    className="text-slate-600 hover:text-honk-blue flex items-center space-x-1 p-1.5 rounded-[8px] hover:bg-slate-100 transition font-bold"
                                    title="Segarkan Pratinjau"
                                >
                                    <RefreshCw className="w-3.5 h-3.5" />
                                    <span className="hidden sm:inline text-xs">Segarkan</span>
                                </button>

                                {/* Open Full Tab Button */}
                                <a
                                    href={`${fullLiveUrl}?t=${previewKey}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="text-slate-700 hover:text-honk-blue flex items-center space-x-1.5 px-2.5 py-1 rounded-[8px] hover:bg-slate-50 transition font-bold border border-slate-200 bg-white shadow-xs"
                                    title="Buka di Tab Baru"
                                >
                                    <ExternalLink className="w-3.5 h-3.5" />
                                    <span className="hidden sm:inline text-xs">Buka Tab Penuh</span>
                                </a>
                            </div>
                        )}
                    </div>

                    {/* Area Tampilan Konten Tab Aktif dengan Dukungan Responsif & Interaktif Penuh */}
                    {activeTab === 'preview' && (
                        <div className="flex-1 p-3.5 overflow-hidden flex items-center justify-center bg-slate-100/50">
                            <div
                                className={`h-full transition-all duration-300 bg-white rounded-[14px] shadow-soft overflow-hidden border border-slate-200/90 relative ${
                                    deviceMode === 'mobile'
                                        ? 'w-[390px] shadow-2xl border-2 border-slate-800 rounded-[32px] p-1.5 bg-slate-900'
                                        : deviceMode === 'tablet'
                                        ? 'w-[768px] shadow-xl border-2 border-slate-700 rounded-[20px] p-1.5 bg-slate-800'
                                        : 'w-full'
                                }`}
                            >
                                <iframe
                                    key={previewKey}
                                    src={`${previewUrl}?t=${previewKey}`}
                                    title="Live Preview Application"
                                    className={`w-full h-full border-none ${
                                        deviceMode !== 'desktop' ? 'rounded-[26px] overflow-hidden bg-white' : ''
                                    }`}
                                    sandbox="allow-scripts allow-forms allow-same-origin allow-modals allow-popups allow-popups-to-escape-sandbox allow-downloads allow-top-navigation-by-user-activation"
                                />
                            </div>
                        </div>
                    )}

                    {activeTab === 'code' && (
                        <div className="flex-1 flex overflow-hidden p-3.5 gap-3.5">
                            {/* Panel Kiri: Daftar Berkas Proyek */}
                            <div className="w-64 bg-white border border-slate-200/90 rounded-[14px] flex flex-col flex-shrink-0 shadow-soft overflow-hidden">
                                <div className="p-3 border-b border-slate-100 flex items-center justify-between text-xs font-bold text-slate-700 uppercase tracking-wider bg-slate-50/70">
                                    <span>Struktur Berkas</span>
                                    <span className="text-[10px] bg-blue-50 text-honk-blue px-2 py-0.5 rounded border border-blue-100 font-mono">
                                        {files.length} Berkas
                                    </span>
                                </div>
                                <div className="p-2 space-y-1 overflow-y-auto flex-1">
                                    {files.length === 0 ? (
                                        <div className="p-4 text-center text-xs text-slate-500">
                                            Tidak ada berkas yang ditemukan.
                                        </div>
                                    ) : (
                                        files.map((file) => (
                                            <button
                                                key={file.path}
                                                onClick={() => fetchFileContent(file.path)}
                                                className={`w-full flex items-center justify-between px-2.5 py-2 rounded-button text-left text-xs transition ${
                                                    selectedFile === file.path
                                                        ? 'bg-blue-50 text-honk-blue font-bold border border-blue-200'
                                                        : 'text-slate-700 hover:bg-slate-100'
                                                }`}
                                            >
                                                <div className="flex items-center space-x-2 truncate">
                                                    <FileText className="w-3.5 h-3.5 text-slate-400 flex-shrink-0" />
                                                    <span className="truncate">{file.path}</span>
                                                </div>
                                                <span className="text-[10px] text-slate-400 font-mono flex-shrink-0 ml-1">
                                                    {(file.size / 1024).toFixed(1)} KB
                                                </span>
                                            </button>
                                        ))
                                    )}
                                </div>
                            </div>

                            {/* Panel Kanan: Penampil Isi Berkas Kode */}
                            <div className="flex-1 flex flex-col min-w-0 bg-slate-900 border border-slate-800 rounded-[14px] shadow-soft overflow-hidden">
                                <div className="h-10 bg-slate-950 px-4 flex items-center justify-between text-xs border-b border-slate-800">
                                    <div className="flex items-center space-x-2 truncate">
                                        <span className="text-slate-400 font-mono">Berkas Aktif:</span>
                                        <span className="font-mono text-white font-bold truncate">
                                            {selectedFile}
                                        </span>
                                    </div>
                                    <button
                                        onClick={handleCopyCode}
                                        className="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-button bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition"
                                    >
                                        {isCopied ? (
                                            <>
                                                <Check className="w-3 h-3 text-emerald-400" />
                                                <span className="text-emerald-400 font-bold">Tersalin</span>
                                            </>
                                        ) : (
                                            <>
                                                <Copy className="w-3 h-3" />
                                                <span>Salin Kode</span>
                                            </>
                                        )}
                                    </button>
                                </div>

                                <div className="flex-1 p-4 overflow-auto font-mono text-xs text-slate-200 bg-slate-900 leading-relaxed select-text">
                                    {isLoadingFile ? (
                                        <div className="flex items-center space-x-2 text-slate-400 p-4">
                                            <Loader2 className="w-4 h-4 animate-spin text-honk-blue" />
                                            <span>Memuat isi berkas...</span>
                                        </div>
                                    ) : (
                                        <pre className="whitespace-pre font-mono leading-relaxed select-text">
                                            {fileContent || '// Pilih berkas pada panel samping untuk melihat kode sumber'}
                                        </pre>
                                    )}
                                </div>
                            </div>
                        </div>
                    )}

                    {activeTab === 'history' && (
                        <div className="flex-1 p-6 overflow-y-auto space-y-4">
                            <div className="border-b border-slate-200 pb-3 flex items-center justify-between">
                                <div>
                                    <h3 className="font-extrabold text-slate-900 text-sm">
                                        Riwayat Alat Rekayasa Berkas AI
                                    </h3>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        Catatan manipulasi berkas fisik dan eksekusi skema basis data SQLite oleh agen AI.
                                    </p>
                                </div>
                                <span className="text-xs font-mono px-2.5 py-1 rounded-button bg-white border border-slate-200 text-slate-700 font-bold shadow-soft">
                                    {toolHistory.length} Operasi
                                </span>
                            </div>

                            {toolHistory.length === 0 ? (
                                <div className="p-12 text-center text-xs text-slate-500 bg-white rounded-[14px] border border-slate-200/90 shadow-soft">
                                    Belum ada catatan manipulasi berkas otomatis pada proyek ini.
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    {toolHistory.map((item, idx) => (
                                        <div
                                            key={idx}
                                            className="p-4 bg-white border border-slate-200/90 rounded-[14px] text-xs space-y-2 shadow-soft"
                                        >
                                            <div className="flex items-center justify-between">
                                                <div className="flex items-center space-x-2">
                                                    <span className="font-mono font-bold text-honk-blue bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                                        {item.tool}
                                                    </span>
                                                    <span className="text-slate-600 font-mono text-[11px]">
                                                        {item.target}
                                                    </span>
                                                </div>
                                                <span className="text-[10px] text-slate-400">
                                                    {item.timestamp}
                                                </span>
                                            </div>
                                            <div className="flex items-center space-x-1.5 text-emerald-700 text-[11px] font-semibold pt-1">
                                                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                                                <span>Instruksi Berhasil Dieksekusi pada Ruang Kerja</span>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </div>

            {/* Modal Kompilasi Android APK */}
            <Modal
                isOpen={isAndroidModalOpen}
                onClose={() => setIsAndroidModalOpen(false)}
                title="Kompilasi Berkas Android APK dan AAB"
                maxWidth="max-w-xl"
            >
                <div className="space-y-4 text-xs">
                    {!canBuildAndroid ? (
                        <div className="p-4 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-800 space-y-2">
                            <h4 className="font-bold text-sm">Fitur Terkunci pada Paket Anda</h4>
                            <p className="leading-relaxed">
                                Kompilator berkas Android APK dan AAB tidak aktif pada paket langganan Anda saat ini. Tingkatkan paket Anda untuk menikmati pipeline kompilasi Capacitor otomatis.
                            </p>
                            <Link
                                href="/billing"
                                className="inline-block mt-2 px-4 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider text-[11px] shadow-soft transition"
                            >
                                Tingkatkan ke Paket Pro
                            </Link>
                        </div>
                    ) : (
                        <>
                            {/* Pratinjau Ikon Aplikasi di Layar HP Android + Opsi Ganti Manual */}
                            <div className="p-3.5 rounded-[12px] bg-slate-50 border border-slate-200 flex items-center gap-4">
                                <div className="flex flex-col items-center space-y-1.5 flex-shrink-0">
                                    <div className="w-16 h-16 rounded-[18px] overflow-hidden shadow-md border border-slate-200 bg-white flex items-center justify-center">
                                        <img
                                            src={androidIconPreview || `/projects/${project.id}/android-icon-preview?v=${androidIconRefreshKey}&p=${previewKey}`}
                                            alt={`Ikon ${project.name}`}
                                            className="w-full h-full object-cover"
                                        />
                                    </div>
                                    <span className="text-[10px] font-semibold text-slate-600 max-w-[80px] truncate text-center">
                                        {project.name}
                                    </span>
                                </div>
                                <div className="flex-1 min-w-0 space-y-2">
                                    <div>
                                        <h4 className="font-bold text-slate-800 text-xs">
                                            Ikon Aplikasi di Layar HP Android
                                        </h4>
                                        <p className="text-[11px] text-slate-500 leading-relaxed mt-0.5">
                                            {androidIconFile
                                                ? `Menggunakan ikon kustom: ${androidIconFile.name}`
                                                : 'Terdeteksi otomatis dari logo navbar / favicon website Anda.'}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <label className="cursor-pointer inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold text-[11px] transition shadow-sm">
                                            <ImageIcon className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>{androidIconFile ? 'Ganti Gambar Lain' : 'Ganti Ikon Manual (Opsional)'}</span>
                                            <input
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                                onChange={handleAndroidIconSelect}
                                                className="hidden"
                                            />
                                        </label>
                                        {androidIconFile && (
                                            <button
                                                type="button"
                                                onClick={handleResetAndroidIcon}
                                                className="px-2.5 py-1.5 rounded-button bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-[11px] transition"
                                            >
                                                Kembali ke Otomatis
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nama Paket Android
                                </label>
                                <input
                                    type="text"
                                    value={androidPackageName}
                                    onChange={(e) => setAndroidPackageName(e.target.value)}
                                    placeholder="com.perusahaan.aplikasi"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                                <p className="mt-1 text-[11px] text-slate-400">
                                    Format unik pengenal aplikasi di perangkat Android dan Google Play Store.
                                </p>
                            </div>

                            <div className="flex items-center space-x-3 pt-2">
                                <button
                                    onClick={() => handleCompileAndroid('apk')}
                                    disabled={isBuildingAndroid}
                                    className="flex-1 py-2.5 px-4 rounded-button bg-emerald-600 text-white font-bold uppercase tracking-wider hover:bg-emerald-500 shadow-soft transition disabled:opacity-50 text-center"
                                >
                                    {isBuildingAndroid ? 'Sedang Mengompilasi...' : 'Kompilasi APK Debug'}
                                </button>
                                <button
                                    onClick={() => handleCompileAndroid('aab')}
                                    disabled={isBuildingAndroid}
                                    className="flex-1 py-2.5 px-4 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft transition disabled:opacity-50 text-center"
                                >
                                    {isBuildingAndroid ? 'Sedang Mengompilasi...' : 'Kompilasi AAB Play Store'}
                                </button>
                            </div>

                            {/* Log Proses Kompilasi */}
                            {androidLogs.length > 0 && (
                                <div className="mt-4 p-3 bg-slate-900 border border-slate-800 rounded-button font-mono text-[11px] text-slate-200 space-y-1 max-h-40 overflow-y-auto">
                                    {androidLogs.map((log, idx) => (
                                        <p key={idx}>{log}</p>
                                    ))}
                                </div>
                            )}

                            {apkDownloadUrl && (
                                <div className="mt-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-[12px] space-y-2.5">
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center space-x-2">
                                            <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                                            <span className="font-bold text-emerald-900 text-xs">Kompilasi Selesai & Berkas Siap Diunduh</span>
                                        </div>
                                        <span className="text-[10px] font-mono text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">
                                            v1.0.0
                                        </span>
                                    </div>
                                    <div className="flex items-center space-x-2 pt-1">
                                        <a
                                            href={`/projects/${project.id}/download-apk`}
                                            className="flex-1 py-2 px-3 rounded-button bg-emerald-600 hover:bg-emerald-500 text-white font-bold uppercase tracking-wider text-[11px] flex items-center justify-center space-x-1.5 shadow-soft transition"
                                        >
                                            <Download className="w-3.5 h-3.5" />
                                            <span>Unduh APK Debug (.apk)</span>
                                        </a>
                                        <a
                                            href={`/projects/${project.id}/download-aab`}
                                            className="flex-1 py-2 px-3 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider text-[11px] flex items-center justify-center space-x-1.5 shadow-soft transition"
                                        >
                                            <Download className="w-3.5 h-3.5" />
                                            <span>Unduh Play Store AAB (.aab)</span>
                                        </a>
                                    </div>
                                </div>
                            )}
                        </>
                    )}
                </div>
            </Modal>

            {/* Modal Domain Kustom Lengkap & Detail */}
            <Modal
                isOpen={isDomainModalOpen}
                onClose={() => setIsDomainModalOpen(false)}
                title="Hubungkan Domain Kustom (On-Demand TLS)"
                maxWidth="max-w-2xl"
            >
                <div className="space-y-4 text-xs">
                    {!canUseCustomDomain ? (
                        <div className="p-4 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-800 space-y-2">
                            <h4 className="font-bold text-sm">Fitur Terkunci pada Paket Anda</h4>
                            <p className="leading-relaxed">
                                Fitur menghubungkan domain milik sendiri dengan sertifikat SSL On Demand TLS otomatis tidak tersedia pada paket langganan Anda saat ini.
                            </p>
                            <Link
                                href="/billing"
                                className="inline-block mt-2 px-4 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider text-[11px] shadow-soft transition"
                            >
                                Tingkatkan ke Paket Pro
                            </Link>
                        </div>
                    ) : (
                        <div className="space-y-4">
                            <form onSubmit={handleSaveCustomDomain} className="space-y-3">
                                <div>
                                    <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Alamat Domain Anda
                                    </label>
                                    <div className="flex items-center space-x-2">
                                        <input
                                            type="text"
                                            value={customDomainInput}
                                            onChange={(e) => setCustomDomainInput(e.target.value)}
                                            placeholder="contoh: kasir.tokoanda.com atau tokoanda.com"
                                            required
                                            className="flex-1 p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono text-xs focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                        />
                                        <button
                                            type="submit"
                                            disabled={domainSaving}
                                            className="px-4 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 transition shadow-soft disabled:opacity-50 text-xs flex-shrink-0"
                                        >
                                            {domainSaving ? 'Menyimpan...' : 'Simpan Domain'}
                                        </button>
                                    </div>
                                </div>
                            </form>

                            {/* Panduan Langkah Nyata Menghubungkan Domain Kustom (Ganti Nameserver + DNS) */}
                            <div className="p-4 bg-slate-50 rounded-[12px] border border-slate-200 space-y-3.5">
                                <div className="flex items-center justify-between border-b border-slate-200 pb-2">
                                    <span className="font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-1.5">
                                        <Globe className="w-4 h-4 text-honk-blue" />
                                        <span>Panduan Langkah Menghubungkan Domain Kustom</span>
                                    </span>
                                    <span className="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded font-bold uppercase">
                                        SSL HTTPS Otomatis
                                    </span>
                                </div>

                                {/* LANGKAH 1: WAJIB GANTI NAMESERVER (NS) DI REGISTRAR */}
                                <div className="p-3 bg-white rounded-[10px] border border-blue-200/90 space-y-2.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <div className="flex items-center space-x-2">
                                            <span className="w-5 h-5 rounded-full bg-honk-blue text-white font-extrabold text-[11px] flex items-center justify-center flex-shrink-0">
                                                1
                                            </span>
                                            <span className="font-bold text-slate-900 text-xs">
                                                Ganti Nameserver (NS) di Penyedia Domain Anda (Wajib)
                                            </span>
                                        </div>
                                        <span className="text-[10px] bg-blue-50 text-honk-blue border border-blue-200 px-2 py-0.5 rounded font-bold uppercase flex-shrink-0">
                                            Direkomendasikan
                                        </span>
                                    </div>

                                    <ol className="list-decimal list-inside text-[11px] text-slate-600 space-y-1 leading-relaxed pl-1">
                                        <li>
                                            Login ke panel penyedia domain Anda (Niagahoster, Rumahweb, DomaiNesia, IDCloudHost, Namecheap, dll.).
                                        </li>
                                        <li>
                                            Pilih domain Anda, buka menu <strong>Nameservers / Pengaturan DNS</strong>, lalu pilih <strong>Custom Nameservers (Nameserver Kustom)</strong>.
                                        </li>
                                        <li>
                                            Hapus Nameserver lama, lalu masukkan <strong>Nameserver server kami</strong> di bawah ini dan klik <strong>Simpan</strong>:
                                        </li>
                                    </ol>

                                    {serverNameservers && serverNameservers.length > 0 ? (
                                        <div className="border border-slate-200 rounded-[8px] overflow-hidden bg-slate-50/70">
                                            <table className="w-full text-left font-mono text-[11px]">
                                                <thead className="bg-slate-100 text-slate-600 font-bold uppercase text-[10px]">
                                                    <tr>
                                                        <th className="p-2">Nameserver</th>
                                                        <th className="p-2">Alamat Server (Value)</th>
                                                        <th className="p-2 text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-slate-200/80 text-slate-800 bg-white">
                                                    {serverNameservers.map((ns, idx) => (
                                                        <tr key={ns}>
                                                            <td className="p-2 font-bold text-honk-blue">Nameserver {idx + 1} (NS{idx + 1})</td>
                                                            <td className="p-2 text-slate-900 font-bold">{ns}</td>
                                                            <td className="p-2 text-right">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => copyToClipboard(ns, `ns_${idx}`)}
                                                                    className="p-1 px-2 rounded bg-slate-100 hover:bg-blue-50 hover:text-honk-blue transition text-[10px] font-sans font-semibold inline-flex items-center space-x-1"
                                                                >
                                                                    {copiedField === `ns_${idx}` ? <Check className="w-3 h-3 text-emerald-600" /> : <Copy className="w-3 h-3" />}
                                                                    <span>{copiedField === `ns_${idx}` ? 'Disalin' : `Salin NS${idx + 1}`}</span>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    ) : (
                                        <div className="p-2.5 rounded-[8px] bg-amber-50 border border-amber-200 text-amber-800 text-[11px] leading-relaxed">
                                            Nameserver server belum diatur di Pengaturan Admin. Admin dapat mengisi <strong>Nameserver 1 &amp; Nameserver 2</strong> di menu <strong>Pengaturan Umum -&gt; Subdomain &amp; Hosting</strong> agar otomatis tampil di sini.
                                        </div>
                                    )}

                                    <p className="text-[11px] text-slate-500 leading-relaxed">
                                        Setelah mengganti Nameserver di registrar, tunggu propagasi <strong>15–60 menit</strong>. Anda <strong>tidak perlu</strong> menambahkan Record A secara manual — server akan membuatkan catatan DNS &amp; SSL HTTPS secara otomatis saat verifikasi berhasil.
                                    </p>
                                </div>

                                {/* LANGKAH 2: VERIFIKASI & AKTIVASI OTOMATIS */}
                                <div className="p-3 bg-white rounded-[10px] border border-slate-200 space-y-1.5">
                                    <div className="flex items-center space-x-2">
                                        <span className="w-5 h-5 rounded-full bg-emerald-600 text-white font-extrabold text-[11px] flex items-center justify-center flex-shrink-0">
                                            2
                                        </span>
                                        <span className="font-bold text-slate-900 text-xs">
                                            Simpan Domain &amp; Klik Verifikasi di Bawah
                                        </span>
                                    </div>
                                    <p className="text-[11px] text-slate-600 leading-relaxed pl-7">
                                        Masukkan nama domain Anda pada kolom di atas lalu klik <strong>Simpan Domain</strong>. Setelah Nameserver selesai propagasi, klik tombol <strong>Verifikasi &amp; Aktifkan Domain Sekarang</strong>. Sistem akan otomatis mendaftarkan domain Anda ke server dan menerbitkan sertifikat SSL HTTPS dalam 1–3 menit.
                                    </p>
                                </div>

                                {/* OPSI TAMBAHAN: DNS RECORD A & CNAME (JIKA MEMAKAI DNS MANAGER EKSTERNAL / CLOUDFLARE) */}
                                <details className="rounded-[10px] border border-slate-200 bg-white overflow-hidden">
                                    <summary className="px-3 py-2.5 cursor-pointer text-[11px] font-bold text-slate-700 hover:bg-slate-50 select-none flex items-center justify-between">
                                        <span>Opsi Alternatif: Catatan DNS Record A &amp; CNAME (Khusus Pengguna Cloudflare / DNS Eksternal)</span>
                                        <span className="text-[10px] text-slate-400 font-normal">Klik untuk buka</span>
                                    </summary>
                                    <div className="p-3 pt-1 space-y-3 border-t border-slate-100">
                                        <p className="text-[11px] text-slate-600 leading-relaxed">
                                            Gunakan tabel DNS ini hanya jika domain Anda dikelola lewat DNS Manager eksternal (misal Cloudflare setelah domain terdaftar di server) atau jika server hosting mengizinkan remote domain:
                                        </p>

                                        {/* Tabel Opsi 1: Root Domain (Apex) */}
                                        <div className="space-y-1">
                                            <div className="flex items-center justify-between text-[11px] font-bold text-slate-700">
                                                <span>Domain Utama (contoh: <code>tokoanda.com</code>)</span>
                                                <span className="text-[10px] text-slate-500 font-normal">Rekord A</span>
                                            </div>
                                            <div className="border border-slate-200 rounded-[8px] overflow-hidden bg-white">
                                                <table className="w-full text-left font-mono text-[11px]">
                                                    <thead className="bg-slate-100 text-slate-600 font-bold uppercase text-[10px]">
                                                        <tr>
                                                            <th className="p-2">Type</th>
                                                            <th className="p-2">Name / Host</th>
                                                            <th className="p-2">Target / Value</th>
                                                            <th className="p-2">TTL</th>
                                                            <th className="p-2 text-right">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody className="divide-y divide-slate-100 text-slate-800">
                                                        <tr>
                                                            <td className="p-2 font-bold text-honk-blue">A</td>
                                                            <td className="p-2 font-bold">@</td>
                                                            <td className="p-2 text-slate-900 font-bold">{serverIp || 'Gunakan Nameserver di atas'}</td>
                                                            <td className="p-2 text-slate-500">Auto (3600)</td>
                                                            <td className="p-2 text-right">
                                                                {serverIp ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => copyToClipboard(serverIp, 'ip_root')}
                                                                        className="p-1 px-2 rounded bg-slate-100 hover:bg-blue-50 hover:text-honk-blue transition text-[10px] font-sans font-semibold inline-flex items-center space-x-1"
                                                                    >
                                                                        {copiedField === 'ip_root' ? <Check className="w-3 h-3 text-emerald-600" /> : <Copy className="w-3 h-3" />}
                                                                        <span>{copiedField === 'ip_root' ? 'Disalin' : 'Salin IP'}</span>
                                                                    </button>
                                                                ) : (
                                                                    <span className="text-[10px] text-slate-400 font-sans">Otomatis di Produksi</span>
                                                                )}
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        {/* Tabel Opsi 2: Subdomain / CNAME */}
                                        <div className="space-y-1">
                                            <div className="flex items-center justify-between text-[11px] font-bold text-slate-700">
                                                <span>Subdomain (contoh: <code>app.tokoanda.com</code> atau <code>www.tokoanda.com</code>)</span>
                                                <span className="text-[10px] text-slate-500 font-normal">CNAME</span>
                                            </div>
                                            <div className="border border-slate-200 rounded-[8px] overflow-hidden bg-white">
                                                <table className="w-full text-left font-mono text-[11px]">
                                                    <thead className="bg-slate-100 text-slate-600 font-bold uppercase text-[10px]">
                                                        <tr>
                                                            <th className="p-2">Type</th>
                                                            <th className="p-2">Name / Host</th>
                                                            <th className="p-2">Target / Value</th>
                                                            <th className="p-2">TTL</th>
                                                            <th className="p-2 text-right">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody className="divide-y divide-slate-100 text-slate-800">
                                                        <tr>
                                                            <td className="p-2 font-bold text-purple-600">CNAME</td>
                                                            <td className="p-2 font-bold">
                                                                {(() => {
                                                                    const clean = (customDomainInput || '').trim().replace(/^https?:\/\//i, '').split('/')[0];
                                                                    const parts = clean.split('.').filter(Boolean);
                                                                    if (parts.length >= 3) return parts[0];
                                                                    return 'www';
                                                                })()}
                                                            </td>
                                                            <td className="p-2 text-slate-900 font-bold">{project.subdomain}.{baseDomain || 'domainanda.com'}</td>
                                                            <td className="p-2 text-slate-500">Auto (3600)</td>
                                                            <td className="p-2 text-right">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => copyToClipboard(`${project.subdomain}.${baseDomain || 'domainanda.com'}`, 'cname_target')}
                                                                    className="p-1 px-2 rounded bg-slate-100 hover:bg-blue-50 hover:text-honk-blue transition text-[10px] font-sans font-semibold inline-flex items-center space-x-1"
                                                                >
                                                                    {copiedField === 'cname_target' ? <Check className="w-3 h-3 text-emerald-600" /> : <Copy className="w-3 h-3" />}
                                                                    <span>{copiedField === 'cname_target' ? 'Disalin' : 'Salin Target'}</span>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <div className="p-2.5 bg-amber-50 rounded-[8px] border border-amber-200 text-amber-800 text-[11px] space-y-1">
                                            <p className="font-bold flex items-center space-x-1">
                                                <AlertTriangle className="w-3.5 h-3.5 text-amber-600 flex-shrink-0" />
                                                <span>Catatan Pengguna Cloudflare:</span>
                                            </p>
                                            <p className="leading-relaxed">
                                                Pastikan <strong>Proxy Status</strong> diatur ke <strong>DNS Only (Awan Abu-abu)</strong> saat verifikasi pertama agar sertifikat SSL Let's Encrypt otomatis bisa diterbitkan.
                                            </p>
                                        </div>
                                    </div>
                                </details>
                            </div>

                            {/* Tombol Uji & Verifikasi Status DNS */}
                            <div className="pt-1 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-100">
                                <div>
                                    {savedCustomDomain && (
                                        <div className="flex flex-wrap items-center gap-1.5 text-slate-600 text-xs">
                                            <span>Domain Tersimpan:</span>
                                            <span className="font-bold font-mono text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200">
                                                {savedCustomDomain}
                                            </span>
                                            {isCustomDomainVerified ? (
                                                <span className="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px] uppercase">
                                                    Aktif & Terverifikasi
                                                </span>
                                            ) : (
                                                <span className="px-2 py-0.5 rounded bg-amber-100 text-amber-700 font-bold text-[10px] uppercase">
                                                    Menunggu Verifikasi
                                                </span>
                                            )}
                                            <button
                                                type="button"
                                                onClick={handleRemoveCustomDomain}
                                                disabled={isRemovingDomain}
                                                className="inline-flex items-center space-x-1 px-2 py-0.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[10px] transition disabled:opacity-50"
                                                title="Lepas domain kustom"
                                            >
                                                <Trash2 className="w-3 h-3" />
                                                <span>{isRemovingDomain ? 'Melepas...' : 'Lepas'}</span>
                                            </button>
                                        </div>
                                    )}
                                </div>

                                <button
                                    type="button"
                                    onClick={handleVerifyDns}
                                    disabled={isVerifyingDns || !savedCustomDomain}
                                    className="w-full sm:w-auto px-4 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider text-xs transition shadow-soft flex items-center justify-center space-x-1.5 disabled:opacity-50"
                                >
                                    {isVerifyingDns ? (
                                        <>
                                            <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                            <span>Memeriksa DNS...</span>
                                        </>
                                    ) : (
                                        <>
                                            <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
                                            <span>Verifikasi Status DNS Sekarang</span>
                                        </>
                                    )}
                                </button>
                            </div>

                            {/* Hasil Verifikasi DNS Realtime */}
                            {dnsVerificationResult && (
                                <div
                                    className={`p-3 rounded-[10px] border text-xs space-y-1.5 ${
                                        dnsVerificationResult.status === 'success'
                                            ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                                            : 'bg-amber-50 border-amber-200 text-amber-900'
                                    }`}
                                >
                                    <div className="flex items-start space-x-2 font-bold">
                                        {dnsVerificationResult.status === 'success' ? (
                                            <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" />
                                        ) : (
                                            <AlertCircle className="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" />
                                        )}
                                        <span className="leading-relaxed">{dnsVerificationResult.message}</span>
                                    </div>
                                    {dnsVerificationResult.resolved_nameservers && dnsVerificationResult.resolved_nameservers.length > 0 && (
                                        <p className="font-mono text-[11px] text-slate-600">
                                            Nameserver Terdeteksi: {dnsVerificationResult.resolved_nameservers.join(', ')}
                                        </p>
                                    )}
                                    {dnsVerificationResult.resolved_ips && dnsVerificationResult.resolved_ips.length > 0 && (
                                        <p className="font-mono text-[11px] text-slate-600">
                                            Record A Terdeteksi: {dnsVerificationResult.resolved_ips.join(', ')}
                                        </p>
                                    )}
                                    {dnsVerificationResult.resolved_targets && dnsVerificationResult.resolved_targets.length > 0 && (
                                        <p className="font-mono text-[11px] text-slate-600">
                                            Record CNAME Terdeteksi: {dnsVerificationResult.resolved_targets.join(', ')}
                                        </p>
                                    )}
                                </div>
                            )}

                            {domainMessage && !dnsVerificationResult && (
                                <p
                                    className={`text-xs font-semibold ${
                                        domainMessage.type === 'success' ? 'text-emerald-700' : 'text-rose-700'
                                    }`}
                                >
                                    {domainMessage.text}
                                </p>
                            )}
                        </div>
                    )}
                </div>
            </Modal>

            {/* Modal Ekspor ZIP Terkunci */}
            <Modal
                isOpen={isExportLockedModalOpen}
                onClose={() => setIsExportLockedModalOpen(false)}
                title="Ekspor Sumber Kode ZIP"
                maxWidth="max-w-md"
            >
                <div className="space-y-4 text-xs">
                    <div className="p-4 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-800 space-y-2">
                        <h4 className="font-bold text-sm">Fitur Terkunci pada Paket Anda</h4>
                        <p className="leading-relaxed">
                            Unduh arsip ZIP sumber kode lengkap belum diizinkan pada paket langganan Anda saat ini. Silakan tingkatkan paket Anda untuk membuka akses unduh sumber kode.
                        </p>
                        <Link
                            href="/billing"
                            className="inline-block mt-2 px-4 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider text-[11px] shadow-soft transition"
                        >
                            Lihat Pilihan Paket
                        </Link>
                    </div>
                </div>
            </Modal>

            {/* Pop-up Pemberitahuan Aktivasi Subdomain & SSL (1-3 Menit) saat Proyek Baru Dibuat */}
            <Modal
                isOpen={isSubdomainActivationModalOpen}
                onClose={dismissSubdomainActivationModal}
                title="Proyek Berhasil Dibuat — Aktivasi Subdomain"
                maxWidth="max-w-lg"
            >
                <div className="space-y-4 text-xs">
                    <div className="p-4 rounded-[12px] bg-blue-50/90 border border-blue-200 space-y-2.5">
                        <div className="flex items-start space-x-3">
                            <div className="w-9 h-9 rounded-xl bg-honk-blue text-white flex items-center justify-center shrink-0 shadow-soft">
                                <Globe className="w-4 h-4" />
                            </div>
                            <div className="min-w-0 flex-1 space-y-1">
                                <h4 className="font-bold text-sm text-slate-900">
                                    Subdomain Publik Aktif dalam 1–3 Menit
                                </h4>
                                <p className="text-slate-600 leading-relaxed">
                                    Alamat subdomain website Anda sedang didaftarkan dan sertifikat keamanan SSL (HTTPS) sedang diterbitkan otomatis oleh server.
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center justify-between gap-2 px-3 py-2 rounded-[10px] bg-white border border-blue-200/80">
                            <span className="font-mono text-xs font-bold text-honk-blue truncate">
                                {fullLiveUrl}
                            </span>
                            <button
                                type="button"
                                onClick={handleCopyNoticeSubdomain}
                                className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] shrink-0 transition"
                            >
                                {copiedSubdomainNotice ? (
                                    <>
                                        <Check className="w-3.5 h-3.5 text-emerald-600" />
                                        <span className="text-emerald-700">Tersalin</span>
                                    </>
                                ) : (
                                    <>
                                        <Copy className="w-3.5 h-3.5" />
                                        <span>Salin</span>
                                    </>
                                )}
                            </button>
                        </div>
                    </div>

                    <div className="space-y-2.5">
                        <div className="flex items-start space-x-2.5 p-3 rounded-[10px] bg-slate-50 border border-slate-200/80">
                            <Clock className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                            <div className="min-w-0">
                                <div className="font-bold text-slate-800">Estimasi Aktivasi Domain &amp; HTTPS: 1–3 Menit</div>
                                <p className="text-slate-600 leading-relaxed mt-0.5">
                                    Jika tautan subdomain dibuka segera dan masih menampilkan halaman memuat atau peringatan SSL, tunggu 1–3 menit lalu segarkan (refresh) browser Anda.
                                </p>
                            </div>
                        </div>

                        <div className="flex items-start space-x-2.5 p-3 rounded-[10px] bg-emerald-50/70 border border-emerald-200/80">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                            <div className="min-w-0">
                                <div className="font-bold text-emerald-900">Pratinjau Studio Langsung Siap Digunakan</div>
                                <p className="text-emerald-800/90 leading-relaxed mt-0.5">
                                    Sambil menunggu subdomain publik aktif, Anda sudah bisa meninjau, mencoba, dan mengedit website langsung melalui panel <strong>Pratinjau Langsung</strong> di studio ini.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <a
                            href={fullLiveUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center space-x-1.5 px-4 py-2 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition"
                        >
                            <ExternalLink className="w-3.5 h-3.5" />
                            <span>Buka Subdomain</span>
                        </a>
                        <button
                            type="button"
                            onClick={dismissSubdomainActivationModal}
                            className="inline-flex items-center space-x-1.5 px-5 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider text-xs shadow-soft transition"
                        >
                            <span>Mengerti &amp; Tutup</span>
                        </button>
                    </div>
                </div>
            </Modal>
        </div>
    );
}
