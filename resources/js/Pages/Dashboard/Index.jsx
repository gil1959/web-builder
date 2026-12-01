import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import Modal from '../../Components/Modal';
import StatusBadge from '../../Components/StatusBadge';
import {
    FolderKanban,
    Plus,
    ExternalLink,
    Smartphone,
    Globe,
    ArrowRight,
    Database,
    Trash2,
    AlertTriangle,
    ShieldAlert,
    Code2,
    Lock,
} from 'lucide-react';

export default function Index({ projects = [], maxProjects = 1, canCreate = true, baseDomain = '', wildcardEnabled = false }) {
    const { auth } = usePage().props;
    const allowStudio = auth?.user?.capabilities?.allow_studio ?? true;
    const [projectToDelete, setProjectToDelete] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const confirmDelete = () => {
        if (!projectToDelete) return;
        setIsDeleting(true);
        router.delete(`/projects/${projectToDelete.id}`, {
            onFinish: () => {
                setIsDeleting(false);
                setProjectToDelete(null);
            },
        });
    };

    return (
        <DashboardLayout activeTab="projects" pageTitle="Daftar Proyek Saya">
            <Head title="Dasbor Pengguna | Daftar Proyek" />

            <div className="space-y-6">
                {/* Header Bagian Proyek & Tombol Buat */}
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-slate-200">
                    <div>
                        <div className="flex items-center space-x-3">
                            <h2 className="text-2xl font-black text-slate-900 tracking-tight">
                                Ruang Kerja Aplikasi Anda
                            </h2>
                            <span className="text-xs font-bold px-3 py-1 rounded-button bg-white text-slate-700 border border-slate-200 shadow-sm">
                                {projects.length} dari {maxProjects} Kuota Terpakai
                            </span>
                        </div>
                        <p className="text-xs text-slate-600 mt-1">
                            Kelola seluruh aplikasi berbasis PHP 8.3 dan SQLite yang telah dikembangkan secara instan.
                        </p>
                    </div>

                    <div className="flex items-center space-x-3">
                        {!canCreate ? (
                            <Link
                                href="/billing"
                                className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                            >
                                <ShieldAlert className="w-4 h-4" />
                                <span>Tingkatkan Kuota Proyek</span>
                            </Link>
                        ) : (
                            <Link
                                href="/projects/create"
                                className="inline-flex items-center space-x-2 px-4 py-2.5 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                            >
                                <Plus className="w-4 h-4" />
                                <span>Buat Proyek Baru</span>
                            </Link>
                        )}
                    </div>
                </div>

                {/* Grid Proyek */}
                {projects.length === 0 ? (
                    <div className="p-12 text-center rounded-[16px] bg-white border border-slate-200/90 shadow-soft space-y-4">
                        <div className="w-12 h-12 rounded-button bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                            <FolderKanban className="w-6 h-6 text-honk-blue" />
                        </div>
                        <h3 className="font-bold text-base text-slate-900">Belum Ada Proyek Aktif</h3>
                        <p className="text-xs text-slate-600 max-w-sm mx-auto leading-relaxed">
                            Mulai rekayasa aplikasi web pertama Anda sekarang. Tentukan ide aplikasi, pilih gaya desain, dan biarkan AI menyusun seluruh kode full-stack dalam 1 klik.
                        </p>
                        <Link
                            href="/projects/create"
                            className="inline-flex items-center space-x-2 px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold text-xs uppercase tracking-wider hover:bg-blue-600 transition shadow-soft"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Mulai Proyek Pertama</span>
                        </Link>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        {projects.map((project) => (
                            <div
                                key={project.id}
                                className="bg-white border border-slate-200/90 rounded-[16px] p-6 flex flex-col justify-between shadow-soft hover:shadow-elevated hover:border-honk-blue/40 transition"
                            >
                                <div className="space-y-4">
                                    <div className="flex items-start justify-between">
                                        <div>
                                            <h3 className="font-extrabold text-base text-slate-900 tracking-tight">
                                                {project.name}
                                            </h3>
                                            <a
                                                href={project.live_url || (wildcardEnabled ? `https://${project.subdomain}.${baseDomain || 'vibecoder.id'}` : `/live/${project.subdomain}`)}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="text-xs text-honk-blue font-mono font-semibold mt-0.5 hover:underline inline-block"
                                            >
                                                {project.display_domain || (wildcardEnabled
                                                    ? `${project.subdomain}.${baseDomain || 'vibecoder.id'}`
                                                    : `${baseDomain ? baseDomain + '/' : ''}live/${project.subdomain}`)}
                                            </a>
                                        </div>
                                        <div className="flex items-center space-x-2">
                                            <StatusBadge status={project.status} />
                                            <button
                                                onClick={() => setProjectToDelete(project)}
                                                className="text-slate-400 hover:text-rose-600 p-1.5 rounded-button hover:bg-rose-50 transition"
                                                title="Hapus Proyek"
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>

                                    {/* Parameter Spesifikasi */}
                                    <div className="pt-3 border-t border-slate-100 space-y-2 text-xs text-slate-600">
                                        <div className="flex items-center justify-between">
                                            <span className="flex items-center space-x-1.5">
                                                <Code2 className="w-3.5 h-3.5 text-honk-blue" />
                                                <span>Stack Teknologi</span>
                                            </span>
                                            <span className="text-honk-blue font-mono font-bold uppercase text-[11px] bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                                {project.tech_stack || 'laravel'}
                                            </span>
                                        </div>
                                        <div className="flex items-center justify-between">
                                            <span className="flex items-center space-x-1.5">
                                                <Database className="w-3.5 h-3.5 text-slate-400" />
                                                <span>Basis Data</span>
                                            </span>
                                            <span className="text-slate-800 font-mono font-semibold">SQLite PDO Terisolasi</span>
                                        </div>
                                        <div className="flex items-center justify-between">
                                            <span className="flex items-center space-x-1.5">
                                                <Smartphone className="w-3.5 h-3.5 text-slate-400" />
                                                <span>Paket Android</span>
                                            </span>
                                            <span className="text-slate-800 font-mono text-[11px] truncate max-w-[150px]">
                                                {project.android_package_name || 'Belum Dikonfigurasi'}
                                            </span>
                                        </div>
                                        {project.custom_domain && (
                                            <div className="flex items-center justify-between">
                                                <span className="flex items-center space-x-1.5">
                                                    <Globe className="w-3.5 h-3.5 text-slate-400" />
                                                    <span>Domain Kustom</span>
                                                </span>
                                                <span className="text-emerald-700 font-mono text-[11px] font-semibold">
                                                    {project.custom_domain}
                                                </span>
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                                    <a
                                        href={project.live_url || (wildcardEnabled ? `https://${project.subdomain}.${baseDomain || 'vibecoder.id'}` : `/live/${project.subdomain}`)}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="text-xs text-slate-600 hover:text-honk-blue font-semibold flex items-center space-x-1 transition"
                                    >
                                        <ExternalLink className="w-3.5 h-3.5" />
                                        <span>Pratinjau Langsung</span>
                                    </a>

                                    {allowStudio ? (
                                        <Link
                                            href={`/workspace/${project.subdomain}`}
                                            className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                                        >
                                            <span>Buka Studio</span>
                                            <ArrowRight className="w-3.5 h-3.5" />
                                        </Link>
                                    ) : (
                                        <Link
                                            href="/billing"
                                            className="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-button bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 font-bold text-xs uppercase tracking-wider transition"
                                            title="Paket Anda saat ini tidak mencakup akses Studio AI"
                                        >
                                            <Lock className="w-3.5 h-3.5" />
                                            <span>Studio Terkunci</span>
                                        </Link>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Modal Konfirmasi Hapus Proyek */}
            <Modal
                isOpen={!!projectToDelete}
                onClose={() => setProjectToDelete(null)}
                title="Konfirmasi Penghapusan Proyek"
            >
                <div className="space-y-4">
                    <div className="p-4 rounded-button bg-rose-50 border border-rose-200 flex items-start space-x-3">
                        <AlertTriangle className="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
                        <div>
                            <h4 className="font-bold text-sm text-rose-900">Tindakan Tidak Dapat Dibatalkan</h4>
                            <p className="text-xs text-rose-700 mt-1 leading-relaxed">
                                Apakah Anda yakin ingin menghapus proyek <strong>{projectToDelete?.name}</strong>? Seluruh berkas PHP 8.3 dan basis data SQLite pada ruang kerja fisik akan dihapus secara permanen dari server.
                            </p>
                        </div>
                    </div>

                    <div className="pt-3 flex items-center justify-end space-x-3 border-t border-slate-100">
                        <button
                            type="button"
                            onClick={() => setProjectToDelete(null)}
                            className="px-4 py-2 text-xs font-bold uppercase text-slate-600 hover:text-slate-900 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={confirmDelete}
                            disabled={isDeleting}
                            className="px-5 py-2.5 rounded-button bg-rose-600 text-white font-bold text-xs uppercase tracking-wider hover:bg-rose-700 transition shadow-soft disabled:opacity-50"
                        >
                            {isDeleting ? 'Menghapus...' : 'Ya, Hapus Proyek'}
                        </button>
                    </div>
                </div>
            </Modal>
        </DashboardLayout>
    );
}
