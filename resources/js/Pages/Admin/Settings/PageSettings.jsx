import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../../Components/DashboardLayout';
import ColorPicker from '../../../Components/ColorPicker';
import RichTextEditor from '../../../Components/RichTextEditor';
import Modal from '../../../Components/Modal';
import axios from 'axios';
import {
    LayoutTemplate,
    Save,
    RotateCcw,
    Plus,
    Edit3,
    Trash2,
    CheckCircle2,
    AlertCircle,
    Eye,
    EyeOff,
    Layers,
    GripVertical,
    ArrowUp,
    ArrowDown,
    Star,
    Upload,
    MessageSquareQuote,
    X,
} from 'lucide-react';

const BUILTIN_SECTION_LABELS = {
    home: {
        hero: 'Hero / Banner Atas',
        features: 'Fitur Utama',
        arch: 'Alur Cara Kerja',
        pricing: 'Pilihan Paket Harga',
        testimonials: 'Testimoni Pengguna',
        faq: 'FAQ (Pertanyaan Umum)',
    },
    articles: {
        hero: 'Banner Atas Artikel',
        articles_list: 'Daftar & Filter Artikel',
    },
    login: {
        auth_card: 'Formulir Masuk (Login)',
    },
    register: {
        auth_card: 'Formulir Pendaftaran (Register)',
    },
    privacy: {
        hero: 'Banner Kebijakan Privasi',
        legal_content: 'Isi Dokumen Legal',
    },
    terms: {
        hero: 'Banner Syarat & Ketentuan',
        legal_content: 'Isi Dokumen Legal',
    },
};

