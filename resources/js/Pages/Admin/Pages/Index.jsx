import React from 'react';
import { Head, Link } from '@inertiajs/react';
import DashboardLayout from '../../../Components/DashboardLayout';
import { FileText, Edit3, ExternalLink } from 'lucide-react';

export default function Index({ pages = [] }) {
    const publicUrlForSlug = (slug) => {
        if (slug === 'privacy-policy') return '/kebijakan-privasi';
        if (slug === 'terms-conditions') return '/syarat-ketentuan';
        return '/';
    };

    return (
        <DashboardLayout activeTab="pages" isAdmin={true} pageTitle="Halaman Legal & Statis">
            <Head title="Admin | Halaman Legal" />

            <div className="space-y-6 text-xs">
                <div className="p-6 rounded-[16px] bg-white border border-slate-200/90 shadow-soft flex items-center space-x-3">
                    <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                        <FileText className="w-5 h-5" />
                    </div>
                    <div>
                        <h2 className="text-lg font-bold text-slate-900">Manajemen Halaman Legal</h2>
                        <p className="text-slate-500">
                            Edit isi halaman Kebijakan Privasi dan Syarat &amp; Ketentuan menggunakan teks editor lengkap. Tautan tampil pada bagian footer.
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {pages.map((p) => (
                        <div
                            key={p.id}
                            className="bg-white border border-slate-200/90 rounded-[16px] p-6 shadow-soft flex flex-col justify-between space-y-4"
                        >
                            <div className="space-y-2">
                                <div className="flex items-center justify-between">
                                    <span className="font-mono text-[11px] font-bold text-honk-blue bg-blue-50 px-2.5 py-0.5 rounded">
                                        {publicUrlForSlug(p.slug)}
                                    </span>
                                    <span
                                        className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded ${
                                            p.is_active
                                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                : 'bg-slate-100 text-slate-500'
                                        }`}
                                    >
                                        {p.is_active ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </div>
                                <h3 className="text-base font-extrabold text-slate-900">{p.title}</h3>
                                {p.meta_description && (
                                    <p className="text-slate-500 leading-relaxed">{p.meta_description}</p>
                                )}
                            </div>

                            <div className="pt-4 border-t border-slate-100 flex items-center justify-between">
                                <a
                                    href={publicUrlForSlug(p.slug)}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center space-x-1 text-slate-600 hover:text-honk-blue font-semibold"
                                >
                                    <ExternalLink className="w-3.5 h-3.5" />
                                    <span>Lihat Halaman Publik</span>
                                </a>

                                <Link
                                    href={`/admin/pages/${p.id}/edit`}
                                    className="inline-flex items-center space-x-1.5 px-4 py-2 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition"
                                >
                                    <Edit3 className="w-3.5 h-3.5" />
                                    <span>Edit Isi Halaman</span>
                                </Link>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </DashboardLayout>
    );
}
