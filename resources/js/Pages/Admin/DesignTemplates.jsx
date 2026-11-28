import React, { useState, useRef } from 'react';
import { Head } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import Modal from '../../Components/Modal';
import axios from 'axios';
import {
    Palette,
    Plus,
    Edit2,
    Trash2,
    Power,
    FileText,
    Image as ImageIcon,
    Video,
    Film,
    CheckCircle2,
    AlertCircle,
    Loader2,
    Eye,
    UploadCloud,
    FolderKanban,
    FileUp,
    Sparkles,
    Check,
    Code,
    Sliders,
    Layers,
    Copy,
} from 'lucide-react';

const isVideoUrl = (url = '') => {
    if (!url || typeof url !== 'string') return false;
    return /\.(mp4|webm|mov)(\?.*)?$/i.test(url) || url.startsWith('data:video/') || (url.startsWith('blob:') && url.includes('video'));
};

const isGifUrl = (url = '') => {
    if (!url || typeof url !== 'string') return false;
    return /\.gif(\?.*)?$/i.test(url) || url.startsWith('data:image/gif');
};

const DESIGN_PRESETS = [
    {
        title: 'SaaS Modern Dark',
        snippet: `# Desain Sistem: SaaS Modern Dark
- Skema Warna:
  * Latar Belakang: #0b0f19 (Slate 950 / Dark Onyx)
  * Kartu / Permukaan: #131b2e (Slate 900) dengan border 1px #1e293b
  * Warna Utama (Aksen): #008fff (Honk Blue) & #38bdf8 (Sky 400)
  * Teks: Putih bersih #ffffff (heading), Abu lembut #94a3b8 (body)
- Tipografi: Plus Jakarta Sans, font-bold untuk heading, tracking-tight.
- Radius & Sudut: Sudut membulat 16px (rounded-2xl) untuk kartu, 10px (rounded-xl) untuk tombol.
- Komponen Wajib:
  1. Navbar transparan dengan efek blur (backdrop-blur-md) dan border-b halus.
  2. Hero section dengan badge aksen bercahaya (glow pill).
  3. Kartu metrik dengan border gradient hover.
  4. Tabel / Grid dengan baris bergaris halus dan badge status dinamis.`,
    },
    {
        title: 'Clean E-Commerce Emerald',
        snippet: `# Desain Sistem: Clean E-Commerce Emerald
- Skema Warna:
  * Latar Belakang: #f8fafc (Slate 50)
  * Permukaan Kartu: #ffffff murni dengan shadow halus (shadow-sm hover:shadow-md)
  * Warna Utama: #059669 (Emerald 600) untuk aksi beli & badge diskon
  * Aksen Sekunder: #d97706 (Amber 500) untuk rating bintang & promosi
  * Teks Utama: #0f172a (Slate 900), teks pendukung #64748b (Slate 500)
- Tipografi: Inter atau Plus Jakarta Sans, teks harga dengan tabular figures font-mono.
- Komponen Wajib:
  1. Header pencarian responsif dengan ikon keranjang belanja terapung.
  2. Filter multi-kategori dengan tombol kapsul (pill buttons).
  3. Grid produk 4-kolom dengan gambar rasio 1:1, badge stok, dan tombol tambah ke keranjang instan.
  4. Footer informatif lengkap dengan jaminan keamanan transaksi.`,
    },
    {
        title: 'Minimalist Monochrome',
        snippet: `# Desain Sistem: Minimalist Monochrome
- Skema Warna:
  * Latar Belakang: #ffffff (Light) / #121212 (Dark)
  * Palet: Hitam murni #000000, Putih #ffffff, Abu netral (#262626, #e5e5e5)
  * Aksen: Aksen tunggal monokromatik kontras tinggi tanpa gradien mencolok.
- Tipografi: Geist Sans atau Inter, visual hierarki tajam dengan kontras font-black dan font-normal.
- Sudut: Sudut tegas 6px - 8px, border tipis 1px padat.
- Komponen Wajib:
  1. Tata letak grid editorial terstruktur rapi.
  2. Navigasi teks minimalis tanpa background tebal.
  3. Formulir input dengan garis bawah atau border netral tipis.`,
    },
];

