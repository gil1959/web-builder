import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import RichTextEditor from '../../Components/RichTextEditor';
import Modal from '../../Components/Modal';
import axios from 'axios';
import {
    PanelTop,
    Save,
    Eye,
    CheckCircle2,
    AlertCircle,
    Loader2,
    Image as ImageIcon,
    Trash2,
    Clock,
    Monitor,
    Smartphone,
    Link2,
    X,
} from 'lucide-react';

function formatDatetimeLocal(val) {
    if (!val) return '';
    try {
        const d = new Date(val);
        if (Number.isNaN(d.getTime())) return '';
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    } catch (e) {
        return '';
    }
}

export default function PopupWidget({ popup: initialPopup = {} }) {
    const [form, setForm] = useState({
        is_enabled: Boolean(initialPopup.is_enabled),
        name: initialPopup.name || 'Default Popup',
        title: initialPopup.title || '',
        body_format: initialPopup.body_format || 'html',
        body_html: initialPopup.body_html || '',
        body_text: initialPopup.body_text || '',
        primary_button_text: initialPopup.primary_button_text || '',
        primary_button_link: initialPopup.primary_button_link || '',
        secondary_button_text: initialPopup.secondary_button_text || '',
        secondary_button_link: initialPopup.secondary_button_link || '',
        include_paths_text: Array.isArray(initialPopup.include_paths)
            ? initialPopup.include_paths.join('\n')
            : '/',
        exclude_paths_text: Array.isArray(initialPopup.exclude_paths)
            ? initialPopup.exclude_paths.join('\n')
            : '',
        show_on_mobile: initialPopup.show_on_mobile ?? true,
        show_on_desktop: initialPopup.show_on_desktop ?? true,
        delay_seconds: initialPopup.delay_seconds ?? 2,
        frequency: initialPopup.frequency || 'once_per_day',
        start_at: formatDatetimeLocal(initialPopup.start_at),
        end_at: formatDatetimeLocal(initialPopup.end_at),
        image_url: initialPopup.image_url || null,
    });

    const [imageFile, setImageFile] = useState(null);
    const [removeImage, setRemoveImage] = useState(false);
    const [saving, setSaving] = useState(false);
    const [alert, setAlert] = useState(null);
    const [previewOpen, setPreviewOpen] = useState(false);

    const handleSave = async (e) => {
        e.preventDefault();
        setSaving(true);
        setAlert(null);

        try {
            const fd = new FormData();
            fd.append('is_enabled', form.is_enabled ? '1' : '0');
            fd.append('name', form.name);
            fd.append('title', form.title || '');
            fd.append('body_format', form.body_format);
            fd.append('body_html', form.body_html || '');
            fd.append('body_text', form.body_text || '');
            fd.append('primary_button_text', form.primary_button_text || '');
            fd.append('primary_button_link', form.primary_button_link || '');
            fd.append('secondary_button_text', form.secondary_button_text || '');
            fd.append('secondary_button_link', form.secondary_button_link || '');
            fd.append('include_paths_text', form.include_paths_text || '');
            fd.append('exclude_paths_text', form.exclude_paths_text || '');
            fd.append('show_on_mobile', form.show_on_mobile ? '1' : '0');
            fd.append('show_on_desktop', form.show_on_desktop ? '1' : '0');
            fd.append('delay_seconds', String(form.delay_seconds ?? 0));
            fd.append('frequency', form.frequency);
            if (form.start_at) fd.append('start_at', form.start_at);
            if (form.end_at) fd.append('end_at', form.end_at);
            if (removeImage) fd.append('remove_image', '1');
            if (imageFile) fd.append('image', imageFile);

            const res = await axios.post('/admin/popups', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });

            if (res.data?.status === 'success') {
                setForm((prev) => ({
                    ...prev,
                    image_url: res.data.popup?.image_url || null,
                }));
                setImageFile(null);
                setRemoveImage(false);
                setAlert({ type: 'success', text: res.data.message });
                router.reload({ only: ['site_settings'] });
            }
        } catch (err) {
            setAlert({
                type: 'error',
                text: err.response?.data?.message || 'Gagal menyimpan pengaturan Pop-Up.',
            });
        } finally {
            setSaving(false);
        }
    };

    const previewImgSrc = removeImage
        ? null
        : imageFile
        ? URL.createObjectURL(imageFile)
        : form.image_url;

    return (
        <DashboardLayout activeTab="popups" isAdmin={true} pageTitle="Kelola Pop-Up Promosi & Pengumuman">
            <Head title="Admin | Kelola Pop-Up" />

            <form onSubmit={handleSave} className="space-y-6 text-xs">
                {/* Header & Status Toggle */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 sm:p-6 shadow-soft flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center flex-shrink-0">
                            <PanelTop className="w-5 h-5" />
                        </div>
                        <div>
                            <h2 className="text-base font-bold text-slate-900">Manajemen Pop-Up Website</h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Atur modal pop-up otomatis untuk pengumuman, promo paket, atau informasi penting berdasarkan halaman target &amp; jadwal.
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <label className="inline-flex items-center space-x-2.5 px-3.5 py-2 rounded-button bg-slate-50 border border-slate-200 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={form.is_enabled}
                                onChange={(e) => setForm({ ...form, is_enabled: e.target.checked })}
                                className="rounded border-slate-300 text-honk-blue w-4 h-4"
                            />
                            <span className="font-bold text-slate-800">
                                {form.is_enabled ? 'Pop-Up Aktif' : 'Pop-Up Nonaktif'}
                            </span>
                        </label>

                        <button
                            type="button"
                            onClick={() => setPreviewOpen(true)}
                            className="inline-flex items-center space-x-1.5 px-4 py-2 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue border border-blue-200 font-bold transition"
                        >
                            <Eye className="w-4 h-4" />
                            <span>Pratinjau Pop-Up</span>
                        </button>
                    </div>
                </div>

                {alert && (
                    <div
                        className={`p-4 rounded-[12px] font-semibold border flex items-center space-x-2 ${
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

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Kolom Kiri: Konten & Tombol */}
                    <div className="lg:col-span-7 bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nama Internal Pop-Up
                                </label>
                                <input
                                    type="text"
                                    value={form.name}
                                    onChange={(e) => setForm({ ...form, name: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>
                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Judul Pop-Up (Tampil ke User)
                                </label>
                                <input
                                    type="text"
                                    value={form.title}
                                    onChange={(e) => setForm({ ...form, title: e.target.value })}
                                    placeholder="Contoh: Promo Spesial Akhir Bulan!"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-semibold"
                                />
                            </div>
                        </div>

                        {/* Format Konten Switcher */}
                        <div className="space-y-3">
                            <div className="flex items-center justify-between">
                                <label className="font-bold uppercase tracking-wider text-slate-700">
                                    Isi Pesan Pop-Up
                                </label>
                                <div className="inline-flex rounded-button bg-slate-100 p-0.5 border border-slate-200">
                                    <button
                                        type="button"
                                        onClick={() => setForm({ ...form, body_format: 'html' })}
                                        className={`px-3 py-1 rounded text-[11px] font-bold transition ${
                                            form.body_format === 'html'
                                                ? 'bg-honk-blue text-white shadow-xs'
                                                : 'text-slate-600'
                                        }`}
                                    >
                                        Rich Editor HTML
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setForm({ ...form, body_format: 'text' })}
                                        className={`px-3 py-1 rounded text-[11px] font-bold transition ${
                                            form.body_format === 'text'
                                                ? 'bg-honk-blue text-white shadow-xs'
                                                : 'text-slate-600'
                                        }`}
                                    >
                                        Teks Biasa
                                    </button>
                                </div>
                            </div>

                            {form.body_format === 'html' ? (
                                <RichTextEditor
                                    value={form.body_html}
                                    onChange={(html) => setForm({ ...form, body_html: html })}
                                    minHeight="200px"
                                />
                            ) : (
                                <textarea
                                    rows="6"
                                    value={form.body_text}
                                    onChange={(e) => setForm({ ...form, body_text: e.target.value })}
                                    placeholder="Tuliskan isi pesan teks biasa..."
                                    className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            )}
                        </div>

                        {/* Upload Gambar Banner */}
                        <div className="p-4 rounded-[12px] bg-slate-50 border border-slate-200 space-y-3">
                            <div className="flex items-center justify-between">
                                <label className="font-bold uppercase tracking-wider text-slate-700 flex items-center space-x-1.5">
                                    <ImageIcon className="w-4 h-4 text-honk-blue" />
                                    <span>Gambar Banner Pop-Up (Opsional)</span>
                                </label>
                                {previewImgSrc && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setImageFile(null);
                                            setRemoveImage(true);
                                        }}
                                        className="inline-flex items-center space-x-1 text-rose-600 hover:underline font-bold text-[11px]"
                                    >
                                        <Trash2 className="w-3.5 h-3.5" />
                                        <span>Hapus Gambar</span>
                                    </button>
                                )}
                            </div>
                            {previewImgSrc && (
                                <img
                                    src={previewImgSrc}
                                    alt="Preview Pop-Up"
                                    className="w-full max-h-48 object-cover rounded-button border border-slate-200"
                                />
                            )}
                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                onChange={(e) => {
                                    setImageFile(e.target.files?.[0] || null);
                                    setRemoveImage(false);
                                }}
                                className="w-full text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-button file:border-0 file:text-xs file:font-bold file:bg-honk-blue file:text-white cursor-pointer"
                            />
                        </div>

                        {/* Tombol Aksi */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                            <div className="space-y-3">
                                <h4 className="font-bold text-slate-800 uppercase text-[11px] flex items-center space-x-1.5">
                                    <Link2 className="w-3.5 h-3.5 text-honk-blue" />
                                    <span>Tombol Utama (Biru)</span>
                                </h4>
                                <input
                                    type="text"
                                    value={form.primary_button_text}
                                    onChange={(e) => setForm({ ...form, primary_button_text: e.target.value })}
                                    placeholder="Teks Tombol (mis: Lihat Paket)"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                                <input
                                    type="text"
                                    value={form.primary_button_link}
                                    onChange={(e) => setForm({ ...form, primary_button_link: e.target.value })}
                                    placeholder="URL Tujuan (mis: /register atau /billing)"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>

                            <div className="space-y-3">
                                <h4 className="font-bold text-slate-800 uppercase text-[11px] flex items-center space-x-1.5">
                                    <Link2 className="w-3.5 h-3.5 text-slate-400" />
                                    <span>Tombol Sekunder (Opsional)</span>
                                </h4>
                                <input
                                    type="text"
                                    value={form.secondary_button_text}
                                    onChange={(e) => setForm({ ...form, secondary_button_text: e.target.value })}
                                    placeholder="Teks Tombol (mis: Pelajari Artikel)"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                                <input
                                    type="text"
                                    value={form.secondary_button_link}
                                    onChange={(e) => setForm({ ...form, secondary_button_link: e.target.value })}
                                    placeholder="URL Tujuan (mis: /artikel)"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>
                        </div>
                    </div>

                    {/* Kolom Kanan: Penargetan Path, Perangkat, Frekuensi, Jadwal */}
                    <div className="lg:col-span-5 space-y-6">
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-3">
                                Target Halaman (URL Path Rules)
                            </h3>

                            <div>
                                <label className="block font-semibold uppercase text-slate-700 mb-1">
                                    Include Paths (1 pola per baris, kosongkan = semua halaman)
                                </label>
                                <textarea
                                    rows="3"
                                    value={form.include_paths_text}
                                    onChange={(e) => setForm({ ...form, include_paths_text: e.target.value })}
                                    placeholder={"/\n/artikel/*\n/billing"}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>

                            <div>
                                <label className="block font-semibold uppercase text-slate-700 mb-1">
                                    Exclude Paths (Kecualikan halaman tertentu)
                                </label>
                                <textarea
                                    rows="3"
                                    value={form.exclude_paths_text}
                                    onChange={(e) => setForm({ ...form, exclude_paths_text: e.target.value })}
                                    placeholder={"/login\n/register\n/admin/*"}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                />
                            </div>
                        </div>

                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-3 flex items-center space-x-2">
                                <Clock className="w-4 h-4 text-honk-blue" />
                                <span>Perilaku &amp; Jadwal Tayang</span>
                            </h3>

                            <div className="grid grid-cols-2 gap-3">
                                <label className="flex items-center space-x-2 p-2.5 rounded-button bg-slate-50 border border-slate-200 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={form.show_on_desktop}
                                        onChange={(e) => setForm({ ...form, show_on_desktop: e.target.checked })}
                                        className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                    />
                                    <Monitor className="w-3.5 h-3.5 text-slate-600" />
                                    <span className="font-bold text-slate-700">Desktop</span>
                                </label>
                                <label className="flex items-center space-x-2 p-2.5 rounded-button bg-slate-50 border border-slate-200 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        checked={form.show_on_mobile}
                                        onChange={(e) => setForm({ ...form, show_on_mobile: e.target.checked })}
                                        className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                    />
                                    <Smartphone className="w-3.5 h-3.5 text-slate-600" />
                                    <span className="font-bold text-slate-700">Mobile</span>
                                </label>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">
                                        Delay Tampil (Detik)
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        max="120"
                                        value={form.delay_seconds}
                                        onChange={(e) => setForm({ ...form, delay_seconds: parseInt(e.target.value, 10) || 0 })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">
                                        Frekuensi Tayang
                                    </label>
                                    <select
                                        value={form.frequency}
                                        onChange={(e) => setForm({ ...form, frequency: e.target.value })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    >
                                        <option value="once_per_day">1x Per Hari (Rekomendasi)</option>
                                        <option value="once_per_session">1x Per Sesi Browser</option>
                                        <option value="always">Setiap Halaman Dimuat</option>
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">
                                        Mulai Tayang (Opsional)
                                    </label>
                                    <input
                                        type="datetime-local"
                                        value={form.start_at}
                                        onChange={(e) => setForm({ ...form, start_at: e.target.value })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>
                                <div>
                                    <label className="block font-semibold uppercase text-slate-700 mb-1">
                                        Berakhir (Opsional)
                                    </label>
                                    <input
                                        type="datetime-local"
                                        value={form.end_at}
                                        onChange={(e) => setForm({ ...form, end_at: e.target.value })}
                                        className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                    />
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={saving}
                                className="w-full py-3 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition flex items-center justify-center space-x-2 disabled:opacity-50"
                            >
                                {saving ? <Loader2 className="w-4 h-4 animate-spin" /> : <Save className="w-4 h-4" />}
                                <span>{saving ? 'Menyimpan...' : 'Simpan Pengaturan Pop-Up'}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            {/* Live Preview Modal */}
            <Modal
                isOpen={previewOpen}
                onClose={() => setPreviewOpen(false)}
                title="Pratinjau Tampilan Pop-Up"
                maxWidth="max-w-lg"
            >
                <div className="relative rounded-[16px] bg-white border border-slate-200 overflow-hidden shadow-lg">
                    {previewImgSrc && (
                        <img
                            src={previewImgSrc}
                            alt="Popup preview"
                            className="w-full h-44 object-cover border-b border-slate-100"
                        />
                    )}
                    <div className="p-5 space-y-3">
                        {form.title && <h4 className="text-lg font-extrabold text-slate-900">{form.title}</h4>}
                        {form.body_format === 'text' ? (
                            <p className="text-sm text-slate-600 whitespace-pre-line">{form.body_text}</p>
                        ) : (
                            <div
                                className="rich-content text-sm text-slate-700"
                                dangerouslySetInnerHTML={{ __html: form.body_html }}
                            />
                        )}
                        {(form.primary_button_text || form.secondary_button_text) && (
                            <div className="pt-2 flex flex-wrap gap-2.5">
                                {form.primary_button_text && (
                                    <span className="inline-flex items-center px-4 py-2 rounded-button bg-honk-blue text-white font-bold text-xs uppercase">
                                        {form.primary_button_text}
                                    </span>
                                )}
                                {form.secondary_button_text && (
                                    <span className="inline-flex items-center px-4 py-2 rounded-button border border-slate-300 text-slate-700 font-bold text-xs">
                                        {form.secondary_button_text}
                                    </span>
                                )}
                            </div>
                        )}
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
