import React, { useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import StatusBadge from '../../Components/StatusBadge';
import Modal from '../../Components/Modal';
import ModelStackSelector from '../../Components/Admin/ModelStackSelector';
import axios from 'axios';
import {
    Cpu,
    Play,
    Save,
    Eye,
    EyeOff,
    Plus,
    Trash2,
    Activity,
    Clock,
    Zap,
    AlertTriangle,
    ChevronUp,
    ChevronDown,
    GripVertical,
    CheckCircle2,
    AlertCircle,
} from 'lucide-react';

export default function AiProviders({ providers = [] }) {
    const { props } = usePage();
    const [providerList, setProviderList] = useState(providers);
    const [showKeyMap, setShowKeyMap] = useState({});
    const [testResults, setTestResults] = useState({});
    const [testingId, setTestingId] = useState(null);
    const [savingId, setSavingId] = useState(null);
    const [alertMessage, setAlertMessage] = useState(null);
    const [draggedIndex, setDraggedIndex] = useState(null);
    const [isReordering, setIsReordering] = useState(false);

    // Modal Tambah Provider States
    const [isAddModalOpen, setIsAddModalOpen] = useState(false);
    const [isAdding, setIsAdding] = useState(false);
    const [newProvider, setNewProvider] = useState({
        name: '',
        model_id: 'claude-sonnet-5-5, claude-opus-5-5, claude-fable-5-2',
        base_url: 'https://api.anthropic.com/v1',
        api_key: '',
        priority: providers.length + 1,
        status: 'down',
    });

    // Modal Hapus Provider States
    const [providerToDelete, setProjectToDelete] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const toggleShowKey = (id) => {
        setShowKeyMap((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    const handleInputChange = (id, field, value) => {
        setProviderList((prev) =>
            prev.map((item) => {
                if (item.id !== id) return item;
                const updated = { ...item, [field]: value };
                // Jika kunci API dikosongkan oleh admin, status ketersediaan langsung otomatis menjadi 'down' (Tidak Aktif)
                if (field === 'api_key' && !value.trim()) {
                    updated.status = 'down';
                }
                return updated;
            })
        );
    };

    const getCsrfToken = () => {
        return props?.csrf_token || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    // Sinkronisasi urutan prioritas failover ke server
    const syncReorderedProviders = async (newList) => {
        const updatedList = newList.map((item, idx) => ({
            ...item,
            priority: idx + 1,
        }));

        setProviderList(updatedList);
        setIsReordering(true);

        try {
            const payload = {
                items: updatedList.map((item) => ({
                    id: item.id,
                    priority: item.priority,
                })),
            };

            const res = await axios.post('/admin/ai-providers/reorder', payload, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });

            if (res.data.status === 'success' && res.data.providers) {
                setProviderList(res.data.providers);
                setAlertMessage({
                    type: 'success',
                    text: 'Urutan prioritas failover provider AI berhasil diperbarui dan disinkronkan ke server.',
                });
            }
        } catch (err) {
            setAlertMessage({
                type: 'error',
                text: 'Gagal menyinkronkan urutan prioritas ke server.',
            });
        } finally {
            setIsReordering(false);
        }
    };

    const handleMoveUp = (index) => {
        if (index <= 0) return;
        const newList = [...providerList];
        const temp = newList[index - 1];
        newList[index - 1] = newList[index];
        newList[index] = temp;
        syncReorderedProviders(newList);
    };

    const handleMoveDown = (index) => {
        if (index >= providerList.length - 1) return;
        const newList = [...providerList];
        const temp = newList[index + 1];
        newList[index + 1] = newList[index];
        newList[index] = temp;
        syncReorderedProviders(newList);
    };

    const handleDragStart = (e, index) => {
        setDraggedIndex(index);
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', index);
    };

    const handleDragOver = (e) => {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
    };

    const handleDrop = (e, dropIndex) => {
        e.preventDefault();
        if (draggedIndex === null || draggedIndex === dropIndex) {
            setDraggedIndex(null);
            return;
        }

        const newList = [...providerList];
        const [movedItem] = newList.splice(draggedIndex, 1);
        newList.splice(dropIndex, 0, movedItem);
        setDraggedIndex(null);
        syncReorderedProviders(newList);
    };

    const handleDragEnd = () => {
        setDraggedIndex(null);
    };

    const handleSaveProvider = async (provider) => {
        setSavingId(provider.id);
        setAlertMessage(null);

        try {
            const res = await axios.post(`/admin/ai-providers/${provider.id}`, {
                name: provider.name,
                model_id: provider.model_id,
                base_url: provider.base_url,
                api_key: provider.api_key || '',
                priority: provider.priority,
                status: provider.status,
            }, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });

            if (res.data.status === 'success') {
                setAlertMessage({
                    type: 'success',
                    text: `Konfigurasi provider ${provider.name} berhasil disimpan ke basis data terenkripsi.`,
                });
                if (res.data.provider) {
                    setProviderList((prev) =>
                        prev.map((item) => (item.id === provider.id ? { ...item, ...res.data.provider } : item))
                    );
                }
            } else {
                setAlertMessage({
                    type: 'error',
                    text: res.data.message || 'Gagal menyimpan konfigurasi provider.',
                });
            }
        } catch (err) {
            const errMsg = err.response?.data?.message || 'Koneksi jaringan terputus saat menyimpan konfigurasi.';
            setAlertMessage({
                type: 'error',
                text: errMsg,
            });
        } finally {
            setSavingId(null);
        }
    };

    const handleTestConnection = async (provider) => {
        setTestingId(provider.id);
        setTestResults((prev) => ({
            ...prev,
            [provider.id]: null,
        }));

        try {
            const res = await axios.post('/admin/ai-providers/test-connection', {
                provider_id: provider.id,
                model_id: provider.model_id,
                base_url: provider.base_url,
                api_key: provider.api_key || '',
            }, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
                timeout: 60000,
            });

            const data = res.data;
            setTestResults((prev) => ({
                ...prev,
                [provider.id]: data,
            }));

            // Perbarui status ketersediaan riil pada daftar tampilan jika server mengembalikan status baru
            if (data.provider_status) {
                setProviderList((prev) =>
                    prev.map((item) =>
                        item.id === provider.id
                            ? {
                                  ...item,
                                  status: data.provider_status,
                                  latency_ms: data.latency_ms ?? item.latency_ms,
                                  last_checked_at: new Date().toLocaleTimeString('id-ID'),
                              }
                            : item
                    )
                );
            }
        } catch (err) {
            const httpCode = err.response?.status;
            const serverMsg = err.response?.data?.message;
            let errorText = '';
            if (httpCode === 502 || httpCode === 504) {
                errorText = `Server hosting memutus koneksi saat pengujian paralel (HTTP ${httpCode} Gateway Timeout). Kurangi jumlah model lambat dalam satu kartu atau coba uji ulang.`;
            } else if (httpCode === 419) {
                errorText = 'Sesi keamanan halaman kedaluwarsa (HTTP 419). Muat ulang halaman lalu uji koneksi kembali.';
            } else if (serverMsg) {
                errorText = httpCode ? `HTTP ${httpCode}: ${serverMsg}` : serverMsg;
            } else if (httpCode) {
                errorText = `Galat HTTP ${httpCode} dari server saat menguji endpoint.`;
            } else {
                errorText = `Gagal menghubungi server endpoint (${err.message || 'koneksi terputus'}).`;
            }
            const fallbackStatus = err.response?.data?.provider_status || 'down';

            setTestResults((prev) => ({
                ...prev,
                [provider.id]: {
                    status: 'error',
                    message: errorText,
                    provider_status: fallbackStatus,
                },
            }));

            setProviderList((prev) =>
                prev.map((item) =>
                    item.id === provider.id
                        ? {
                              ...item,
                              status: fallbackStatus,
                              last_checked_at: new Date().toLocaleTimeString('id-ID'),
                          }
                        : item
                )
            );
        } finally {
            setTestingId(null);
        }
    };

    const handleAddProvider = async (e) => {
        e.preventDefault();
        setIsAdding(true);
        setAlertMessage(null);

        try {
            const res = await axios.post('/admin/ai-providers', newProvider, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });

            if (res.data.status === 'success') {
                setProviderList((prev) => [...prev, res.data.provider]);
                setIsAddModalOpen(false);
                setNewProvider({
                    name: '',
                    model_id: '',
                    base_url: 'https://',
                    api_key: '',
                    priority: providerList.length + 2,
                    status: 'active',
                });
                setAlertMessage({
                    type: 'success',
                    text: res.data.message,
                });
            } else {
                setAlertMessage({
                    type: 'error',
                    text: res.data.message || 'Gagal menambahkan provider.',
                });
            }
        } catch (err) {
            const errMsg = err.response?.data?.message || 'Terjadi galat saat menyimpan provider baru.';
            setAlertMessage({
                type: 'error',
                text: errMsg,
            });
        } finally {
            setIsAdding(false);
        }
    };

    const handleDeleteProvider = async () => {
        if (!providerToDelete) return;
        setIsDeleting(true);

        try {
            const res = await axios.delete(`/admin/ai-providers/${providerToDelete.id}`, {
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                withCredentials: true,
            });

            if (res.data.status === 'success') {
                setProviderList((prev) => prev.filter((item) => item.id !== providerToDelete.id));
                setProjectToDelete(null);
                setAlertMessage({
                    type: 'success',
                    text: res.data.message,
                });
            }
        } catch (err) {
            setAlertMessage({
                type: 'error',
                text: 'Gagal menghapus provider AI.',
            });
        } finally {
            setIsDeleting(false);
        }
    };

    return (
        <DashboardLayout activeTab="ai-providers" isAdmin={true} pageTitle="Koneksi AI dan Failover">
            <Head title="Admin | Multi AI Router dan Failover" />

            <div className="space-y-6">
                {/* Header Information Card dengan Tombol Tambah Provider */}
                <div className="p-6 rounded-[16px] bg-white border border-slate-200/90 shadow-soft flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center shadow-soft">
                            <Cpu className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-lg font-bold text-slate-900 tracking-tight">
                                Pengaturan Multi AI Failover Pool
                            </h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Kunci API tersimpan dengan enkripsi AES 256 CBC. Sistem otomatis mengalihkan antrean saat kuota penyedia utama habis atau batas frekuensi terlampaui.
                            </p>
                        </div>
                    </div>

                    <button
                        onClick={() => setIsAddModalOpen(true)}
                        className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs uppercase tracking-wider transition shadow-soft flex-shrink-0"
                    >
                        <Plus className="w-4 h-4" />
                        <span>Tambah Provider AI Baru</span>
                    </button>
                </div>

                {/* Pesan Notifikasi Sukses atau Gagal */}
                {alertMessage && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border ${
                            alertMessage.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        {alertMessage.text}
                    </div>
                )}

                {/* Daftar Provider AI */}
                <div className="space-y-6">
                    {providerList.map((p, index) => {
                        const isTesting = testingId === p.id;
                        const isSaving = savingId === p.id;
                        const showKey = showKeyMap[p.id] || false;
                        const testResult = testResults[p.id];
                        const isCardDragged = draggedIndex === index;
                        const hasNoKey = !p.api_key || !p.api_key.trim();
                        const isReallyActive = !hasNoKey && p.status === 'active';

                        return (
                            <div
                                key={p.id}
                                draggable
                                onDragStart={(e) => handleDragStart(e, index)}
                                onDragOver={handleDragOver}
                                onDrop={(e) => handleDrop(e, index)}
                                onDragEnd={handleDragEnd}
                                className={`bg-white border rounded-[16px] p-6 shadow-soft space-y-6 transition-all duration-200 ${
                                    isCardDragged
                                        ? 'opacity-40 border-dashed border-honk-blue ring-2 ring-honk-blue/30 scale-[0.99]'
                                        : 'border-slate-200/90 hover:border-slate-300'
                                }`}
                            >
                                {/* Header Kartu Provider */}
                                <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-slate-100">
                                    <div className="flex items-center space-x-3.5">
                                        {/* Pengendali Drag dan Tombol Naik/Turun */}
                                        <div className="flex items-center space-x-1.5 flex-shrink-0">
                                            <div
                                                className="cursor-grab active:cursor-grabbing text-slate-300 hover:text-honk-blue p-1 rounded-button hover:bg-blue-50 transition"
                                                title="Tarik untuk memindahkan urutan failover"
                                            >
                                                <GripVertical className="w-5 h-5" />
                                            </div>

                                            <div className="flex flex-col space-y-0.5">
                                                <button
                                                    type="button"
                                                    onClick={() => handleMoveUp(index)}
                                                    disabled={index === 0 || isReordering}
                                                    className="p-1 rounded text-slate-400 hover:text-slate-800 hover:bg-slate-100 disabled:opacity-20 transition"
                                                    title="Pindah ke Atas"
                                                >
                                                    <ChevronUp className="w-3.5 h-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => handleMoveDown(index)}
                                                    disabled={index === providerList.length - 1 || isReordering}
                                                    className="p-1 rounded text-slate-400 hover:text-slate-800 hover:bg-slate-100 disabled:opacity-20 transition"
                                                    title="Pindah ke Bawah"
                                                >
                                                    <ChevronDown className="w-3.5 h-3.5" />
                                                </button>
                                            </div>

                                            <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center font-bold text-sm border border-blue-100 flex-shrink-0 shadow-soft">
                                                {index + 1}
                                            </div>
                                        </div>

                                        <div>
                                            <div className="flex items-center flex-wrap gap-2">
                                                <h3 className="font-bold text-base text-slate-900">{p.name}</h3>
                                                <span className="text-[11px] font-mono px-2.5 py-0.5 rounded-button bg-slate-100 text-slate-700 border border-slate-200">
                                                    {p.model_id}
                                                </span>
                                                {index === 0 ? (
                                                    <span className="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        Jalur Utama
                                                    </span>
                                                ) : (
                                                    <span className="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-honk-blue border border-blue-200">
                                                        Failover Jalur {index + 1}
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-xs text-slate-500 mt-1">
                                                Prioritas Urutan Eksekusi: Jalur ke {index + 1} dalam rantai failover otomatis
                                            </p>
                                        </div>
                                    </div>

                                    {/* Metrik dan Status Badge */}
                                    <div className="flex items-center flex-wrap gap-2.5 sm:gap-3">
                                        {/* Latensi Terakhir */}
                                        <div className="flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-50 border border-slate-200 text-xs">
                                            <Zap className="w-3.5 h-3.5 text-amber-500" />
                                            <span className="text-slate-500">Latensi:</span>
                                            <span className="font-bold text-slate-900 font-mono">
                                                {p.latency_ms ? `${p.latency_ms} ms` : 'Belum diuji'}
                                            </span>
                                        </div>

                                        {/* Total Token Terpakai Riil */}
                                        <div className="flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-50 border border-slate-200 text-xs">
                                            <Activity className="w-3.5 h-3.5 text-honk-blue" />
                                            <span className="text-slate-500">Token Riil:</span>
                                            <span className="font-bold text-slate-900 font-mono">
                                                {Number(p.total_tokens_used || 0).toLocaleString('id-ID')}
                                            </span>
                                        </div>

                                        {/* Status Badge Real-Time */}
                                        {hasNoKey || p.status === 'down' ? (
                                            <StatusBadge status="down" label="Tidak Aktif" />
                                        ) : p.status === 'exhausted' ? (
                                            <StatusBadge status="exhausted" label="Kuota Habis" />
                                        ) : p.status === 'rate_limited' ? (
                                            <StatusBadge status="rate_limited" label="Batas Frekuensi" />
                                        ) : (
                                            <StatusBadge status="active" label="Aktif" />
                                        )}

                                        {/* Tombol Hapus Provider Tambahan */}
                                        {providerList.length > 1 && (
                                            <button
                                                type="button"
                                                onClick={() => setProjectToDelete(p)}
                                                className="text-slate-400 hover:text-rose-600 p-2 rounded-button hover:bg-rose-50 border border-transparent hover:border-rose-100 transition"
                                                title="Hapus Provider Ini"
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        )}
                                    </div>
                                </div>

                                {/* Form Input Konfigurasi Provider */}
                                <div className="space-y-4">
                                    {/* Baris 1: Identitas dan Prioritas Failover Antar Provider */}
                                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4 text-xs">
                                        <div className="md:col-span-8">
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Nama Tampilan Provider
                                            </label>
                                            <input
                                                type="text"
                                                value={p.name}
                                                onChange={(e) => handleInputChange(p.id, 'name', e.target.value)}
                                                placeholder="Contoh: Google Gemini 2.5, OpenAI GPT-4o, DeepSeek"
                                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                            />
                                            <p className="text-[11px] text-slate-400 mt-1">Nama identitas penyedia di dalam sistem</p>
                                        </div>

                                        <div className="md:col-span-4">
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Urutan Prioritas Failover
                                            </label>
                                            <input
                                                type="number"
                                                readOnly
                                                value={index + 1}
                                                className="w-full p-2.5 bg-slate-100 border border-slate-300 rounded-button text-slate-700 font-mono cursor-not-allowed select-none"
                                            />
                                            <p className="text-[11px] text-slate-400 mt-1">
                                                Disesuaikan otomatis melalui tombol panah atau geser tarik kartu
                                            </p>
                                        </div>
                                    </div>

                                    {/* Baris 2: Pemilihan & Penumpukan ID Model (Dropdown Katalog Resmi + Multi-Model Stacking) */}
                                    <ModelStackSelector
                                        modelString={p.model_id}
                                        providerName={p.name}
                                        baseUrl={p.base_url}
                                        apiKey={p.api_key}
                                        providerId={p.id}
                                        onChange={(newModelString) => handleInputChange(p.id, 'model_id', newModelString)}
                                    />

                                    {/* Baris 2: Endpoint dan Kredensial Akses */}
                                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4 text-xs">
                                        <div className="md:col-span-7">
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Base Endpoint URL
                                            </label>
                                            <input
                                                type="text"
                                                value={p.base_url}
                                                onChange={(e) => handleInputChange(p.id, 'base_url', e.target.value)}
                                                placeholder="https://api.openai.com/v1"
                                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                            />
                                            <p className="text-[11px] text-slate-400 mt-1">URL server penyedia format OpenAI (otomatis dinormalisasi ke /v1 jika kosong, misal https://api.openai.com/v1). Gunakan tombol Tarik Live dari API untuk melihat model aktif pada kunci Anda.</p>
                                        </div>

                                        <div className="md:col-span-5">
                                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                                Kunci API Rahasia
                                            </label>
                                            <div className="relative">
                                                <input
                                                    type={showKeyMap[p.id] ? 'text' : 'password'}
                                                    value={p.api_key || ''}
                                                    onChange={(e) => handleInputChange(p.id, 'api_key', e.target.value)}
                                                    placeholder="sk-..."
                                                    className="w-full p-2.5 pr-10 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => toggleShowKey(p.id)}
                                                    className="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 transition"
                                                    title={showKeyMap[p.id] ? 'Sembunyikan Kunci' : 'Tampilkan Kunci'}
                                                >
                                                    {showKeyMap[p.id] ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                                                </button>
                                            </div>
                                            <p className="text-[11px] text-slate-400 mt-1">Tersimpan aman dengan enkripsi AES 256 CBC</p>
                                        </div>
                                    </div>
                                </div>

                                {/* Uji Hasil Koneksi Riil jika ada */}
                                {testResult && (
                                    <div
                                        className={`p-4 rounded-[14px] text-xs font-semibold border space-y-3 ${
                                            testResult.status === 'success'
                                                ? 'bg-emerald-50 text-emerald-900 border-emerald-200'
                                                : 'bg-rose-50 text-rose-900 border-rose-200'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="flex items-center space-x-2.5">
                                                <Activity className="w-4 h-4 flex-shrink-0" />
                                                <span className="leading-relaxed">{testResult.message}</span>
                                            </div>
                                            {testResult.latency_ms && (
                                                <span className="font-mono text-[11px] bg-white px-2.5 py-0.5 rounded-button border border-emerald-300 font-bold shadow-sm flex-shrink-0">
                                                    {testResult.latency_ms} ms
                                                </span>
                                            )}
                                        </div>

                                        {/* Rincian Status Semua Model di Tumpukan (Multi-Model Details) */}
                                        {testResult.models && testResult.models.length > 0 && (
                                            <div className="pt-2 border-t border-slate-200/60">
                                                <div className="text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-2">
                                                    Hasil Pengecekan Riil Tiap Model ({testResult.models.length} Model):
                                                </div>
                                                <div className="flex flex-wrap gap-2">
                                                    {testResult.models.map((m, mIdx) => (
                                                        <div
                                                            key={mIdx}
                                                            className={`inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-[11px] font-mono font-medium shadow-xs border ${
                                                                m.status === 'success'
                                                                    ? 'bg-emerald-100 text-emerald-950 border-emerald-300'
                                                                    : m.http_status === 503
                                                                    ? 'bg-amber-100 text-amber-950 border-amber-300'
                                                                    : 'bg-rose-100 text-rose-950 border-rose-300'
                                                            }`}
                                                        >
                                                            {m.status === 'success' ? (
                                                                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600 flex-shrink-0" />
                                                            ) : (
                                                                <AlertCircle className="w-3.5 h-3.5 text-rose-600 flex-shrink-0" />
                                                            )}
                                                            <span className="font-bold">{m.is_primary ? '★ ' : ''}{m.model}</span>
                                                            <span className="text-[10px] opacity-75">
                                                                • {m.message} ({m.latency_ms}ms)
                                                            </span>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* Bagian Bawah: Penjelasan Status Riil dan Tombol Aksi */}
                                <div className="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div className="flex items-center space-x-2 text-xs text-slate-500">
                                        <Clock className="w-4 h-4 text-slate-400 flex-shrink-0" />
                                        <span>
                                            {hasNoKey ? (
                                                <span className="text-rose-600 font-medium">
                                                    Status ketersediaan tidak aktif karena kunci API belum diisi. Masukkan kunci API dan klik Uji Koneksi Endpoint untuk mengaktifkan.
                                                </span>
                                            ) : isReallyActive ? (
                                                <span className="text-emerald-700 font-medium">
                                                    Status ketersediaan aktif dan terverifikasi siap menerima panggilan AI.
                                                    {p.last_checked_at && ` (Pengecekan terakhir: ${p.last_checked_at})`}
                                                </span>
                                            ) : p.status === 'exhausted' ? (
                                                <span className="text-amber-700 font-medium">
                                                    Status ketersediaan tidak aktif: Saldo atau kuota penyedia telah habis.
                                                </span>
                                            ) : p.status === 'rate_limited' ? (
                                                <span className="text-purple-700 font-medium">
                                                    Status ketersediaan dibatasi sementara: Permintaan melampaui batas frekuensi penyedia.
                                                </span>
                                            ) : (
                                                <span className="text-rose-600 font-medium">
                                                    Status ketersediaan tidak aktif: {p.last_error || 'Gagal tersambung ke endpoint penyedia.'}
                                                </span>
                                            )}
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-3 flex-shrink-0">
                                        <button
                                            type="button"
                                            onClick={() => handleTestConnection(p)}
                                            disabled={isTesting}
                                            className="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition disabled:opacity-50"
                                        >
                                            <Play className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>{isTesting ? 'Sedang Menguji Endpoint...' : 'Uji Koneksi Endpoint'}</span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => handleSaveProvider(p)}
                                            disabled={isSaving}
                                            className="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                                        >
                                            <Save className="w-3.5 h-3.5" />
                                            <span>{isSaving ? 'Menyimpan...' : 'Simpan Konfigurasi'}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>

            {/* Modal Tambah Provider Baru */}
            <Modal
                isOpen={isAddModalOpen}
                onClose={() => setIsAddModalOpen(false)}
                title="Tambah Provider AI Kustom Baru"
                maxWidth="max-w-2xl"
            >
                <form onSubmit={handleAddProvider} className="space-y-4 text-xs">
                    {/* Pemilihan Cepat Template Provider */}
                    <div className="bg-slate-50 p-3 rounded-[10px] border border-slate-200 space-y-1.5">
                        <label className="block font-semibold uppercase tracking-wider text-slate-600 text-[11px]">
                            Template Provider Siap Pakai (Klik untuk auto-fill)
                        </label>
                        <div className="flex flex-wrap gap-1.5">
                            {[
                                { name: 'Google Gemini', model_id: 'gemini-3.8-flash, gemini-3.7-flash, gemini-2.5-flash', base_url: 'https://generativelanguage.googleapis.com/v1beta/openai' },
                                { name: 'Anthropic Claude', model_id: 'claude-opus-5-5, claude-sonnet-5-5, claude-sonnet-4-6', base_url: 'https://api.anthropic.com/v1' },
                                { name: 'OpenAI', model_id: 'gpt-6.2-astra, gpt-6.2-sol, gpt-6.1-terra', base_url: 'https://api.openai.com/v1' },
                                { name: 'DeepSeek', model_id: 'deepseek-v4-pro, deepseek-flash, deepseek-chat', base_url: 'https://api.deepseek.com/v1' },
                                { name: 'xAI (Grok)', model_id: 'grok-3, grok-3-mini, grok-2', base_url: 'https://api.x.ai/v1' },
                                { name: 'Mistral AI', model_id: 'codestral-latest, devstral, mistral-large-latest', base_url: 'https://api.mistral.ai/v1' },
                                { name: 'Groq Cloud', model_id: 'openai/gpt-oss-120b, llama-3.3-70b-versatile, qwen3.8-27b', base_url: 'https://api.groq.com/openai/v1' },
                                { name: 'OpenRouter', model_id: 'google/gemini-3.8-flash, openai/gpt-6.2-astra, anthropic/claude-sonnet-5-5', base_url: 'https://openrouter.ai/api/v1' },
                                { name: 'Ollama Local', model_id: 'qwen2.5-coder:32b, deepseek-r1:70b, llama3.3:70b', base_url: 'http://localhost:11434/v1' },
                            ].map((preset) => (
                                <button
                                    key={preset.name}
                                    type="button"
                                    onClick={() => {
                                        setNewProvider((prev) => ({
                                            ...prev,
                                            name: preset.name,
                                            model_id: preset.model_id,
                                            base_url: preset.base_url,
                                        }));
                                    }}
                                    className="px-2.5 py-1 rounded bg-white hover:bg-blue-50 hover:text-honk-blue hover:border-honk-blue text-slate-700 border border-slate-200 text-[11px] font-semibold transition shadow-xs"
                                >
                                    + {preset.name}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div className="md:col-span-8">
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Provider
                            </label>
                            <input
                                type="text"
                                value={newProvider.name}
                                onChange={(e) => setNewProvider({ ...newProvider, name: e.target.value })}
                                placeholder="Contoh: Groq Llama 3.3, Custom VPS LLM, Anthropic"
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div className="md:col-span-4">
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Urutan Prioritas Failover
                            </label>
                            <input
                                type="number"
                                min="1"
                                value={newProvider.priority}
                                onChange={(e) => setNewProvider({ ...newProvider, priority: parseInt(e.target.value) || 1 })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>
                    </div>

                    {/* Tumpukan Model untuk Provider Baru */}
                    <ModelStackSelector
                        modelString={newProvider.model_id}
                        providerName={newProvider.name}
                        baseUrl={newProvider.base_url}
                        apiKey={newProvider.api_key}
                        onChange={(newModelString) => setNewProvider({ ...newProvider, model_id: newModelString })}
                    />

                    <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div className="md:col-span-7">
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Base Endpoint URL
                            </label>
                            <input
                                type="url"
                                value={newProvider.base_url}
                                onChange={(e) => setNewProvider({ ...newProvider, base_url: e.target.value })}
                                placeholder="https://api.openai.com/v1"
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                            <p className="text-[11px] text-slate-400 mt-1">Pastikan menyertakan akhiran /v1 jika didukung (misal https://api.openai.com/v1 atau https://api.groq.com/openai/v1).</p>
                        </div>

                        <div className="md:col-span-5">
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Kunci API Rahasia
                            </label>
                            <input
                                type="password"
                                value={newProvider.api_key}
                                onChange={(e) => setNewProvider({ ...newProvider, api_key: e.target.value })}
                                placeholder="Masukkan sk-..."
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>
                    </div>

                    <div className="pt-4 flex items-center justify-end space-x-3 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setIsAddModalOpen(false)}
                            className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={isAdding}
                            className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft transition disabled:opacity-50"
                        >
                            {isAdding ? 'Menyimpan...' : 'Simpan Provider Baru'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal Konfirmasi Hapus Provider */}
            <Modal
                isOpen={!!providerToDelete}
                onClose={() => setProjectToDelete(null)}
                title="Konfirmasi Hapus Provider AI"
                maxWidth="max-w-md"
            >
                <div className="space-y-4 text-xs">
                    <div className="p-4 rounded-button bg-rose-50 border border-rose-200 flex items-start space-x-3">
                        <AlertTriangle className="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
                        <div>
                            <h4 className="font-bold text-sm text-rose-900">Peringatan Penghapusan</h4>
                            <p className="text-slate-700 mt-1 leading-relaxed">
                                Apakah Anda yakin ingin menghapus provider <strong>{providerToDelete?.name}</strong>? Provider ini tidak akan lagi digunakan dalam jalur antrean failover AI.
                            </p>
                        </div>
                    </div>

                    <div className="pt-3 flex items-center justify-end space-x-3 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setProjectToDelete(null)}
                            className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={handleDeleteProvider}
                            disabled={isDeleting}
                            className="px-5 py-2.5 rounded-button bg-rose-600 text-white font-bold uppercase tracking-wider hover:bg-rose-700 shadow-soft transition disabled:opacity-50"
                        >
                            {isDeleting ? 'Menghapus...' : 'Ya, Hapus Provider'}
                        </button>
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
