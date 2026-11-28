import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import Modal from '../../Components/Modal';
import axios from 'axios';
import {
    Package,
    Plus,
    Edit2,
    Power,
    Trash2,
    CheckCircle2,
    XCircle,
    Layers,
} from 'lucide-react';

export default function Plans({ plans: initialPlans = [] }) {
    const [plans, setPlans] = useState(initialPlans);
    const [editingPlan, setEditingPlan] = useState(null);
    const [isAddModalOpen, setIsAddModalOpen] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [alertMsg, setAlertMsg] = useState(null);

    const emptyForm = {
        name: '',
        slug: '',
        description: '',
        type: 'subscription',
        price: 150000,
        ai_credits_bonus: 250000,
        duration_days: 30,
        max_projects: 10,
        allow_studio: true,
        allow_custom_domain: true,
        allow_source_export: true,
        allow_android_build: true,
        is_featured: false,
        badge_text: '',
        features: ['10 Ruang Kerja Aplikasi Aktif', 'Akses Studio AI Engineering'],
    };

    const [newPlan, setNewPlan] = useState(emptyForm);
    const [newFeatInput, setNewFeatInput] = useState('');
    const [editFeatInput, setEditFeatInput] = useState('');

    const handleToggle = async (plan) => {
        try {
            const res = await axios.post(`/admin/plans/${plan.id}/toggle`);
            if (res.data?.status === 'success') {
                setPlans((prev) =>
                    prev.map((p) => (p.id === plan.id ? { ...p, is_active: res.data.is_active } : p))
                );
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlertMsg({ type: 'error', text: 'Gagal mengubah status paket.' });
        }
    };

    const handleDeletePlan = async (plan) => {
        if (!window.confirm(`Hapus paket "${plan.name}"?`)) return;
        try {
            const res = await axios.delete(`/admin/plans/${plan.id}`);
            if (res.data?.status === 'success') {
                setPlans((prev) => prev.filter((p) => p.id !== plan.id));
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlertMsg({
                type: 'error',
                text: err.response?.data?.message || 'Gagal menghapus paket.',
            });
        }
    };

    const openEditModal = (plan) => {
        setEditingPlan({
            ...plan,
            description: plan.description || '',
            max_projects: plan.max_projects ?? (plan.slug === 'pro_monthly' ? 10 : 1),
            allow_studio: plan.allow_studio ?? true,
            allow_custom_domain: Boolean(plan.allow_custom_domain),
            allow_source_export: Boolean(plan.allow_source_export),
            allow_android_build: Boolean(plan.allow_android_build),
            is_featured: Boolean(plan.is_featured),
            badge_text: plan.badge_text || '',
            features: Array.isArray(plan.features) ? plan.features : [],
        });
        setEditFeatInput('');
    };

    const handleUpdatePlan = async (e) => {
        e.preventDefault();
        if (!editingPlan) return;
        setIsSaving(true);
        setAlertMsg(null);

        try {
            const res = await axios.post(`/admin/plans/${editingPlan.id}`, editingPlan);
            if (res.data?.status === 'success') {
                setPlans((prev) =>
                    prev.map((p) => (p.id === editingPlan.id ? res.data.plan : p))
                );
                setEditingPlan(null);
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlertMsg({
                type: 'error',
                text: err.response?.data?.message || 'Gagal memperbarui paket.',
            });
        } finally {
            setIsSaving(false);
        }
    };

    const handleAddPlan = async (e) => {
        e.preventDefault();
        setIsSaving(true);
        setAlertMsg(null);

        try {
            const res = await axios.post('/admin/plans', newPlan);
            if (res.data?.status === 'success') {
                setPlans((prev) => [...prev, res.data.plan]);
                setIsAddModalOpen(false);
                setNewPlan(emptyForm);
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlertMsg({
                type: 'error',
                text: err.response?.data?.message || 'Gagal menambahkan paket baru.',
            });
        } finally {
            setIsSaving(false);
        }
    };

    const FeatureToggleRow = ({ label, checked, onChange }) => (
        <label className="flex items-center justify-between p-2.5 rounded-button bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
            <span className="font-semibold text-slate-800">{label}</span>
            <input
                type="checkbox"
                checked={Boolean(checked)}
                onChange={(e) => onChange(e.target.checked)}
                className="rounded border-slate-300 text-honk-blue focus:ring-honk-blue w-4 h-4"
            />
        </label>
    );

    return (
        <DashboardLayout activeTab="plans" isAdmin={true} pageTitle="Manajemen Paket Langganan">
            <Head title="Admin | Manajemen Paket Langganan" />

            <div className="space-y-6 text-xs">
                {/* Header Section */}
                <div className="p-6 rounded-[16px] bg-white border border-slate-200/90 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center shadow-soft">
                            <Package className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-lg font-bold text-slate-900 tracking-tight">
                                Katalog Paket Langganan &amp; Matriks Hak Akses Fitur
                            </h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Atur batas pembuatan proyek, kredit token AI, akses Studio, ekspor ZIP, custom domain, dan kompilasi APK secara dinamis per paket.
                            </p>
                        </div>
                    </div>

                    <button
                        onClick={() => {
                            setNewPlan(emptyForm);
                            setIsAddModalOpen(true);
                        }}
                        className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold text-xs uppercase tracking-wider transition shadow-soft"
                    >
                        <Plus className="w-4 h-4" />
                        <span>Tambah Paket Baru</span>
                    </button>
                </div>

                {alertMsg && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border ${
                            alertMsg.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        {alertMsg.text}
                    </div>
                )}

                {/* Grid Paket */}
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {plans.map((plan) => (
                        <div
                            key={plan.id}
                            className={`p-6 rounded-[16px] border flex flex-col justify-between transition shadow-soft ${
                                plan.is_active
                                    ? 'bg-white border-slate-200/90 hover:border-blue-300'
                                    : 'bg-slate-50 border-slate-200/60 opacity-65'
                            }`}
                        >
                            <div className="space-y-4">
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <div className="flex items-center space-x-2">
                                            <h3 className="font-bold text-base text-slate-900">{plan.name}</h3>
                                            {plan.is_featured && (
                                                <span className="text-[9px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-blue-50 text-honk-blue border border-blue-200">
                                                    {plan.badge_text || 'Unggulan'}
                                                </span>
                                            )}
                                        </div>
                                        <p className="font-mono text-[11px] text-slate-400 mt-0.5">
                                            {plan.slug} • {plan.type}
                                        </p>
                                    </div>
                                    <span
                                        className={`text-[10px] font-bold uppercase px-2.5 py-0.5 rounded-button ${
                                            plan.is_active
                                                ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
                                                : 'bg-slate-100 text-slate-500 border border-slate-200'
                                        }`}
                                    >
                                        {plan.is_active ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </div>

                                {plan.description && (
                                    <p className="text-slate-500 leading-relaxed">{plan.description}</p>
                                )}

                                <div>
                                    <span className="text-2xl font-black text-slate-900 font-mono">
                                        Rp {Number(plan.price).toLocaleString('id-ID')}
                                    </span>
                                    {plan.duration_days && (
                                        <span className="text-xs text-slate-500 ml-1.5">
                                            / {plan.duration_days} Hari
                                        </span>
                                    )}
                                </div>

                                {/* Matriks Batasan & Fitur Aktif */}
                                <div className="p-3.5 bg-slate-50 rounded-[12px] border border-slate-200/80 space-y-2 text-xs">
                                    <div className="flex items-center justify-between">
                                        <span className="text-slate-600">Kuota Buat Proyek:</span>
                                        <span className="font-bold text-slate-900 font-mono">
                                            {plan.max_projects ?? (plan.slug === 'pro_monthly' ? 10 : 1)} Proyek
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="text-slate-600">Bonus Token AI:</span>
                                        <span className="font-bold text-honk-blue font-mono">
                                            {Number(plan.ai_credits_bonus).toLocaleString('id-ID')}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="text-slate-600">Akses Studio AI:</span>
                                        <span className={plan.allow_studio !== false ? 'text-emerald-700 font-semibold' : 'text-rose-600 font-semibold'}>
                                            {plan.allow_studio !== false ? 'Terbuka' : 'Terkunci'}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="text-slate-600">Domain Kustom:</span>
                                        <span className={plan.allow_custom_domain ? 'text-emerald-700 font-semibold' : 'text-slate-400'}>
                                            {plan.allow_custom_domain ? 'Diizinkan' : 'Terkunci'}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="text-slate-600">Kompilasi APK / AAB:</span>
                                        <span className={plan.allow_android_build ? 'text-emerald-700 font-semibold' : 'text-slate-400'}>
                                            {plan.allow_android_build ? 'Diizinkan' : 'Terkunci'}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="text-slate-600">Download Source ZIP:</span>
                                        <span className={plan.allow_source_export ? 'text-emerald-700 font-semibold' : 'text-slate-400'}>
                                            {plan.allow_source_export ? 'Diizinkan' : 'Terkunci'}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between space-x-2">
                                <div className="flex items-center space-x-1.5">
                                    <button
                                        onClick={() => handleToggle(plan)}
                                        className={`px-2.5 py-1.5 rounded-button text-xs font-semibold transition flex items-center space-x-1 ${
                                            plan.is_active
                                                ? 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                                : 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100'
                                        }`}
                                        title={plan.is_active ? 'Nonaktifkan Paket' : 'Aktifkan Paket'}
                                    >
                                        <Power className="w-3.5 h-3.5" />
                                        <span>{plan.is_active ? 'Nonaktifkan' : 'Aktifkan'}</span>
                                    </button>

                                    <button
                                        onClick={() => handleDeletePlan(plan)}
                                        className="p-1.5 rounded-button bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition"
                                        title="Hapus Paket"
                                    >
                                        <Trash2 className="w-3.5 h-3.5" />
                                    </button>
                                </div>

                                <button
                                    onClick={() => openEditModal(plan)}
                                    className="px-3.5 py-1.5 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue border border-blue-200 text-xs font-bold transition flex items-center space-x-1.5"
                                >
                                    <Edit2 className="w-3.5 h-3.5" />
                                    <span>Edit Paket</span>
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            </div>

            {/* Modal Ubah Paket */}
            <Modal
                isOpen={editingPlan !== null}
                onClose={() => setEditingPlan(null)}
                title={`Edit Paket & Hak Akses: ${editingPlan?.name || ''}`}
                maxWidth="max-w-2xl"
            >
                {editingPlan && (
                    <form onSubmit={handleUpdatePlan} className="space-y-4 text-xs">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    Nama Paket
                                </label>
                                <input
                                    type="text"
                                    value={editingPlan.name}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, name: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    Jenis Paket
                                </label>
                                <select
                                    value={editingPlan.type}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, type: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                >
                                    <option value="subscription">Langganan Berkala (Subscription)</option>
                                    <option value="one_time">Sekali Bayar (One Time)</option>
                                    <option value="credit_topup">Isi Ulang Kredit Token Saja</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Deskripsi Singkat
                            </label>
                            <textarea
                                rows="2"
                                value={editingPlan.description || ''}
                                onChange={(e) => setEditingPlan({ ...editingPlan, description: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    Harga (Rp)
                                </label>
                                <input
                                    type="number"
                                    value={editingPlan.price}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, price: parseInt(e.target.value) || 0 })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    Kredit Token AI
                                </label>
                                <input
                                    type="number"
                                    value={editingPlan.ai_credits_bonus}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, ai_credits_bonus: parseInt(e.target.value) || 0 })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    Maks. Proyek
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    value={editingPlan.max_projects ?? 1}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, max_projects: parseInt(e.target.value) || 0 })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    Masa Aktif (Hari)
                                </label>
                                <input
                                    type="number"
                                    value={editingPlan.duration_days || ''}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, duration_days: parseInt(e.target.value) || null })}
                                    placeholder="Permanen"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>
                        </div>

                        {/* Matriks Hak Akses Fitur Dinamis */}
                        <div className="space-y-2 pt-2">
                            <span className="block font-bold uppercase tracking-wider text-slate-700">
                                Pengaturan Hak Akses Fitur Paket
                            </span>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <FeatureToggleRow
                                    label="Buka Akses Studio Builder"
                                    checked={editingPlan.allow_studio}
                                    onChange={(val) => setEditingPlan({ ...editingPlan, allow_studio: val })}
                                />
                                <FeatureToggleRow
                                    label="Download Source Code (.zip)"
                                    checked={editingPlan.allow_source_export}
                                    onChange={(val) => setEditingPlan({ ...editingPlan, allow_source_export: val })}
                                />
                                <FeatureToggleRow
                                    label="Hubungkan Custom Domain"
                                    checked={editingPlan.allow_custom_domain}
                                    onChange={(val) => setEditingPlan({ ...editingPlan, allow_custom_domain: val })}
                                />
                                <FeatureToggleRow
                                    label="Kompilasi Android APK & AAB"
                                    checked={editingPlan.allow_android_build}
                                    onChange={(val) => setEditingPlan({ ...editingPlan, allow_android_build: val })}
                                />
                            </div>
                        </div>

                        {/* Daftar Fitur Tampilan (Landing Page & Billing) */}
                        <div className="space-y-2 pt-2 border-t border-slate-100">
                            <span className="block font-bold uppercase tracking-wider text-slate-700">
                                Poin Fitur yang Ditampilkan ke Pengguna
                            </span>
                            <div className="flex space-x-2">
                                <input
                                    type="text"
                                    value={editFeatInput}
                                    onChange={(e) => setEditFeatInput(e.target.value)}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            if (editFeatInput.trim()) {
                                                setEditingPlan({
                                                    ...editingPlan,
                                                    features: [...(editingPlan.features || []), editFeatInput.trim()],
                                                });
                                                setEditFeatInput('');
                                            }
                                        }
                                    }}
                                    placeholder="Ketik poin fitur lalu tekan Tambah..."
                                    className="flex-1 p-2 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (!editFeatInput.trim()) return;
                                        setEditingPlan({
                                            ...editingPlan,
                                            features: [...(editingPlan.features || []), editFeatInput.trim()],
                                        });
                                        setEditFeatInput('');
                                    }}
                                    className="px-3 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold transition"
                                >
                                    Tambah
                                </button>
                            </div>
                            <div className="space-y-1 max-h-32 overflow-y-auto">
                                {(editingPlan.features || []).map((feat, idx) => (
                                    <div key={idx} className="flex items-center justify-between px-3 py-1.5 bg-slate-50 rounded border border-slate-200">
                                        <span>{feat}</span>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setEditingPlan({
                                                    ...editingPlan,
                                                    features: editingPlan.features.filter((_, i) => i !== idx),
                                                })
                                            }
                                            className="text-rose-600 font-bold"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100 items-center">
                            <label className="inline-flex items-center space-x-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={editingPlan.is_featured}
                                    onChange={(e) => setEditingPlan({ ...editingPlan, is_featured: e.target.checked })}
                                    className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                />
                                <span className="font-bold text-slate-700">Tandai sebagai Paket Unggulan</span>
                            </label>
                            <input
                                type="text"
                                value={editingPlan.badge_text || ''}
                                onChange={(e) => setEditingPlan({ ...editingPlan, badge_text: e.target.value })}
                                placeholder="Label Badge (mis: Paling Populer)"
                                className="p-2 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>

                        <div className="pt-4 flex items-center justify-end space-x-3 border-t border-slate-200">
                            <button
                                type="button"
                                onClick={() => setEditingPlan(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={isSaving}
                                className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft disabled:opacity-50"
                            >
                                {isSaving ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </button>
                        </div>
                    </form>
                )}
            </Modal>

            {/* Modal Tambah Paket Baru */}
            <Modal
                isOpen={isAddModalOpen}
                onClose={() => setIsAddModalOpen(false)}
                title="Tambah Paket Langganan Baru"
                maxWidth="max-w-2xl"
            >
                <form onSubmit={handleAddPlan} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Nama Paket
                            </label>
                            <input
                                type="text"
                                value={newPlan.name}
                                onChange={(e) => setNewPlan({ ...newPlan, name: e.target.value })}
                                placeholder="Contoh: Paket Enterprise Bulanan"
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Kode Slug Unik
                            </label>
                            <input
                                type="text"
                                value={newPlan.slug}
                                onChange={(e) =>
                                    setNewPlan({
                                        ...newPlan,
                                        slug: e.target.value.toLowerCase().replace(/[^a-z0-9_-]/g, ''),
                                    })
                                }
                                placeholder="enterprise_monthly"
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Jenis Paket
                            </label>
                            <select
                                value={newPlan.type}
                                onChange={(e) => setNewPlan({ ...newPlan, type: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            >
                                <option value="subscription">Langganan Berkala (Subscription)</option>
                                <option value="one_time">Sekali Bayar (One Time)</option>
                                <option value="credit_topup">Isi Ulang Kredit Token Saja</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Deskripsi
                            </label>
                            <input
                                type="text"
                                value={newPlan.description}
                                onChange={(e) => setNewPlan({ ...newPlan, description: e.target.value })}
                                placeholder="Penjelasan singkat paket..."
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Harga (Rp)
                            </label>
                            <input
                                type="number"
                                value={newPlan.price}
                                onChange={(e) => setNewPlan({ ...newPlan, price: parseInt(e.target.value) || 0 })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Token AI
                            </label>
                            <input
                                type="number"
                                value={newPlan.ai_credits_bonus}
                                onChange={(e) => setNewPlan({ ...newPlan, ai_credits_bonus: parseInt(e.target.value) || 0 })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Maks. Proyek
                            </label>
                            <input
                                type="number"
                                min="0"
                                value={newPlan.max_projects}
                                onChange={(e) => setNewPlan({ ...newPlan, max_projects: parseInt(e.target.value) || 0 })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                Durasi (Hari)
                            </label>
                            <input
                                type="number"
                                value={newPlan.duration_days || ''}
                                onChange={(e) => setNewPlan({ ...newPlan, duration_days: parseInt(e.target.value) || null })}
                                placeholder="30"
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                    </div>

                    <div className="space-y-2 pt-2">
                        <span className="block font-bold uppercase tracking-wider text-slate-700">
                            Hak Akses Fitur Paket
                        </span>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <FeatureToggleRow
                                label="Buka Akses Studio Builder"
                                checked={newPlan.allow_studio}
                                onChange={(val) => setNewPlan({ ...newPlan, allow_studio: val })}
                            />
                            <FeatureToggleRow
                                label="Download Source Code (.zip)"
                                checked={newPlan.allow_source_export}
                                onChange={(val) => setNewPlan({ ...newPlan, allow_source_export: val })}
                            />
                            <FeatureToggleRow
                                label="Hubungkan Custom Domain"
                                checked={newPlan.allow_custom_domain}
                                onChange={(val) => setNewPlan({ ...newPlan, allow_custom_domain: val })}
                            />
                            <FeatureToggleRow
                                label="Kompilasi Android APK & AAB"
                                checked={newPlan.allow_android_build}
                                onChange={(val) => setNewPlan({ ...newPlan, allow_android_build: val })}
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
                            disabled={isSaving}
                            className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft disabled:opacity-50"
                        >
                            {isSaving ? 'Menyimpan...' : 'Tambah Paket'}
                        </button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
