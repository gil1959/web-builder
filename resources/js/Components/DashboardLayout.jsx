import React, { useEffect, useState } from 'react';
import { usePage, Link } from '@inertiajs/react';
import SeoHead from './SeoHead';
import UserSidebar from './UserSidebar';
import AdminSidebar from './AdminSidebar';
import ReturnToAdminBanner from './ReturnToAdminBanner';
import PushNotificationWidget from './PushNotificationWidget';
import GlobalPopupModal from './GlobalPopupModal';
import {
    Coins,
    CheckCircle2,
    AlertCircle,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
} from 'lucide-react';

export default function DashboardLayout({ children, activeTab, isAdmin = false, pageTitle = 'Dasbor' }) {
    const { auth, flash } = usePage().props;
    const user = auth?.user;
    const planName = user?.capabilities?.plan_name;

    const [sidebarCollapsed, setSidebarCollapsed] = useState(() => {
        if (typeof window === 'undefined') return false;
        return window.localStorage.getItem('vc_sidebar_collapsed') === '1';
    });
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem('vc_sidebar_collapsed', sidebarCollapsed ? '1' : '0');
        }
    }, [sidebarCollapsed]);

    return (
        <div className="min-h-screen bg-[#f4f7fb] text-slate-900 flex flex-col font-sans antialiased">
            <SeoHead title={pageTitle} />
            {/* Banner Kembali ke Admin jika sedang Login As */}
            <ReturnToAdminBanner />

            <div className="flex flex-1 min-h-0 relative">
                {/* Mobile Backdrop */}
                {mobileOpen && (
                    <div
                        className="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 lg:hidden"
                        onClick={() => setMobileOpen(false)}
                    />
                )}

                {/* Navigasi Sidebar Sesuai Hak Akses (Scope Terpisah, Collapsible + Responsive) */}
                {isAdmin ? (
                    <AdminSidebar
                        activeTab={activeTab}
                        collapsed={sidebarCollapsed}
                        mobileOpen={mobileOpen}
                        onCloseMobile={() => setMobileOpen(false)}
                    />
                ) : (
                    <UserSidebar
                        activeTab={activeTab}
                        collapsed={sidebarCollapsed}
                        mobileOpen={mobileOpen}
                        onCloseMobile={() => setMobileOpen(false)}
                    />
                )}

                {/* Area Konten Utama */}
                <div className="flex-1 flex flex-col min-w-0">
                    {/* Header Bilah Atas Terpadu Modern Glass White */}
                    <header className="h-16 bg-white/90 backdrop-blur-md text-slate-900 border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30">
                        <div className="flex items-center space-x-3 min-w-0">
                            {/* Tombol Toggle Mobile Drawer (< lg) */}
                            <button
                                type="button"
                                onClick={() => setMobileOpen(true)}
                                className="lg:hidden p-2 rounded-button text-slate-600 hover:text-honk-blue hover:bg-blue-50 transition"
                                aria-label="Buka Navigasi"
                            >
                                <Menu className="w-5 h-5" />
                            </button>

                            {/* Tombol Collapse / Expand Sidebar Desktop (>= lg) */}
                            <button
                                type="button"
                                onClick={() => setSidebarCollapsed((prev) => !prev)}
                                className="hidden lg:inline-flex items-center justify-center p-2 rounded-button text-slate-500 hover:text-honk-blue hover:bg-blue-50 transition"
                                title={sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'}
                                aria-label={sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'}
                            >
                                {sidebarCollapsed ? (
                                    <PanelLeftOpen className="w-5 h-5" />
                                ) : (
                                    <PanelLeftClose className="w-5 h-5" />
                                )}
                            </button>

                            <h1 className="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight truncate">
                                {pageTitle}
                            </h1>
                        </div>

                        <div className="flex items-center space-x-3 sm:space-x-4 text-sm flex-shrink-0">
                            {/* Status Kredit Pengguna */}
                            {!isAdmin && (
                                <Link
                                    href="/billing"
                                    className="hidden sm:flex items-center space-x-2 px-3 py-1.5 rounded-button bg-blue-50 text-honk-blue border border-blue-200 font-bold text-xs hover:bg-blue-100 transition"
                                >
                                    <Coins className="w-3.5 h-3.5 text-honk-blue" />
                                    <span>
                                        {user?.ai_credits ? Number(user.ai_credits).toLocaleString('id-ID') : 0} Kredit AI
                                    </span>
                                </Link>
                            )}

                            {/* Status Label Peran / Tingkat Paket + Foto Profil */}
                            <Link href="/profile" className="flex items-center space-x-2.5 group">
                                <span
                                    className={`hidden sm:inline-flex text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-button border ${
                                        user?.role === 'admin'
                                            ? 'bg-blue-50 text-honk-blue border-blue-200'
                                            : user?.plan === 'pro'
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : 'bg-slate-100 text-slate-600 border-slate-200'
                                    }`}
                                >
                                    {user?.role === 'admin'
                                        ? 'Administrator'
                                        : planName || (user?.plan === 'pro' ? 'Paket Pro' : 'Paket Pemula')}
                                </span>

                                {user?.avatar_url ? (
                                    <img
                                        src={user.avatar_url}
                                        alt={user.name}
                                        className="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-xs"
                                    />
                                ) : (
                                    <div className="w-8 h-8 rounded-full bg-honk-blue text-white flex items-center justify-center text-xs font-bold uppercase shadow-xs">
                                        {user?.name ? user.name.slice(0, 2) : 'US'}
                                    </div>
                                )}

                                <span className="text-xs sm:text-sm font-bold text-slate-800 hidden md:inline group-hover:text-honk-blue transition">
                                    {user?.name || 'Pengguna'}
                                </span>
                            </Link>
                        </div>
                    </header>

                    {/* Pesan Kilat (Flash Notification) Jika Ada */}
                    {(flash?.message || flash?.success) && (
                        <div className="mx-4 sm:mx-6 lg:mx-8 mt-5 p-4 rounded-[12px] bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center space-x-2 shadow-soft">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 flex-shrink-0" />
                            <span>{flash.message || flash.success}</span>
                        </div>
                    )}
                    {flash?.error && (
                        <div className="mx-4 sm:mx-6 lg:mx-8 mt-5 p-4 rounded-[12px] bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center space-x-2 shadow-soft">
                            <AlertCircle className="w-4 h-4 text-rose-600 flex-shrink-0" />
                            <span>{flash.error}</span>
                        </div>
                    )}

                    {/* Konten Halaman */}
                    <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full space-y-6">
                        {children}
                    </main>
                </div>
            </div>

            {/* Widget Push Notifikasi & Pop-Up untuk Pengguna */}
            {!isAdmin && <PushNotificationWidget />}
            {!isAdmin && <GlobalPopupModal />}
        </div>
    );
}
