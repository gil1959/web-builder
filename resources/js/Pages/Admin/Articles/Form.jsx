import React, { useRef, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '../../../Components/DashboardLayout';
import RichTextEditor from '../../../Components/RichTextEditor';
import axios from 'axios';
import {
    ArrowLeft,
    Sparkles,
    Save,
    UploadCloud,
    X,
    Loader2,
    CheckCircle2,
    AlertCircle,
    Image as ImageIcon,
} from 'lucide-react';

export default function Form({ mode = 'create', article = null, categories: initialCategories = [] }) {
    const isEdit = mode === 'edit' && article !== null;
    const seoFileRef = useRef(null);

    const [categories, setCategories] = useState(initialCategories);
    const [customCatInput, setCustomCatInput] = useState('');

    const [title, setTitle] = useState(article?.title || '');
    const [slug, setSlug] = useState(article?.slug || '');
    const [content, setContent] = useState(article?.content || '');
    const [category, setCategory] = useState(article?.category || '');
    const [isPublished, setIsPublished] = useState(
        article ? Boolean(article.is_published) : true
    );

    const [thumbnailFile, setThumbnailFile] = useState(null);
    const [thumbnailPreview, setThumbnailPreview] = useState(article?.thumbnail_url || null);
    const [removeThumbnail, setRemoveThumbnail] = useState(false);

    const [seoImageFile, setSeoImageFile] = useState(null);
    const [seoImagePreview, setSeoImagePreview] = useState(article?.seo_image_path ? article?.seo_image_url : null);
    const [removeSeoImage, setRemoveSeoImage] = useState(false);

    // Meta Keywords tag chip state
    const [keywordsList, setKeywordsList] = useState(
        (article?.meta_keywords || '')
            .split(',')
            .map((k) => k.trim())
            .filter(Boolean)
    );
    const [keywordInput, setKeywordInput] = useState('');

    const [metaDescription, setMetaDescription] = useState(article?.meta_description || '');
    const [socialTitle, setSocialTitle] = useState(article?.social_title || '');
    const [socialDescription, setSocialDescription] = useState(article?.social_description || '');

    const [isGeneratingAi, setIsGeneratingAi] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [alert, setAlert] = useState(null);

    const addKeywordToken = (raw) => {
        const parts = raw
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        if (parts.length === 0) return;
        setKeywordsList((prev) => {
            const set = new Set(prev);
            parts.forEach((p) => set.add(p));
            return Array.from(set);
        });
    };

    const handleKeywordKeyDown = (e) => {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            if (keywordInput.trim()) {
                addKeywordToken(keywordInput);
                setKeywordInput('');
            }
        } else if (e.key === 'Backspace' && !keywordInput && keywordsList.length > 0) {
            setKeywordsList((prev) => prev.slice(0, -1));
        }
    };

    const handleGenerateAi = async () => {
        if (!title.trim()) {
            setAlert({ type: 'error', text: 'Isi Judul Artikel terlebih dahulu sebelum menggunakan Generate Konten AI.' });
            return;
        }
        setIsGeneratingAi(true);
        setAlert(null);

        try {
            const res = await axios.post('/admin/articles/generate-ai', {
                title,
                category,
                keywords: keywordsList.join(', '),
            });

            if (res.data?.status === 'success') {
                setContent(res.data.content_html || '');
                if (res.data.meta_description && !metaDescription) {
                    setMetaDescription(res.data.meta_description);
                }
                if (res.data.meta_keywords && keywordsList.length === 0) {
                    addKeywordToken(res.data.meta_keywords);
                }
                if (res.data.social_title && !socialTitle) {
                    setSocialTitle(res.data.social_title);
                }
                if (res.data.social_description && !socialDescription) {
                    setSocialDescription(res.data.social_description);
                }
                setAlert({ type: 'success', text: 'Konten artikel dan saran SEO berhasil dihasilkan oleh AI.' });
            }
        } catch (err) {
            setAlert({
                type: 'error',
                text: err.response?.data?.message || 'Gagal menghasilkan konten AI. Periksa koneksi AI di menu Koneksi AI dan Failover.',
            });
        } finally {
            setIsGeneratingAi(false);
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        setIsSubmitting(true);
        setAlert(null);

        // Pastikan keyword input yang tersisa ikut tersimpan
        const finalKeywords = [...keywordsList];
        if (keywordInput.trim()) {
            keywordInput
                .split(',')
                .map((s) => s.trim())
                .filter(Boolean)
                .forEach((k) => {
                    if (!finalKeywords.includes(k)) finalKeywords.push(k);
                });
        }

        const fd = new FormData();
        fd.append('title', title);
        fd.append('slug', slug);
        fd.append('content', content);
        fd.append('category', category);
        fd.append('is_published', isPublished ? '1' : '0');
        fd.append('meta_keywords', finalKeywords.join(', '));
        fd.append('meta_description', metaDescription);
        fd.append('social_title', socialTitle);
        fd.append('social_description', socialDescription);

        if (thumbnailFile) fd.append('thumbnail', thumbnailFile);
        if (removeThumbnail) fd.append('remove_thumbnail', '1');
        if (seoImageFile) fd.append('seo_image', seoImageFile);
        if (removeSeoImage) fd.append('remove_seo_image', '1');

        const url = isEdit ? `/admin/articles/${article.id}` : '/admin/articles';

        router.post(url, fd, {
            forceFormData: true,
            onError: (errors) => {
                const msg = Object.values(errors)[0] || 'Periksa kembali data artikel yang diisi.';
                setAlert({ type: 'error', text: msg });
            },
            onFinish: () => setIsSubmitting(false),
        });
    };

    return (
        <DashboardLayout
            activeTab="articles"
            isAdmin={true}
            pageTitle={isEdit ? 'Edit Artikel' : 'Tambah Artikel Baru'}
        >
            <Head title={`Admin | ${isEdit ? 'Edit Artikel' : 'Tambah Artikel'}`} />

            <form onSubmit={handleSubmit} className="space-y-6 text-xs">
                <div className="flex items-center justify-between">
                    <Link
                        href="/admin/articles"
                        className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold shadow-xs transition"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        <span>Kembali ke Daftar Artikel</span>
                    </Link>

                    <button
                        type="submit"
                        disabled={isSubmitting}
                        className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                    >
                        <Save className="w-4 h-4" />
                        <span>{isSubmitting ? 'Menyimpan...' : 'Simpan Artikel'}</span>
                    </button>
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

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Kolom Kiri (8 cols): Judul, Slug URL, Konten + Generate Konten AI */}
                    <div className="lg:col-span-8 space-y-5">
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Judul Artikel
                                </label>
                                <input
                                    type="text"
                                    value={title}
                                    onChange={(e) => setTitle(e.target.value)}
                                    placeholder="Masukkan judul artikel yang menarik..."
                                    required
                                    className="w-full p-3 bg-slate-50 border border-slate-300 rounded-button text-sm font-bold text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>

                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    SLUG URL
                                </label>
                                <input
                                    type="text"
                                    value={slug}
                                    onChange={(e) => setSlug(e.target.value)}
                                    placeholder="opsional-jika-kosong-otomatis-dari-judul"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button font-mono text-slate-900 focus:bg-white focus:border-honk-blue"
                                />
                            </div>

                            <div className="space-y-2">
                                <div className="flex items-center justify-between">
                                    <label className="block font-bold uppercase tracking-wider text-slate-700">
                                        Konten
                                    </label>
                                    <button
                                        type="button"
                                        onClick={handleGenerateAi}
                                        disabled={isGeneratingAi}
                                        className="inline-flex items-center space-x-1.5 px-3.5 py-1.5 rounded-button bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold transition disabled:opacity-50"
                                    >
                                        {isGeneratingAi ? (
                                            <Loader2 className="w-3.5 h-3.5 animate-spin" />
                                        ) : (
                                            <Sparkles className="w-3.5 h-3.5" />
                                        )}
                                        <span>{isGeneratingAi ? 'Menghasilkan...' : 'Generate Konten AI'}</span>
                                    </button>
                                </div>

                                <RichTextEditor
                                    value={content}
                                    onChange={(html) => setContent(html)}
                                    placeholder="Tulis konten artikel lengkap di sini..."
                                    minHeight="380px"
                                />
                            </div>
                        </div>
                    </div>

                    {/* Kolom Kanan (4 cols): Publikasi, Kategori, Thumbnail, SEO Image, SEO & Social Meta */}
                    <div className="lg:col-span-4 space-y-5">
                        {/* Publikasi */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft space-y-4">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-2.5">
                                Publikasi
                            </h3>

                            <label className="flex items-center space-x-2.5 cursor-pointer p-2.5 bg-slate-50 rounded-button border border-slate-200">
                                <input
                                    type="checkbox"
                                    checked={isPublished}
                                    onChange={(e) => setIsPublished(e.target.checked)}
                                    className="rounded border-slate-300 text-honk-blue w-4 h-4"
                                />
                                <span className="font-bold text-slate-800">Publish Langsung</span>
                            </label>

                            <button
                                type="submit"
                                disabled={isSubmitting}
                                className="w-full py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                {isSubmitting ? 'Menyimpan...' : 'Simpan Artikel'}
                            </button>
                        </div>

                        {/* Kategori */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft space-y-3">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-2.5">
                                Kategori
                            </h3>

                            <select
                                value={category}
                                onChange={(e) => setCategory(e.target.value)}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            >
                                <option value="">Pilih Kategori...</option>
                                {categories.map((cat) => (
                                    <option key={cat} value={cat}>
                                        {cat}
                                    </option>
                                ))}
                            </select>

                            <div className="flex items-center space-x-1.5">
                                <input
                                    type="text"
                                    value={customCatInput}
                                    onChange={(e) => setCustomCatInput(e.target.value)}
                                    placeholder="Tambah kategori baru..."
                                    className="flex-1 p-2 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                                <button
                                    type="button"
                                    onClick={() => {
                                        const val = customCatInput.trim();
                                        if (!val) return;
                                        if (!categories.includes(val)) {
                                            setCategories((prev) => [...prev, val]);
                                        }
                                        setCategory(val);
                                        setCustomCatInput('');
                                    }}
                                    className="px-3 py-2 rounded-button bg-slate-100 hover:bg-slate-200 font-bold text-slate-700"
                                >
                                    Pakai
                                </button>
                            </div>
                        </div>

                        {/* Gambar Sampul (Thumbnail) */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft space-y-3">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-2.5">
                                Gambar Sampul (Thumbnail)
                            </h3>

                            {thumbnailPreview && (
                                <div className="relative rounded-button overflow-hidden border border-slate-200">
                                    <img src={thumbnailPreview} alt="Thumbnail" className="w-full h-36 object-cover" />
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setThumbnailFile(null);
                                            setThumbnailPreview(null);
                                            setRemoveThumbnail(true);
                                        }}
                                        className="absolute top-2 right-2 p-1 rounded-full bg-rose-600 text-white shadow"
                                    >
                                        <X className="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            )}

                            <input
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) => {
                                    const file = e.target.files?.[0];
                                    if (file) {
                                        setThumbnailFile(file);
                                        setThumbnailPreview(URL.createObjectURL(file));
                                        setRemoveThumbnail(false);
                                    }
                                }}
                                className="w-full text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-button file:border-0 file:text-[11px] file:font-bold file:bg-slate-100 file:text-slate-700 cursor-pointer"
                            />
                        </div>

                        {/* SEO Image (Resized into 1180x600px) */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft space-y-3">
                            <h3 className="font-bold text-sm text-slate-900 border-b border-slate-100 pb-2.5">
                                SEO Image
                            </h3>

                            <input
                                ref={seoFileRef}
                                type="file"
                                accept=".png,.jpg,.jpeg"
                                onChange={(e) => {
                                    const file = e.target.files?.[0];
                                    if (file) {
                                        setSeoImageFile(file);
                                        setSeoImagePreview(URL.createObjectURL(file));
                                        setRemoveSeoImage(false);
                                    }
                                }}
                                className="hidden"
                            />

                            {seoImagePreview ? (
                                <div className="relative rounded-button overflow-hidden border border-slate-200">
                                    <img src={seoImagePreview} alt="SEO Preview" className="w-full h-36 object-cover" />
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSeoImageFile(null);
                                            setSeoImagePreview(null);
                                            setRemoveSeoImage(true);
                                        }}
                                        className="absolute top-2 right-2 p-1 rounded-full bg-rose-600 text-white shadow"
                                    >
                                        <X className="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => seoFileRef.current?.click()}
                                    className="w-full py-8 px-4 border-2 border-dashed border-slate-300 rounded-[12px] hover:border-honk-blue hover:bg-blue-50/40 transition flex flex-col items-center justify-center text-center space-y-2"
                                >
                                    <UploadCloud className="w-7 h-7 text-honk-blue" />
                                    <span className="font-bold text-slate-700">Klik untuk upload gambar</span>
                                </button>
                            )}

                            <p className="text-[11px] text-slate-400">
                                Supported Files: .png, .jpg, .jpeg. Image will be resized into 1180x600px
                            </p>
                        </div>

                        {/* Meta Keywords, Meta Description, Social Title, Social Description */}
                        <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft space-y-4">
                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Meta Keywords
                                </label>
                                <p className="text-[10px] text-slate-400 mb-1.5">
                                    Separate multiple keywords by , (comma) or enter key
                                </p>
                                <div className="p-2 bg-slate-50 border border-slate-300 rounded-button flex flex-wrap gap-1.5 focus-within:bg-white focus-within:border-honk-blue">
                                    {keywordsList.map((kw, idx) => (
                                        <span
                                            key={idx}
                                            className="inline-flex items-center space-x-1 px-2 py-0.5 rounded bg-honk-blue text-white font-semibold text-[11px]"
                                        >
                                            <span>{kw}</span>
                                            <button
                                                type="button"
                                                onClick={() => setKeywordsList((prev) => prev.filter((_, i) => i !== idx))}
                                                className="hover:text-yellow-300"
                                            >
                                                <X className="w-3 h-3" />
                                            </button>
                                        </span>
                                    ))}
                                    <input
                                        type="text"
                                        value={keywordInput}
                                        onChange={(e) => setKeywordInput(e.target.value)}
                                        onKeyDown={handleKeywordKeyDown}
                                        placeholder="Ketik keyword..."
                                        className="flex-1 min-w-[110px] bg-transparent text-slate-900 focus:outline-none text-xs"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Meta Description
                                </label>
                                <textarea
                                    rows="3"
                                    value={metaDescription}
                                    onChange={(e) => setMetaDescription(e.target.value)}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>

                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Social Title
                                </label>
                                <input
                                    type="text"
                                    value={socialTitle}
                                    onChange={(e) => setSocialTitle(e.target.value)}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>

                            <div>
                                <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Social Description
                                </label>
                                <textarea
                                    rows="3"
                                    value={socialDescription}
                                    onChange={(e) => setSocialDescription(e.target.value)}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={isSubmitting}
                                className="w-full py-3 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                {isSubmitting ? 'Menyimpan...' : 'Submit'}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </DashboardLayout>
    );
}
