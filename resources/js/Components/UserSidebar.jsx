import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    Layers,
    FolderKanban,
    CreditCard,
    LogOut,
    ExternalLink,
    Shield,
    Coins,
    UserCog,
    X,
} from 'lucide-react';

export default function UserSidebar({
    activeTab = 'projects',
    collapsed = false,
    mobileOpen = false,
    onCloseMobile = () => {},
}) {
    const { auth, site_settings } = usePage().props;
    const user = auth?.user;
    const identity = site_settings?.identity || {};
    const capabilities = user?.capabilities || {};

    const isPro = user?.plan === 'pro';
    const currentCredits = Number(user?.ai_credits ?? 0);
    const maxCredits = Number(user?.max_ai_credits || (isPro ? 300000 : 50000));
    const effectiveQuota = Math.max(maxCredits, 1);
    const creditPercent = Math.min(100, Math.max(0, Math.round((currentCredits / effectiveQuota) * 100)));

    const navItemClass = (isActive) =>
        `flex items-center ${collapsed ? 'lg:justify-center lg:px-2' : 'space-x-3 px-3'} py-2.5 rounded-button text-sm font-semibold transition ${
            isActive
                ? 'bg-honk-blue text-white shadow-soft'
                : 'text-slate-600 hover:text-honk-blue hover:bg-blue-50/70'
        }`;

    return (
        <aside
            className={`fixed lg:sticky top-0 left-0 z-50 lg:z-20 h-screen bg-white border-r border-slate-200/90 flex flex-col justify-between flex-shrink-0 text-slate-700 select-none transition-all duration-200 ${
                collapsed ? 'lg:w-[76px] w-64' : 'w-64'
            } ${mobileOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full lg:translate-x-0'}`}
        >
            {/* Bagian Atas: Brand dan Navigasi */}
            <div className="flex flex-col min-h-0 flex-1">
                {/* Brand Header */}
                <div className="h-16 px-4 flex items-center justify-between border-b border-slate-100 flex-shrink-0">
                    <Link
                        href="/dashboard"
                        onClick={onCloseMobile}
                        className={`flex items-center min-w-0 group ${
                            collapsed ? 'lg:justify-center lg:w-full space-x-2.5 lg:space-x-0' : 'space-x-2.5'
                        }`}
                    >
                        {identity.logo_url ? (
                            <img
                                src={identity.logo_url}
                                alt={identity.site_name || 'Brand'}
                                className="h-8 w-auto max-w-[110px] object-contain flex-shrink-0"
                            />
                        ) : (
                            <div className="w-8 h-8 bg-honk-blue text-white rounded-button flex items-center justify-center shadow-soft group-hover:scale-105 transition flex-shrink-0">
                                <Layers className="w-5 h-5" />
                            </div>
                        )}
                        <span
                            className={`font-extrabold text-slate-900 text-sm tracking-tight uppercase truncate ${
                                collapsed ? 'lg:hidden' : ''
                            }`}
                        >
                            {identity.site_name || 'VIBECODER'}
                        </span>
                    </Link>

                    <span
                        className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded-button bg-blue-50 text-honk-blue border border-blue-100 flex-shrink-0 hidden lg:inline-flex ${
                            collapsed ? 'lg:hidden' : ''
                        }`}
                    >
                        PENGGUNA
                    </span>

                    <button
                        type="button"
                        onClick={onCloseMobile}
                        className="lg:hidden p-1.5 rounded-button text-slate-500 hover:bg-slate-100"
                        aria-label="Tutup Menu"
                    >
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* Sisa Kredit AI Widget Dinamis Sesuai Paket */}
                <div className={`p-3.5 mx-3 my-3.5 bg-slate-50/80 rounded-panel border border-slate-200/80 ${collapsed ? 'lg:hidden' : ''}`}>
                    <div className="flex items-center justify-between text-xs text-slate-600 mb-1.5">
                        <span className="flex items-center space-x-1 font-medium">
                            <Coins className="w-3.5 h-3.5 text-honk-blue" />
                            <span>Kredit Token AI</span>
                        </span>
                        <span className="font-bold text-slate-900">
                            {Number(currentCredits).toLocaleString('id-ID')}
                        </span>
                    </div>
                    <div
                        className="w-full bg-slate-200 h-2 rounded-full overflow-hidden"
                        title={`Sisa ${Number(currentCredits).toLocaleString('id-ID')} dari kuota ${Number(effectiveQuota).toLocaleString('id-ID')} kredit (${creditPercent}%)`}
                    >
                        <div
                            className={`h-full rounded-full transition-all duration-300 ${
                                creditPercent > 35 ? 'bg-honk-blue' : creditPercent > 15 ? 'bg-sky-500' : 'bg-rose-500'
                            }`}
                            style={{ width: `${creditPercent}%` }}
                        ></div>
                    </div>
                    <div className="mt-2.5 flex items-center justify-between text-[11px]">
                        <span className={`font-semibold truncate max-w-[125px] ${isPro ? 'text-emerald-600' : 'text-slate-500'}`}>
                            {capabilities.plan_name || (isPro ? 'Langganan Pro Aktif' : 'Paket Pemula Gratis')}
                        </span>
                        <div className="flex items-center space-x-2">
                            <span className="text-[10px] font-mono font-bold text-slate-400">
                                {creditPercent}%
                            </span>
                            <Link
                                href="/billing"
                                onClick={onCloseMobile}
                                className="text-honk-blue hover:underline font-bold transition"
                            >
                                Isi Ulang
                            </Link>
                        </div>
                    </div>
                </div>

                {/* Daftar Menu Navigasi Pengguna */}
                <nav className="px-3 space-y-1 overflow-y-auto flex-1">
                    <Link
                        href="/dashboard"
                        onClick={onCloseMobile}
                        title="Daftar Proyek Saya"
                        className={navItemClass(activeTab === 'projects')}
                    >
                        <FolderKanban className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Daftar Proyek Saya</span>
                    </Link>

                    <Link
                        href="/billing"
                        onClick={onCloseMobile}
                        title="Langganan dan Tagihan"
                        className={navItemClass(activeTab === 'billing')}
                    >
                        <CreditCard className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Langganan dan Tagihan</span>
                    </Link>

                    <Link
                        href="/profile"
                        onClick={onCloseMobile}
                        title="Profil Saya"
                        className={navItemClass(activeTab === 'profile')}
                    >
                        <UserCog className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Profil Saya</span>
                    </Link>

                    {/* Jika akun merupakan Administrator, sediakan tautan langsung ke Dasbor Admin */}
                    {user?.role === 'admin' && (
                        <div className="pt-2">
                            <Link
                                href="/admin/dashboard"
                                onClick={onCloseMobile}
                                title="Buka Dasbor Admin"
                                className={`flex items-center ${collapsed ? 'lg:justify-center lg:px-2' : 'space-x-3 px-3'} py-2.5 rounded-button text-sm font-bold text-honk-blue bg-blue-50 hover:bg-blue-100 transition border border-blue-200`}
                            >
                                <Shield className="w-4 h-4 flex-shrink-0 text-honk-blue" />
                                <span className={collapsed ? 'lg:hidden' : ''}>Buka Dasbor Admin</span>
                            </Link>
                        </div>
                    )}
                </nav>
            </div>

            {/* Bagian Bawah: Profil Pengguna dan Keluar */}
            <div className="p-3.5 border-t border-slate-100 bg-slate-50/60 flex-shrink-0">
                <Link
                    href="/profile"
                    onClick={onCloseMobile}
                    className={`flex items-center ${collapsed ? 'lg:justify-center' : 'space-x-3'} mb-3 group`}
                    title={user?.name || 'Pengguna'}
                >
                    {user?.avatar_url ? (
                        <img
                            src={user.avatar_url}
                            alt={user.name}
                            className="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0"
                        />
                    ) : (
                        <div className="w-9 h-9 rounded-full bg-honk-blue/10 text-honk-blue border border-blue-200 flex items-center justify-center font-bold text-xs uppercase flex-shrink-0">
                            {user?.name ? user.name.slice(0, 2) : 'US'}
                        </div>
                    )}
                    <div className={`overflow-hidden flex-1 ${collapsed ? 'lg:hidden' : ''}`}>
                        <p className="text-xs font-bold text-slate-900 truncate group-hover:text-honk-blue transition">
                            {user?.name || 'Pengguna'}
                        </p>
                        <p className="text-[11px] text-slate-500 truncate">
                            {user?.email || 'user@vibecoder.id'}
                        </p>
                    </div>
                </Link>

                <div
                    className={`flex items-center ${
                        collapsed ? 'lg:flex-col lg:space-y-2 lg:space-x-0 justify-between' : 'justify-between'
                    } pt-2 border-t border-slate-200/80 text-xs`}
                >
                    <Link
                        href="/"
                        title="Halaman Depan"
                        className="text-slate-600 hover:text-honk-blue flex items-center space-x-1 font-medium transition"
                    >
                        <ExternalLink className="w-3.5 h-3.5" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Halaman Depan</span>
                    </Link>

                    <Link
                        method="post"
                        href="/logout"
                        as="button"
                        title="Keluar"
                        className="text-rose-600 hover:text-rose-700 flex items-center space-x-1 font-semibold transition"
                    >
                        <LogOut className="w-3.5 h-3.5" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Keluar</span>
                    </Link>
                </div>
            </div>
        </aside>
    );
}