export default function PageSettings({
    pageConfigs: initialPageConfigs = {},
    sections: initialSections = [],
    pagesMeta = [],
}) {
    const [selectedPageKey, setSelectedPageKey] = useState('home');
    const [configs, setConfigs] = useState(initialPageConfigs);
    const [sections, setSections] = useState(initialSections);
    const [heroImgFile, setHeroImgFile] = useState(null);
    const [bannerImgFile, setBannerImgFile] = useState(null);
    const [removeHeroImage, setRemoveHeroImage] = useState(false);
    const [savingConfig, setSavingConfig] = useState(false);
    const [savingOrder, setSavingOrder] = useState(false);
    const [dragIndex, setDragIndex] = useState(null);
    const [uploadingAvatarIdx, setUploadingAvatarIdx] = useState(null);
    const [alert, setAlert] = useState(null);

    // Custom Section Modal States
    const [sectionModalOpen, setSectionModalOpen] = useState(false);
    const [editingSection, setEditingSection] = useState(null);
    const [sectionForm, setSectionForm] = useState({
        page_key: 'home',
        title: '',
        subtitle: '',
        content: '',
        bg_color: '#ffffff',
        text_color: '#0f172a',
        cta_text: '',
        cta_url: '',
        layout: 'center',
        sort_order: 1,
        is_visible: true,
        cards: [],
    });
    const [sectionImageFile, setSectionImageFile] = useState(null);
    const [savingSection, setSavingSection] = useState(false);

    const activePageKey = selectedPageKey === 'testimonials' ? 'home' : selectedPageKey;
    const currentConfig = configs[activePageKey] || {};
    const pageSections = sections.filter((s) => s.page_key === activePageKey);

    const getOrderedSectionKeys = () => {
        const builtinKeys = Object.keys(BUILTIN_SECTION_LABELS[activePageKey] || {});
        const existingCustomKeys = pageSections.map((s) => `custom_${s.id}`);
        const validSet = new Set([...builtinKeys, ...existingCustomKeys]);

        const baseOrder = Array.isArray(currentConfig.section_order)
            ? currentConfig.section_order.filter((k) => validSet.has(k))
            : [...builtinKeys];

        builtinKeys.forEach((k) => {
            if (!baseOrder.includes(k)) baseOrder.push(k);
        });
        existingCustomKeys.forEach((k) => {
            if (!baseOrder.includes(k)) baseOrder.push(k);
        });
        return baseOrder;
    };

    const orderedSectionKeys = getOrderedSectionKeys();

    const updateField = (key, value) => {
        setConfigs((prev) => ({
            ...prev,
            [activePageKey]: {
                ...(prev[activePageKey] || {}),
                [key]: value,
            },
        }));
    };

    const handleSavePageConfig = async (e) => {
        e.preventDefault();
        setSavingConfig(true);
        setAlert(null);

        try {
            const fd = new FormData();
            fd.append('config', JSON.stringify(currentConfig));
            if (heroImgFile) fd.append('hero_image', heroImgFile);
            if (bannerImgFile) fd.append('banner_image', bannerImgFile);
            if (removeHeroImage) fd.append('remove_hero_image', '1');

            const res = await axios.post(`/admin/settings/pages/${activePageKey}/config`, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data?.status === 'success') {
                setConfigs((prev) => ({
                    ...prev,
                    [activePageKey]: res.data.pageConfig,
                }));
                setHeroImgFile(null);
                setBannerImgFile(null);
                setRemoveHeroImage(false);
                setAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlert({ type: 'error', text: err.response?.data?.message || 'Gagal menyimpan pengaturan halaman.' });
        } finally {
            setSavingConfig(false);
        }
    };

    const handleResetPageConfig = async () => {
        if (!window.confirm('Kembalikan seluruh teks dan warna halaman ini ke pengaturan awal?')) return;
        setSavingConfig(true);
        try {
            const res = await axios.post(`/admin/settings/pages/${activePageKey}/reset`);
            if (res.data?.status === 'success') {
                setConfigs((prev) => ({
                    ...prev,
                    [activePageKey]: res.data.pageConfig,
                }));
                setRemoveHeroImage(false);
                setAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlert({ type: 'error', text: 'Gagal mereset konfigurasi halaman.' });
        } finally {
            setSavingConfig(false);
        }
    };

    const handleMoveSectionOrder = (fromIdx, toIdx) => {
        if (fromIdx === toIdx || fromIdx < 0 || toIdx < 0 || toIdx >= orderedSectionKeys.length) return;
        const nextOrder = [...orderedSectionKeys];
        const [moved] = nextOrder.splice(fromIdx, 1);
        nextOrder.splice(toIdx, 0, moved);
        updateField('section_order', nextOrder);
    };

    const handleSaveSectionOrder = async () => {
        setSavingOrder(true);
        setAlert(null);
        try {
            const res = await axios.post(`/admin/settings/pages/${activePageKey}/reorder`, {
                order: orderedSectionKeys,
            });
            if (res.data?.status === 'success') {
                updateField('section_order', res.data.section_order);
                setAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlert({ type: 'error', text: err.response?.data?.message || 'Gagal menyimpan urutan section.' });
        } finally {
            setSavingOrder(false);
        }
    };

    const handleUploadTestimonialAvatar = async (idx, file) => {
        if (!file) return;
        setUploadingAvatarIdx(idx);
        setAlert(null);
        try {
            const fd = new FormData();
            fd.append('avatar', file);
            const res = await axios.post('/admin/settings/pages/testimonials/upload-avatar', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            if (res.data?.status === 'success') {
                const next = [...(currentConfig.testimonials_items || [])];
                next[idx] = {
                    ...next[idx],
                    avatar_path: res.data.path,
                    avatar_url: res.data.url,
                };
                updateField('testimonials_items', next);
            }
        } catch (err) {
            setAlert({ type: 'error', text: err.response?.data?.message || 'Gagal mengunggah foto profil testimoni.' });
        } finally {
            setUploadingAvatarIdx(null);
        }
    };

    const openAddSection = () => {
        setEditingSection(null);
        setSectionForm({
            page_key: activePageKey,
            title: '',
            subtitle: '',
            content: '<p>Isi konten section baru di sini...</p>',
            bg_color: '#ffffff',
            text_color: '#0f172a',
            cta_text: '',
            cta_url: '',
            layout: 'center',
            sort_order: pageSections.length + 1,
            is_visible: true,
            cards: [],
        });
        setSectionImageFile(null);
        setSectionModalOpen(true);
    };

    const openEditSection = (sec) => {
        setEditingSection(sec);
        setSectionForm({
            page_key: sec.page_key,
            title: sec.title || '',
            subtitle: sec.subtitle || '',
            content: sec.content || '',
            bg_color: sec.bg_color || '#ffffff',
            text_color: sec.text_color || '#0f172a',
            cta_text: sec.cta_text || '',
            cta_url: sec.cta_url || '',
            layout: sec.layout || 'center',
            sort_order: sec.sort_order ?? 0,
            is_visible: Boolean(sec.is_visible),
            cards: sec.metadata?.cards || [],
        });
        setSectionImageFile(null);
        setSectionModalOpen(true);
    };

    const handleSaveSection = async (e) => {
        e.preventDefault();
        setSavingSection(true);
        setAlert(null);

        try {
            const fd = new FormData();
            fd.append('page_key', sectionForm.page_key);
            fd.append('title', sectionForm.title);
            fd.append('subtitle', sectionForm.subtitle);
            fd.append('content', sectionForm.content);
            fd.append('bg_color', sectionForm.bg_color);
            fd.append('text_color', sectionForm.text_color);
            fd.append('cta_text', sectionForm.cta_text);
            fd.append('cta_url', sectionForm.cta_url);
            fd.append('layout', sectionForm.layout);
            fd.append('sort_order', String(sectionForm.sort_order || 0));
            fd.append('is_visible', sectionForm.is_visible ? '1' : '0');
            fd.append('cards_json', JSON.stringify(sectionForm.cards || []));
            if (sectionImageFile) fd.append('image', sectionImageFile);

            const url = editingSection
                ? `/admin/settings/pages/sections/${editingSection.id}`
                : '/admin/settings/pages/sections';

            const res = await axios.post(url, fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data?.status === 'success') {
                if (editingSection) {
                    setSections((prev) => prev.map((s) => (s.id === editingSection.id ? res.data.section : s)));
                } else {
                    setSections((prev) => [...prev, res.data.section]);
                }
                setSectionModalOpen(false);
                setAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlert({ type: 'error', text: err.response?.data?.message || 'Gagal menyimpan section kustom.' });
        } finally {
            setSavingSection(false);
        }
    };

    const handleDeleteSection = async (sec) => {
        if (!window.confirm(`Hapus section "${sec.title || 'Tanpa Judul'}"?`)) return;
        try {
            const res = await axios.delete(`/admin/settings/pages/sections/${sec.id}`);
            if (res.data?.status === 'success') {
                setSections((prev) => prev.filter((s) => s.id !== sec.id));
                setAlert({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlert({ type: 'error', text: 'Gagal menghapus section.' });
        }
    };

    return (
        <DashboardLayout activeTab="settings-pages" isAdmin={true} pageTitle="Pengaturan Halaman & Section">
            <Head title="Admin | Page Settings" />

            <div className="space-y-6 text-xs">
                {/* Page Switcher Bar */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-4 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                            <LayoutTemplate className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-base font-bold text-slate-900">Page Settings & Builder Section</h2>
                            <p className="text-xs text-slate-500">
                                Ubah teks, gambar, warna background halaman dengan color picker, dan tambahkan section baru di halaman manapun.
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-1.5">
                        {pagesMeta.map((p) => (
                            <button
                                key={p.key}
                                type="button"
                                onClick={() => {
                                    setSelectedPageKey(p.key);
                                    setHeroImgFile(null);
                                    setBannerImgFile(null);
                                    setRemoveHeroImage(false);
                                }}
                                className={`px-3.5 py-2 rounded-button text-xs font-bold transition ${
                                    selectedPageKey === p.key
                                        ? 'bg-honk-blue text-white shadow-soft'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                }`}
                            >
                                {p.label}
                            </button>
                        ))}
                        <button
                            type="button"
                            onClick={() => {
                                setSelectedPageKey('testimonials');
                                setHeroImgFile(null);
                                setBannerImgFile(null);
                                setRemoveHeroImage(false);
                            }}
                            className={`inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button text-xs font-bold transition ${
                                selectedPageKey === 'testimonials'
                                    ? 'bg-honk-blue text-white shadow-soft'
                                    : 'bg-blue-50 text-honk-blue hover:bg-blue-100 border border-blue-200'
                            }`}
                        >
                            <MessageSquareQuote className="w-3.5 h-3.5" />
                            <span>Testimoni Pengguna</span>
                        </button>
                    </div>
                </div>

                {alert && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 ${
                            alert.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        {alert.type === 'success' ? (
                            <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                        ) : (
                            <AlertCircle className="w-4 h-4 flex-shrink-0" />
                        )}
                        <span>{alert.text}</span>
                    </div>
                )}

                {/* Form Editor Konten & Warna Halaman Terpilih */}
                <form onSubmit={handleSavePageConfig} className="space-y-6">
                    {selectedPageKey === 'testimonials' ? (
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                                <div className="flex items-center space-x-2.5">
                                    <MessageSquareQuote className="w-5 h-5 text-honk-blue" />
                                    <div>
                                        <h3 className="font-bold text-sm text-slate-900">
                                            Kelola Section Testimoni Pengguna
                                        </h3>
                                        <p className="text-xs text-slate-500">
                                            Ditampilkan di halaman depan (di bawah Pilihan Paket dan di atas FAQ). Foto profil, bintang 1-5, dan komentar dapat disesuaikan bebas.
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        const next = [...(currentConfig.testimonials_items || [])];
                                        next.push({
                                            name: 'Pengguna Baru',
                                            role: 'Pengembang Aplikasi',
                                            rating: 5,
                                            text: 'Layanan AI builder yang sangat cepat dan mudah digunakan.',
                                            avatar_path: '',
                                            avatar_url: null,
                                        });
                                        updateField('testimonials_items', next);
                                    }}
                                    className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white text-xs font-bold transition shadow-soft"
                                >
                                    <Plus className="w-3.5 h-3.5" />
                                    <span>Tambah Testimoni</span>
                                </button>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <ColorPicker
                                    label="Warna Background Testimoni"
                                    value={currentConfig.testimonials_bg_color || '#f4f8ff'}
                                    defaultValue="#f4f8ff"
                                    onChange={(val) => updateField('testimonials_bg_color', val)}
                                />
                                <ColorPicker
                                    label="Warna Teks Testimoni"
                                    value={currentConfig.testimonials_text_color || '#0f172a'}
                                    defaultValue="#0f172a"
                                    onChange={(val) => updateField('testimonials_text_color', val)}
                                />
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Section Testimoni</label>
                                    <input
                                        type="text"
                                        value={currentConfig.testimonials_title || ''}
                                        onChange={(e) => updateField('testimonials_title', e.target.value)}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">Subjudul Section Testimoni</label>
                                    <input
                                        type="text"
                                        value={currentConfig.testimonials_subtitle || ''}
                                        onChange={(e) => updateField('testimonials_subtitle', e.target.value)}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                {(currentConfig.testimonials_items || []).map((item, idx) => (
                                    <div key={idx} className="p-4 bg-slate-50 border border-slate-200 rounded-[14px] space-y-3">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex items-center space-x-3">
                                                {item.avatar_url ? (
                                                    <img
                                                        src={item.avatar_url}
                                                        alt={item.name || 'Avatar'}
                                                        className="w-12 h-12 rounded-full object-cover border border-slate-200"
                                                    />
                                                ) : (
                                                    <div className="w-12 h-12 rounded-full bg-blue-100 text-honk-blue font-bold flex items-center justify-center text-sm uppercase">
                                                        {(item.name || 'U').charAt(0)}
                                                    </div>
                                                )}
                                                <div className="space-y-1">
                                                    <label className="inline-flex items-center space-x-1.5 px-2.5 py-1.5 rounded-button bg-white border border-slate-300 hover:border-honk-blue text-[11px] font-bold text-slate-700 cursor-pointer transition">
                                                        <Upload className="w-3 h-3 text-honk-blue" />
                                                        <span>{uploadingAvatarIdx === idx ? 'Mengunggah...' : 'Unggah PP'}</span>
                                                        <input
                                                            type="file"
                                                            accept="image/png,image/jpeg,image/webp"
                                                            className="hidden"
                                                            onChange={(e) => handleUploadTestimonialAvatar(idx, e.target.files?.[0])}
                                                        />
                                                    </label>
                                                    {item.avatar_path && (
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                const next = [...(currentConfig.testimonials_items || [])];
                                                                next[idx] = { ...next[idx], avatar_path: '', avatar_url: null };
                                                                updateField('testimonials_items', next);
                                                            }}
                                                            className="ml-2 text-[11px] font-semibold text-rose-600 hover:underline"
                                                        >
                                                            Hapus Foto
                                                        </button>
                                                    )}
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    const next = (currentConfig.testimonials_items || []).filter((_, i) => i !== idx);
                                                    updateField('testimonials_items', next);
                                                }}
                                                className="p-1.5 rounded-button bg-white border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-200 transition"
                                                title="Hapus Testimoni"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>

                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label className="block text-[10px] font-bold uppercase text-slate-600 mb-1">Nama Pengguna</label>
                                                <input
                                                    type="text"
                                                    value={item.name || ''}
                                                    onChange={(e) => {
                                                        const next = [...(currentConfig.testimonials_items || [])];
                                                        next[idx] = { ...next[idx], name: e.target.value };
                                                        updateField('testimonials_items', next);
                                                    }}
                                                    className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-900"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-[10px] font-bold uppercase text-slate-600 mb-1">Peran / Jabatan</label>
                                                <input
                                                    type="text"
                                                    value={item.role || ''}
                                                    onChange={(e) => {
                                                        const next = [...(currentConfig.testimonials_items || [])];
                                                        next[idx] = { ...next[idx], role: e.target.value };
                                                        updateField('testimonials_items', next);
                                                    }}
                                                    className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-900"
                                                />
                                            </div>
                                        </div>

                                        <div>
                                            <label className="block text-[10px] font-bold uppercase text-slate-600 mb-1">Rating Bintang ({item.rating || 5} / 5)</label>
                                            <div className="flex items-center space-x-1">
                                                {[1, 2, 3, 4, 5].map((starVal) => (
                                                    <button
                                                        key={starVal}
                                                        type="button"
                                                        onClick={() => {
                                                            const next = [...(currentConfig.testimonials_items || [])];
                                                            next[idx] = { ...next[idx], rating: starVal };
                                                            updateField('testimonials_items', next);
                                                        }}
                                                        className="p-1 rounded hover:bg-slate-200/70 transition"
                                                    >
                                                        <Star
                                                            className={`w-4 h-4 ${
                                                                starVal <= Number(item.rating || 5)
                                                                    ? 'fill-blue-500 text-blue-500'
                                                                    : 'text-slate-300'
                                                            }`}
                                                        />
                                                    </button>
                                                ))}
                                            </div>
                                        </div>

                                        <div>
                                            <label className="block text-[10px] font-bold uppercase text-slate-600 mb-1">Teks Testimoni</label>
                                            <textarea
                                                rows="3"
                                                value={item.text || ''}
                                                onChange={(e) => {
                                                    const next = [...(currentConfig.testimonials_items || [])];
                                                    next[idx] = { ...next[idx], text: e.target.value };
                                                    updateField('testimonials_items', next);
                                                }}
                                                className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-900"
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    ) : (
                        <>
                    {/* Warna Background Utama Halaman */}
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 className="font-bold text-sm text-slate-900">Warna Latar Belakang Utama Halaman</h3>
                            <button
                                type="button"
                                onClick={handleResetPageConfig}
                                className="inline-flex items-center space-x-1 text-slate-500 hover:text-rose-600 font-semibold"
                            >
                                <RotateCcw className="w-3.5 h-3.5" />
                                <span>Reset Bawaan</span>
                            </button>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <ColorPicker
                                label="Background Utama Halaman"
                                value={currentConfig.bg_color || '#f4f8ff'}
                                defaultValue={selectedPageKey === 'login' || selectedPageKey === 'register' ? '#0b3b75' : '#f4f8ff'}
                                onChange={(val) => updateField('bg_color', val)}
                            />
                            {(selectedPageKey === 'login' || selectedPageKey === 'register') && (
                                <ColorPicker
                                    label="Background Kartu Formulir"
                                    value={currentConfig.card_bg_color || '#ffffff'}
                                    defaultValue="#ffffff"
                                    onChange={(val) => updateField('card_bg_color', val)}
                                />
                            )}
                        </div>
                    </div>

                    {/* Specific Editor for HOME */}
                    {selectedPageKey === 'home' && (
                        <>
                            {/* Hero Section Editor */}
                            <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                                <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-3">
                                    Section Hero (Beranda Atas)
                                </h3>

                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <ColorPicker
                                        label="Warna Background Hero"
                                        value={currentConfig.hero_bg_color || '#0b3b75'}
                                        defaultValue="#0b3b75"
                                        onChange={(val) => updateField('hero_bg_color', val)}
                                    />
                                    <ColorPicker
                                        label="Warna Teks Hero"
                                        value={currentConfig.hero_text_color || '#ffffff'}
                                        defaultValue="#ffffff"
                                        onChange={(val) => updateField('hero_text_color', val)}
                                    />
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Awal Hero</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_title || ''}
                                            onChange={(e) => updateField('hero_title', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Kata Highlight Hero</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_highlight || ''}
                                            onChange={(e) => updateField('hero_highlight', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Lanjutan Hero</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_title_suffix || ''}
                                            onChange={(e) => updateField('hero_title_suffix', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">Deskripsi Hero</label>
                                    <textarea
                                        rows="3"
                                        value={currentConfig.hero_subtitle || ''}
                                        onChange={(e) => updateField('hero_subtitle', e.target.value)}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Teks CTA Utama</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_cta_primary_text || ''}
                                            onChange={(e) => updateField('hero_cta_primary_text', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">URL CTA Utama</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_cta_primary_url || ''}
                                            onChange={(e) => updateField('hero_cta_primary_url', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Teks CTA Sekunder</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_cta_secondary_text || ''}
                                            onChange={(e) => updateField('hero_cta_secondary_text', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">URL CTA Sekunder</label>
                                        <input
                                            type="text"
                                            value={currentConfig.hero_cta_secondary_url || ''}
                                            onChange={(e) => updateField('hero_cta_secondary_url', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                        />
                                    </div>
                                </div>

                                <div className="p-4 bg-slate-50 border border-slate-200 rounded-[12px] space-y-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <label className="block font-bold uppercase text-slate-700">
                                            Gambar Background Hero (Banner Utama Full-Bleed)
                                        </label>
                                        {(heroImgFile || currentConfig.hero_image_path_url) && (
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setHeroImgFile(null);
                                                    setRemoveHeroImage(true);
                                                    updateField('hero_image_path_url', null);
                                                    updateField('hero_image_path', '');
                                                }}
                                                className="inline-flex items-center space-x-1 px-2.5 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 text-[11px] font-bold transition"
                                            >
                                                <X className="w-3.5 h-3.5" />
                                                <span>Hapus Gambar Background</span>
                                            </button>
                                        )}
                                    </div>
                                    <p className="text-[11px] text-slate-500">
                                        Unggah gambar latar belakang untuk section Hero (teks akan otomatis rata tengah di atas overlay gradien gelap/biru agar tetap kontras terbaca).
                                    </p>
                                    {(heroImgFile || currentConfig.hero_image_path_url) && (
                                        <img
                                            src={heroImgFile ? URL.createObjectURL(heroImgFile) : currentConfig.hero_image_path_url}
                                            alt="Hero Background Preview"
                                            className="max-h-44 w-full object-cover rounded-button border border-slate-200"
                                        />
                                    )}
                                    <input
                                        type="file"
                                        accept="image/*"
                                        onChange={(e) => {
                                            setRemoveHeroImage(false);
                                            setHeroImgFile(e.target.files?.[0] || null);
                                        }}
                                        className="w-full text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                                    />
                                </div>
                            </div>

                            {/* Features Section Editor */}
                            <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                                <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-3">
                                    Section Fitur Utama
                                </h3>
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <ColorPicker
                                        label="Background Section Fitur"
                                        value={currentConfig.features_bg_color || '#ffffff'}
                                        defaultValue="#ffffff"
                                        onChange={(val) => updateField('features_bg_color', val)}
                                    />
                                    <ColorPicker
                                        label="Warna Teks Fitur"
                                        value={currentConfig.features_text_color || '#0f172a'}
                                        defaultValue="#0f172a"
                                        onChange={(val) => updateField('features_text_color', val)}
                                    />
                                </div>
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Section Fitur</label>
                                        <input
                                            type="text"
                                            value={currentConfig.features_title || ''}
                                            onChange={(e) => updateField('features_title', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Subjudul Fitur</label>
                                        <input
                                            type="text"
                                            value={currentConfig.features_subtitle || ''}
                                            onChange={(e) => updateField('features_subtitle', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                                    {(currentConfig.features_items || []).map((item, idx) => (
                                        <div key={idx} className="p-3.5 bg-slate-50 rounded-button border border-slate-200 space-y-2">
                                            <span className="text-[10px] font-bold uppercase text-honk-blue">Kartu Fitur #{idx + 1}</span>
                                            <input
                                                type="text"
                                                value={item.title || ''}
                                                onChange={(e) => {
                                                    const next = [...(currentConfig.features_items || [])];
                                                    next[idx] = { ...next[idx], title: e.target.value };
                                                    updateField('features_items', next);
                                                }}
                                                placeholder="Judul fitur"
                                                className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-900 font-bold"
                                            />
                                            <textarea
                                                rows="2"
                                                value={item.description || ''}
                                                onChange={(e) => {
                                                    const next = [...(currentConfig.features_items || [])];
                                                    next[idx] = { ...next[idx], description: e.target.value };
                                                    updateField('features_items', next);
                                                }}
                                                placeholder="Deskripsi fitur"
                                                className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-700"
                                            />
                                            <input
                                                type="text"
                                                value={item.footer || ''}
                                                onChange={(e) => {
                                                    const next = [...(currentConfig.features_items || [])];
                                                    next[idx] = { ...next[idx], footer: e.target.value };
                                                    updateField('features_items', next);
                                                }}
                                                placeholder="Label bawah kartu"
                                                className="w-full p-2 bg-white border border-slate-300 rounded-button text-blue-600"
                                            />
                                        </div>
                                    ))}
                                </div>
                            </div>

                            {/* Pricing & FAQ Section Editor */}
                            <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                                <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-3">
                                    Section Arsitektur, Paket Harga &amp; FAQ
                                </h3>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <ColorPicker
                                        label="BG Section Arsitektur"
                                        value={currentConfig.arch_bg_color || '#0d2d59'}
                                        defaultValue="#0d2d59"
                                        onChange={(val) => updateField('arch_bg_color', val)}
                                    />
                                    <ColorPicker
                                        label="BG Section Pilihan Paket"
                                        value={currentConfig.pricing_bg_color || '#0077e6'}
                                        defaultValue="#0077e6"
                                        onChange={(val) => updateField('pricing_bg_color', val)}
                                    />
                                    <ColorPicker
                                        label="BG Section FAQ"
                                        value={currentConfig.faq_bg_color || '#ffffff'}
                                        defaultValue="#ffffff"
                                        onChange={(val) => updateField('faq_bg_color', val)}
                                    />
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Section Paket</label>
                                        <input
                                            type="text"
                                            value={currentConfig.pricing_title || ''}
                                            onChange={(e) => updateField('pricing_title', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Section FAQ</label>
                                        <input
                                            type="text"
                                            value={currentConfig.faq_title || ''}
                                            onChange={(e) => updateField('faq_title', e.target.value)}
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                </div>

                                {/* Dynamic FAQ Editor */}
                                <div className="space-y-2 pt-2">
                                    <div className="flex items-center justify-between">
                                        <span className="font-bold uppercase text-slate-700">Daftar FAQ Beranda</span>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                updateField('faq_items', [
                                                    ...(currentConfig.faq_items || []),
                                                    { question: 'Pertanyaan baru?', answer: 'Jawaban lengkap...' },
                                                ])
                                            }
                                            className="inline-flex items-center space-x-1 px-2.5 py-1 rounded bg-blue-50 text-honk-blue font-bold border border-blue-200"
                                        >
                                            <Plus className="w-3 h-3" />
                                            <span>Tambah FAQ</span>
                                        </button>
                                    </div>
                                    {(currentConfig.faq_items || []).map((faq, idx) => (
                                        <div key={idx} className="p-3 bg-slate-50 rounded-button border border-slate-200 space-y-2">
                                            <div className="flex items-center justify-between gap-2">
                                                <input
                                                    type="text"
                                                    value={faq.question || ''}
                                                    onChange={(e) => {
                                                        const next = [...(currentConfig.faq_items || [])];
                                                        next[idx] = { ...next[idx], question: e.target.value };
                                                        updateField('faq_items', next);
                                                    }}
                                                    className="flex-1 p-2 bg-white border border-slate-300 rounded-button font-bold text-slate-900"
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        const next = (currentConfig.faq_items || []).filter((_, i) => i !== idx);
                                                        updateField('faq_items', next);
                                                    }}
                                                    className="p-1.5 text-rose-600 hover:bg-rose-50 rounded"
                                                >
                                                    <Trash2 className="w-4 h-4" />
                                                </button>
                                            </div>
                                            <textarea
                                                rows="2"
                                                value={faq.answer || ''}
                                                onChange={(e) => {
                                                    const next = [...(currentConfig.faq_items || [])];
                                                    next[idx] = { ...next[idx], answer: e.target.value };
                                                    updateField('faq_items', next);
                                                }}
                                                className="w-full p-2 bg-white border border-slate-300 rounded-button text-slate-700"
                                            />
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </>
                    )}

                    {/* Editor for Login / Register / Articles / Privacy / Terms */}
                    {selectedPageKey !== 'home' && (
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-3">
                                Teks, Warna Header &amp; Gambar Halaman
                            </h3>

                            {(selectedPageKey === 'articles' || selectedPageKey === 'privacy' || selectedPageKey === 'terms') && (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <ColorPicker
                                        label="Warna Background Header"
                                        value={currentConfig.hero_bg_color || '#0b3b75'}
                                        defaultValue="#0b3b75"
                                        onChange={(val) => updateField('hero_bg_color', val)}
                                    />
                                    <ColorPicker
                                        label="Warna Teks Header"
                                        value={currentConfig.hero_text_color || '#ffffff'}
                                        defaultValue="#ffffff"
                                        onChange={(val) => updateField('hero_text_color', val)}
                                    />
                                </div>
                            )}

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {(selectedPageKey === 'login' || selectedPageKey === 'register' || selectedPageKey === 'articles') && (
                                    <div>
                                        <label className="block font-semibold uppercase text-slate-700 mb-1">
                                            Judul Halaman
                                        </label>
                                        <input
                                            type="text"
                                            value={currentConfig[selectedPageKey === 'articles' ? 'hero_title' : 'title'] || ''}
                                            onChange={(e) =>
                                                updateField(
                                                    selectedPageKey === 'articles' ? 'hero_title' : 'title',
                                                    e.target.value
                                                )
                                            }
                                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                        />
                                    </div>
                                )}

                                <div className={selectedPageKey === 'privacy' || selectedPageKey === 'terms' ? 'sm:col-span-2' : ''}>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">
                                        Subjudul / Deskripsi Singkat
                                    </label>
                                    <input
                                        type="text"
                                        value={currentConfig[selectedPageKey === 'articles' ? 'hero_subtitle' : 'subtitle'] || ''}
                                        onChange={(e) =>
                                            updateField(
                                                selectedPageKey === 'articles' ? 'hero_subtitle' : 'subtitle',
                                                e.target.value
                                            )
                                        }
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>
                            </div>

                            <div className="p-4 bg-slate-50 border border-slate-200 rounded-[12px] space-y-2">
                                <label className="block font-bold uppercase text-slate-700">
                                    Gambar Banner Halaman (Opsional)
                                </label>
                                {(bannerImgFile || heroImgFile || currentConfig.banner_image_path_url || currentConfig.hero_image_path_url) && (
                                    <img
                                        src={
                                            bannerImgFile
                                                ? URL.createObjectURL(bannerImgFile)
                                                : heroImgFile
                                                ? URL.createObjectURL(heroImgFile)
                                                : currentConfig.banner_image_path_url || currentConfig.hero_image_path_url
                                        }
                                        alt="Banner Preview"
                                        className="max-h-40 rounded-button border border-slate-200"
                                    />
                                )}
                                <input
                                    type="file"
                                    accept="image/*"
                                    onChange={(e) => {
                                        const f = e.target.files?.[0] || null;
                                        if (selectedPageKey === 'articles') setHeroImgFile(f);
                                        else setBannerImgFile(f);
                                    }}
                                    className="w-full text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                                />
                            </div>
                        </div>
                    )}
                    </>
                    )}

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={savingConfig}
                            className="inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                        >
                            <Save className="w-4 h-4" />
                            <span>
                                {savingConfig
                                    ? 'Menyimpan Perubahan...'
                                    : selectedPageKey === 'testimonials'
                                    ? 'Simpan Perubahan Testimoni'
                                    : 'Simpan Pengaturan Halaman Ini'}
                            </span>
                        </button>
                    </div>
                </form>

                {/* Urutan Section Halaman (Drag & Drop) */}
                {selectedPageKey !== 'testimonials' && (
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 className="font-bold text-base text-slate-900">
                                    Urutan Section Halaman ({pagesMeta.find((p) => p.key === activePageKey)?.label})
                                </h3>
                                <p className="text-xs text-slate-500">
                                    Seret dan lepas (drag &amp; drop) baris atau gunakan panah atas/bawah untuk mengubah urutan tampil pada halaman publik.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={handleSaveSectionOrder}
                                disabled={savingOrder}
                                className="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white text-xs font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <Save className="w-3.5 h-3.5" />
                                <span>{savingOrder ? 'Menyimpan...' : 'Simpan Urutan Section'}</span>
                            </button>
                        </div>

                        <div className="space-y-2">
                            {orderedSectionKeys.map((secKey, idx) => {
                                const isCustom = secKey.startsWith('custom_');
                                const customSec = isCustom
                                    ? pageSections.find((s) => `custom_${s.id}` === secKey)
                                    : null;
                                const label = isCustom
                                    ? customSec?.title || `Section Kustom #${secKey.replace('custom_', '')}`
                                    : BUILTIN_SECTION_LABELS[activePageKey]?.[secKey] || secKey;

                                return (
                                    <div
                                        key={secKey}
                                        draggable
                                        onDragStart={() => setDragIndex(idx)}
                                        onDragOver={(e) => e.preventDefault()}
                                        onDrop={(e) => {
                                            e.preventDefault();
                                            if (dragIndex !== null && dragIndex !== idx) {
                                                handleMoveSectionOrder(dragIndex, idx);
                                            }
                                            setDragIndex(null);
                                        }}
                                        className={`flex items-center justify-between gap-3 p-3.5 rounded-[12px] border cursor-move transition ${
                                            dragIndex === idx
                                                ? 'border-honk-blue bg-blue-50/70'
                                                : 'border-slate-200 bg-slate-50 hover:border-slate-300'
                                        }`}
                                    >
                                        <div className="flex items-center space-x-3 min-w-0">
                                            <GripVertical className="w-4 h-4 text-slate-400 flex-shrink-0" />
                                            <span className="w-6 h-6 rounded-full bg-white border border-slate-200 text-slate-700 font-mono text-[11px] font-bold flex items-center justify-center flex-shrink-0">
                                                {idx + 1}
                                            </span>
                                            <div className="min-w-0">
                                                <div className="flex items-center space-x-2">
                                                    <span className="font-bold text-slate-800 truncate">{label}</span>
                                                    <span
                                                        className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                                            isCustom
                                                                ? 'bg-emerald-50 text-emerald-700'
                                                                : 'bg-blue-50 text-honk-blue'
                                                        }`}
                                                    >
                                                        {isCustom ? 'Section Kustom' : 'Bawaan'}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div className="flex items-center space-x-1.5 flex-shrink-0">
                                            <button
                                                type="button"
                                                disabled={idx === 0}
                                                onClick={() => handleMoveSectionOrder(idx, idx - 1)}
                                                className="p-1.5 rounded-button bg-white border border-slate-200 text-slate-600 hover:text-honk-blue disabled:opacity-40"
                                                title="Pindah ke Atas"
                                            >
                                                <ArrowUp className="w-3.5 h-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                disabled={idx === orderedSectionKeys.length - 1}
                                                onClick={() => handleMoveSectionOrder(idx, idx + 1)}
                                                className="p-1.5 rounded-button bg-white border border-slate-200 text-slate-600 hover:text-honk-blue disabled:opacity-40"
                                                title="Pindah ke Bawah"
                                            >
                                                <ArrowDown className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                )}

                {/* Builder Section Kustom untuk Halaman Ini */}
                {selectedPageKey !== 'testimonials' && (
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                        <div className="flex items-center space-x-2.5">
                            <Layers className="w-5 h-5 text-honk-blue" />
                            <div>
                                <h3 className="font-bold text-base text-slate-900">
                                    Section Kustom Halaman ({pagesMeta.find((p) => p.key === activePageKey)?.label})
                                </h3>
                                <p className="text-xs text-slate-500">
                                    Tambahkan section tambahan dengan layout pilihan (Center, Gambar Kiri/Kanan, Banner, atau Grid Kartu).
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onClick={openAddSection}
                            className="inline-flex items-center space-x-1.5 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Tambah Section Baru</span>
                        </button>
                    </div>

                    {pageSections.length === 0 ? (
                        <div className="p-8 text-center text-slate-400 bg-slate-50 border border-dashed border-slate-300 rounded-[12px]">
                            Belum ada section kustom tambahan pada halaman ini.
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {pageSections.map((sec) => (
                                <div
                                    key={sec.id}
                                    className="p-4 rounded-[12px] border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 hover:border-slate-300 transition"
                                >
                                    <div className="flex items-center space-x-4 min-w-0">
                                        <div
                                            className="w-10 h-10 rounded-button border border-slate-200 flex-shrink-0 flex items-center justify-center font-mono font-bold text-xs"
                                            style={{ backgroundColor: sec.bg_color || '#ffffff', color: sec.text_color || '#0f172a' }}
                                        >
                                            #{sec.sort_order}
                                        </div>
                                        <div className="min-w-0">
                                            <div className="flex items-center space-x-2">
                                                <span className="font-bold text-sm text-slate-900 truncate">
                                                    {sec.title || 'Section Tanpa Judul'}
                                                </span>
                                                <span className="px-2 py-0.5 rounded bg-blue-50 text-honk-blue text-[10px] font-bold uppercase">
                                                    {sec.layout}
                                                </span>
                                                {sec.is_visible ? (
                                                    <span className="inline-flex items-center space-x-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">
                                                        <Eye className="w-3 h-3" />
                                                        <span>Tampil</span>
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center space-x-1 text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded">
                                                        <EyeOff className="w-3 h-3" />
                                                        <span>Tersembunyi</span>
                                                    </span>
                                                )}
                                            </div>
                                            {sec.subtitle && (
                                                <p className="text-[11px] text-slate-500 truncate mt-0.5">{sec.subtitle}</p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex items-center space-x-2 flex-shrink-0">
                                        <button
                                            type="button"
                                            onClick={() => openEditSection(sec)}
                                            className="inline-flex items-center space-x-1 px-3 py-1.5 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue font-bold"
                                        >
                                            <Edit3 className="w-3.5 h-3.5" />
                                            <span>Edit</span>
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => handleDeleteSection(sec)}
                                            className="p-2 rounded-button bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600"
                                        >
                                            <Trash2 className="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
                )}
            </div>

            {/* Modal Tambah / Edit Section Kustom */}
            <Modal
                isOpen={sectionModalOpen}
                onClose={() => setSectionModalOpen(false)}
                title={editingSection ? `Edit Section: ${editingSection.title || ''}` : 'Tambah Section Kustom Baru'}
                maxWidth="max-w-3xl"
            >
                <form onSubmit={handleSaveSection} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Halaman Target</label>
                            <select
                                value={sectionForm.page_key}
                                onChange={(e) => setSectionForm({ ...sectionForm, page_key: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            >
                                {pagesMeta.map((p) => (
                                    <option key={p.key} value={p.key}>
                                        {p.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Tipe Layout</label>
                            <select
                                value={sectionForm.layout}
                                onChange={(e) => setSectionForm({ ...sectionForm, layout: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            >
                                <option value="center">Tengah (Center Content)</option>
                                <option value="left-image">Gambar di Kiri, Konten di Kanan</option>
                                <option value="right-image">Konten di Kiri, Gambar di Kanan</option>
                                <option value="banner">Banner CTA Full-Width</option>
                                <option value="cards">Grid Kartu Fitur</option>
                            </select>
                        </div>
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Urutan Tampil</label>
                            <input
                                type="number"
                                min="0"
                                value={sectionForm.sort_order}
                                onChange={(e) => setSectionForm({ ...sectionForm, sort_order: parseInt(e.target.value) || 0 })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Judul Section</label>
                            <input
                                type="text"
                                value={sectionForm.title}
                                onChange={(e) => setSectionForm({ ...sectionForm, title: e.target.value })}
                                placeholder="Contoh: Keunggulan Layanan Kami"
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Subjudul</label>
                            <input
                                type="text"
                                value={sectionForm.subtitle}
                                onChange={(e) => setSectionForm({ ...sectionForm, subtitle: e.target.value })}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block font-semibold uppercase text-slate-700 mb-1">Isi Konten</label>
                        <RichTextEditor
                            value={sectionForm.content}
                            onChange={(html) => setSectionForm({ ...sectionForm, content: html })}
                            minHeight="180px"
                        />
                    </div>

                    {sectionForm.layout === 'cards' && (
                        <div className="p-3 bg-slate-50 border border-slate-200 rounded-button space-y-2">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-slate-700 uppercase">Daftar Kartu Grid</span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setSectionForm({
                                            ...sectionForm,
                                            cards: [...(sectionForm.cards || []), { title: 'Judul Kartu', description: 'Deskripsi...' }],
                                        })
                                    }
                                    className="px-2.5 py-1 rounded bg-blue-50 text-honk-blue font-bold"
                                >
                                    + Tambah Kartu
                                </button>
                            </div>
                            {(sectionForm.cards || []).map((c, idx) => (
                                <div key={idx} className="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                    <input
                                        type="text"
                                        value={c.title || ''}
                                        onChange={(e) => {
                                            const next = [...sectionForm.cards];
                                            next[idx] = { ...next[idx], title: e.target.value };
                                            setSectionForm({ ...sectionForm, cards: next });
                                        }}
                                        placeholder="Judul"
                                        className="sm:col-span-4 p-2 bg-white border border-slate-300 rounded-button"
                                    />
                                    <input
                                        type="text"
                                        value={c.description || ''}
                                        onChange={(e) => {
                                            const next = [...sectionForm.cards];
                                            next[idx] = { ...next[idx], description: e.target.value };
                                            setSectionForm({ ...sectionForm, cards: next });
                                        }}
                                        placeholder="Deskripsi"
                                        className="sm:col-span-7 p-2 bg-white border border-slate-300 rounded-button"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => {
                                            const next = sectionForm.cards.filter((_, i) => i !== idx);
                                            setSectionForm({ ...sectionForm, cards: next });
                                        }}
                                        className="sm:col-span-1 p-2 text-rose-600"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <ColorPicker
                            label="Warna Background Section"
                            value={sectionForm.bg_color}
                            defaultValue="#ffffff"
                            onChange={(val) => setSectionForm({ ...sectionForm, bg_color: val })}
                        />
                        <ColorPicker
                            label="Warna Teks Section"
                            value={sectionForm.text_color}
                            defaultValue="#0f172a"
                            onChange={(val) => setSectionForm({ ...sectionForm, text_color: val })}
                        />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Teks Tombol CTA</label>
                            <input
                                type="text"
                                value={sectionForm.cta_text}
                                onChange={(e) => setSectionForm({ ...sectionForm, cta_text: e.target.value })}
                                placeholder="Opsional"
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">URL Tombol CTA</label>
                            <input
                                type="text"
                                value={sectionForm.cta_url}
                                onChange={(e) => setSectionForm({ ...sectionForm, cta_url: e.target.value })}
                                placeholder="/register"
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                            />
                        </div>
                        <div>
                            <label className="block font-semibold uppercase text-slate-700 mb-1">Gambar Ilustrasi</label>
                            <input
                                type="file"
                                accept="image/*"
                                onChange={(e) => setSectionImageFile(e.target.files?.[0] || null)}
                                className="w-full text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-button file:border-0 file:text-[11px] file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                            />
                        </div>
                    </div>

                    <label className="inline-flex items-center space-x-2 cursor-pointer pt-1">
                        <input
                            type="checkbox"
                            checked={sectionForm.is_visible}
                            onChange={(e) => setSectionForm({ ...sectionForm, is_visible: e.target.checked })}
                            className="rounded border-slate-300 text-honk-blue w-4 h-4"
                        />
                        <span className="font-bold text-slate-700">Tampilkan section ini di halaman publik</span>
                    </label>

                    <div className="pt-4 flex justify-end space-x-3 border-t border-slate-200">
                        <button
                            type="button"
                            onClick={() => setSectionModalOpen(false)}
                            className="px-4 py-2 font-semibold uppercase text-slate-600"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={savingSection}
                            className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft disabled:opacity-50"
                        >
                            {savingSection ? 'Menyimpan...' : 'Simpan Section'}
                        </button>
                    </div>
                </form>
            </Modal>
        </DashboardLayout>
    );
}
