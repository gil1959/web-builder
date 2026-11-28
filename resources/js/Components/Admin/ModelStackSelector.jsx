import React, { useState, useId, useMemo } from 'react';
import {
    AI_MODELS_CATALOG,
    detectProviderFamily,
    parseModelStack,
    serializeModelStack,
} from '../../constants/aiModelCatalog';
import {
    Star,
    Plus,
    X,
    ArrowUp,
    Layers,
    HelpCircle,
    Check,
    Sparkles,
    RefreshCw,
    Search,
    ChevronDown,
    Zap,
} from 'lucide-react';
import axios from 'axios';

export default function ModelStackSelector({
    modelString = '',
    providerName = '',
    baseUrl = '',
    apiKey = '',
    providerId = null,
    onChange,
    disabled = false,
}) {
    const selectorId = useId();
    const models = parseModelStack(modelString);
    const [customModelInput, setCustomModelInput] = useState('');
    const [showCustomInput, setShowCustomInput] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [isPickerOpen, setIsPickerOpen] = useState(false);
    const [quickNotice, setQuickNotice] = useState(null);

    // Live Models dari API Endpoint
    const [liveModels, setLiveModels] = useState([]);
    const [isFetchingLive, setIsFetchingLive] = useState(false);

    const detectedFamily = detectProviderFamily(providerName, baseUrl);

    const showTemporaryNotice = (msg, type = 'info') => {
        setQuickNotice({ text: msg, type });
        setTimeout(() => setQuickNotice(null), 3500);
    };

    const handleAddModel = (newModelId) => {
        const trimmed = (newModelId || '').trim();
        if (!trimmed) return;

        if (models.includes(trimmed)) {
            showTemporaryNotice(`Model "${trimmed}" sudah ada di tumpukan failover.`, 'warning');
            return;
        }

        const nextModels = [...models, trimmed];
        onChange(serializeModelStack(nextModels));
        setCustomModelInput('');
        setShowCustomInput(false);
        setSearchQuery('');
        setIsPickerOpen(false);
        showTemporaryNotice(`Model "${trimmed}" berhasil ditambahkan.`, 'success');
    };

    const handleRemoveModel = (indexToRemove) => {
        if (models.length <= 1) {
            showTemporaryNotice('Minimal harus terdapat 1 model aktif di dalam provider.', 'warning');
            return;
        }
        const nextModels = models.filter((_, idx) => idx !== indexToRemove);
        onChange(serializeModelStack(nextModels));
    };

    const handlePromoteToPrimary = (index) => {
        if (index <= 0 || index >= models.length) return;
        const targetModel = models[index];
        const nextModels = [targetModel, ...models.filter((_, idx) => idx !== index)];
        onChange(serializeModelStack(nextModels));
        showTemporaryNotice(`"${targetModel}" kini menjadi Model Utama.`, 'success');
    };

    const handleFetchLiveModels = async () => {
        setIsFetchingLive(true);
        try {
            const res = await axios.post('/admin/ai-providers/fetch-live-models', {
                provider_id: providerId,
                base_url: baseUrl,
                api_key: apiKey || '',
            });

            if (res.data.status === 'success' && Array.isArray(res.data.models)) {
                setLiveModels(res.data.models);
                setIsPickerOpen(true);
                showTemporaryNotice(
                    `Berhasil mengambil ${res.data.models.length} model langsung dari server API!`,
                    'success'
                );
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal mengambil daftar model dari API server provider.';
            showTemporaryNotice(msg, 'error');
        } finally {
            setIsFetchingLive(false);
        }
    };

    // Filter katalog model berdasarkan pencarian
    const filteredCatalog = useMemo(() => {
        const query = searchQuery.toLowerCase().trim();
        if (!query) {
            return AI_MODELS_CATALOG;
        }

        return AI_MODELS_CATALOG.map((group) => {
            const matchedModels = group.models.filter(
                (m) =>
                    m.id.toLowerCase().includes(query) ||
                    m.name.toLowerCase().includes(query) ||
                    m.tag.toLowerCase().includes(query) ||
                    group.family.toLowerCase().includes(query)
            );
            return {
                ...group,
                models: matchedModels,
            };
        }).filter((group) => group.models.length > 0);
    }, [searchQuery]);

    const filteredLiveModels = useMemo(() => {
        const query = searchQuery.toLowerCase().trim();
        if (!query) return liveModels;
        return liveModels.filter((id) => id.toLowerCase().includes(query));
    }, [liveModels, searchQuery]);

    const totalCatalogModels = useMemo(() => {
        return AI_MODELS_CATALOG.reduce((acc, g) => acc + g.models.length, 0);
    }, []);

    return (
        <div className="space-y-3">
            {/* Header Kontrol Tumpukan */}
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div className="flex items-center space-x-2">
                    <label
                        htmlFor={selectorId}
                        className="flex items-center space-x-1.5 font-semibold uppercase tracking-wider text-slate-700 text-xs"
                    >
                        <Layers className="w-3.5 h-3.5 text-honk-blue" />
                        <span>Tumpukan ID Model (Multi-Model Failover)</span>
                    </label>
                    <span className="text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-honk-blue font-mono border border-blue-200">
                        {models.length} model aktif
                    </span>
                </div>

                <div className="flex items-center space-x-2">
                    {/* Tombol Tarik Model Live dari API */}
                    <button
                        type="button"
                        onClick={handleFetchLiveModels}
                        disabled={disabled || isFetchingLive}
                        className="inline-flex items-center space-x-1 px-2.5 py-1 rounded bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-honk-blue border border-slate-200 hover:border-honk-blue text-[11px] font-semibold transition disabled:opacity-50"
                        title="Tarik daftar model yang aktif secara riil langsung dari endpoint server AI"
                    >
                        <RefreshCw className={`w-3 h-3 ${isFetchingLive ? 'animate-spin text-honk-blue' : ''}`} />
                        <span>{isFetchingLive ? 'Menarik API...' : 'Tarik Live dari API'}</span>
                    </button>

                    {quickNotice && (
                        <span
                            className={`text-[11px] font-semibold px-2 py-0.5 rounded border animate-fade-in ${
                                quickNotice.type === 'success'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : quickNotice.type === 'warning'
                                    ? 'bg-amber-50 text-amber-700 border-amber-200'
                                    : quickNotice.type === 'error'
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : 'bg-blue-50 text-honk-blue border-blue-200'
                            }`}
                        >
                            {quickNotice.text}
                        </span>
                    )}
                </div>
            </div>

            {/* Container Daftar Model Tertumpuk (Badges & Chips) */}
            <div className="p-3 bg-slate-50 border border-slate-200 rounded-[12px] space-y-3">
                {models.length === 0 ? (
                    <div className="p-3 text-center text-xs text-slate-400 bg-white border border-dashed border-slate-300 rounded-[8px]">
                        Belum ada ID model yang dipilih. Silakan klik tombol di bawah untuk memilih model dari katalog resmi.
                    </div>
                ) : (
                    <div className="flex flex-wrap gap-2 items-center">
                        {models.map((modelId, idx) => {
                            const isPrimary = idx === 0;
                            return (
                                <div
                                    key={`${modelId}-${idx}`}
                                    className={`inline-flex items-center space-x-2 px-3 py-1.5 rounded-[8px] text-xs font-mono transition shadow-xs ${
                                        isPrimary
                                            ? 'bg-blue-50/90 border border-honk-blue/40 text-honk-blue font-bold ring-1 ring-honk-blue/20'
                                            : 'bg-white border border-slate-200 text-slate-700 hover:border-slate-300'
                                    }`}
                                >
                                    {isPrimary ? (
                                        <span className="inline-flex items-center space-x-1 text-[10px] uppercase tracking-wider bg-honk-blue text-white px-1.5 py-0.5 rounded font-sans font-extrabold">
                                            <Star className="w-2.5 h-2.5 fill-current" />
                                            <span>Utama</span>
                                        </span>
                                    ) : (
                                        <span className="text-[10px] text-slate-400 font-sans font-semibold">
                                            #{idx + 1} Cadangan
                                        </span>
                                    )}

                                    <span className="font-semibold">{modelId}</span>

                                    <div className="flex items-center space-x-1 pl-1 border-l border-slate-200/80">
                                        {!isPrimary && (
                                            <button
                                                type="button"
                                                onClick={() => handlePromoteToPrimary(idx)}
                                                disabled={disabled}
                                                className="p-0.5 rounded hover:bg-blue-100 text-slate-500 hover:text-honk-blue transition"
                                                title="Jadikan sebagai Model Utama (#1)"
                                            >
                                                <ArrowUp className="w-3.5 h-3.5" />
                                            </button>
                                        )}

                                        <button
                                            type="button"
                                            onClick={() => handleRemoveModel(idx)}
                                            disabled={disabled || models.length <= 1}
                                            className="p-0.5 rounded hover:bg-rose-100 text-slate-400 hover:text-rose-600 disabled:opacity-20 transition"
                                            title={
                                                models.length <= 1
                                                    ? 'Minimal harus ada 1 model aktif'
                                                    : 'Hapus model dari tumpukan'
                                            }
                                        >
                                            <X className="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}

                {/* Baris Kontrol: Buka Pemilih Model / Input Kustom */}
                <div className="pt-2 border-t border-slate-200/80 flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => {
                            setIsPickerOpen(!isPickerOpen);
                            setShowCustomInput(false);
                        }}
                        disabled={disabled}
                        className={`px-3 py-2 rounded-button text-xs font-semibold inline-flex items-center space-x-2 transition ${
                            isPickerOpen
                                ? 'bg-honk-blue text-white shadow-soft'
                                : 'bg-white border border-slate-300 hover:border-honk-blue text-slate-800'
                        }`}
                    >
                        <Plus className="w-3.5 h-3.5" />
                        <span>
                            {isPickerOpen
                                ? 'Tutup Katalog Model'
                                : `Pilih & Tumpuk Model dari Katalog (${totalCatalogModels}+ Model)`}
                        </span>
                        <ChevronDown className={`w-3.5 h-3.5 transition-transform ${isPickerOpen ? 'rotate-180' : ''}`} />
                    </button>

                    <button
                        type="button"
                        onClick={() => {
                            setShowCustomInput(!showCustomInput);
                            setIsPickerOpen(false);
                        }}
                        disabled={disabled}
                        className="px-3 py-2 rounded-button bg-white border border-slate-300 hover:border-slate-400 text-slate-700 text-xs font-semibold inline-flex items-center space-x-1.5 transition"
                    >
                        <span>Ketik Model Kustom Manual</span>
                    </button>
                </div>

                {/* Input Kustom Manual */}
                {showCustomInput && (
                    <div className="p-3 bg-white border border-slate-300 rounded-[10px] space-y-2 animate-fade-in">
                        <label className="block text-[11px] font-semibold text-slate-700">
                            Masukkan Identifier Model Manual (misal model fine-tuned atau versi khusus):
                        </label>
                        <div className="flex items-center space-x-2">
                            <input
                                type="text"
                                value={customModelInput}
                                onChange={(e) => setCustomModelInput(e.target.value)}
                                onKeyDown={(e) => {
                                    if (e.key === 'Enter') {
                                        e.preventDefault();
                                        handleAddModel(customModelInput);
                                    }
                                }}
                                placeholder="Contoh: ft:gpt-4o-..., my-custom-model, llama3-local"
                                autoFocus
                                className="flex-1 py-1.5 px-3 bg-slate-50 border border-slate-300 rounded-button text-xs font-mono text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                            <button
                                type="button"
                                onClick={() => handleAddModel(customModelInput)}
                                disabled={disabled || !customModelInput.trim()}
                                className="px-4 py-1.5 rounded-button bg-honk-blue text-white text-xs font-bold hover:bg-blue-600 transition disabled:opacity-40"
                            >
                                Tambahkan
                            </button>
                            <button
                                type="button"
                                onClick={() => {
                                    setShowCustomInput(false);
                                    setCustomModelInput('');
                                }}
                                className="p-1.5 rounded-button text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                )}

                {/* Panel Interaktif Katalog Model (Searchable + Grouped) */}
                {isPickerOpen && (
                    <div className="p-3 bg-white border border-slate-300 rounded-[12px] shadow-sm space-y-3 animate-fade-in">
                        {/* Search Filter Box */}
                        <div className="relative">
                            <Search className="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
                            <input
                                type="text"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Cari nama model... (contoh: 2.0-flash, o1, 3.7-sonnet, r1, llama, deepseek)"
                                autoFocus
                                className="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                            {searchQuery && (
                                <button
                                    type="button"
                                    onClick={() => setSearchQuery('')}
                                    className="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600"
                                >
                                    <X className="w-3.5 h-3.5" />
                                </button>
                            )}
                        </div>

                        {/* List Model Live dari API Server (Jika Tersedia) */}
                        {filteredLiveModels.length > 0 && (
                            <div className="p-2.5 bg-emerald-50/70 border border-emerald-200 rounded-[8px] space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-emerald-900 flex items-center space-x-1.5">
                                        <Zap className="w-3.5 h-3.5 text-emerald-600" />
                                        <span>Ditarik Langsung dari Server API ({filteredLiveModels.length} Model Aktif)</span>
                                    </span>
                                </div>
                                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-1.5 max-h-48 overflow-y-auto pr-1">
                                    {filteredLiveModels.map((liveId) => {
                                        const inStack = models.includes(liveId);
                                        return (
                                            <button
                                                key={`live-${liveId}`}
                                                type="button"
                                                onClick={() => !inStack && handleAddModel(liveId)}
                                                disabled={inStack}
                                                className={`text-left p-2 rounded border text-xs font-mono transition flex items-center justify-between ${
                                                    inStack
                                                        ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                                                        : 'bg-white hover:bg-emerald-100/80 text-emerald-900 border-emerald-200 hover:border-emerald-400 shadow-xs'
                                                }`}
                                            >
                                                <span className="truncate mr-1 font-semibold">{liveId}</span>
                                                {inStack ? (
                                                    <span className="text-[10px] text-slate-400 font-sans">Ditumpuk</span>
                                                ) : (
                                                    <Plus className="w-3 h-3 text-emerald-600 flex-shrink-0" />
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

                        {/* List Model dari Katalog Dokumentasi Resmi */}
                        <div className="space-y-3 max-h-80 overflow-y-auto pr-1">
                            {filteredCatalog.length === 0 ? (
                                <div className="p-4 text-center text-xs text-slate-400">
                                    Tidak ada model yang cocok dengan kata kunci "{searchQuery}". Anda dapat menggunakan tombol "Ketik Model Kustom Manual".
                                </div>
                            ) : (
                                filteredCatalog.map((group) => {
                                    const isDetected = group.key === detectedFamily;
                                    return (
                                        <div
                                            key={group.key}
                                            className={`p-2.5 rounded-[8px] border ${
                                                isDetected
                                                    ? 'bg-blue-50/40 border-blue-200'
                                                    : 'bg-slate-50 border-slate-200'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between pb-1.5 mb-1.5 border-b border-slate-200">
                                                <span className="font-bold text-xs text-slate-800 flex items-center space-x-1.5">
                                                    {isDetected && <Sparkles className="w-3 h-3 text-honk-blue" />}
                                                    <span>{group.family}</span>
                                                    {isDetected && (
                                                        <span className="text-[10px] font-sans px-1.5 py-0.2 bg-honk-blue text-white rounded font-bold">
                                                            Penyedia Terpilih
                                                        </span>
                                                    )}
                                                </span>
                                                <span className="text-[10px] text-slate-400 font-mono">
                                                    {group.models.length} model
                                                </span>
                                            </div>

                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                                {group.models.map((m) => {
                                                    const inStack = models.includes(m.id);
                                                    return (
                                                        <button
                                                            key={m.id}
                                                            type="button"
                                                            onClick={() => !inStack && handleAddModel(m.id)}
                                                            disabled={inStack}
                                                            className={`text-left p-2 rounded border text-xs transition flex flex-col justify-between ${
                                                                inStack
                                                                    ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-60'
                                                                    : 'bg-white hover:bg-blue-50/80 text-slate-800 hover:text-honk-blue border-slate-200 hover:border-honk-blue shadow-xs'
                                                            }`}
                                                        >
                                                            <div className="flex items-center justify-between w-full">
                                                                <span className="font-mono font-bold text-[12px] truncate mr-1">
                                                                    {m.id}
                                                                </span>
                                                                {inStack ? (
                                                                    <span className="text-[10px] font-semibold text-slate-400">
                                                                        Ditumpuk
                                                                    </span>
                                                                ) : (
                                                                    <Plus className="w-3.5 h-3.5 text-honk-blue flex-shrink-0" />
                                                                )}
                                                            </div>
                                                            <span className="text-[11px] text-slate-500 font-medium truncate mt-0.5">
                                                                {m.name} — {m.tag}
                                                            </span>
                                                        </button>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    </div>
                )}
            </div>

            {/* Keterangan Mekanisme Kerja Stacking Failover */}
            <p className="text-[11px] text-slate-500 leading-relaxed flex items-start space-x-1.5">
                <HelpCircle className="w-3.5 h-3.5 text-slate-400 flex-shrink-0 mt-0.5" />
                <span>
                    <strong>Mekanisme Failover Internal Otomatis:</strong> Permintaan pembuatan web selalu memanggil{' '}
                    <span className="text-honk-blue font-semibold">Model Utama (#1)</span> terlebih dahulu. Jika kuota habis,
                    terjadi kesalahan sistem, atau batas frekuensi tercapai (*HTTP 429/503*), sistem akan otomatis
                    mencoba <span className="text-slate-800 font-semibold">Model Cadangan berikutnya</span> di provider ini
                    sebelum berpindah ke provider failover berikutnya.
                </span>
            </p>
        </div>
    );
}
