import React, { useEffect, useState } from 'react';
import { Link, usePage, router } from '@inertiajs/react';
import { Layers, ArrowRight, Menu, X, User } from 'lucide-react';

export default function LandingNavbar({ transparentOnTop = false }) {
    const { auth, site_settings } = usePage().props;
    const identity = site_settings?.identity || {};
    const siteName = identity.site_name || 'VIBECODER';
    const siteBadge = identity.site_badge || 'PaaS';
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const [scrollProgress, setScrollProgress] = useState(0);

    useEffect(() => {
        const handleScroll = () => {
            const y = window.scrollY || 0;
            setScrolled(y > 20);
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            setScrollProgress(docHeight > 0 ? Math.min(100, Math.round((y / docHeight) * 100)) : 0);
        };
        handleScroll();
        window.addEventListener('scroll', handleScroll, { passive: true });
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    const handleSectionClick = (sectionId) => {
        setMobileMenuOpen(false);
        const element = document.getElementById(sectionId);
        if (element) {
            element.scrollIntoView({ behavior: 'smooth' });
        } else {
            router.visit(`/#${sectionId}`);
        }
    };

    const dashboardHref = auth?.user?.role === 'admin' ? '/admin/dashboard' : '/dashboard';

    const headerBgClass = transparentOnTop
        ? scrolled
            ? 'fixed top-0 left-0 right-0 bg-[#0a2d5e]/90 backdrop-blur-xl text-white shadow-lg shadow-blue-950/25 border-b border-white/15'
            : 'fixed top-0 left-0 right-0 bg-gradient-to-b from-[#071e3d]/60 to-transparent text-white border-b border-white/10'
        : scrolled
        ? 'sticky top-0 bg-[#0a2d5e]/95 backdrop-blur-xl text-white shadow-lg shadow-blue-950/25 border-b border-white/15'
        : 'sticky top-0 bg-[#0b346c]/95 backdrop-blur-md text-white border-b border-white/15 shadow-sm';

    return (
        <header
            className={`z-50 w-full transition-all duration-300 ${headerBgClass}`}
        >
            <div
                className={`max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between transition-all duration-300 ${
                    scrolled ? 'h-16' : 'h-20'
                }`}
            >
                {/* Brand Logo Murni Tanpa Kotak/Border + Nama Platform */}
                <Link
                    href="/"
                    className="flex items-center space-x-3 text-left focus:outline-none group min-w-0"
                >
                    {identity.logo_url ? (
                        <img
                            src={identity.logo_url}
                            alt={siteName}
                            className="h-9 sm:h-10 w-auto max-w-[140px] object-contain group-hover:scale-105 transition flex-shrink-0"
                        />
                    ) : (
                        <div className="w-9 h-9 bg-white/15 border border-white/25 text-white rounded-button flex items-center justify-center shadow-soft group-hover:scale-105 transition flex-shrink-0">
                            <Layers className="w-5 h-5 stroke-[2.2]" />
                        </div>
                    )}
                    <div className="flex items-center space-x-2 min-w-0">
                        <span className="font-extrabold text-lg sm:text-xl tracking-tight text-white uppercase truncate">
                            {siteName}
                        </span>
                        {siteBadge && (
                            <span className="text-[10px] bg-white/15 text-sky-200 border border-white/25 font-extrabold px-2 py-0.5 rounded-button uppercase tracking-wider flex-shrink-0">
                                {siteBadge}
                            </span>
                        )}
                    </div>
                </Link>

                {/* Navigasi Utama Santai & Jelas */}
                <nav className="hidden lg:flex items-center space-x-6 text-sm font-semibold text-blue-100/90">
                    <button
                        type="button"
                        onClick={() => handleSectionClick('fitur')}
                        className="hover:text-white transition focus:outline-none"
                    >
                        Fitur
                    </button>
                    <button
                        type="button"
                        onClick={() => handleSectionClick('arsitektur')}
                        className="hover:text-white transition focus:outline-none"
                    >
                        Cara Kerja
                    </button>
                    <button
                        type="button"
                        onClick={() => handleSectionClick('harga')}
                        className="hover:text-white transition focus:outline-none"
                    >
                        Harga
                    </button>
                    <button
                        type="button"
                        onClick={() => handleSectionClick('testimoni')}
                        className="hover:text-white transition focus:outline-none"
                    >
                        Testimoni
                    </button>
                    <Link
                        href="/artikel"
                        className="hover:text-white transition focus:outline-none"
                    >
                        Artikel
                    </Link>
                    <button
                        type="button"
                        onClick={() => handleSectionClick('faq')}
                        className="hover:text-white transition focus:outline-none"
                    >
                        FAQ
                    </button>
                </nav>

                {/* Tombol Aksi Autentikasi Kontras Bersih */}
                <div className="hidden lg:flex items-center space-x-3 flex-shrink-0">
                    {auth?.user ? (
                        <Link
                            href={dashboardHref}
                            className="bg-white text-[#0b3b75] hover:bg-sky-50 font-extrabold text-xs uppercase tracking-wider px-5 py-2.5 rounded-full shadow-lg shadow-blue-950/20 transition flex items-center space-x-2"
                        >
                            <User className="w-4 h-4 text-[#0b3b75]" />
                            <span>Buka Dasbor {auth.user.role === 'admin' ? 'Admin' : 'Pengguna'}</span>
                        </Link>
                    ) : (
                        <>
                            <Link
                                href="/login"
                                className="text-white/90 hover:text-white font-bold text-sm px-3 py-2 transition"
                            >
                                Masuk
                            </Link>
                            <Link
                                href="/register"
                                className="bg-white text-[#0b3b75] hover:bg-sky-50 font-extrabold text-xs uppercase tracking-wider px-5 py-2.5 rounded-full shadow-lg shadow-blue-950/20 transition flex items-center space-x-1.5"
                            >
                                <span>Daftar Gratis</span>
                                <ArrowRight className="w-3.5 h-3.5 text-[#0b3b75]" />
                            </Link>
                        </>
                    )}
                </div>

                {/* Mobile Menu Toggle Button */}
                <div className="lg:hidden flex items-center">
                    <button
                        type="button"
                        onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                        className="text-white hover:bg-white/15 p-2 rounded-button transition focus:outline-none"
                        aria-label="Toggle Menu"
                    >
                        {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
                    </button>
                </div>
            </div>

            {/* Glue Scroll Progress Indicator */}
            <div className="h-[2px] w-full bg-transparent overflow-hidden">
                <div
                    className="h-full bg-gradient-to-r from-sky-300 via-blue-400 to-white transition-all duration-150"
                    style={{ width: `${scrollProgress}%` }}
                />
            </div>

            {/* Mobile Dropdown Nav */}
            {mobileMenuOpen && (
                <div className="lg:hidden bg-[#0a2d5e] border-t border-white/15 text-white px-4 pt-3 pb-6 space-y-2 shadow-xl">
                    {[
                        { label: 'Fitur', id: 'fitur' },
                        { label: 'Cara Kerja', id: 'arsitektur' },
                        { label: 'Harga', id: 'harga' },
                        { label: 'Testimoni', id: 'testimoni' },
                    ].map((item) => (
                        <button
                            key={item.id}
                            type="button"
                            onClick={() => handleSectionClick(item.id)}
                            className="block w-full text-left font-semibold text-blue-100 hover:text-white hover:bg-white/10 px-3 py-2 rounded-button transition"
                        >
                            {item.label}
                        </button>
                    ))}
                    <Link
                        href="/artikel"
                        onClick={() => setMobileMenuOpen(false)}
                        className="block w-full text-left font-semibold text-blue-100 hover:text-white hover:bg-white/10 px-3 py-2 rounded-button transition"
                    >
                        Artikel
                    </Link>
                    <button
                        type="button"
                        onClick={() => handleSectionClick('faq')}
                        className="block w-full text-left font-semibold text-blue-100 hover:text-white hover:bg-white/10 px-3 py-2 rounded-button transition"
                    >
                        FAQ
                    </button>

                    <div className="pt-3 border-t border-white/15 flex flex-col space-y-2">
                        {auth?.user ? (
                            <Link
                                href={dashboardHref}
                                onClick={() => setMobileMenuOpen(false)}
                                className="w-full text-center bg-white hover:bg-sky-50 text-[#0b3b75] font-extrabold text-xs uppercase tracking-wider py-2.5 rounded-button shadow-soft"
                            >
                                Buka Dasbor
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href="/login"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="w-full text-center text-white border border-white/25 hover:bg-white/10 font-bold text-xs uppercase tracking-wider py-2.5 rounded-button transition"
                                >
                                    Masuk
                                </Link>
                                <Link
                                    href="/register"
                                    onClick={() => setMobileMenuOpen(false)}
                                    className="w-full text-center bg-white hover:bg-sky-50 text-[#0b3b75] font-extrabold text-xs uppercase tracking-wider py-2.5 rounded-button shadow-soft transition"
                                >
                                    Daftar Gratis
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            )}
        </header>
    );
}
