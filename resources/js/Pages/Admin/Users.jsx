import React, { useState } from 'react';
import { Head, router, Link, usePage } from '@inertiajs/react';
import DashboardLayout from '../../Components/DashboardLayout';
import Modal from '../../Components/Modal';
import axios from 'axios';
import {
    Users as UsersIcon,
    Search,
    Shield,
    Sparkles,
    Edit3,
    Trash2,
    CheckCircle2,
    FolderGit2,
    Calendar,
    ExternalLink,
    AlertTriangle,
    Plus,
    X,
    Filter,
    Layers,
    Lock,
    Mail,
    UserCheck,
    Cpu,
    ArrowRight,
    RefreshCw,
    LogIn,
} from 'lucide-react';

export default function Users({
    users = { data: [] },
    plans = [],
    stats = {},
    filters = {},
}) {
    const { auth } = usePage().props;
    const currentAuthId = auth?.user?.id;
    // Filter & Pencarian State
    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const [roleFilter, setRoleFilter] = useState(filters.role || '');
    const [planFilter, setPlanFilter] = useState(filters.plan || '');
    const [perPage, setPerPage] = useState(filters.per_page || '20');

    // Modal Edit Pengguna State
    const [editingUser, setEditingUser] = useState(null);
    const [editFormData, setEditFormData] = useState({
        name: '',
        email: '',
        password: '',
        role: 'user',
        plan: 'starter',
        plan_id: '',
        ai_credits: 0,
        project_quota: '',
        email_verified: false,
    });
    const [isSavingUser, setIsSavingUser] = useState(false);

    // Modal Login As Konfirmasi State
    const [loginAsTarget, setLoginAsTarget] = useState(null);
    const [isLoggingInAs, setIsLoggingInAs] = useState(false);

    // Modal Hapus Pengguna State
    const [userToDelete, setUserToDelete] = useState(null);
    const [isDeletingUser, setIsDeletingUser] = useState(false);

    // Modal Manajemen Proyek Pengguna State
    const [selectedUserForProjects, setSelectedUserForProjects] = useState(null);
    const [userProjectsList, setUserProjectsList] = useState([]);
    const [isLoadingProjects, setIsLoadingProjects] = useState(false);
    const [quickQuotaInput, setQuickQuotaInput] = useState('');
    const [isSavingQuota, setIsSavingQuota] = useState(false);

    // Modal Edit Proyek State
    const [editingProject, setEditingProject] = useState(null);
    const [projectFormData, setProjectFormData] = useState({
        name: '',
        subdomain: '',
        description: '',
        tech_stack: 'laravel',
        status: 'active',
    });
    const [isSavingProject, setIsSavingProject] = useState(false);

    // Modal Hapus Proyek State
    const [projectToDelete, setProjectToDelete] = useState(null);
    const [isDeletingProject, setIsDeletingProject] = useState(false);

    // Alert Flash Notification State
    const [alertMessage, setAlertMessage] = useState(null);

    const applyFilters = (newParams = {}) => {
        const query = {
            search: searchTerm,
            role: roleFilter,
            plan: planFilter,
            per_page: perPage,
            ...newParams,
        };

        // Hapus parameter kosong
        Object.keys(query).forEach((k) => {
            if (!query[k]) delete query[k];
        });

        router.get('/admin/users', query, { preserveState: true, replace: true });
    };

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        applyFilters({ search: searchTerm });
    };

    // Buka Modal Edit Pengguna
    const openEditModal = (user) => {
        setEditingUser(user);
        setEditFormData({
            name: user.name || '',
            email: user.email || '',
            password: '',
            role: user.role || 'user',
            plan: user.plan || 'starter',
            plan_id: user.plan_id || user.capabilities?.plan_id || '',
            ai_credits: user.ai_credits ?? 0,
            project_quota: user.project_quota !== null && user.project_quota !== undefined ? user.project_quota : '',
            email_verified: Boolean(user.email_verified_at),
        });
    };

    // Eksekusi Login As User
    const handleConfirmLoginAs = () => {
        if (!loginAsTarget) return;
        setIsLoggingInAs(true);
        router.post(`/admin/login-as/${loginAsTarget.id}`, {}, {
            onFinish: () => {
                setIsLoggingInAs(false);
                setLoginAsTarget(null);
            },
        });
    };

    // Simpan Perubahan Pengguna
    const handleSaveUser = (e) => {
        e.preventDefault();
        if (!editingUser) return;

        setIsSavingUser(true);
        router.post(`/admin/users/${editingUser.id}`, editFormData, {
            onSuccess: () => {
                setEditingUser(null);
                setAlertMessage({ type: 'success', text: 'Data akun pengguna berhasil diperbarui.' });
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal menyimpan perubahan pengguna.';
                setAlertMessage({ type: 'error', text: firstErr });
            },
            onFinish: () => setIsSavingUser(false),
        });
    };

    // Hapus Pengguna
    const handleDeleteUser = () => {
        if (!userToDelete) return;

        setIsDeletingUser(true);
        router.delete(`/admin/users/${userToDelete.id}`, {
            onSuccess: () => {
                setUserToDelete(null);
                setAlertMessage({ type: 'success', text: 'Pengguna dan seluruh berkas workspace berhasil dihapus.' });
            },
            onError: (errors) => {
                const firstErr = Object.values(errors)[0] || 'Gagal menghapus pengguna.';
                setAlertMessage({ type: 'error', text: firstErr });
            },
            onFinish: () => setIsDeletingUser(false),
        });
    };

    // Buka Modal Kelola Proyek Pengguna
    const openProjectsModal = async (user) => {
        setSelectedUserForProjects(user);
        setQuickQuotaInput(user.project_quota !== null && user.project_quota !== undefined ? user.project_quota : '');
        setIsLoadingProjects(true);

        try {
            const res = await axios.get(`/admin/users/${user.id}/projects`);
            if (res.data.status === 'success') {
                setUserProjectsList(res.data.projects || []);
            }
        } catch (err) {
            setAlertMessage({ type: 'error', text: 'Gagal memuat daftar proyek pengguna.' });
        } finally {
            setIsLoadingProjects(false);
        }
    };

    // Simpan Kuota Proyek Cepat
    const handleQuickSaveQuota = async () => {
        if (!selectedUserForProjects) return;
        setIsSavingQuota(true);

        try {
            const payload = {
                project_quota: quickQuotaInput === '' ? null : parseInt(quickQuotaInput) || 0,
            };
            const res = await axios.post(`/admin/users/${selectedUserForProjects.id}/adjust-quota`, payload);

            if (res.data.status === 'success') {
                setSelectedUserForProjects((prev) => ({
                    ...prev,
                    project_quota: payload.project_quota,
                    max_projects: res.data.user.max_projects,
                }));
                setAlertMessage({ type: 'success', text: res.data.message });
                router.reload({ only: ['users'] });
            }
        } catch (err) {
            setAlertMessage({ type: 'error', text: 'Gagal memperbarui kuota proyek pengguna.' });
        } finally {
            setIsSavingQuota(false);
        }
    };

    // Buka Modal Edit Proyek
    const openEditProjectModal = (proj) => {
        setEditingProject(proj);
        setProjectFormData({
            name: proj.name || '',
            subdomain: proj.subdomain || '',
            description: proj.description || '',
            tech_stack: proj.tech_stack || 'laravel',
            status: proj.status || 'active',
        });
    };

    // Simpan Perubahan Proyek
    const handleSaveProject = async (e) => {
        e.preventDefault();
        if (!editingProject) return;
        setIsSavingProject(true);

        try {
            const res = await axios.post(`/admin/projects/${editingProject.id}/admin-update`, projectFormData);
            if (res.data.status === 'success') {
                setUserProjectsList((prev) =>
                    prev.map((item) => (item.id === editingProject.id ? { ...item, ...res.data.project } : item))
                );
                setEditingProject(null);
                setAlertMessage({ type: 'success', text: `Proyek '${projectFormData.name}' berhasil diperbarui.` });
                router.reload({ only: ['users'] });
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal memperbarui konfigurasi proyek.';
            setAlertMessage({ type: 'error', text: msg });
        } finally {
            setIsSavingProject(false);
        }
    };

    // Hapus Proyek
    const handleDeleteProject = async () => {
        if (!projectToDelete) return;
        setIsDeletingProject(true);

        try {
            const res = await axios.delete(`/admin/projects/${projectToDelete.id}/admin-delete`);
            if (res.data.status === 'success') {
                setUserProjectsList((prev) => prev.filter((item) => item.id !== projectToDelete.id));
                setProjectToDelete(null);
                setAlertMessage({ type: 'success', text: res.data.message });
                router.reload({ only: ['users'] });
            }
        } catch (err) {
            const msg = err.response?.data?.message || 'Gagal menghapus proyek.';
            setAlertMessage({ type: 'error', text: msg });
        } finally {
            setIsDeletingProject(false);
        }
    };

    return (
        <DashboardLayout activeTab="users" isAdmin={true} pageTitle="Manajemen Pengguna">
            <Head title="Admin | Manajemen Pengguna & Proyek Platform" />

            <div className="space-y-6">
                {/* Alert Notification */}
                {alertMessage && (
                    <div
                        className={`p-4 rounded-[12px] text-xs font-semibold border flex items-center justify-between ${
                            alertMessage.type === 'success'
                                ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                : 'bg-rose-50 border-rose-200 text-rose-800'
                        }`}
                    >
                        <span>{alertMessage.text}</span>
                        <button
                            type="button"
                            onClick={() => setAlertMessage(null)}
                            className="p-1 rounded hover:bg-black/5"
                        >
                            <X className="w-3.5 h-3.5" />
                        </button>
                    </div>
                )}

                {/* 4 Kartu Metrik Ringkasan Platform */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Total Pengguna
                            </span>
                            <div className="w-8 h-8 rounded-button bg-blue-50 text-honk-blue flex items-center justify-center">
                                <UsersIcon className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 mt-2 font-mono">
                            {Number(stats.total_users || 0).toLocaleString('id-ID')}
                        </div>
                        <p className="text-[11px] text-slate-400 mt-1">Akun terdaftar dalam sistem</p>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Pengguna Pro
                            </span>
                            <div className="w-8 h-8 rounded-button bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <Sparkles className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 mt-2 font-mono">
                            {Number(stats.total_pro_users || 0).toLocaleString('id-ID')}
                        </div>
                        <p className="text-[11px] text-slate-400 mt-1">Langganan Paket Profesional</p>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Total Proyek
                            </span>
                            <div className="w-8 h-8 rounded-button bg-purple-50 text-purple-600 flex items-center justify-center">
                                <FolderGit2 className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 mt-2 font-mono">
                            {Number(stats.total_projects || 0).toLocaleString('id-ID')}
                        </div>
                        <p className="text-[11px] text-slate-400 mt-1">Aplikasi dibuat oleh pengguna</p>
                    </div>

                    <div className="bg-white border border-slate-200/90 rounded-[16px] p-5 shadow-soft">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Kredit AI Alokasi
                            </span>
                            <div className="w-8 h-8 rounded-button bg-amber-50 text-amber-600 flex items-center justify-center">
                                <Cpu className="w-4 h-4" />
                            </div>
                        </div>
                        <div className="text-2xl font-black text-slate-900 mt-2 font-mono">
                            {Number(stats.total_credits_allocated || 0).toLocaleString('id-ID')}
                        </div>
                        <p className="text-[11px] text-slate-400 mt-1">Total token tersedia pengguna</p>
                    </div>
                </div>

                {/* Filter & Baris Kontrol */}
                <div className="p-5 rounded-[16px] bg-white border border-slate-200/90 shadow-soft space-y-4">
                    <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div>
                            <h2 className="text-base font-bold text-slate-900 tracking-tight">
                                Daftar Semua Pengguna Platform
                            </h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Edit data pengguna, atur kredit token, kelola kuota, serta tinjau dan hapus proyek pengguna.
                            </p>
                        </div>

                        {/* Search Bar */}
                        <form onSubmit={handleSearchSubmit} className="flex items-center space-x-2">
                            <div className="relative">
                                <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 transform -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={searchTerm}
                                    onChange={(e) => setSearchTerm(e.target.value)}
                                    placeholder="Cari nama, email, subdomain..."
                                    className="pl-9 pr-4 py-2 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue w-64 transition"
                                />
                            </div>
                            <button
                                type="submit"
                                className="px-4 py-2 bg-honk-blue hover:bg-blue-600 text-white rounded-button text-xs font-bold transition shadow-soft uppercase tracking-wider"
                            >
                                Cari
                            </button>
                        </form>
                    </div>

                    {/* Filter Dropdowns & Jumlah Tampilan Per Halaman */}
                    <div className="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3 text-xs">
                        <div className="flex items-center space-x-2">
                            <Filter className="w-3.5 h-3.5 text-slate-400" />
                            <span className="font-semibold text-slate-600">Filter:</span>
                        </div>

                        {/* Filter Peran */}
                        <select
                            value={roleFilter}
                            onChange={(e) => {
                                setRoleFilter(e.target.value);
                                applyFilters({ role: e.target.value });
                            }}
                            className="py-1.5 px-3 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-800 focus:bg-white focus:border-honk-blue"
                        >
                            <option value="">Semua Peran (User & Admin)</option>
                            <option value="user">Pengguna Reguler Saja</option>
                            <option value="admin">Administrator Saja</option>
                        </select>

                        {/* Filter Paket */}
                        <select
                            value={planFilter}
                            onChange={(e) => {
                                setPlanFilter(e.target.value);
                                applyFilters({ plan: e.target.value });
                            }}
                            className="py-1.5 px-3 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-800 focus:bg-white focus:border-honk-blue"
                        >
                            <option value="">Semua Paket (Starter & Pro)</option>
                            <option value="starter">Paket Pemula (Starter)</option>
                            <option value="pro">Paket Profesional (Pro)</option>
                        </select>

                        {/* Tampilan Jumlah User Per Halaman / Semua */}
                        <div className="ml-auto flex items-center space-x-2">
                            <span className="text-slate-500 font-medium">Tampilkan:</span>
                            <select
                                value={perPage}
                                onChange={(e) => {
                                    setPerPage(e.target.value);
                                    applyFilters({ per_page: e.target.value });
                                }}
                                className="py-1.5 px-3 bg-slate-50 border border-slate-300 rounded-button text-xs text-slate-800 font-semibold focus:bg-white focus:border-honk-blue"
                            >
                                <option value="15">15 Pengguna</option>
                                <option value="25">25 Pengguna</option>
                                <option value="50">50 Pengguna</option>
                                <option value="100">100 Pengguna</option>
                                <option value="all">Semua Pengguna Terdaftar</option>
                            </select>
                        </div>
                    </div>
                </div>

                {/* Tabel Semua Pengguna */}
                <div className="bg-white border border-slate-200/90 rounded-[16px] shadow-soft overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs text-slate-700">
                            <thead className="bg-slate-50 text-slate-700 uppercase text-[11px] font-bold border-b border-slate-200">
                                <tr>
                                    <th className="px-5 py-4">Nama & Email</th>
                                    <th className="px-5 py-4">Peran</th>
                                    <th className="px-5 py-4">Paket Langganan</th>
                                    <th className="px-5 py-4">Kredit AI</th>
                                    <th className="px-5 py-4">Proyek & Kuota</th>
                                    <th className="px-5 py-4">Terdaftar</th>
                                    <th className="px-5 py-4 text-right">Aksi Manajemen</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {users.data && users.data.length > 0 ? (
                                    users.data.map((u) => {
                                        const currentProjects = u.projects_count ?? 0;
                                        const maxProj = u.max_projects ?? (u.plan === 'pro' ? 10 : 1);
                                        const isCustomQuota = u.project_quota !== null && u.project_quota !== undefined;

                                        return (
                                            <tr key={u.id} className="hover:bg-slate-50/70 transition">
                                                <td className="px-5 py-4">
                                                    <div className="flex items-center space-x-2">
                                                        <span className="font-bold text-slate-900 text-xs">{u.name}</span>
                                                        {u.email_verified_at ? (
                                                            <span title="Email Terverifikasi">
                                                                <CheckCircle2 className="w-3.5 h-3.5 text-emerald-500" />
                                                            </span>
                                                        ) : (
                                                            <span
                                                                className="text-[10px] text-amber-600 bg-amber-50 px-1.5 py-0.2 rounded border border-amber-200"
                                                                title="Email Belum Diverifikasi"
                                                            >
                                                                Belum Verif
                                                            </span>
                                                        )}
                                                    </div>
                                                    <div className="text-[11px] text-slate-500 font-mono mt-0.5">{u.email}</div>
                                                </td>

                                                <td className="px-5 py-4">
                                                    {u.role === 'admin' ? (
                                                        <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                            <Shield className="w-3 h-3" />
                                                            <span>Administrator</span>
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center px-2.5 py-1 rounded-button text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                            Pengguna Reguler
                                                        </span>
                                                    )}
                                                </td>

                                                <td className="px-5 py-4">
                                                    {u.plan === 'pro' ? (
                                                        <span className="inline-flex items-center space-x-1 px-2.5 py-1 rounded-button text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                            <Sparkles className="w-3 h-3" />
                                                            <span>{u.capabilities?.plan_name || 'Paket Profesional'}</span>
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center px-2.5 py-1 rounded-button text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                            {u.capabilities?.plan_name || 'Paket Pemula'}
                                                        </span>
                                                    )}
                                                </td>

                                                <td className="px-5 py-4">
                                                    <span className="font-mono font-bold text-slate-900 text-xs">
                                                        {Number(u.ai_credits || 0).toLocaleString('id-ID')}
                                                    </span>
                                                    <span className="text-[11px] text-slate-400 ml-1">Token</span>
                                                </td>

                                                <td className="px-5 py-4">
                                                    <div className="flex items-center space-x-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => openProjectsModal(u)}
                                                            className="inline-flex items-center space-x-1.5 px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-honk-blue rounded-button border border-blue-200 font-semibold transition"
                                                            title="Klik untuk melihat dan mengelola seluruh proyek pengguna ini"
                                                        >
                                                            <FolderGit2 className="w-3.5 h-3.5" />
                                                            <span>
                                                                {currentProjects} / {maxProj} Proyek
                                                            </span>
                                                        </button>

                                                        {isCustomQuota && (
                                                            <span
                                                                className="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200"
                                                                title={`Kuota khusus disetel admin: ${u.project_quota} proyek`}
                                                            >
                                                                Kustom
                                                            </span>
                                                        )}
                                                    </div>
                                                </td>

                                                <td className="px-5 py-4 text-xs text-slate-500">
                                                    <div className="flex items-center space-x-1.5">
                                                        <Calendar className="w-3.5 h-3.5 text-slate-400" />
                                                        <span>
                                                            {new Date(u.created_at).toLocaleDateString('id-ID', {
                                                                day: 'numeric',
                                                                month: 'short',
                                                                year: 'numeric',
                                                            })}
                                                        </span>
                                                    </div>
                                                </td>

                                                <td className="px-5 py-4 text-right">
                                                    <div className="inline-flex items-center space-x-1.5">
                                                        {u.id !== currentAuthId && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setLoginAsTarget(u)}
                                                                className="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-button bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] transition"
                                                                title="Masuk sebagai pengguna ini (Login As)"
                                                            >
                                                                <LogIn className="w-3.5 h-3.5" />
                                                                <span>Login As</span>
                                                            </button>
                                                        )}

                                                        <button
                                                            type="button"
                                                            onClick={() => openEditModal(u)}
                                                            className="p-1.5 rounded-button bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-honk-blue transition"
                                                            title="Edit Lengkap Pengguna & Kredit"
                                                        >
                                                            <Edit3 className="w-3.5 h-3.5" />
                                                        </button>

                                                        <button
                                                            type="button"
                                                            onClick={() => setUserToDelete(u)}
                                                            className="p-1.5 rounded-button bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition"
                                                            title="Hapus Pengguna & Seluruh Workspace"
                                                        >
                                                            <Trash2 className="w-3.5 h-3.5" />
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                ) : (
                                    <tr>
                                        <td colSpan="7" className="px-6 py-12 text-center text-slate-400">
                                            Tidak ada data pengguna yang sesuai dengan filter pencarian.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination Links */}
                    {users.links && users.links.length > 3 && perPage !== 'all' && (
                        <div className="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                            <span className="text-slate-500">
                                Menampilkan {users.from || 0} - {users.to || 0} dari total {users.total} pengguna
                            </span>

                            <div className="flex items-center space-x-1">
                                {users.links.map((link, idx) => (
                                    <Link
                                        key={idx}
                                        href={link.url || '#'}
                                        preserveState
                                        className={`px-3 py-1.5 rounded-button text-xs font-semibold transition ${
                                            link.active
                                                ? 'bg-honk-blue text-white shadow-soft'
                                                : link.url
                                                ? 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100'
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

            {/* MODAL EDIT PENGGUNA LENGKAP */}
            <Modal
                isOpen={editingUser !== null}
                onClose={() => setEditingUser(null)}
                title={`Edit Pengguna: ${editingUser?.name || ''}`}
                maxWidth="max-w-lg"
            >
                {editingUser && (
                    <form onSubmit={handleSaveUser} className="space-y-4 text-xs">
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Nama Lengkap
                                </label>
                                <input
                                    type="text"
                                    value={editFormData.name}
                                    onChange={(e) => setEditFormData({ ...editFormData, name: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Alamat Email
                                </label>
                                <input
                                    type="email"
                                    value={editFormData.email}
                                    onChange={(e) => setEditFormData({ ...editFormData, email: e.target.value })}
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Ubah Kata Sandi (Opsional)
                            </label>
                            <input
                                type="password"
                                value={editFormData.password}
                                onChange={(e) => setEditFormData({ ...editFormData, password: e.target.value })}
                                placeholder="Biarkan kosong jika tidak ingin mengubah kata sandi"
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Peran Sistem
                                </label>
                                <select
                                    value={editFormData.role}
                                    onChange={(e) => setEditFormData({ ...editFormData, role: e.target.value })}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                >
                                    <option value="user">Pengguna Reguler</option>
                                    <option value="admin">Administrator Penuh</option>
                                </select>
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Paket Langganan
                                </label>
                                <select
                                    value={editFormData.plan_id || ''}
                                    onChange={(e) => {
                                        const selectedId = e.target.value;
                                        const chosen = plans.find((p) => String(p.id) === String(selectedId));
                                        const derivedTier =
                                            chosen && (chosen.price === 0 || (chosen.slug || '').startsWith('starter'))
                                                ? 'starter'
                                                : chosen
                                                ? 'pro'
                                                : editFormData.plan;
                                        setEditFormData({
                                            ...editFormData,
                                            plan_id: selectedId,
                                            plan: derivedTier,
                                        });
                                    }}
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                >
                                    <option value="">Otomatis ({editFormData.plan === 'pro' ? 'Pro' : 'Starter'})</option>
                                    {plans
                                        .filter((p) => p.type !== 'credit_topup')
                                        .map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name} ({p.max_projects ?? 1} Proyek)
                                            </option>
                                        ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {/* Alokasi Saldo Kredit Token (Bisa diketik angka bebas) */}
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Saldo Kredit AI (Token)
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    step="1"
                                    value={editFormData.ai_credits}
                                    onChange={(e) =>
                                        setEditFormData({
                                            ...editFormData,
                                            ai_credits: parseInt(e.target.value) || 0,
                                        })
                                    }
                                    required
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono font-bold focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                                <p className="text-[11px] text-slate-400 mt-1">
                                    Dapat diketik angka secara bebas sesuai kebutuhan.
                                </p>
                            </div>

                            {/* Alokasi Kuota Proyek Kustom */}
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Batas Kuota Proyek Khusus
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    step="1"
                                    value={editFormData.project_quota}
                                    onChange={(e) =>
                                        setEditFormData({
                                            ...editFormData,
                                            project_quota: e.target.value === '' ? '' : parseInt(e.target.value),
                                        })
                                    }
                                    placeholder="Ikuti paket (1 / 10)"
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                />
                                <p className="text-[11px] text-slate-400 mt-1">
                                    Kosongkan untuk mengikuti default paket (1 Starter / 10 Pro).
                                </p>
                            </div>
                        </div>

                        {/* Status Verifikasi Email */}
                        <div className="pt-2">
                            <label className="flex items-center space-x-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={editFormData.email_verified}
                                    onChange={(e) =>
                                        setEditFormData({ ...editFormData, email_verified: e.target.checked })
                                    }
                                    className="rounded border-slate-300 text-honk-blue focus:ring-honk-blue w-4 h-4"
                                />
                                <span className="font-semibold text-slate-700 text-xs">
                                    Tandai Alamat Email Pengguna Sebagai Terverifikasi
                                </span>
                            </label>
                        </div>

                        <div className="flex justify-end space-x-3 pt-4 border-t border-slate-200">
                            <button
                                type="button"
                                onClick={() => setEditingUser(null)}
                                className="px-4 py-2 text-xs font-semibold uppercase text-slate-600 hover:text-slate-900 transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={isSavingUser}
                                className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold text-xs uppercase tracking-wider hover:bg-blue-600 shadow-soft transition flex items-center space-x-1.5 disabled:opacity-50"
                            >
                                <CheckCircle2 className="w-4 h-4" />
                                <span>{isSavingUser ? 'Menyimpan...' : 'Simpan Perubahan'}</span>
                            </button>
                        </div>
                    </form>
                )}
            </Modal>

            {/* MODAL KONFIRMASI HAPUS PENGGUNA */}
            <Modal
                isOpen={userToDelete !== null}
                onClose={() => setUserToDelete(null)}
                title="Konfirmasi Hapus Pengguna"
                maxWidth="max-w-md"
            >
                {userToDelete && (
                    <div className="space-y-4 text-xs">
                        <div className="p-4 rounded-button bg-rose-50 border border-rose-200 flex items-start space-x-3">
                            <AlertTriangle className="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <h4 className="font-bold text-sm text-rose-900">Peringatan Penghapusan Pengguna</h4>
                                <p className="text-slate-700 mt-1 leading-relaxed">
                                    Apakah Anda yakin ingin menghapus akun <strong>{userToDelete.name}</strong> ({userToDelete.email})?
                                    Seluruh berkas fisik workspace proyek ({userToDelete.projects_count ?? 0} proyek) dan riwayat data akan dihapus permanen dari server.
                                </p>
                            </div>
                        </div>

                        <div className="flex justify-end space-x-3 pt-3 border-t border-slate-200">
                            <button
                                type="button"
                                onClick={() => setUserToDelete(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={handleDeleteUser}
                                disabled={isDeletingUser}
                                className="px-5 py-2.5 rounded-button bg-rose-600 text-white font-bold uppercase tracking-wider hover:bg-rose-700 shadow-soft transition disabled:opacity-50"
                            >
                                {isDeletingUser ? 'Menghapus...' : 'Ya, Hapus Pengguna'}
                            </button>
                        </div>
                    </div>
                )}
            </Modal>

            {/* MODAL KELOLA SELURUH PROYEK MILIK PENGGUNA */}
            <Modal
                isOpen={selectedUserForProjects !== null}
                onClose={() => setSelectedUserForProjects(null)}
                title={`Proyek Milik: ${selectedUserForProjects?.name || ''}`}
                maxWidth="max-w-3xl"
            >
                {selectedUserForProjects && (
                    <div className="space-y-4 text-xs">
                        {/* Widget Pengaturan Kuota Proyek Pengguna */}
                        <div className="p-3.5 bg-slate-50 border border-slate-200 rounded-[12px] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <span className="font-bold text-slate-800 text-xs block">
                                    Alokasi Kuota Proyek Pengguna
                                </span>
                                <span className="text-[11px] text-slate-500">
                                    Saat ini menggunakan {userProjectsList.length} dari kapasitas{' '}
                                    <strong className="text-honk-blue font-mono font-bold">
                                        {selectedUserForProjects.max_projects} Proyek
                                    </strong>
                                </span>
                            </div>

                            <div className="flex items-center space-x-2">
                                <input
                                    type="number"
                                    min="0"
                                    step="1"
                                    value={quickQuotaInput}
                                    onChange={(e) => setQuickQuotaInput(e.target.value)}
                                    placeholder="Set Kuota (mis: 10, 20)"
                                    className="w-36 py-1.5 px-2.5 bg-white border border-slate-300 rounded-button text-xs font-mono font-bold text-slate-900 focus:border-honk-blue"
                                />
                                <button
                                    type="button"
                                    onClick={handleQuickSaveQuota}
                                    disabled={isSavingQuota}
                                    className="px-3.5 py-1.5 rounded-button bg-honk-blue text-white text-xs font-bold hover:bg-blue-600 transition disabled:opacity-50"
                                >
                                    {isSavingQuota ? 'Menyimpan...' : 'Setel Kuota'}
                                </button>
                            </div>
                        </div>

                        {/* Daftar Proyek */}
                        {isLoadingProjects ? (
                            <div className="p-10 text-center text-slate-400">
                                <RefreshCw className="w-6 h-6 animate-spin mx-auto text-honk-blue mb-2" />
                                <span>Memuat seluruh proyek pengguna...</span>
                            </div>
                        ) : userProjectsList.length === 0 ? (
                            <div className="p-8 text-center text-slate-400 bg-slate-50 border border-dashed border-slate-300 rounded-[12px]">
                                Pengguna ini belum memiliki proyek aplikasi apapun.
                            </div>
                        ) : (
                            <div className="space-y-3 max-h-96 overflow-y-auto pr-1">
                                {userProjectsList.map((proj) => (
                                    <div
                                        key={proj.id}
                                        className="p-4 bg-white border border-slate-200/90 rounded-[12px] shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:border-slate-300 transition"
                                    >
                                        <div className="space-y-1">
                                            <div className="flex items-center space-x-2">
                                                <span className="font-bold text-slate-900 text-xs">{proj.name}</span>
                                                <span className="text-[10px] uppercase font-bold font-mono px-2 py-0.5 rounded bg-blue-50 text-honk-blue border border-blue-200">
                                                    {proj.tech_stack || 'Laravel'}
                                                </span>
                                                <span
                                                    className={`text-[10px] uppercase font-bold px-2 py-0.5 rounded ${
                                                        proj.status === 'active'
                                                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                            : 'bg-slate-100 text-slate-600 border border-slate-200'
                                                    }`}
                                                >
                                                    {proj.status}
                                                </span>
                                            </div>

                                            <div className="text-[11px] text-slate-500 font-mono">
                                                Subdomain: <strong>{proj.subdomain}</strong>
                                            </div>

                                            {proj.description && (
                                                <p className="text-[11px] text-slate-500 line-clamp-1">
                                                    {proj.description}
                                                </p>
                                            )}
                                        </div>

                                        <div className="flex items-center space-x-2 flex-shrink-0">
                                            <a
                                                href={proj.preview_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center space-x-1 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition"
                                                title="Buka Preview Live Aplikasi"
                                            >
                                                <ExternalLink className="w-3.5 h-3.5" />
                                                <span>Preview</span>
                                            </a>

                                            <button
                                                type="button"
                                                onClick={() => openEditProjectModal(proj)}
                                                className="inline-flex items-center space-x-1 px-3 py-1.5 rounded-button bg-blue-50 hover:bg-blue-100 text-honk-blue text-xs font-semibold transition border border-blue-200"
                                                title="Edit Detail Proyek"
                                            >
                                                <Edit3 className="w-3.5 h-3.5" />
                                                <span>Edit</span>
                                            </button>

                                            <button
                                                type="button"
                                                onClick={() => setProjectToDelete(proj)}
                                                className="p-1.5 rounded-button bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition"
                                                title="Hapus Proyek Ini"
                                            >
                                                <Trash2 className="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        <div className="pt-3 border-t border-slate-200 flex justify-end">
                            <button
                                type="button"
                                onClick={() => setSelectedUserForProjects(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                )}
            </Modal>

            {/* MODAL EDIT PROYEK PENGGUNA OLEH ADMIN */}
            <Modal
                isOpen={editingProject !== null}
                onClose={() => setEditingProject(null)}
                title={`Edit Proyek: ${editingProject?.name || ''}`}
                maxWidth="max-w-md"
            >
                {editingProject && (
                    <form onSubmit={handleSaveProject} className="space-y-4 text-xs">
                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Proyek
                            </label>
                            <input
                                type="text"
                                value={projectFormData.name}
                                onChange={(e) => setProjectFormData({ ...projectFormData, name: e.target.value })}
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Subdomain Workspace
                            </label>
                            <input
                                type="text"
                                value={projectFormData.subdomain}
                                onChange={(e) =>
                                    setProjectFormData({
                                        ...projectFormData,
                                        subdomain: e.target.value.toLowerCase().replace(/[^a-z0-9_-]/g, ''),
                                    })
                                }
                                required
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 font-mono focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                            <p className="text-[11px] text-slate-400 mt-1">
                                Jika diubah, berkas direktori fisik workspace akan dipindahkan otomatis.
                            </p>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Tech Stack
                                </label>
                                <select
                                    value={projectFormData.tech_stack}
                                    onChange={(e) =>
                                        setProjectFormData({ ...projectFormData, tech_stack: e.target.value })
                                    }
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                >
                                    <option value="laravel">Laravel PHP & SQLite</option>
                                    <option value="nextjs">Next.js React</option>
                                    <option value="vite">Vite.js Fast Frontend</option>
                                </select>
                            </div>

                            <div>
                                <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                    Status Proyek
                                </label>
                                <select
                                    value={projectFormData.status}
                                    onChange={(e) =>
                                        setProjectFormData({ ...projectFormData, status: e.target.value })
                                    }
                                    className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                                >
                                    <option value="active">Aktif (Active)</option>
                                    <option value="draft">Draf (Draft)</option>
                                    <option value="archived">Diarsipkan (Archived)</option>
                                    <option value="building">Sedang Dibuat (Building)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label className="block font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                                Deskripsi Proyek
                            </label>
                            <textarea
                                rows="3"
                                value={projectFormData.description}
                                onChange={(e) =>
                                    setProjectFormData({ ...projectFormData, description: e.target.value })
                                }
                                placeholder="Deskripsi fitur aplikasi..."
                                className="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-button text-slate-900 focus:bg-white focus:border-honk-blue focus:ring-1 focus:ring-honk-blue transition"
                            />
                        </div>

                        <div className="pt-3 border-t border-slate-200 flex justify-end space-x-3">
                            <button
                                type="button"
                                onClick={() => setEditingProject(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={isSavingProject}
                                className="px-5 py-2.5 rounded-button bg-honk-blue text-white font-bold uppercase tracking-wider hover:bg-blue-600 shadow-soft transition disabled:opacity-50"
                            >
                                {isSavingProject ? 'Menyimpan...' : 'Simpan Proyek'}
                            </button>
                        </div>
                    </form>
                )}
            </Modal>

            {/* MODAL KONFIRMASI HAPUS PROYEK OLEH ADMIN */}
            <Modal
                isOpen={projectToDelete !== null}
                onClose={() => setProjectToDelete(null)}
                title="Konfirmasi Hapus Proyek"
                maxWidth="max-w-md"
            >
                {projectToDelete && (
                    <div className="space-y-4 text-xs">
                        <div className="p-4 rounded-button bg-rose-50 border border-rose-200 flex items-start space-x-3">
                            <AlertTriangle className="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
                            <div>
                                <h4 className="font-bold text-sm text-rose-900">Hapus Proyek Pengguna</h4>
                                <p className="text-slate-700 mt-1 leading-relaxed">
                                    Apakah Anda yakin ingin menghapus proyek <strong>{projectToDelete.name}</strong> ({projectToDelete.subdomain})?
                                    Seluruh berkas fisik di direktori <code>workspaces/{projectToDelete.subdomain}</code> akan dihapus permanen dari server.
                                </p>
                            </div>
                        </div>

                        <div className="flex justify-end space-x-3 pt-3 border-t border-slate-200">
                            <button
                                type="button"
                                onClick={() => setProjectToDelete(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={handleDeleteProject}
                                disabled={isDeletingProject}
                                className="px-5 py-2.5 rounded-button bg-rose-600 text-white font-bold uppercase tracking-wider hover:bg-rose-700 shadow-soft transition disabled:opacity-50"
                            >
                                {isDeletingProject ? 'Menghapus...' : 'Ya, Hapus Proyek'}
                            </button>
                        </div>
                    </div>
                )}
            </Modal>

            {/* MODAL PERINGATAN KONFIRMASI LOGIN AS USER */}
            <Modal
                isOpen={loginAsTarget !== null}
                onClose={() => setLoginAsTarget(null)}
                title="Peringatan Masuk Sebagai Pengguna (Login As)"
                maxWidth="max-w-md"
            >
                {loginAsTarget && (
                    <div className="space-y-4 text-xs">
                        <div className="p-4 rounded-button bg-amber-50 border border-amber-200 flex items-start space-x-3">
                            <AlertTriangle className="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" />
                            <div className="space-y-1.5">
                                <h4 className="font-bold text-sm text-amber-950">Konfirmasi Sesi Login As</h4>
                                <p className="text-slate-700 leading-relaxed">
                                    Anda akan masuk ke dasbor sebagai akun{' '}
                                    <strong>{loginAsTarget.name}</strong> ({loginAsTarget.email}).
                                </p>
                                <p className="text-slate-600 leading-relaxed">
                                    Setiap perubahan proyek atau pengaturan yang Anda lakukan akan langsung berdampak pada akun pengguna ini. Anda dapat kembali ke akun Administrator kapan saja melalui tombol di bilah atas dasbor.
                                </p>
                            </div>
                        </div>

                        <div className="flex justify-end space-x-3 pt-3 border-t border-slate-200">
                            <button
                                type="button"
                                onClick={() => setLoginAsTarget(null)}
                                className="px-4 py-2 font-semibold uppercase text-slate-600 hover:text-slate-900"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                onClick={handleConfirmLoginAs}
                                disabled={isLoggingInAs}
                                className="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-button bg-honk-blue hover:bg-blue-600 text-white font-bold uppercase tracking-wider shadow-soft transition disabled:opacity-50"
                            >
                                <LogIn className="w-4 h-4" />
                                <span>{isLoggingInAs ? 'Mengalihkan...' : 'Ya, Masuk Sekarang'}</span>
                            </button>
                        </div>
                    </div>
                )}
            </Modal>
        </DashboardLayout>
    );
}
