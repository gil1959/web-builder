import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    Cpu,
    CheckSquare,
    LogOut,
    ExternalLink,
    ShieldAlert,
    Package,
    Users,
    Palette,
    FileText,
    BookOpen,
    Bell,
    PanelTop,
    Settings,
    Sliders,
    LayoutTemplate,
    UserCog,
    ChevronDown,
    ChevronRight,
    X,
} from 'lucide-react';

export default function AdminSidebar({
    activeTab = 'dashboard',
    collapsed = false,
    mobileOpen = false,
    onCloseMobile = () => {},
}) {
    const { auth, site_settings } = usePage().props;
    const user = auth?.user;
    const identity = site_settings?.identity || {};

    const isSettingsActive = activeTab === 'settings-general' || activeTab === 'settings-pages';
    const [settingsOpen, setSettingsOpen] = useState(isSettingsActive);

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
            {/* Bagian Atas: Brand dan Menu Admin */}
            <div className="flex flex-col min-h-0 flex-1">
                {/* Brand Header */}
                <div className="h-16 px-4 flex items-center justify-between border-b border-slate-100 flex-shrink-0">
                    <Link
                        href="/admin/dashboard"
                        onClick={onCloseMobile}
                        className={`flex items-center min-w-0 ${collapsed ? 'lg:justify-center lg:w-full space-x-2.5 lg:space-x-0' : 'space-x-2.5'}`}
                    >
                        {identity.logo_url ? (
                            <img
                                src={identity.logo_url}
                                alt={identity.site_name || 'Admin'}
                                className="h-8 w-auto max-w-[110px] object-contain flex-shrink-0"
                            />
                        ) : (
                            <div className="w-8 h-8 bg-honk-blue text-white rounded-button flex items-center justify-center font-black shadow-soft flex-shrink-0">
                                <ShieldAlert className="w-5 h-5" />
                            </div>
                        )}
                        <span
                            className={`font-extrabold text-slate-900 text-sm tracking-tight uppercase truncate ${
                                collapsed ? 'lg:hidden' : ''
                            }`}
                        >
                            ADMIN PANEL
                        </span>
                    </Link>

                    <span
                        className={`text-[10px] font-bold uppercase px-2 py-0.5 rounded-button bg-blue-50 text-honk-blue border border-blue-100 flex-shrink-0 hidden lg:inline-flex ${
                            collapsed ? 'lg:hidden' : ''
                        }`}
                    >
                        KONTROL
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

                {/* Navigasi Khusus Administrator */}
                <nav className="p-3 space-y-1 overflow-y-auto flex-1">
                    <Link
                        href="/admin/dashboard"
                        onClick={onCloseMobile}
                        title="Dashboard"
                        className={navItemClass(activeTab === 'dashboard')}
                    >
                        <LayoutDashboard className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Dashboard</span>
                    </Link>

                    <Link
                        href="/admin/ai-providers"
                        onClick={onCloseMobile}
                        title="Koneksi AI dan Failover"
                        className={navItemClass(activeTab === 'ai-providers')}
                    >
                        <Cpu className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Koneksi AI dan Failover</span>
                    </Link>

                    <Link
                        href="/admin/payments"
                        onClick={onCloseMobile}
                        title="Persetujuan Pembayaran"
                        className={navItemClass(activeTab === 'payments')}
                    >
                        <CheckSquare className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Persetujuan Pembayaran</span>
                    </Link>

                    <Link
                        href="/admin/plans"
                        onClick={onCloseMobile}
                        title="Manajemen Paket Langganan"
                        className={navItemClass(activeTab === 'plans')}
                    >
                        <Package className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Manajemen Paket Langganan</span>
                    </Link>

                    <Link
                        href="/admin/design-templates"
                        onClick={onCloseMobile}
                        title="Kelola Template Desain"
                        className={navItemClass(activeTab === 'design-templates')}
                    >
                        <Palette className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Kelola Template Desain</span>
                    </Link>

                    <Link
                        href="/admin/users"
                        onClick={onCloseMobile}
                        title="Manajemen Pengguna"
                        className={navItemClass(activeTab === 'users')}
                    >
                        <Users className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Manajemen Pengguna</span>
                    </Link>

                    <Link
                        href="/admin/articles"
                        onClick={onCloseMobile}
                        title="Artikel"
                        className={navItemClass(activeTab === 'articles')}
                    >
                        <BookOpen className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Artikel</span>
                    </Link>

                    <Link
                        href="/admin/pages"
                        onClick={onCloseMobile}
                        title="Halaman Legal"
                        className={navItemClass(activeTab === 'pages')}
                    >
                        <FileText className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Halaman Legal</span>
                    </Link>

                    <Link
                        href="/admin/push-notifications"
                        onClick={onCloseMobile}
                        title="Push Notifikasi"
                        className={navItemClass(activeTab === 'push-notifications')}
                    >
                        <Bell className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Push Notifikasi</span>
                    </Link>

                    <Link
                        href="/admin/popups"
                        onClick={onCloseMobile}
                        title="Kelola Pop-Up"
                        className={navItemClass(activeTab === 'popups')}
                    >
                        <PanelTop className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Kelola Pop-Up</span>
                    </Link>

                    {/* Menu Pengaturan (General & Page Settings) */}
                    <div className="pt-1">
                        {collapsed ? (
                            <Link
                                href="/admin/settings/general"
                                onClick={onCloseMobile}
                                title="Pengaturan General"
                                className={navItemClass(isSettingsActive)}
                            >
                                <Settings className="w-4 h-4 flex-shrink-0" />
                                <span className="lg:hidden">Pengaturan</span>
                            </Link>
                        ) : (
                            <>
                                <button
                                    type="button"
                                    onClick={() => setSettingsOpen((prev) => !prev)}
                                    className={`w-full flex items-center justify-between px-3 py-2.5 rounded-button text-sm font-semibold transition ${
                                        isSettingsActive
                                            ? 'bg-blue-50 text-honk-blue border border-blue-200'
                                            : 'text-slate-600 hover:text-honk-blue hover:bg-blue-50/70'
                                    }`}
                                >
                                    <div className="flex items-center space-x-3">
                                        <Settings className="w-4 h-4 flex-shrink-0" />
                                        <span>Pengaturan</span>
                                    </div>
                                    {settingsOpen ? (
                                        <ChevronDown className="w-4 h-4 flex-shrink-0" />
                                    ) : (
                                        <ChevronRight className="w-4 h-4 flex-shrink-0" />
                                    )}
                                </button>

                                {settingsOpen && (
                                    <div className="mt-1 ml-4 pl-3 border-l border-slate-200 space-y-1">
                                        <Link
                                            href="/admin/settings/general"
                                            onClick={onCloseMobile}
                                            className={`flex items-center space-x-2.5 px-3 py-2 rounded-button text-xs font-semibold transition ${
                                                activeTab === 'settings-general'
                                                    ? 'bg-honk-blue text-white shadow-soft'
                                                    : 'text-slate-600 hover:text-honk-blue hover:bg-blue-50/70'
                                            }`}
                                        >
                                            <Sliders className="w-3.5 h-3.5 flex-shrink-0" />
                                            <span>General</span>
                                        </Link>

                                        <Link
                                            href="/admin/settings/pages"
                                            onClick={onCloseMobile}
                                            className={`flex items-center space-x-2.5 px-3 py-2 rounded-button text-xs font-semibold transition ${
                                                activeTab === 'settings-pages'
                                                    ? 'bg-honk-blue text-white shadow-soft'
                                                    : 'text-slate-600 hover:text-honk-blue hover:bg-blue-50/70'
                                            }`}
                                        >
                                            <LayoutTemplate className="w-3.5 h-3.5 flex-shrink-0" />
                                            <span>Page Settings</span>
                                        </Link>
                                    </div>
                                )}
                            </>
                        )}
                    </div>

                    <Link
                        href="/profile"
                        onClick={onCloseMobile}
                        title="Profil Saya"
                        className={navItemClass(activeTab === 'profile')}
                    >
                        <UserCog className="w-4 h-4 flex-shrink-0" />
                        <span className={collapsed ? 'lg:hidden' : ''}>Profil Saya</span>
                    </Link>
                </nav>
            </div>

            {/* Bagian Bawah: Profil Admin dan Keluar */}
            <div className="p-3.5 border-t border-slate-100 bg-slate-50/60 flex-shrink-0">
                <Link
                    href="/profile"
                    onClick={onCloseMobile}
                    className={`flex items-center ${collapsed ? 'lg:justify-center' : 'space-x-3'} mb-3 group`}
                    title={user?.name || 'Administrator'}
                >
                    {user?.avatar_url ? (
                        <img
                            src={user.avatar_url}
                            alt={user.name}
                            className="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0"
                        />
                    ) : (
                        <div className="w-9 h-9 rounded-full bg-blue-50 text-honk-blue border border-blue-200 flex items-center justify-center font-bold text-xs uppercase flex-shrink-0">
                            {user?.name ? user.name.slice(0, 2) : 'AD'}
                        </div>
                    )}
                    <div className={`overflow-hidden flex-1 ${collapsed ? 'lg:hidden' : ''}`}>
                        <p className="text-xs font-bold text-slate-900 truncate group-hover:text-honk-blue transition">
                            {user?.name || 'Administrator'}
                        </p>
                        <p className="text-[11px] text-slate-500 truncate">
                            {user?.email || 'admin@vibecoder.id'}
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