export default function DesignTemplates({ templates: initialTemplates = [] }) {
    const [templates, setTemplates] = useState(initialTemplates);
    const [editingTemplate, setEditingTemplate] = useState(null);
    const [isAddModalOpen, setIsAddModalOpen] = useState(false);
    const [viewingDesignMd, setViewingDesignMd] = useState(null);
    const [templateToDelete, setTemplateToDelete] = useState(null);

    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const [alertMsg, setAlertMsg] = useState(null);

    // Form Add States
    const [name, setName] = useState('');
    const [category, setCategory] = useState('umum');
    const [description, setDescription] = useState('');
    const [designMd, setDesignMd] = useState('');
    const [tailwindV4, setTailwindV4] = useState('');
    const [cssVariables, setCssVariables] = useState('');
    const [designTokens, setDesignTokens] = useState('');
    const [specTabAdd, setSpecTabAdd] = useState('design_md'); // 'design_md' | 'tailwind_v4' | 'css_variables' | 'design_tokens'
    const [mediaFile, setMediaFile] = useState(null);
    const [mediaPreview, setMediaPreview] = useState(null);
    const [mediaIsVideo, setMediaIsVideo] = useState(false);
    const [activeTabAdd, setActiveTabAdd] = useState('write'); // 'write' | 'preview'

    // Form Edit States
    const [editName, setEditName] = useState('');
    const [editCategory, setEditCategory] = useState('umum');
    const [editDescription, setEditDescription] = useState('');
    const [editDesignMd, setEditDesignMd] = useState('');
    const [editTailwindV4, setEditTailwindV4] = useState('');
    const [editCssVariables, setEditCssVariables] = useState('');
    const [editDesignTokens, setEditDesignTokens] = useState('');
    const [specTabEdit, setSpecTabEdit] = useState('design_md'); // 'design_md' | 'tailwind_v4' | 'css_variables' | 'design_tokens'
    const [editMediaFile, setEditMediaFile] = useState(null);
    const [editMediaPreview, setEditMediaPreview] = useState(null);
    const [editMediaIsVideo, setEditMediaIsVideo] = useState(false);
    const [activeTabEdit, setActiveTabEdit] = useState('write'); // 'write' | 'preview'

    const addFileInputRef = useRef(null);
    const editFileInputRef = useRef(null);

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    // Penanganan unggahan media pratinjau (Foto, GIF, atau Video MP4/WebM)
    const handleMediaChange = (e, isEdit = false) => {
        const file = e.target.files[0];
        if (!file) return;

        const isVid = file.type.startsWith('video/') || /\.(mp4|webm|mov)$/i.test(file.name);
        const objectUrl = URL.createObjectURL(file);

        if (isEdit) {
            setEditMediaFile(file);
            setEditMediaPreview(objectUrl);
            setEditMediaIsVideo(isVid);
        } else {
            setMediaFile(file);
            setMediaPreview(objectUrl);
            setMediaIsVideo(isVid);
        }
    };

    // Penanganan unggahan berkas spesifikasi (.md, .css, .json, .txt)
    const handleSpecFileUpload = (e, targetField, isEdit = false) => {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (event) => {
            const content = event.target.result;
            if (isEdit) {
                if (targetField === 'design_md') setEditDesignMd(content);
                if (targetField === 'tailwind_v4') setEditTailwindV4(content);
                if (targetField === 'css_variables') setEditCssVariables(content);
                if (targetField === 'design_tokens') setEditDesignTokens(content);
            } else {
                if (targetField === 'design_md') setDesignMd(content);
                if (targetField === 'tailwind_v4') setTailwindV4(content);
                if (targetField === 'css_variables') setCssVariables(content);
                if (targetField === 'design_tokens') setDesignTokens(content);
            }
            setAlertMsg({
                type: 'success',
                text: `Berkas "${file.name}" berhasil dimuat ke editor (${content.length} karakter).`,
            });
        };
        reader.onerror = () => {
            setAlertMsg({ type: 'error', text: `Gagal membaca berkas ${file.name}.` });
        };
        reader.readAsText(file);
    };

    const handleToggle = async (template) => {
        try {
            const res = await axios.post(`/admin/design-templates/${template.id}/toggle`, {}, {
                headers: { 'X-CSRF-TOKEN': getCsrfToken() },
            });
            if (res.data?.status === 'success') {
                setTemplates((prev) =>
                    prev.map((t) => (t.id === template.id ? { ...t, is_active: res.data.is_active } : t))
                );
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlertMsg({ type: 'error', text: 'Gagal mengubah status aktif template.' });
        }
    };

    const handleCreateTemplate = async (e) => {
        e.preventDefault();
        setIsSaving(true);
        setAlertMsg(null);

        const formData = new FormData();
        formData.append('name', name);
        formData.append('category', category);
        formData.append('description', description);
        formData.append('design_md', designMd);
        formData.append('tailwind_v4', tailwindV4 || '');
        formData.append('css_variables', cssVariables || '');
        formData.append('design_tokens', designTokens || '');
        if (mediaFile) {
            formData.append('screenshot', mediaFile);
        }

        try {
            const res = await axios.post('/admin/design-templates', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.data?.status === 'success') {
                setTemplates((prev) => [res.data.template, ...prev]);
                setIsAddModalOpen(false);
                setName('');
                setCategory('umum');
                setDescription('');
                setDesignMd('');
                setTailwindV4('');
                setCssVariables('');
                setDesignTokens('');
                setSpecTabAdd('design_md');
                setMediaFile(null);
                setMediaPreview(null);
                setMediaIsVideo(false);
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menyimpan template desain baru.';
            setAlertMsg({ type: 'error', text: msg });
        } finally {
            setIsSaving(false);
        }
    };

    const openEditModal = (template) => {
        setEditingTemplate(template);
        setEditName(template.name);
        setEditCategory(template.category);
        setEditDescription(template.description || '');
        setEditDesignMd(template.design_md || '');
        setEditTailwindV4(template.tailwind_v4 || '');
        setEditCssVariables(template.css_variables || '');
        setEditDesignTokens(template.design_tokens || '');
        setSpecTabEdit('design_md');
        setEditMediaFile(null);
        setEditMediaPreview(template.screenshot_path);
        setEditMediaIsVideo(isVideoUrl(template.screenshot_path));
        setActiveTabEdit('write');
    };

    const handleUpdateTemplate = async (e) => {
        e.preventDefault();
        if (!editingTemplate) return;
        setIsSaving(true);
        setAlertMsg(null);

        const formData = new FormData();
        formData.append('name', editName);
        formData.append('category', editCategory);
        formData.append('description', editDescription);
        formData.append('design_md', editDesignMd);
        formData.append('tailwind_v4', editTailwindV4 || '');
        formData.append('css_variables', editCssVariables || '');
        formData.append('design_tokens', editDesignTokens || '');
        if (editMediaFile) {
            formData.append('screenshot', editMediaFile);
        }

        try {
            const res = await axios.post(`/admin/design-templates/${editingTemplate.id}`, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            if (res.data?.status === 'success') {
                setTemplates((prev) =>
                    prev.map((t) => (t.id === editingTemplate.id ? res.data.template : t))
                );
                setEditingTemplate(null);
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal memperbarui template desain.';
            setAlertMsg({ type: 'error', text: msg });
        } finally {
            setIsSaving(false);
        }
    };

    const handleDeleteTemplate = async () => {
        if (!templateToDelete) return;
        setIsDeleting(true);

        try {
            const res = await axios.delete(`/admin/design-templates/${templateToDelete.id}`, {
                headers: { 'X-CSRF-TOKEN': getCsrfToken() },
            });

            if (res.data?.status === 'success') {
                setTemplates((prev) => prev.filter((t) => t.id !== templateToDelete.id));
                setTemplateToDelete(null);
                setAlertMsg({ type: 'success', text: res.data.message });
            }
        } catch (err) {
            setAlertMsg({ type: 'error', text: 'Gagal menghapus template desain.' });
        } finally {
            setIsDeleting(false);
        }
    };

    const getCategoryBadge = (cat) => {
        switch (cat) {
            case 'e-commerce':
                return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            case 'dashboard':
                return 'bg-blue-50 text-honk-blue border-blue-200';
            case 'portal':
                return 'bg-rose-50 text-rose-700 border-rose-200';
            case 'landing-page':
                return 'bg-purple-50 text-purple-700 border-purple-200';
            default:
                return 'bg-slate-100 text-slate-700 border-slate-200';
        }
    };

    return (
        <DashboardLayout activeTab="design-templates" isAdmin={true} pageTitle="Kelola Template Desain">
            <Head title="Admin | Kelola Template Desain" />

            <div className="space-y-6">
                {/* Header Information Card */}
                <div className="p-6 rounded-[16px] bg-white border border-slate-200/90 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center shadow-soft">
                            <Palette className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-lg font-bold text-slate-900 tracking-tight">
                                Manajemen Template Desain Web
                            </h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Unggah pratinjau desain (Foto, GIF animasi, atau Video) serta spesifikasi <code>Design.md</code>. Ketika pengguna memilih template ini, kecerdasan AI akan merekayasa aplikasi mengikuti 100% aturan desain tersebut.
                            </p>
                        </div>
                    </div>

                    <button
                        onClick={() => {
                            setIsAddModalOpen(true);
                            setActiveTabAdd('write');
                        }}
                        className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft flex-shrink-0"
                    >
                        <Plus className="w-4 h-4" />
                        <span>Tambah Template Baru</span>
                    </button>
                </div>

                {alertMsg && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border flex items-center space-x-2 shadow-soft ${
                            alertMsg.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        {alertMsg.type === 'success' ? (
                            <CheckCircle2 className="w-4 h-4 flex-shrink-0" />
                        ) : (
                            <AlertCircle className="w-4 h-4 flex-shrink-0" />
                        )}
                        <span>{alertMsg.text}</span>
                    </div>
                )}

                {/* Grid Template Desain */}
                {templates.length === 0 ? (
                    <div className="p-12 text-center rounded-[16px] bg-white border border-slate-200/90 shadow-soft space-y-3">
                        <div className="w-12 h-12 rounded-button bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                            <FolderKanban className="w-6 h-6 text-honk-blue" />
                        </div>
                        <h3 className="font-bold text-base text-slate-900">Belum Ada Template Desain</h3>
                        <p className="text-xs text-slate-500 max-w-sm mx-auto">
                            Tambahkan template desain pertama Anda dengan spesifikasi Design.md serta pratinjau visual (foto/gif/video) agar pengguna memiliki pilihan estetika saat membangun aplikasi.
                        </p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        {templates.map((tpl) => {
                            const isVideo = isVideoUrl(tpl.screenshot_path);
                            const isGif = isGifUrl(tpl.screenshot_path);

                            return (
                                <div
                                    key={tpl.id}
                                    className="bg-white border border-slate-200/90 rounded-[16px] overflow-hidden shadow-soft hover:shadow-elevated hover:border-honk-blue/40 transition flex flex-col justify-between group"
                                >
                                    <div>
                                        {/* Preview Media Area (Foto / GIF / Video) */}
                                        <div className="h-48 bg-slate-900 relative overflow-hidden flex items-center justify-center">
                                            {tpl.screenshot_path ? (
                                                isVideo ? (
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
                                                <div className="flex flex-col items-center space-y-1.5 text-slate-400">
                                                    <ImageIcon className="w-8 h-8 stroke-1" />
                                                    <span className="text-[11px] font-semibold">Media Pratinjau Belum Diunggah</span>
                                                </div>
                                            )}

                                            {/* Badges Overlay */}
                                            <div className="absolute top-3 left-3 flex items-center space-x-1.5">
                                                <span
                                                    className={`text-[10px] font-bold uppercase px-2.5 py-1 rounded-button border shadow-sm ${getCategoryBadge(
                                                        tpl.category
                                                    )}`}
                                                >
                                                    {tpl.category}
                                                </span>

                                                {tpl.screenshot_path && (
                                                    <span className="text-[9px] font-bold uppercase px-2 py-0.5 rounded-full bg-slate-900/80 text-white backdrop-blur-xs border border-white/20 flex items-center space-x-1 shadow-sm">
                                                        {isVideo ? (
                                                            <>
                                                                <Video className="w-3 h-3 text-sky-400" />
                                                                <span>Video</span>
                                                            </>
                                                        ) : isGif ? (
                                                            <>
                                                                <Film className="w-3 h-3 text-amber-400" />
                                                                <span>GIF</span>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <ImageIcon className="w-3 h-3 text-emerald-400" />
                                                                <span>Foto</span>
                                                            </>
                                                        )}
                                                    </span>
                                                )}
                                            </div>

                                            <div className="absolute top-3 right-3">
                                                <button
                                                    onClick={() => handleToggle(tpl)}
                                                    className={`p-1.5 rounded-button shadow-sm transition flex items-center space-x-1 text-[11px] font-bold ${
                                                        tpl.is_active
                                                            ? 'bg-emerald-500 text-white hover:bg-emerald-600'
                                                            : 'bg-slate-700/80 text-slate-200 hover:bg-slate-700 backdrop-blur-xs'
                                                    }`}
                                                    title={tpl.is_active ? 'Klik untuk Nonaktifkan' : 'Klik untuk Aktifkan'}
                                                >
                                                    <Power className="w-3.5 h-3.5" />
                                                    <span className="px-1">{tpl.is_active ? 'Aktif' : 'Nonaktif'}</span>
                                                </button>
                                            </div>
                                        </div>

                                        {/* Deskripsi & Judul */}
                                        <div className="p-5 space-y-3">
                                            <div>
                                                <h3 className="font-extrabold text-base text-slate-900 tracking-tight">
                                                    {tpl.name}
                                                </h3>
                                                <p className="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                                                    {tpl.description || 'Tidak ada deskripsi singkat.'}
                                                </p>
                                            </div>

                                            <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                                                <span>Oleh: {tpl.creator?.name || 'Admin'}</span>
                                                <button
                                                    onClick={() => setViewingDesignMd(tpl)}
                                                    className="text-honk-blue font-bold hover:underline flex items-center space-x-1"
                                                >
                                                    <FileText className="w-3.5 h-3.5" />
                                                    <span>Lihat Design.md</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    {/* Tombol Aksi Bawah */}
                                    <div className="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2">
                                        <button
                                            onClick={() => openEditModal(tpl)}
                                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-white text-slate-700 hover:text-slate-900 border border-slate-200 hover:bg-slate-100 text-xs font-bold transition shadow-sm"
                                        >
                                            <Edit2 className="w-3.5 h-3.5" />
                                            <span>Sunting</span>
                                        </button>

                                        <button
                                            onClick={() => setTemplateToDelete(tpl)}
                                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 text-xs font-bold transition shadow-sm"
                                        >
                                            <Trash2 className="w-3.5 h-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* Modal Tambah Template Desain */}
            <Modal
                isOpen={isAddModalOpen}
                onClose={() => setIsAddModalOpen(false)}
                title="Tambah Template Desain Baru"
                maxWidth="max-w-3xl"
            >
                <form onSubmit={handleCreateTemplate} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Template
                            </label>
                            <input
                                type="text"
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                placeholder="Contoh: Modern SaaS Dashboard Dark"
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Kategori Desain
                            </label>
                            <select
                                value={category}
                                onChange={(e) => setCategory(e.target.value)}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            >
                                <option value="umum">Umum</option>
                                <option value="e-commerce">E-Commerce & Retail</option>
                                <option value="dashboard">SaaS & Dashboard</option>
                                <option value="portal">Portal Berita & Media</option>
                                <option value="landing-page">Landing Page & Portofolio</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Deskripsi Singkat
                        </label>
                        <input
                            type="text"
                            value={description}
                            onChange={(e) => setDescription(e.target.value)}
                            placeholder="Deskripsi singkat estetika, nuansa warna, dan tujuan penggunaan template"
                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>

                    {/* Media Upload Area (Foto, GIF, Video MP4/WebM) */}
                    <div className="bg-slate-50 p-3.5 rounded-[12px] border border-slate-200 space-y-2">
                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                            Pratinjau Visual (Foto, GIF Animasi, atau Video MP4/WebM)
                        </label>
                        <p className="text-[11px] text-slate-500">
                            Unggah tangkapan layar screenshot (PNG/JPG/WebP), animasi GIF bergerak, atau cuplikan video singkat (MP4/WebM, maks 50MB) yang merepresentasikan desain template.
                        </p>

                        <div className="flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
                            <label className="cursor-pointer inline-flex items-center space-x-2 px-3.5 py-2 bg-white hover:bg-blue-50 hover:text-honk-blue hover:border-honk-blue border border-slate-300 rounded-button text-slate-700 font-semibold transition shadow-xs">
                                <UploadCloud className="w-4 h-4 text-honk-blue" />
                                <span>Pilih Berkas Media...</span>
                                <input
                                    type="file"
                                    accept="image/*,video/mp4,video/webm"
                                    onChange={(e) => handleMediaChange(e, false)}
                                    className="hidden"
                                />
                            </label>

                            {mediaFile && (
                                <span className="text-[11px] text-slate-600 font-mono truncate max-w-xs">
                                    {mediaFile.name} ({(mediaFile.size / 1024 / 1024).toFixed(2)} MB)
                                </span>
                            )}
                        </div>

                        {mediaPreview && (
                            <div className="mt-2 relative w-full max-w-xs h-36 bg-slate-900 rounded-[10px] overflow-hidden border border-slate-300 shadow-sm flex items-center justify-center">
                                {mediaIsVideo ? (
                                    <video
                                        src={mediaPreview}
                                        autoPlay
                                        loop
                                        muted
                                        playsInline
                                        controls
                                        className="w-full h-full object-cover"
                                    />
                                ) : (
                                    <img
                                        src={mediaPreview}
                                        alt="Preview"
                                        className="w-full h-full object-cover"
                                    />
                                )}
                                <div className="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-black/70 text-white text-[10px] font-bold backdrop-blur-xs">
                                    {mediaIsVideo ? 'Pratinjau Video' : 'Pratinjau Gambar'}
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Area 4 Tab Spesifikasi Desain (DESIGN.md Wajib, Lainnya Opsional) */}
                    <div className="space-y-3 pt-2">
                        {/* Bilah Tab Utama */}
                        <div className="flex items-center space-x-1.5 border-b border-slate-200 bg-slate-100/70 p-1.5 rounded-[12px]">
                            <button
                                type="button"
                                onClick={() => setSpecTabAdd('design_md')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabAdd === 'design_md'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <FileText className="w-3.5 h-3.5" />
                                <span>DESIGN.md</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-100 text-rose-700 tracking-wider">
                                    Wajib
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setSpecTabAdd('tailwind_v4')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabAdd === 'tailwind_v4'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <Code className="w-3.5 h-3.5" />
                                <span>Tailwind v4</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-slate-200 text-slate-600">
                                    Opsional
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setSpecTabAdd('css_variables')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabAdd === 'css_variables'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <Sliders className="w-3.5 h-3.5" />
                                <span>CSS Variables</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-slate-200 text-slate-600">
                                    Opsional
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setSpecTabAdd('design_tokens')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabAdd === 'design_tokens'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <Layers className="w-3.5 h-3.5" />
                                <span>Design Tokens</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-slate-200 text-slate-600">
                                    Opsional
                                </span>
                            </button>
                        </div>

                        {/* Konten Tab DESIGN.md (Wajib) */}
                        {specTabAdd === 'design_md' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Spesifikasi DESIGN.md <span className="text-rose-600">*</span>
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Aturan desain yang wajib dipatuhi AI: palet warna, tipografi, komponen, layout.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <input
                                            type="file"
                                            ref={addFileInputRef}
                                            accept=".md,.txt,.markdown"
                                            onChange={(e) => handleSpecFileUpload(e, 'design_md', false)}
                                            className="hidden"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => addFileInputRef.current?.click()}
                                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold transition"
                                        >
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah Berkas .md</span>
                                        </button>
                                    </div>
                                </div>

                                {/* Preset Chips */}
                                <div className="flex flex-wrap items-center gap-1.5 pt-1">
                                    <span className="text-[11px] text-slate-400 flex items-center space-x-1">
                                        <Sparkles className="w-3 h-3 text-amber-500" />
                                        <span>Template Cepat:</span>
                                    </span>
                                    {DESIGN_PRESETS.map((p) => (
                                        <button
                                            key={p.title}
                                            type="button"
                                            onClick={() => setDesignMd(p.snippet)}
                                            className="px-2 py-0.5 rounded bg-slate-100 hover:bg-blue-50 hover:text-honk-blue text-slate-600 border border-slate-200 text-[10px] font-semibold transition"
                                        >
                                            + {p.title}
                                        </button>
                                    ))}
                                </div>

                                <div className="flex items-center border-b border-slate-200 pt-1">
                                    <button
                                        type="button"
                                        onClick={() => setActiveTabAdd('write')}
                                        className={`px-3 py-1.5 text-xs font-bold border-b-2 transition ${
                                            activeTabAdd === 'write'
                                                ? 'border-honk-blue text-honk-blue'
                                                : 'border-transparent text-slate-500 hover:text-slate-800'
                                        }`}
                                    >
                                        Tulis / Edit Markdown
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setActiveTabAdd('preview')}
                                        className={`px-3 py-1.5 text-xs font-bold border-b-2 transition ${
                                            activeTabAdd === 'preview'
                                                ? 'border-honk-blue text-honk-blue'
                                                : 'border-transparent text-slate-500 hover:text-slate-800'
                                        }`}
                                    >
                                        Pratinjau Teks
                                    </button>
                                </div>

                                {activeTabAdd === 'write' ? (
                                    <textarea
                                        rows={8}
                                        value={designMd}
                                        onChange={(e) => setDesignMd(e.target.value)}
                                        placeholder={`# Desain Sistem: Nama Template\n- Warna Utama: #008fff, #1e293b\n- Tipografi: Plus Jakarta Sans\n- Layout: Navbar sticky, Hero gradient, Grid 4 kolom`}
                                        required
                                        className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                ) : (
                                    <div className="p-4 bg-slate-900 text-slate-200 rounded-[10px] font-mono whitespace-pre-wrap leading-relaxed max-h-52 overflow-y-auto border border-slate-800 text-[11px]">
                                        {designMd || 'Belum ada konten DESIGN.md yang diketik atau diunggah.'}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* Konten Tab Tailwind v4 (Opsional) */}
                        {specTabAdd === 'tailwind_v4' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Konfigurasi Tailwind v4 (Opsional)
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Direktif @theme Tailwind v4, custom utility, atau token theme CSS.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <label className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold cursor-pointer transition">
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah .css / .txt</span>
                                            <input
                                                type="file"
                                                accept=".css,.txt,.js"
                                                onChange={(e) => handleSpecFileUpload(e, 'tailwind_v4', false)}
                                                className="hidden"
                                            />
                                        </label>
                                    </div>
                                </div>

                                <textarea
                                    rows={8}
                                    value={tailwindV4}
                                    onChange={(e) => setTailwindV4(e.target.value)}
                                    placeholder={`@theme {\n  --color-primary: #008fff;\n  --color-brand: #38bdf8;\n  --font-display: 'Plus Jakarta Sans', sans-serif;\n  --radius-card: 1rem;\n}`}
                                    className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        )}

                        {/* Konten Tab CSS Variables (Opsional) */}
                        {specTabAdd === 'css_variables' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            CSS Variables :root (Opsional)
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Variabel CSS murni (:root) untuk background, warna teks, border, dan shadow.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <label className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold cursor-pointer transition">
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah .css / .scss</span>
                                            <input
                                                type="file"
                                                accept=".css,.scss,.txt"
                                                onChange={(e) => handleSpecFileUpload(e, 'css_variables', false)}
                                                className="hidden"
                                            />
                                        </label>
                                    </div>
                                </div>

                                <textarea
                                    rows={8}
                                    value={cssVariables}
                                    onChange={(e) => setCssVariables(e.target.value)}
                                    placeholder={`--bg: #0b0f19;\n--primary: #008fff;\n--surface: #131b2e;\n--text-main: #ffffff;\n--text-muted: #94a3b8;\n--border: #1e293b;`}
                                    className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        )}

                        {/* Konten Tab Design Tokens (Opsional) */}
                        {specTabAdd === 'design_tokens' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Design Tokens JSON (Opsional)
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Format Token Desain W3C JSON / Style Dictionary untuk warna dan skala ukuran.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <label className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold cursor-pointer transition">
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah .json / .txt</span>
                                            <input
                                                type="file"
                                                accept=".json,.txt,.js"
                                                onChange={(e) => handleSpecFileUpload(e, 'design_tokens', false)}
                                                className="hidden"
                                            />
                                        </label>
                                    </div>
                                </div>

                                <textarea
                                    rows={8}
                                    value={designTokens}
                                    onChange={(e) => setDesignTokens(e.target.value)}
                                    placeholder={`{\n  "colors": {\n    "primary": "#008fff",\n    "background": "#0b0f19"\n  }\n}`}
                                    className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        )}
                    </div>

                    <div className="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button
                            type="button"
                            onClick={() => setIsAddModalOpen(false)}
                            className="px-4 py-2 text-xs font-bold uppercase text-slate-600 hover:text-slate-900 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={isSaving}
                            className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold text-xs uppercase tracking-wider hover:bg-blue-600 transition shadow-soft flex items-center space-x-2 disabled:opacity-50"
                        >
                            {isSaving ? (
                                <>
                                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                    <span>Menyimpan...</span>
                                </>
                            ) : (
                                <span>Simpan Template</span>
                            )}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal Sunting Template Desain */}
            <Modal
                isOpen={!!editingTemplate}
                onClose={() => setEditingTemplate(null)}
                title={`Sunting Template: ${editingTemplate?.name}`}
                maxWidth="max-w-3xl"
            >
                <form onSubmit={handleUpdateTemplate} className="space-y-4 text-xs">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Template
                            </label>
                            <input
                                type="text"
                                value={editName}
                                onChange={(e) => setEditName(e.target.value)}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Kategori Desain
                            </label>
                            <select
                                value={editCategory}
                                onChange={(e) => setEditCategory(e.target.value)}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            >
                                <option value="umum">Umum</option>
                                <option value="e-commerce">E-Commerce & Retail</option>
                                <option value="dashboard">SaaS & Dashboard</option>
                                <option value="portal">Portal Berita & Media</option>
                                <option value="landing-page">Landing Page & Portofolio</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Deskripsi Singkat
                        </label>
                        <input
                            type="text"
                            value={editDescription}
                            onChange={(e) => setEditDescription(e.target.value)}
                            className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                        />
                    </div>

                    {/* Media Edit Area */}
                    <div className="bg-slate-50 p-3.5 rounded-[12px] border border-slate-200 space-y-2">
                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                            Ganti Pratinjau Visual (Foto, GIF, atau Video)
                        </label>
                        <div className="flex flex-col sm:flex-row sm:items-center gap-3">
                            <label className="cursor-pointer inline-flex items-center space-x-2 px-3.5 py-2 bg-white hover:bg-blue-50 hover:text-honk-blue hover:border-honk-blue border border-slate-300 rounded-button text-slate-700 font-semibold transition shadow-xs">
                                <UploadCloud className="w-4 h-4 text-honk-blue" />
                                <span>Pilih Berkas Baru...</span>
                                <input
                                    type="file"
                                    accept="image/*,video/mp4,video/webm"
                                    onChange={(e) => handleMediaChange(e, true)}
                                    className="hidden"
                                />
                            </label>

                            {editMediaFile && (
                                <span className="text-[11px] text-slate-600 font-mono truncate max-w-xs">
                                    {editMediaFile.name} ({(editMediaFile.size / 1024 / 1024).toFixed(2)} MB)
                                </span>
                            )}
                        </div>

                        {editMediaPreview && (
                            <div className="mt-2 relative w-full max-w-xs h-36 bg-slate-900 rounded-[10px] overflow-hidden border border-slate-300 shadow-sm flex items-center justify-center">
                                {editMediaIsVideo ? (
                                    <video
                                        src={editMediaPreview}
                                        autoPlay
                                        loop
                                        muted
                                        playsInline
                                        controls
                                        className="w-full h-full object-cover"
                                    />
                                ) : (
                                    <img
                                        src={editMediaPreview}
                                        alt="Preview"
                                        className="w-full h-full object-cover"
                                    />
                                )}
                                <div className="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-black/70 text-white text-[10px] font-bold backdrop-blur-xs">
                                    {editMediaIsVideo ? 'Pratinjau Video' : 'Pratinjau Gambar'}
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Area 4 Tab Spesifikasi Desain Edit (DESIGN.md Wajib, Lainnya Opsional) */}
                    <div className="space-y-3 pt-2">
                        {/* Bilah Tab Utama */}
                        <div className="flex items-center space-x-1.5 border-b border-slate-200 bg-slate-100/70 p-1.5 rounded-[12px]">
                            <button
                                type="button"
                                onClick={() => setSpecTabEdit('design_md')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabEdit === 'design_md'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <FileText className="w-3.5 h-3.5" />
                                <span>DESIGN.md</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-rose-100 text-rose-700 tracking-wider">
                                    Wajib
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setSpecTabEdit('tailwind_v4')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabEdit === 'tailwind_v4'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <Code className="w-3.5 h-3.5" />
                                <span>Tailwind v4</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-slate-200 text-slate-600">
                                    Opsional
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setSpecTabEdit('css_variables')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabEdit === 'css_variables'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <Sliders className="w-3.5 h-3.5" />
                                <span>CSS Variables</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-slate-200 text-slate-600">
                                    Opsional
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setSpecTabEdit('design_tokens')}
                                className={`px-3 py-1.5 rounded-button text-xs font-bold transition flex items-center space-x-2 ${
                                    specTabEdit === 'design_tokens'
                                        ? 'bg-white text-honk-blue shadow-soft border border-slate-200'
                                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/50'
                                }`}
                            >
                                <Layers className="w-3.5 h-3.5" />
                                <span>Design Tokens</span>
                                <span className="px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase bg-slate-200 text-slate-600">
                                    Opsional
                                </span>
                            </button>
                        </div>

                        {/* Konten Tab DESIGN.md (Wajib) */}
                        {specTabEdit === 'design_md' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Spesifikasi DESIGN.md <span className="text-rose-600">*</span>
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Aturan desain yang wajib dipatuhi AI: palet warna, tipografi, komponen, layout.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <input
                                            type="file"
                                            ref={editFileInputRef}
                                            accept=".md,.txt,.markdown"
                                            onChange={(e) => handleSpecFileUpload(e, 'design_md', true)}
                                            className="hidden"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => editFileInputRef.current?.click()}
                                            className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold transition"
                                        >
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah Berkas .md</span>
                                        </button>
                                    </div>
                                </div>

                                <div className="flex items-center border-b border-slate-200 pt-1">
                                    <button
                                        type="button"
                                        onClick={() => setActiveTabEdit('write')}
                                        className={`px-3 py-1.5 text-xs font-bold border-b-2 transition ${
                                            activeTabEdit === 'write'
                                                ? 'border-honk-blue text-honk-blue'
                                                : 'border-transparent text-slate-500 hover:text-slate-800'
                                        }`}
                                    >
                                        Tulis / Edit Markdown
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setActiveTabEdit('preview')}
                                        className={`px-3 py-1.5 text-xs font-bold border-b-2 transition ${
                                            activeTabEdit === 'preview'
                                                ? 'border-honk-blue text-honk-blue'
                                                : 'border-transparent text-slate-500 hover:text-slate-800'
                                        }`}
                                    >
                                        Pratinjau Teks
                                    </button>
                                </div>

                                {activeTabEdit === 'write' ? (
                                    <textarea
                                        rows={8}
                                        value={editDesignMd}
                                        onChange={(e) => setEditDesignMd(e.target.value)}
                                        required
                                        className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                    />
                                ) : (
                                    <div className="p-4 bg-slate-900 text-slate-200 rounded-[10px] font-mono whitespace-pre-wrap leading-relaxed max-h-52 overflow-y-auto border border-slate-800 text-[11px]">
                                        {editDesignMd || 'Belum ada konten DESIGN.md.'}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* Konten Tab Tailwind v4 (Opsional) */}
                        {specTabEdit === 'tailwind_v4' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Konfigurasi Tailwind v4 (Opsional)
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Direktif @theme Tailwind v4, custom utility, atau token theme CSS.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <label className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold cursor-pointer transition">
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah .css / .txt</span>
                                            <input
                                                type="file"
                                                accept=".css,.txt,.js"
                                                onChange={(e) => handleSpecFileUpload(e, 'tailwind_v4', true)}
                                                className="hidden"
                                            />
                                        </label>
                                    </div>
                                </div>

                                <textarea
                                    rows={8}
                                    value={editTailwindV4}
                                    onChange={(e) => setEditTailwindV4(e.target.value)}
                                    placeholder={`@theme {\n  --color-primary: #008fff;\n  --color-brand: #38bdf8;\n  --font-display: 'Plus Jakarta Sans', sans-serif;\n  --radius-card: 1rem;\n}`}
                                    className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        )}

                        {/* Konten Tab CSS Variables (Opsional) */}
                        {specTabEdit === 'css_variables' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            CSS Variables :root (Opsional)
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Variabel CSS murni (:root) untuk background, warna teks, border, dan shadow.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <label className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold cursor-pointer transition">
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah .css / .scss</span>
                                            <input
                                                type="file"
                                                accept=".css,.scss,.txt"
                                                onChange={(e) => handleSpecFileUpload(e, 'css_variables', true)}
                                                className="hidden"
                                            />
                                        </label>
                                    </div>
                                </div>

                                <textarea
                                    rows={8}
                                    value={editCssVariables}
                                    onChange={(e) => setEditCssVariables(e.target.value)}
                                    placeholder={`--bg: #0b0f19;\n--primary: #008fff;\n--surface: #131b2e;\n--text-main: #ffffff;\n--text-muted: #94a3b8;\n--border: #1e293b;`}
                                    className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        )}

                        {/* Konten Tab Design Tokens (Opsional) */}
                        {specTabEdit === 'design_tokens' && (
                            <div className="space-y-2">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <label className="block font-bold uppercase tracking-wider text-slate-700">
                                            Design Tokens JSON (Opsional)
                                        </label>
                                        <span className="text-[11px] text-slate-500">
                                            Format Token Desain W3C JSON / Style Dictionary untuk warna dan skala ukuran.
                                        </span>
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <label className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-semibold cursor-pointer transition">
                                            <FileUp className="w-3.5 h-3.5 text-honk-blue" />
                                            <span>Unggah .json / .txt</span>
                                            <input
                                                type="file"
                                                accept=".json,.txt,.js"
                                                onChange={(e) => handleSpecFileUpload(e, 'design_tokens', true)}
                                                className="hidden"
                                            />
                                        </label>
                                    </div>
                                </div>

                                <textarea
                                    rows={8}
                                    value={editDesignTokens}
                                    onChange={(e) => setEditDesignTokens(e.target.value)}
                                    placeholder={`{\n  "colors": {\n    "primary": "#008fff",\n    "background": "#0b0f19"\n  }\n}`}
                                    className="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        )}
                    </div>

                    <div className="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button
                            type="button"
                            onClick={() => setEditingTemplate(null)}
                            className="px-4 py-2 text-xs font-bold uppercase text-slate-600 hover:text-slate-900 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={isSaving}
                            className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold text-xs uppercase tracking-wider hover:bg-blue-600 transition shadow-soft flex items-center space-x-2 disabled:opacity-50"
                        >
                            {isSaving ? (
                                <>
                                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                    <span>Menyimpan...</span>
                                </>
                            ) : (
                                <span>Simpan Perubahan</span>
                            )}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal Pratinjau Spesifikasi Design.md & Tokens */}
            <Modal
                isOpen={!!viewingDesignMd}
                onClose={() => setViewingDesignMd(null)}
                title={`Spesifikasi Desain: ${viewingDesignMd?.name}`}
                maxWidth="max-w-3xl"
            >
                <div className="space-y-4 text-xs">
                    <div className="space-y-2">
                        <h4 className="font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-1.5">
                            <FileText className="w-4 h-4 text-honk-blue" />
                            <span>DESIGN.md (Spesifikasi Utama)</span>
                        </h4>
                        <div className="p-3 bg-slate-900 text-slate-200 rounded-[10px] font-mono whitespace-pre-wrap leading-relaxed max-h-56 overflow-y-auto border border-slate-800 text-[11px]">
                            {viewingDesignMd?.design_md || 'Tidak ada konten DESIGN.md'}
                        </div>
                    </div>

                    {viewingDesignMd?.tailwind_v4 && (
                        <div className="space-y-2">
                            <h4 className="font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-1.5">
                                <Code className="w-4 h-4 text-emerald-600" />
                                <span>Tailwind v4 Configuration</span>
                            </h4>
                            <div className="p-3 bg-slate-900 text-emerald-300 rounded-[10px] font-mono whitespace-pre-wrap leading-relaxed max-h-40 overflow-y-auto border border-slate-800 text-[11px]">
                                {viewingDesignMd.tailwind_v4}
                            </div>
                        </div>
                    )}

                    {viewingDesignMd?.css_variables && (
                        <div className="space-y-2">
                            <h4 className="font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-1.5">
                                <Sliders className="w-4 h-4 text-amber-500" />
                                <span>CSS Variables (:root)</span>
                            </h4>
                            <div className="p-3 bg-slate-900 text-amber-300 rounded-[10px] font-mono whitespace-pre-wrap leading-relaxed max-h-40 overflow-y-auto border border-slate-800 text-[11px]">
                                {viewingDesignMd.css_variables}
                            </div>
                        </div>
                    )}

                    {viewingDesignMd?.design_tokens && (
                        <div className="space-y-2">
                            <h4 className="font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-1.5">
                                <Layers className="w-4 h-4 text-purple-400" />
                                <span>Design Tokens (JSON)</span>
                            </h4>
                            <div className="p-3 bg-slate-900 text-purple-300 rounded-[10px] font-mono whitespace-pre-wrap leading-relaxed max-h-40 overflow-y-auto border border-slate-800 text-[11px]">
                                {viewingDesignMd.design_tokens}
                            </div>
                        </div>
                    )}

                    <div className="flex justify-end pt-2 border-t border-slate-100">
                        <button
                            onClick={() => setViewingDesignMd(null)}
                            className="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-button transition"
                        >
                            Tutup Pratinjau
                        </button>
                    </div>
                </div>
            </Modal>

            {/* Modal Konfirmasi Hapus */}
            <Modal
                isOpen={!!templateToDelete}
                onClose={() => setTemplateToDelete(null)}
                title="Hapus Template Desain"
            >
                <div className="space-y-4 text-xs">
                    <p className="text-slate-700 leading-relaxed">
                        Apakah Anda yakin ingin menghapus template desain <strong>{templateToDelete?.name}</strong>? Pengguna tidak akan dapat memilih template ini lagi saat pembuatan proyek baru.
                    </p>
                    <div className="pt-3 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button
                            type="button"
                            onClick={() => setTemplateToDelete(null)}
                            className="px-4 py-2 font-bold uppercase text-slate-600 hover:text-slate-900 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={handleDeleteTemplate}
                            disabled={isDeleting}
                            className="px-5 py-2.5 rounded-button bg-rose-600 text-white font-bold text-xs uppercase tracking-wider hover:bg-rose-700 transition shadow-soft disabled:opacity-50"
                        >
                            {isDeleting ? 'Menghapus...' : 'Ya, Hapus'}
                        </button>
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
