import React, { useEffect, useMemo, useRef, useState } from 'react';
import axios from 'axios';
import {
    Activity,
    BarChart3,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    Copy,
    ExternalLink,
    FileSpreadsheet,
    Globe,
    KeyRound,
    Link2,
    ListOrdered,
    Loader2,
    Play,
    RefreshCw,
    Rss,
    Save,
    Send,
    ShieldCheck,
    Square,
    Trash2,
    Unlink,
    Upload,
    XCircle,
} from 'lucide-react';

function GoogleLogoSvg({ className = 'w-4 h-4' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" aria-hidden="true">
            <path
                fill="#4285F4"
                d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"
            />
            <path
                fill="#34A853"
                d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"
            />
            <path
                fill="#FBBC05"
                d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"
            />
            <path
                fill="#EA4335"
                d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"
            />
        </svg>
    );
}

function parseUrlsFromText(text) {
    if (!text) return [];
    const tokens = text
        .split(/[\r\n,;]+/)
        .map((s) => s.trim())
        .filter(Boolean);

    const seen = new Set();
    const valid = [];
    for (const item of tokens) {
        if (/^https?:\/\/[^\s/$.?#].[^\s]*$/i.test(item) && !seen.has(item)) {
            seen.add(item);
            valid.push(item);
        }
    }
    return valid;
}

function SevenDayChart({ data = [] }) {
    const safeData = Array.isArray(data) && data.length > 0 ? data : [];
    const maxVal = useMemo(() => {
        let m = 1;
        for (const d of safeData) {
            m = Math.max(m, Number(d.success || 0), Number(d.failed || 0));
        }
        return m;
    }, [safeData]);

    const yTicks = useMemo(() => {
        if (maxVal <= 1) return [1, 0];
        const mid = Math.ceil(maxVal / 2);
        return [maxVal, mid, 0];
    }, [maxVal]);

    const svgWidth = 760;
    const svgHeight = 200;
    const padLeft = 36;
    const padRight = 18;
    const padTop = 14;
    const padBottom = 30;
    const plotW = svgWidth - padLeft - padRight;
    const plotH = svgHeight - padTop - padBottom;
    const colCount = Math.max(safeData.length, 7);
    const groupW = plotW / colCount;
    const barW = Math.min(28, groupW * 0.3);

    return (
        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 sm:p-6 shadow-soft space-y-4">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div className="flex items-center space-x-2">
                    <BarChart3 className="w-4 h-4 text-honk-blue" />
                    <h3 className="text-sm font-extrabold text-slate-900">Statistik Pengiriman URL</h3>
                </div>
                <span className="inline-flex items-center px-3 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold w-fit">
                    7 Hari Terakhir
                </span>
            </div>

            <div className="flex items-center justify-center space-x-5 text-[11px] font-semibold text-slate-600">
                <span className="inline-flex items-center space-x-1.5">
                    <span className="w-2.5 h-2.5 rounded-xs bg-emerald-500 inline-block"></span>
                    <span>Sukses (200)</span>
                </span>
                <span className="inline-flex items-center space-x-1.5">
                    <span className="w-2.5 h-2.5 rounded-xs bg-rose-500 inline-block"></span>
                    <span>Gagal</span>
                </span>
            </div>

            <div className="w-full overflow-x-auto">
                <svg
                    viewBox={`0 0 ${svgWidth} ${svgHeight}`}
                    className="w-full h-52 min-w-[520px]"
                    role="img"
                    aria-label="Grafik statistik pengiriman URL 7 hari terakhir"
                >
                    {yTicks.map((tick) => {
                        const y = padTop + plotH - (tick / maxVal) * plotH;
                        return (
                            <g key={tick}>
                                <line
                                    x1={padLeft}
                                    x2={svgWidth - padRight}
                                    y1={y}
                                    y2={y}
                                    stroke="#e2e8f0"
                                    strokeWidth="1"
                                />
                                <text
                                    x={padLeft - 8}
                                    y={y + 4}
                                    textAnchor="end"
                                    fontSize="10"
                                    fill="#64748b"
                                    fontWeight="600"
                                >
                                    {tick}
                                </text>
                            </g>
                        );
                    })}

                    <line
                        x1={padLeft}
                        x2={padLeft}
                        y1={padTop}
                        y2={padTop + plotH}
                        stroke="#cbd5e1"
                        strokeWidth="1"
                    />

                    {safeData.map((d, idx) => {
                        const cx = padLeft + idx * groupW + groupW / 2;
                        const sVal = Number(d.success || 0);
                        const fVal = Number(d.failed || 0);
                        const sH = sVal > 0 ? Math.max(4, (sVal / maxVal) * plotH) : 0;
                        const fH = fVal > 0 ? Math.max(4, (fVal / maxVal) * plotH) : 0;
                        const sX = cx - barW - 2;
                        const fX = cx + 2;

                        return (
                            <g key={d.date || idx}>
                                {sH > 0 && (
                                    <rect
                                        x={sX}
                                        y={padTop + plotH - sH}
                                        width={barW}
                                        height={sH}
                                        rx="3"
                                        fill="#10b981"
                                    >
                                        <title>{`${d.full_date || d.label}: ${sVal} Sukses`}</title>
                                    </rect>
                                )}
                                {fH > 0 && (
                                    <rect
                                        x={fX}
                                        y={padTop + plotH - fH}
                                        width={barW}
                                        height={fH}
                                        rx="3"
                                        fill="#ef4444"
                                    >
                                        <title>{`${d.full_date || d.label}: ${fVal} Gagal`}</title>
                                    </rect>
                                )}
                                <text
                                    x={cx}
                                    y={svgHeight - 8}
                                    textAnchor="middle"
                                    fontSize="11"
                                    fill="#64748b"
                                    fontWeight="600"
                                >
                                    {d.label}
                                </text>
                            </g>
                        );
                    })}
                </svg>
            </div>
        </div>
    );
}

export default function GoogleIndexingManager({
    initialDashboard = {},
    initialOAuth = {},
    initialSubmitCfg = {},
    onNotify,
}) {
    const [stats, setStats] = useState({
        total_submitted: initialDashboard.total_submitted ?? 0,
        total_success: initialDashboard.total_success ?? 0,
        total_failed: initialDashboard.total_failed ?? 0,
        success_rate: initialDashboard.success_rate ?? 0,
        quota_limit: initialDashboard.quota_limit ?? 200,
        quota_used_today: initialDashboard.quota_used_today ?? 0,
        quota_remaining: initialDashboard.quota_remaining ?? 200,
        active_mode: initialDashboard.active_mode || 'json',
        mode_ready: initialDashboard.mode_ready ?? false,
        chart_7d: initialDashboard.chart_7d || [],
        recent_logs: initialDashboard.recent_logs || [],
    });

    const [oauth, setOAuth] = useState({
        oauth_connected: initialOAuth.oauth_connected ?? false,
        oauth_email: initialOAuth.oauth_email || '',
        oauth_expires_at: initialOAuth.oauth_expires_at || '',
        oauth_client_configured: initialOAuth.oauth_client_configured ?? false,
        oauth_redirect_uri: initialOAuth.oauth_redirect_uri || '',
        active_mode: initialOAuth.active_mode || 'json',
    });

    const [submitCfg, setSubmitCfg] = useState({
        indexnow_key: initialSubmitCfg.indexnow_key || '',
        google_sa_configured: initialSubmitCfg.google_sa_configured ?? false,
        google_sa_email: initialSubmitCfg.google_sa_email || '',
        google_sa_project_id: initialSubmitCfg.google_sa_project_id || '',
        google_sa_uploaded_at: initialSubmitCfg.google_sa_uploaded_at || '',
        auto_submit_enabled: initialSubmitCfg.auto_submit_enabled ?? false,
        sitemap_url: initialSubmitCfg.sitemap_url || '',
    });

    const [authTab, setAuthTab] = useState(
        oauth.active_mode === 'oauth' ? 'oauth' : 'json'
    );
    const [jsonFile, setJsonFile] = useState(null);
    const [uploadingJson, setUploadingJson] = useState(false);
    const [testingSa, setTestingSa] = useState(false);
    const [disconnectingOAuth, setDisconnectingOAuth] = useState(false);
    const [copiedKey, setCopiedKey] = useState(null);

    const [urlsText, setUrlsText] = useState('');
    const [actionType, setActionType] = useState('URL_UPDATED');
    const [delayMs, setDelayMs] = useState(500);
    const [loadingSitemap, setLoadingSitemap] = useState(false);

    // Live batch execution states
    const [isRunning, setIsRunning] = useState(false);
    const [batchStatusLabel, setBatchStatusLabel] = useState('Menunggu Antrean...');
    const [batchProgress, setBatchProgress] = useState(0);
    const [batchSuccess, setBatchSuccess] = useState(0);
    const [batchFailed, setBatchFailed] = useState(0);
    const [clearingLogs, setClearingLogs] = useState(false);

    // IndexNow & auto-submit collapsible
    const [showIndexNow, setShowIndexNow] = useState(false);
    const [savingIndexNow, setSavingIndexNow] = useState(false);
    const [runningIndexNow, setRunningIndexNow] = useState(false);

    const jsonInputRef = useRef(null);
    const txtCsvInputRef = useRef(null);
    const stopRequestedRef = useRef(false);
    const abortControllerRef = useRef(null);

    useEffect(() => {
        if (initialOAuth && typeof initialOAuth === 'object') {
            setOAuth((prev) => ({
                ...prev,
                oauth_connected: initialOAuth.oauth_connected ?? prev.oauth_connected,
                oauth_email: initialOAuth.oauth_email ?? prev.oauth_email,
                oauth_expires_at: initialOAuth.oauth_expires_at ?? prev.oauth_expires_at,
                oauth_client_configured: initialOAuth.oauth_client_configured ?? prev.oauth_client_configured,
                oauth_redirect_uri: initialOAuth.oauth_redirect_uri ?? prev.oauth_redirect_uri,
                active_mode: initialOAuth.active_mode ?? prev.active_mode,
            }));
        }
    }, [initialOAuth]);

    useEffect(() => {
        if (initialDashboard && typeof initialDashboard === 'object' && Object.keys(initialDashboard).length > 0) {
            setStats((prev) => ({
                ...prev,
                ...initialDashboard,
            }));
        }
    }, [initialDashboard]);

    useEffect(() => {
        let mounted = true;
        axios
            .get('/admin/settings/general/indexing/stats')
            .then((res) => {
                if (!mounted) return;
                if (res.data?.indexingOAuth) setOAuth(res.data.indexingOAuth);
                if (res.data?.indexingDashboard) setStats(res.data.indexingDashboard);
                if (res.data?.saMeta) {
                    setSubmitCfg((prev) => ({ ...prev, ...res.data.saMeta }));
                }
            })
            .catch(() => {});
        return () => {
            mounted = false;
        };
    }, []);

    const detectedUrls = useMemo(() => parseUrlsFromText(urlsText), [urlsText]);

    const copyValue = (text, key) => {
        navigator.clipboard?.writeText(text);
        setCopiedKey(key);
        setTimeout(() => setCopiedKey(null), 1600);
    };

    const handleUploadJson = async () => {
        if (!jsonFile) {
            onNotify?.('error', 'Pilih file Service Account Private Key (.json) terlebih dahulu.');
            return;
        }
        setUploadingJson(true);
        try {
            const fd = new FormData();
            fd.append('json_file', jsonFile);
            const res = await axios.post('/admin/settings/general/indexing/upload-json', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.saMeta) {
                setSubmitCfg((prev) => ({ ...prev, ...res.data.saMeta }));
            }
            if (res.data?.indexingDashboard) setStats(res.data.indexingDashboard);
            if (res.data?.indexingOAuth) setOAuth(res.data.indexingOAuth);
            setJsonFile(null);
            if (jsonInputRef.current) jsonInputRef.current.value = '';
            onNotify?.('success', res.data.message);
        } catch (err) {
            onNotify?.('error', err.response?.data?.message || 'Gagal mengunggah file JSON Service Account.');
        } finally {
            setUploadingJson(false);
        }
    };

    const handleDeleteJson = async () => {
        setUploadingJson(true);
        try {
            const res = await axios.delete('/admin/settings/general/indexing/json');
            if (res.data?.saMeta) {
                setSubmitCfg((prev) => ({ ...prev, ...res.data.saMeta }));
            }
            if (res.data?.indexingDashboard) setStats(res.data.indexingDashboard);
            if (res.data?.indexingOAuth) setOAuth(res.data.indexingOAuth);
            onNotify?.('success', res.data.message);
        } catch (err) {
            onNotify?.('error', err.response?.data?.message || 'Gagal menghapus file JSON Service Account.');
        } finally {
            setUploadingJson(false);
        }
    };

    const handleTestSa = async () => {
        setTestingSa(true);
        try {
            const res = await axios.post('/admin/settings/general/submit-url/test-google');
            onNotify?.('success', res.data.message);
        } catch (err) {
            onNotify?.('error', err.response?.data?.message || 'Uji koneksi Service Account gagal.');
        } finally {
            setTestingSa(false);
        }
    };

    const handleDisconnectOAuth = async () => {
        setDisconnectingOAuth(true);
        try {
            const res = await axios.post('/admin/settings/general/indexing/oauth/disconnect');
            if (res.data?.indexingOAuth) setOAuth(res.data.indexingOAuth);
            if (res.data?.indexingDashboard) setStats(res.data.indexingDashboard);
            onNotify?.('success', res.data.message);
        } catch (err) {
            onNotify?.('error', err.response?.data?.message || 'Gagal memutuskan akun Google OAuth.');
        } finally {
            setDisconnectingOAuth(false);
        }
    };

    const handleImportTxtCsv = async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        try {
            const text = await file.text();
            const extracted = parseUrlsFromText(text);
            if (extracted.length === 0) {
                onNotify?.('error', 'Tidak ditemukan URL valid (http:// atau https://) di dalam berkas tersebut.');
                return;
            }
            const merged = parseUrlsFromText(`${urlsText}\n${extracted.join('\n')}`);
            setUrlsText(merged.join('\n'));
            onNotify?.('success', `${extracted.length} URL berhasil diimpor dari ${file.name}.`);
        } finally {
            e.target.value = '';
        }
    };

    const handleLoadSitemap = async () => {
        setLoadingSitemap(true);
        try {
            const res = await axios.get('/admin/settings/general/indexing/sitemap-urls');
            const urls = res.data?.urls || [];
            if (urls.length === 0) {
                onNotify?.('error', 'Belum ada URL publik di dalam sitemap.');
                return;
            }
            const merged = parseUrlsFromText(`${urlsText}\n${urls.join('\n')}`);
            setUrlsText(merged.join('\n'));
            onNotify?.('success', `${urls.length} URL dari sitemap dimuat ke daftar antrean.`);
        } catch (err) {
            onNotify?.('error', 'Gagal memuat daftar URL sitemap.');
        } finally {
            setLoadingSitemap(false);
        }
    };

    const sleepWithAbort = (ms) =>
        new Promise((resolve) => {
            if (ms <= 0 || stopRequestedRef.current) {
                resolve();
                return;
            }
            const timer = setTimeout(resolve, ms);
            const interval = setInterval(() => {
                if (stopRequestedRef.current) {
                    clearTimeout(timer);
                    clearInterval(interval);
                    resolve();
                }
            }, 80);
            setTimeout(() => clearInterval(interval), ms + 120);
        });

    const handleRunBatch = async () => {
        if (detectedUrls.length === 0) {
            onNotify?.('error', 'Masukkan minimal satu URL yang valid (diawali http:// atau https://).');
            return;
        }

        if (authTab === 'json' && !submitCfg.google_sa_configured) {
            onNotify?.('error', 'Unggah file JSON Service Account terlebih dahulu atau beralih ke Mode OAuth 2.0.');
            return;
        }

        if (authTab === 'oauth' && !oauth.oauth_connected) {
            onNotify?.('error', 'Hubungkan akun Google Anda pada tab Mode OAuth 2.0 terlebih dahulu.');
            return;
        }

        stopRequestedRef.current = false;
        setIsRunning(true);
        setBatchSuccess(0);
        setBatchFailed(0);
        setBatchProgress(0);
        setBatchStatusLabel(`Memulai batch (${detectedUrls.length} URL)...`);

        let okCount = 0;
        let failCount = 0;
        const total = detectedUrls.length;

        for (let i = 0; i < total; i++) {
            if (stopRequestedRef.current) {
                setBatchStatusLabel(`Dihentikan oleh admin (${i}/${total} diproses)`);
                break;
            }

            const targetUrl = detectedUrls[i];
            setBatchStatusLabel(`Memproses URL ${i + 1} / ${total}...`);

            const controller = new AbortController();
            abortControllerRef.current = controller;

            try {
                const res = await axios.post(
                    '/admin/settings/general/indexing/submit-single',
                    {
                        url: targetUrl,
                        action_type: actionType,
                        auth_mode: authTab,
                    },
                    { signal: controller.signal }
                );

                if (res.data?.stats) {
                    setStats(res.data.stats);
                }

                if (res.data?.status === 'success') {
                    okCount += 1;
                    setBatchSuccess(okCount);
                } else {
                    failCount += 1;
                    setBatchFailed(failCount);
                }
            } catch (err) {
                if (axios.isCancel(err) || err.name === 'CanceledError') {
                    setBatchStatusLabel(`Dihentikan oleh admin (${i}/${total} diproses)`);
                    break;
                }
                failCount += 1;
                setBatchFailed(failCount);
            }

            setBatchProgress(Math.round(((i + 1) / total) * 100));

            if (i < total - 1 && !stopRequestedRef.current) {
                await sleepWithAbort(delayMs);
            }
        }

        if (!stopRequestedRef.current) {
            setBatchStatusLabel(`Selesai: ${okCount} Sukses, ${failCount} Gagal`);
            onNotify?.(
                failCount === 0 ? 'success' : okCount > 0 ? 'success' : 'error',
                `Eksekusi batch selesai. Sukses: ${okCount} URL, Gagal: ${failCount} URL.`
            );
        } else {
            onNotify?.('error', `Proses dihentikan. Terkirim sebelum berhenti: ${okCount} sukses, ${failCount} gagal.`);
        }

        abortControllerRef.current = null;
        setIsRunning(false);
    };

    const handleStopBatch = () => {
        stopRequestedRef.current = true;
        abortControllerRef.current?.abort();
        setBatchStatusLabel('Menghentikan proses...');
    };

    const handleClearLogs = async () => {
        setClearingLogs(true);
        try {
            const res = await axios.delete('/admin/settings/general/indexing/logs');
            if (res.data?.indexingDashboard) {
                setStats(res.data.indexingDashboard);
            }
            onNotify?.('success', res.data.message);
        } catch (err) {
            onNotify?.('error', 'Gagal membersihkan riwayat log indexing.');
        } finally {
            setClearingLogs(false);
        }
    };

    const handleSaveIndexNow = async (e) => {
        e.preventDefault();
        setSavingIndexNow(true);
        try {
            const fd = new FormData();
            fd.append('indexnow_key', submitCfg.indexnow_key || '');
            fd.append('auto_submit_enabled', submitCfg.auto_submit_enabled ? '1' : '0');
            const res = await axios.post('/admin/settings/general/submit-url', fd);
            onNotify?.('success', res.data.message);
        } catch (err) {
            onNotify?.('error', err.response?.data?.message || 'Gagal menyimpan konfigurasi IndexNow.');
        } finally {
            setSavingIndexNow(false);
        }
    };

    const handlePingIndexNowSitemap = async () => {
        setRunningIndexNow(true);
        try {
            const res = await axios.post('/admin/settings/general/submit-url/run', {
                mode: 'sitemap',
                action_type: actionType,
                engine: 'indexnow',
            });
            onNotify?.('success', res.data?.results?.indexnow?.message || res.data.message);
        } catch (err) {
            onNotify?.('error', err.response?.data?.message || 'Gagal mengirim sitemap ke IndexNow.');
        } finally {
            setRunningIndexNow(false);
        }
    };

    const modeBadgeText = authTab === 'oauth' ? 'OAuth 2.0' : 'JSON File';
    const currentModeReady = authTab === 'oauth' ? oauth.oauth_connected : submitCfg.google_sa_configured;
    const quotaRemainingPercent = Math.min(
        100,
        Math.max(0, Math.round(((stats.quota_used_today || 0) / Math.max(stats.quota_limit || 200, 1)) * 100))
    );

    return (
        <div className="space-y-6 text-xs">
            {/* Header Judul Wisma Indo Style */}
            <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 sm:p-6 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 className="text-base sm:text-lg font-extrabold text-slate-900">
                        Google Indexing API Bulk Manager
                    </h2>
                    <p className="text-xs text-slate-500 mt-0.5">
                        Input puluhan hingga ratusan URL sekaligus untuk dipublikasikan atau dihapus dari index Google.
                    </p>
                </div>
                <div className="flex items-center space-x-2 bg-slate-50 px-3 py-1.5 rounded-button border border-slate-200 w-fit">
                    <Globe className="w-3.5 h-3.5 text-honk-blue" />
                    <span className="text-[11px] font-bold text-slate-600">Sitemap:</span>
                    <a
                        href={submitCfg.sitemap_url || '/sitemap.xml'}
                        target="_blank"
                        rel="noreferrer"
                        className="font-mono text-honk-blue font-bold hover:underline inline-flex items-center space-x-1"
                    >
                        <span>/sitemap.xml</span>
                        <ExternalLink className="w-3 h-3" />
                    </a>
                </div>
            </div>

            {/* 4 KPI Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft flex flex-col justify-between">
                    <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Total URL Disubmit
                    </span>
                    <p className="text-2xl font-black text-slate-900 mt-1">
                        {Number(stats.total_submitted || 0).toLocaleString('id-ID')}
                    </p>
                    <div className="mt-2.5">
                        <span className="inline-flex items-center space-x-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[11px]">
                            <Activity className="w-3 h-3" />
                            <span>100% dari akumulasi</span>
                        </span>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft flex items-start justify-between">
                    <div>
                        <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Sukses (200 OK)
                        </span>
                        <p className="text-2xl font-black text-slate-900 mt-1">
                            {Number(stats.total_success || 0).toLocaleString('id-ID')}
                        </p>
                        <p className="text-[11px] text-slate-500 mt-2">
                            Tingkat keberhasilan:{' '}
                            <span className="font-bold text-emerald-600">{stats.success_rate ?? 0}%</span>
                        </p>
                    </div>
                    <div className="w-9 h-9 rounded-[10px] bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                        <CheckCircle2 className="w-5 h-5" />
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft flex items-start justify-between">
                    <div>
                        <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Gagal / Exceeded
                        </span>
                        <p className="text-2xl font-black text-slate-900 mt-1">
                            {Number(stats.total_failed || 0).toLocaleString('id-ID')}
                        </p>
                        <p className="text-[11px] text-slate-500 mt-2">
                            Error 403, 429, atau Quota
                        </p>
                    </div>
                    <div className="w-9 h-9 rounded-[10px] bg-rose-50 text-rose-500 flex items-center justify-center flex-shrink-0">
                        <XCircle className="w-5 h-5" />
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft flex items-start justify-between">
                    <div>
                        <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Status Mode
                        </span>
                        <p className="text-lg font-extrabold text-honk-blue mt-1">{modeBadgeText}</p>
                        <p className="text-[11px] text-slate-500 mt-2">
                            {currentModeReady ? 'Siap diekstrak & diping otomatis' : 'Menunggu konfigurasi kredensial'}
                        </p>
                    </div>
                    <div className="w-9 h-9 rounded-[10px] bg-amber-50 text-amber-500 flex items-center justify-center flex-shrink-0">
                        <Rss className="w-5 h-5" />
                    </div>
                </div>
            </div>

            {/* Chart 7 Hari Terakhir */}
            <SevenDayChart data={stats.chart_7d} />

            {/* Workspace Eksekusi: Kiri Konfigurasi + URL Input, Kanan Status + Kuota */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {/* Kiri 8 kolom */}
                <div className="lg:col-span-8 space-y-6">
                    {/* Card 1: Auth Mode Tabs (Mode JSON vs Mode OAuth 2.0) */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                        <div className="flex border-b border-slate-200 bg-slate-50/50">
                            <button
                                type="button"
                                onClick={() => setAuthTab('json')}
                                className={`px-5 py-3.5 font-bold text-xs border-b-2 transition ${
                                    authTab === 'json'
                                        ? 'border-honk-blue text-honk-blue bg-white'
                                        : 'border-transparent text-slate-500 hover:text-slate-800'
                                }`}
                            >
                                Mode JSON (Rekomendasi)
                            </button>
                            <button
                                type="button"
                                onClick={() => setAuthTab('oauth')}
                                className={`px-5 py-3.5 font-bold text-xs border-b-2 transition ${
                                    authTab === 'oauth'
                                        ? 'border-honk-blue text-honk-blue bg-white'
                                        : 'border-transparent text-slate-500 hover:text-slate-800'
                                }`}
                            >
                                Mode OAuth 2.0
                            </button>
                        </div>

                        {authTab === 'json' && (
                            <div className="p-5 sm:p-6 space-y-4">
                                <div>
                                    <h3 className="font-bold text-sm text-slate-900">
                                        Service Account Private Key (JSON File)
                                    </h3>
                                    <p className="text-xs text-slate-500 mt-0.5">
                                        Untuk pengerjaan backend / key khusus Server-to-Server.
                                    </p>
                                </div>

                                <div className="flex flex-col sm:flex-row sm:items-center gap-3">
                                    <input
                                        ref={jsonInputRef}
                                        type="file"
                                        accept=".json,application/json"
                                        onChange={(e) => setJsonFile(e.target.files?.[0] || null)}
                                        className="flex-1 text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border file:border-slate-300 file:text-xs file:font-bold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100 cursor-pointer border border-slate-200 rounded-button p-1.5 bg-slate-50/60"
                                    />
                                    <button
                                        type="button"
                                        onClick={handleUploadJson}
                                        disabled={uploadingJson || !jsonFile}
                                        className="inline-flex items-center justify-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs shadow-soft transition disabled:opacity-50"
                                    >
                                        {uploadingJson ? (
                                            <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                        ) : (
                                            <Upload className="w-3.5 h-3.5" />
                                        )}
                                        <span>Upload JSON</span>
                                    </button>
                                </div>

                                {submitCfg.google_sa_configured && (
                                    <div className="p-3.5 rounded-[12px] bg-emerald-50/80 border border-emerald-200 space-y-2.5">
                                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                            <div className="flex items-center space-x-2 text-emerald-700 font-semibold">
                                                <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                                                <span>File JSON saat ini sudah tersimpan dan aktif di Server.</span>
                                            </div>
                                            <div className="flex items-center space-x-2">
                                                <button
                                                    type="button"
                                                    onClick={handleTestSa}
                                                    disabled={testingSa}
                                                    className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-white border border-emerald-300 hover:bg-emerald-100 text-emerald-800 font-bold text-[11px] transition disabled:opacity-50"
                                                >
                                                    {testingSa ? (
                                                        <Loader2 className="w-3 h-3 animate-spin" />
                                                    ) : (
                                                        <RefreshCw className="w-3 h-3" />
                                                    )}
                                                    <span>Uji Token</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={handleDeleteJson}
                                                    disabled={uploadingJson}
                                                    className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[11px] transition"
                                                >
                                                    <Trash2 className="w-3 h-3" />
                                                    <span>Hapus</span>
                                                </button>
                                            </div>
                                        </div>

                                        {submitCfg.google_sa_email && (
                                            <div className="flex items-center justify-between gap-2 bg-white px-3 py-2 rounded-button border border-emerald-200">
                                                <div className="min-w-0">
                                                    <span className="text-[10px] font-bold uppercase text-slate-400 block">
                                                        Client Email (Tambahkan sebagai Owner di Google Search Console):
                                                    </span>
                                                    <span className="font-mono font-bold text-slate-900 truncate block">
                                                        {submitCfg.google_sa_email}
                                                    </span>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => copyValue(submitCfg.google_sa_email, 'sa_email')}
                                                    className="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 font-bold text-slate-700 inline-flex items-center space-x-1 flex-shrink-0"
                                                >
                                                    {copiedKey === 'sa_email' ? (
                                                        <Check className="w-3 h-3 text-emerald-600" />
                                                    ) : (
                                                        <Copy className="w-3 h-3" />
                                                    )}
                                                    <span>{copiedKey === 'sa_email' ? 'Disalin' : 'Salin'}</span>
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>
                        )}

                        {authTab === 'oauth' && (
                            <div className="p-5 sm:p-6 space-y-4">
                                <div className="flex items-start space-x-2.5">
                                    <KeyRound className="w-4 h-4 text-honk-blue mt-0.5 flex-shrink-0" />
                                    <div>
                                        <h3 className="font-bold text-sm text-slate-900">Google OAuth Login</h3>
                                        <p className="text-xs text-slate-500 mt-0.5">
                                            Pastikan akun Google Anda terdaftar sebagai Owner di Search Console property target.
                                        </p>
                                    </div>
                                </div>

                                {!oauth.oauth_connected ? (
                                    <div className="space-y-3">
                                        {oauth.oauth_client_configured ? (
                                            <a
                                                href="/admin/settings/general/indexing/oauth/redirect"
                                                className="inline-flex items-center space-x-2.5 px-4 py-2.5 rounded-button bg-white border border-slate-300 hover:bg-slate-50 hover:border-slate-400 text-slate-800 font-bold text-xs shadow-xs transition"
                                            >
                                                <GoogleLogoSvg className="w-4 h-4" />
                                                <span>Hubungkan Akun Google</span>
                                            </a>
                                        ) : (
                                            <div className="p-3.5 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-800 font-medium">
                                                Google Client ID dan Client Secret belum diisi. Silakan isi terlebih dahulu pada tab <strong>Integrasi</strong> lalu kembali ke sini untuk menghubungkan akun Google.
                                            </div>
                                        )}
                                    </div>
                                ) : (
                                    <div className="p-4 rounded-[12px] bg-emerald-50/80 border border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div className="flex items-center space-x-2.5 text-emerald-800">
                                            <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                                            <div>
                                                <p className="font-bold">Akun Google OAuth 2.0 Terhubung</p>
                                                <p className="text-[11px] font-mono text-emerald-700">
                                                    {oauth.oauth_email || 'Akun terotorisasi Google Indexing API'}
                                                </p>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={handleDisconnectOAuth}
                                            disabled={disconnectingOAuth}
                                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[11px] transition disabled:opacity-50 w-fit"
                                        >
                                            <Unlink className="w-3.5 h-3.5" />
                                            <span>Putuskan Koneksi</span>
                                        </button>
                                    </div>
                                )}

                                {oauth.oauth_redirect_uri && (
                                    <div className="p-3 rounded-button bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                                        <div className="min-w-0">
                                            <span className="text-[10px] font-bold uppercase text-slate-500 block">
                                                Authorized Redirect URI (Tambahkan di Google Cloud Console OAuth):
                                            </span>
                                            <span className="font-mono font-semibold text-honk-blue truncate block">
                                                {oauth.oauth_redirect_uri}
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => copyValue(oauth.oauth_redirect_uri, 'oauth_uri')}
                                            className="px-2.5 py-1 rounded bg-white border border-slate-200 font-bold text-slate-700 inline-flex items-center space-x-1 flex-shrink-0"
                                        >
                                            {copiedKey === 'oauth_uri' ? (
                                                <Check className="w-3 h-3 text-emerald-600" />
                                            ) : (
                                                <Copy className="w-3 h-3" />
                                            )}
                                            <span>{copiedKey === 'oauth_uri' ? 'Disalin' : 'Salin'}</span>
                                        </button>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Card 2: Daftar URL untuk Disubmit */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 sm:p-6 shadow-soft space-y-4">
                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div className="flex items-center space-x-2">
                                <ListOrdered className="w-4 h-4 text-honk-blue flex-shrink-0" />
                                <h3 className="font-bold text-sm text-slate-900">
                                    Daftar URL untuk Disubmit (1 URL Per Baris)
                                </h3>
                            </div>

                            <div className="flex flex-wrap items-center gap-2">
                                <input
                                    ref={txtCsvInputRef}
                                    type="file"
                                    accept=".txt,.csv"
                                    onChange={handleImportTxtCsv}
                                    className="hidden"
                                />
                                <button
                                    type="button"
                                    onClick={() => txtCsvInputRef.current?.click()}
                                    className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition"
                                >
                                    <FileSpreadsheet className="w-3.5 h-3.5" />
                                    <span>Import TXT/CSV</span>
                                </button>
                                <button
                                    type="button"
                                    onClick={handleLoadSitemap}
                                    disabled={loadingSitemap}
                                    className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-blue-50 hover:bg-blue-100 border border-blue-200 text-honk-blue font-bold text-[11px] transition disabled:opacity-50"
                                >
                                    {loadingSitemap ? (
                                        <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                    ) : (
                                        <Link2 className="w-3.5 h-3.5" />
                                    )}
                                    <span>Muat Sitemap</span>
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setUrlsText('')}
                                    disabled={isRunning || !urlsText}
                                    className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[11px] transition disabled:opacity-40"
                                >
                                    <Trash2 className="w-3.5 h-3.5" />
                                    <span>Bersihkan</span>
                                </button>
                            </div>
                        </div>

                        <textarea
                            rows="6"
                            value={urlsText}
                            onChange={(e) => setUrlsText(e.target.value)}
                            disabled={isRunning}
                            placeholder={
                                'https://example.com/blog/pos-1\nhttps://example.com/blog/pos-2\nhttps://example.com/produk/sepatu-laris\nhttps://example.com/halaman-baru'
                            }
                            className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono text-xs focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue disabled:opacity-70"
                        />

                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                            <p className="text-xs font-semibold text-slate-600">
                                Total URL terdeteksi:{' '}
                                <span className="text-honk-blue font-extrabold text-sm">
                                    {detectedUrls.length}
                                </span>
                            </p>

                            <div className="flex items-center space-x-2">
                                <span className="text-slate-600 font-semibold">Tipe Aksi:</span>
                                <select
                                    value={actionType}
                                    onChange={(e) => setActionType(e.target.value)}
                                    disabled={isRunning}
                                    className="py-2 px-3 bg-slate-50 border border-slate-300 rounded-button text-slate-900 text-xs font-semibold focus:bg-white focus:border-honk-blue"
                                >
                                    <option value="URL_UPDATED">Publish / Update Index (URL_UPDATED)</option>
                                    <option value="URL_DELETED">Hapus dari Index (URL_DELETED)</option>
                                </select>
                            </div>
                        </div>

                        <div className="space-y-1.5 pt-1">
                            <div className="flex items-center justify-between text-[11px] text-slate-600">
                                <span>
                                    Delay antar request API (mencegah Rate Limit 429):{' '}
                                    <strong className="text-slate-900 font-mono">{delayMs}ms</strong>
                                </span>
                            </div>
                            <input
                                type="range"
                                min="100"
                                max="2000"
                                step="100"
                                value={delayMs}
                                disabled={isRunning}
                                onChange={(e) => setDelayMs(Number(e.target.value))}
                                className="w-full accent-honk-blue cursor-pointer"
                            />
                        </div>

                        <button
                            type="button"
                            onClick={handleRunBatch}
                            disabled={isRunning || detectedUrls.length === 0}
                            className="w-full py-3.5 px-5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-extrabold uppercase tracking-wider text-xs shadow-soft transition flex items-center justify-center space-x-2 disabled:opacity-50"
                        >
                            {isRunning ? (
                                <>
                                    <Loader2 className="w-4 h-4 animate-spin" />
                                    <span>MENJALANKAN INDEXING MASSAL...</span>
                                </>
                            ) : (
                                <>
                                    <Play className="w-4 h-4 fill-current" />
                                    <span>JALANKAN INDEXING MASSAL SEKARANG</span>
                                </>
                            )}
                        </button>
                    </div>
                </div>

                {/* Kanan 4 kolom */}
                <div className="lg:col-span-4 space-y-6">
                    {/* Status Eksekusi Batch */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 sm:p-6 shadow-soft space-y-4">
                        <div className="flex items-center space-x-2">
                            <Loader2 className={`w-4 h-4 text-honk-blue ${isRunning ? 'animate-spin' : ''}`} />
                            <h3 className="font-bold text-sm text-slate-900">Status Eksekusi Batch</h3>
                        </div>

                        <div className="space-y-2">
                            <div className="flex items-center justify-between text-[11px]">
                                <span className="font-semibold text-slate-600 truncate pr-2">
                                    {batchStatusLabel}
                                </span>
                                <span className="font-black text-honk-blue">{batchProgress}%</span>
                            </div>
                            <div className="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div
                                    className="h-full bg-honk-blue rounded-full transition-all duration-300"
                                    style={{ width: `${batchProgress}%` }}
                                ></div>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div className="p-3.5 rounded-[12px] bg-emerald-50/80 border border-emerald-200 text-center">
                                <span className="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 block">
                                    PROSES SUKSES
                                </span>
                                <span className="text-2xl font-black text-emerald-600 mt-1 block">
                                    {batchSuccess}
                                </span>
                            </div>
                            <div className="p-3.5 rounded-[12px] bg-rose-50/80 border border-rose-200 text-center">
                                <span className="text-[10px] font-extrabold uppercase tracking-wider text-rose-700 block">
                                    PROSES GAGAL
                                </span>
                                <span className="text-2xl font-black text-rose-600 mt-1 block">
                                    {batchFailed}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            onClick={handleStopBatch}
                            disabled={!isRunning}
                            className={`w-full py-2.5 px-4 rounded-button font-bold text-xs flex items-center justify-center space-x-2 border transition ${
                                isRunning
                                    ? 'bg-rose-600 hover:bg-rose-700 text-white border-rose-700 shadow-soft'
                                    : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                            }`}
                        >
                            <Square className="w-3.5 h-3.5 fill-current" />
                            <span>Hentikan Proses</span>
                        </button>
                    </div>

                    {/* Kuota & Keamanan */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 sm:p-6 shadow-soft space-y-4">
                        <div className="flex items-center space-x-2">
                            <ShieldCheck className="w-4 h-4 text-emerald-600" />
                            <h3 className="font-bold text-sm text-slate-900">Kuota &amp; Keamanan</h3>
                        </div>

                        <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-2.5">
                            <span className="text-xs font-bold text-slate-700 block">Sisa Kuota Hari Ini:</span>
                            <div className="flex items-baseline justify-between">
                                <span className="text-2xl font-black text-emerald-600">
                                    {stats.quota_remaining ?? 200}
                                </span>
                                <span className="text-xs font-bold text-slate-500">
                                    / {stats.quota_limit ?? 200}
                                </span>
                            </div>
                            <div className="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                <div
                                    className={`h-full rounded-full transition-all duration-300 ${
                                        quotaRemainingPercent > 80 ? 'bg-rose-500' : 'bg-emerald-500'
                                    }`}
                                    style={{ width: `${quotaRemainingPercent}%` }}
                                ></div>
                            </div>
                            <p className="text-[11px] text-slate-500 leading-relaxed pt-1">
                                Google membatasi maksimal 200 URL per hari per{' '}
                                <em>Service Account / Proyek</em>. (Di-reset tiap hari)
                            </p>
                        </div>

                        <p className="text-[11px] text-slate-500 leading-relaxed">
                            Access token dan request ini disalurkan secara aman langsung melalui Server (Server-Side Request) menuju Google API Endpoint. Anda tidak perlu khawatir mengenai ekspos kredensial API.
                        </p>
                    </div>
                </div>
            </div>

            {/* Riwayat Submit Terakhir */}
            <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                <div className="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 className="font-bold text-sm text-slate-900">Riwayat Submit Terakhir</h3>
                        <p className="text-[11px] text-slate-500 mt-0.5">
                            Catatan eksekusi permintaan Google Indexing API terbaru yang tersimpan di server.
                        </p>
                    </div>
                    {stats.recent_logs?.length > 0 && (
                        <button
                            type="button"
                            onClick={handleClearLogs}
                            disabled={clearingLogs}
                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[11px] transition disabled:opacity-50 w-fit"
                        >
                            <Trash2 className="w-3.5 h-3.5" />
                            <span>{clearingLogs ? 'Membersihkan...' : 'Bersihkan Riwayat'}</span>
                        </button>
                    )}
                </div>

                {!stats.recent_logs || stats.recent_logs.length === 0 ? (
                    <div className="p-8 text-center text-slate-400 text-xs">
                        Belum ada riwayat submit Google Indexing API yang tercatat.
                    </div>
                ) : (
                    <div className="overflow-x-auto max-h-96 overflow-y-auto">
                        <table className="w-full text-left text-xs text-slate-700">
                            <thead className="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold border-b border-slate-200 sticky top-0">
                                <tr>
                                    <th className="px-4 py-3">Waktu</th>
                                    <th className="px-4 py-3">URL Target</th>
                                    <th className="px-4 py-3">Aksi &amp; Mode</th>
                                    <th className="px-4 py-3">Status HTTP</th>
                                    <th className="px-4 py-3">Keterangan Server</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {stats.recent_logs.map((log) => (
                                    <tr key={log.id} className="hover:bg-slate-50/70 transition">
                                        <td className="px-4 py-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                            {log.created_human || log.created_at}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-[11px] text-honk-blue max-w-xs truncate">
                                            <a
                                                href={log.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="hover:underline"
                                                title={log.url}
                                            >
                                                {log.url}
                                            </a>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            <span className="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] font-bold mr-1">
                                                {log.action_type}
                                            </span>
                                            <span className="px-1.5 py-0.5 rounded bg-blue-50 text-honk-blue font-bold uppercase text-[10px]">
                                                {log.auth_mode === 'oauth' ? 'OAuth 2.0' : 'JSON'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 whitespace-nowrap">
                                            <span
                                                className={`inline-flex items-center px-2 py-0.5 rounded-button font-mono font-bold text-[10px] border ${
                                                    log.is_success
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                        : 'bg-rose-50 text-rose-700 border-rose-200'
                                                }`}
                                            >
                                                {log.status_code > 0 ? `HTTP ${log.status_code}` : 'Network Error'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-[11px] text-slate-600 max-w-sm">
                                            {log.response_message}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {/* Tambahan Opsional: IndexNow (Bing / Yandex) & Auto-Submit Artikel */}
            <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                <button
                    type="button"
                    onClick={() => setShowIndexNow((prev) => !prev)}
                    className="w-full p-4 sm:p-5 flex items-center justify-between text-left hover:bg-slate-50/70 transition"
                >
                    <div className="flex items-center space-x-2.5">
                        <Globe className="w-4 h-4 text-slate-500" />
                        <div>
                            <h4 className="font-bold text-slate-800 text-xs">
                                Pengaturan Tambahan: IndexNow (Bing / Yandex) &amp; Auto-Submit Artikel Baru
                            </h4>
                            <p className="text-[11px] text-slate-500">
                                Atur IndexNow API Key dan otomatisasi pengiriman URL setiap kali artikel baru dipublikasikan.
                            </p>
                        </div>
                    </div>
                    {showIndexNow ? (
                        <ChevronUp className="w-4 h-4 text-slate-500" />
                    ) : (
                        <ChevronDown className="w-4 h-4 text-slate-500" />
                    )}
                </button>

                {showIndexNow && (
                    <form onSubmit={handleSaveIndexNow} className="p-5 sm:p-6 pt-2 border-t border-slate-100 space-y-4">
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                IndexNow API Key
                            </label>
                            <div className="flex items-center space-x-2">
                                <input
                                    type="text"
                                    value={submitCfg.indexnow_key}
                                    onChange={(e) => setSubmitCfg({ ...submitCfg, indexnow_key: e.target.value })}
                                    placeholder="Masukkan kunci heksadesimal IndexNow..."
                                    className="flex-1 p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                                <button
                                    type="button"
                                    onClick={() => {
                                        const rand = Array.from(crypto.getRandomValues(new Uint8Array(16)))
                                            .map((b) => b.toString(16).padStart(2, '0'))
                                            .join('');
                                        setSubmitCfg({ ...submitCfg, indexnow_key: rand });
                                    }}
                                    className="px-3 py-2.5 rounded-button bg-slate-100 hover:bg-slate-200 font-bold text-slate-700"
                                >
                                    Generate Key
                                </button>
                            </div>
                        </div>

                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                            <label className="inline-flex items-center space-x-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={Boolean(submitCfg.auto_submit_enabled)}
                                    onChange={(e) =>
                                        setSubmitCfg({ ...submitCfg, auto_submit_enabled: e.target.checked })
                                    }
                                    className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                />
                                <span className="font-bold text-slate-700">
                                    Otomatis Submit URL saat artikel baru dipublikasikan
                                </span>
                            </label>

                            <div className="flex items-center space-x-2">
                                <button
                                    type="button"
                                    onClick={handlePingIndexNowSitemap}
                                    disabled={runningIndexNow || !submitCfg.indexnow_key}
                                    className="inline-flex items-center space-x-1.5 px-4 py-2 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue border border-blue-200 font-bold uppercase tracking-wider disabled:opacity-50 transition"
                                >
                                    <Send className="w-3.5 h-3.5" />
                                    <span>{runningIndexNow ? 'Mengirim...' : 'Ping Sitemap IndexNow'}</span>
                                </button>
                                <button
                                    type="submit"
                                    disabled={savingIndexNow}
                                    className="inline-flex items-center space-x-1.5 px-4 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft disabled:opacity-50"
                                >
                                    <Save className="w-3.5 h-3.5" />
                                    <span>{savingIndexNow ? 'Menyimpan...' : 'Simpan IndexNow'}</span>
                                </button>
                            </div>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}
