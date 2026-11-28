import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '../../../Components/DashboardLayout';
import Modal from '../../../Components/Modal';
import {
    BookOpen,
    Plus,
    Search,
    Edit3,
    Trash2,
    ExternalLink,
    Eye,
    CheckCircle2,
    Clock,
    AlertTriangle,
} from 'lucide-react';

export default function Index({ articles = { data: [] }, categories = [], filters = {}, stats = {} }) {
    const [search, setSearch] = useState(filters.search || '');
    const [category, setCategory] = useState(filters.category || '');
    const [status, setStatus] = useState(filters.status || '');
    const [articleToDelete, setArticleToDelete] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const applyFilter = (overrides = {}) => {
        const query = { search, category, status, ...overrides };
        Object.keys(query).forEach((k) => {
            if (!query[k]) delete query[k];
        });
        router.get('/admin/articles', query, { preserveState: true, replace: true });
    };

    const handleDelete = () => {
        if (!articleToDelete) return;
        setIsDeleting(true);
        router.delete(`/admin/articles/${articleToDelete.id}`, {
            onFinish: () => {
                setIsDeleting(false);
                setArticleToDelete(null);
            },
        });
    };

    return (
        <DashboardLayout activeTab="articles" isAdmin={true} pageTitle="Manajemen Artikel">
            <Head title="Admin | Manajemen Artikel" />

            <div className="space-y-6 text-xs">
                {/* Summary Stats */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Total Artikel</span>
                        <p className="text-2xl font-black text-slate-900 font-mono mt-1">{stats.total || 0}</p>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Terbit (Published)</span>
                        <p className="text-2xl font-black text-emerald-600 font-mono mt-1">{stats.published || 0}</p>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Draf</span>
                        <p className="text-2xl font-black text-amber-600 font-mono mt-1">{stats.draft || 0}</p>
                    </div>
                    <div className="bg-white border border-slate-200/90 rounded-[14px] p-4 shadow-soft">
                        <span className="text-[11px] font-bold uppercase text-slate-500">Total Pembaca</span>
                        <p className="text-2xl font-black text-honk-blue font-mono mt-1">
                            {Number(stats.total_views || 0).toLocaleString('id-ID')}
                        </p>
                    </div>
                </div>

                {/* Header & Filters */}
                <div className="p-5 rounded-[16px] bg-white border border-slate-200/90 shadow-soft space-y-4">
                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div className="flex items-center space-x-3">
                            <div className="w-10 h-10 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                                <BookOpen className="w-5 h-5" />
                            </div>
                            <div>
                                <h2 className="text-base font-bold text-slate-900">Daftar Artikel Blog</h2>
                                <p className="text-slate-500">Kelola artikel SEO, konten AI, kategori, dan publikasi.</p>
                            </div>
                        </div>

                        <Link
                            href="/admin/articles/create"
                            className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition self-start sm:self-auto"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Tulis Artikel Baru</span>
                        </Link>
                    </div>

                    <div className="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilter({ search });
                            }}
                            className="flex items-center space-x-2"
                        >
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari judul atau slug..."
                                    className="pl-9 pr-3 py-2 bg-slate-50 border border-slate-300 rounded-button text-slate-900 w-56"
                                />
                            </div>
                            <button
                                type="submit"
                                className="px-3.5 py-2 rounded-button bg-slate-900 text-white font-bold uppercase"
                            >
                                Cari
                            </button>
                        </form>

                        <select
                            value={category}
                            onChange={(e) => {
                                setCategory(e.target.value);
                                applyFilter({ category: e.target.value });
                            }}
                            className="py-2 px-3 bg-slate-50 border border-slate-300 rounded-button text-slate-800"
                        >
                            <option value="">Semua Kategori</option>
                            {categories.map((c) => (
                                <option key={c} value={c}>
                                    {c}
                                </option>
                            ))}
                        </select>

                        <select
                            value={status}
                            onChange={(e) => {
                                setStatus(e.target.value);
                                applyFilter({ status: e.target.value });
                            }}
                            className="py-2 px-3 bg-slate-50 border border-slate-300 rounded-button text-slate-800"
                        >
                            <option value="">Semua Status</option>
                            <option value="published">Terbit (Published)</option>
                            <option value="draft">Draf</option>
                        </select>
                    </div>
                </div>

                {/* Articles Table */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                    {articles.data && articles.data.length > 0 ? (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs text-slate-700">
                                <thead className="bg-slate-50 text-[11px] uppercase font-bold text-slate-600 border-b border-slate-200">
                                    <tr>
                                        <th className="p-4">Artikel</th>
                                        <th className="p-4">Kategori</th>
                                        <th className="p-4">Status</th>
                                        <th className="p-4">Views</th>
                                        <th className="p-4">Tanggal</th>
                                        <th className="p-4 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {articles.data.map((art) => (
                                        <tr key={art.id} className="hover:bg-slate-50/70 transition">
                                            <td className="p-4">
                                                <div className="flex items-center space-x-3">
                                                    {art.thumbnail_url || art.seo_image_url ? (
                                                        <img
                                                            src={art.thumbnail_url || art.seo_image_url}
                                                            alt={art.title}
                                                            className="w-14 h-10 rounded object-cover border border-slate-200 flex-shrink-0"
                                                        />
                                                    ) : (
                                                        <div className="w-14 h-10 rounded bg-slate-100 border border-slate-200 flex items-center justify-center flex-shrink-0">
                                                            <BookOpen className="w-4 h-4 text-slate-400" />
                                                        </div>
                                                    )}
                                                    <div className="min-w-0">
                                                        <p className="font-bold text-slate-900 line-clamp-1">{art.title}</p>
                                                        <p className="text-[11px] text-slate-400 font-mono truncate">/{art.slug}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="p-4">
                                                <span className="px-2.5 py-1 rounded-button bg-blue-50 text-honk-blue font-semibold">
                                                    {art.category || 'Umum'}
                                                </span>
                                            </td>
                                            <td className="p-4">
                                                {art.is_published ? (
                                                    <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px] uppercase">
                                                        <CheckCircle2 className="w-3 h-3" />
                                                        <span>Terbit</span>
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button bg-amber-50 text-amber-700 border border-amber-200 font-bold text-[10px] uppercase">
                                                        <Clock className="w-3 h-3" />
                                                        <span>Draf</span>
                                                    </span>
                                                )}
                                            </td>
                                            <td className="p-4 font-mono font-bold">
                                                <span className="inline-flex items-center space-x-1 text-slate-600">
                                                    <Eye className="w-3.5 h-3.5 text-slate-400" />
                                                    <span>{art.views_count || 0}</span>
                                                </span>
                                            </td>
                                            <td className="p-4 text-slate-500">
                                                {new Date(art.published_at || art.created_at).toLocaleDateString('id-ID')}
                                            </td>
                                            <td className="p-4 text-right">
                                                <div className="inline-flex items-center space-x-1.5">
                                                    <a
                                                        href={`/artikel/${art.slug}`}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="p-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-600"
                                                        title="Lihat Halaman Artikel"
                                                    >
                                                        <ExternalLink className="w-3.5 h-3.5" />
                                                    </a>
                                                    <Link
                                                        href={`/admin/articles/${art.id}/edit`}
                                                        className="p-1.5 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue"
                                                        title="Edit Artikel"
                                                    >
                                                        <Edit3 className="w-3.5 h-3.5" />
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onClick={() => setArticleToDelete(art)}
                                                        className="p-1.5 rounded-button bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600"
                                                        title="Hapus Artikel"
                                                    >
                                                        <Trash2 className="w-3.5 h-3.5" />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="p-12 text-center text-slate-400">
                            Belum ada artikel yang tersedia. Klik &quot;Tulis Artikel Baru&quot; untuk membuat artikel pertama.
                        </div>
                    )}

                    {/* Pagination */}
                    {articles.links && articles.links.length > 3 && (
                        <div className="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                            <span className="text-slate-500">
                                Menampilkan {articles.from || 0} - {articles.to || 0} dari {articles.total} artikel
                            </span>
                            <div className="flex items-center space-x-1">
                                {articles.links.map((link, idx) => (
                                    <Link
                                        key={idx}
                                        href={link.url || '#'}
                                        className={`px-3 py-1.5 rounded-button font-semibold ${
                                            link.active
                                                ? 'bg-honk-blue text-white'
                                                : link.url
                                                ? 'bg-white border border-slate-200 text-slate-700'
                                                : 'text-slate-300 cursor-not-allowed'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>

            {/* Delete Modal */}
            <Modal
                isOpen={articleToDelete !== null}
                onClose={() => setArticleToDelete(null)}
                title="Hapus Artikel"
                maxWidth="max-w-md"
            >
                {articleToDelete && (
                    <div className="space-y-4 text-xs">
                        <div className="p-4 rounded-button bg-rose-50 border border-rose-200 flex items-start space-x-3">
                            <AlertTriangle className="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <h4 className="font-bold text-rose-900">Konfirmasi Penghapusan</h4>
                                <p className="text-slate-700 mt-1">
                                    Apakah Anda yakin ingin menghapus artikel <strong>{articleToDelete.title}</strong> secara permanen?
                                </p>
                            </div>
                        </div>

                        <div className="flex justify-end space-x-3 pt-2">
                            <button
                                type="button"
                                onClick={() => setArticleToDelete(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={handleDelete}
                                disabled={isDeleting}
                                className="px-5 py-2.5 rounded-button bg-rose-600 text-white font-bold uppercase tracking-wider hover:bg-rose-700 disabled:opacity-50"
                            >
                                {isDeleting ? 'Menghapus...' : 'Ya, Hapus'}
                            </button>
                        </div>
                    </div>
                )}
            </Modal>
        </DashboardLayout>
    );
}
