import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '../../../Components/DashboardLayout';
import RichTextEditor from '../../../Components/RichTextEditor';
import { ArrowLeft, Save, ExternalLink } from 'lucide-react';

export default function Edit({ page }) {
    const [title, setTitle] = useState(page.title || '');
    const [content, setContent] = useState(page.content || '');
    const [metaDescription, setMetaDescription] = useState(page.meta_description || '');
    const [isActive, setIsActive] = useState(Boolean(page.is_active));
    const [isSaving, setIsSaving] = useState(false);

    const publicUrl =
        page.slug === 'privacy-policy'
            ? '/kebijakan-privasi'
            : page.slug === 'terms-conditions'
            ? '/syarat-ketentuan'
            : '/';

    const handleSubmit = (e) => {
        e.preventDefault();
        setIsSaving(true);
        router.post(
            `/admin/pages/${page.id}`,
            {
                title,
                content,
                meta_description: metaDescription,
                is_active: isActive,
            },
            {
                onFinish: () => setIsSaving(false),
            }
        );
    };

    return (
        <DashboardLayout activeTab="pages" isAdmin={true} pageTitle={`Edit Halaman: ${page.title}`}>
            <Head title={`Admin | Edit ${page.title}`} />

            <form onSubmit={handleSubmit} className="space-y-6 text-xs">
                <div className="flex items-center justify-between">
                    <Link
                        href="/admin/pages"
                        className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold"
                    >
                        <ArrowLeft className="w-4 h-4" />
                        <span>Kembali</span>
                    </Link>

                    <div className="flex items-center space-x-3">
                        <a
                            href={publicUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-white border border-slate-200 text-slate-700 hover:text-honk-blue font-bold"
                        >
                            <ExternalLink className="w-3.5 h-3.5" />
                            <span>Pratinjau</span>
                        </a>
                        <button
                            type="submit"
                            disabled={isSaving}
                            className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft disabled:opacity-50"
                        >
                            <Save className="w-4 h-4" />
                            <span>{isSaving ? 'Menyimpan...' : 'Simpan Perubahan'}</span>
                        </button>
                    </div>
                </div>

                <div className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft space-y-5">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Judul Halaman
                            </label>
                            <input
                                type="text"
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-bold"
                            />
                        </div>
                        <div>
                            <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Meta Description
                            </label>
                            <input
                                type="text"
                                value={metaDescription}
                                onChange={(e) => setMetaDescription(e.target.value)}
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Konten Halaman (Format Editor Identik dengan Tampilan Pengguna)
                        </label>
                        <RichTextEditor
                            value={content}
                            onChange={(html) => setContent(html)}
                            minHeight="420px"
                        />
                    </div>

                    <label className="inline-flex items-center space-x-2 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={isActive}
                            onChange={(e) => setIsActive(e.target.checked)}
                            className="rounded border-slate-300 text-honk-blue w-4 h-4"
                        />
                        <span className="font-bold text-slate-700">Halaman Aktif &amp; Dapat Diakses Publik</span>
                    </label>
                </div>
            </form>
        </DashboardLayout>
    );
}
