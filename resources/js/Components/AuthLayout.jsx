import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import SeoHead from './SeoHead';
import { Layers, ArrowLeft, Cpu, ShieldCheck, Code2, Smartphone } from 'lucide-react';
import DynamicSections from './DynamicSections';
import GlobalPopupModal from './GlobalPopupModal';
import ScrollReveal from './ScrollReveal';

export default function AuthLayout({
    children,
    title,
    subtitle,
    headTitle,
    backUrl = '/',
    backText = 'Kembali ke Beranda',
    pageConfig = null,
    customSections = [],
}) {
    const { site_settings } = usePage().props;
    const identity = site_settings?.identity || {};
    const contact = site_settings?.contact || {};
    const siteName = identity.site_name || 'VIBECODER';
    const siteBadge = identity.site_badge || 'PaaS';

    const bgColor = pageConfig?.bg_color || '#0b3b75';
    const cardBgColor = pageConfig?.card_bg_color || '#ffffff';
    const displayTitle = pageConfig?.title || title;
    const displaySubtitle = pageConfig?.subtitle || subtitle;
    const bannerImage = pageConfig?.banner_image_path_url || null;

    const customMap = {};
    for (const sec of customSections || []) {
        customMap[`custom_${sec.id}`] = sec;
    }

    const baseOrder = Array.isArray(pageConfig?.section_order) && pageConfig.section_order.length > 0
        ? pageConfig.section_order
        : ['auth_card'];

    const orderedKeys = [...baseOrder];
    if (!orderedKeys.includes('auth_card')) orderedKeys.unshift('auth_card');
    for (const sec of customSections || []) {
        const k = `custom_${sec.id}`;
        if (!orderedKeys.includes(k)) orderedKeys.push(k);
    }

    return (
        <div
            className="min-h-screen text-white font-sans flex flex-col justify-between relative overflow-hidden"
            style={{
                backgroundColor: bgColor,
                backgroundImage:
                    'linear-gradient(135deg, rgba(10, 37, 77, 0.85) 0%, rgba(0, 119, 230, 0.55) 55%, rgba(11, 59, 117, 0.9) 100%)',
            }}
        >
            <SeoHead title={headTitle || displayTitle} />

            {/* Dekorasi SVG Dot-Grid & Floating Icon Accents */}
            <div
                className="absolute inset-0 pointer-events-none opacity-15"
                style={{
                    backgroundImage: 'radial-gradient(rgba(255,255,255,0.7) 1px, transparent 1px)',
                    backgroundSize: '26px 26px',
                }}
            />
            <div className="absolute -top-32 -right-32 w-96 h-96 rounded-full bg-white/10 pointer-events-none blur-3xl"></div>
            <div className="absolute -bottom-32 -left-32 w-96 h-96 rounded-full bg-sky-300/20 pointer-events-none blur-3xl"></div>

            {/* Medali Ikon Dekoratif Melayang Desktop */}
            <div className="hidden lg:flex absolute top-32 left-16 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slow pointer-events-none">
                <Cpu className="w-6 h-6 text-white/90" />
            </div>
            <div className="hidden lg:flex absolute bottom-32 left-24 w-11 h-11 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slower pointer-events-none">
                <Code2 className="w-5 h-5 text-white/90" />
            </div>
            <div className="hidden lg:flex absolute top-40 right-20 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slower pointer-events-none">
                <ShieldCheck className="w-6 h-6 text-white/90" />
            </div>
            <div className="hidden lg:flex absolute bottom-28 right-16 w-11 h-11 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slow pointer-events-none">
                <Smartphone className="w-5 h-5 text-white/90" />
            </div>

            {/* Bilah Atas Autentikasi dengan Logo Murni */}
            <header className="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                <Link href="/" className="flex items-center space-x-3 group min-w-0">
                    {identity.logo_url ? (
                        <img
                            src={identity.logo_url}
                            alt={siteName}
                            className="h-9 sm:h-10 w-auto max-w-[140px] object-contain group-hover:scale-105 transition flex-shrink-0"
                        />
                    ) : (
                        <div className="w-10 h-10 bg-white text-honk-blue rounded-button flex items-center justify-center shadow-soft group-hover:scale-105 transition flex-shrink-0">
                            <Layers className="w-6 h-6 stroke-[2.2]" />
                        </div>
                    )}
                    <div className="flex items-center space-x-2 min-w-0">
                        <span className="font-extrabold text-xl tracking-tight text-white uppercase truncate">
                            {siteName}
                        </span>
                        {siteBadge && (
                            <span className="text-[11px] bg-white/20 text-white border border-white/25 font-extrabold px-2 py-0.5 rounded-button uppercase tracking-wider flex-shrink-0">
                                {siteBadge}
                            </span>
                        )}
                    </div>
                </Link>

                <Link
                    href={backUrl}
                    className="text-xs font-bold text-white/95 hover:text-white uppercase tracking-wider flex items-center space-x-1.5 py-2 px-3.5 rounded-button bg-white/15 hover:bg-white/25 backdrop-blur-sm border border-white/20 transition flex-shrink-0"
                >
                    <ArrowLeft className="w-3.5 h-3.5" />
                    <span>{backText}</span>
                </Link>
            </header>

            {/* Render Section sesuai urutan drag-and-drop */}
            <div className="relative z-10 flex-1 flex flex-col justify-center">
                {orderedKeys.map((key) => {
                    if (key === 'auth_card') {
                        return (
                            <main key="auth_card" className="w-full max-w-md mx-auto my-auto px-4 py-8">
                                <ScrollReveal variant="zoom-in">
                                    <div
                                        className="text-honk-carbon rounded-[20px] p-7 sm:p-10 shadow-2xl border border-white/30"
                                        style={{ backgroundColor: cardBgColor }}
                                    >
                                        {bannerImage && (
                                            <div className="mb-6 rounded-[12px] overflow-hidden border border-slate-200">
                                                <img src={bannerImage} alt={displayTitle} className="w-full h-32 object-cover" />
                                            </div>
                                        )}

                                        <div className="text-center mb-8">
                                            <h1 className="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                                {displayTitle}
                                            </h1>
                                            {displaySubtitle && (
                                                <p className="text-sm text-slate-600 mt-2 leading-relaxed">
                                                    {displaySubtitle}
                                                </p>
                                            )}
                                        </div>

                                        {children}
                                    </div>
                                </ScrollReveal>
                            </main>
                        );
                    }
                    const sec = customMap[key];
                    if (sec) {
                        return <DynamicSections key={key} sections={[sec]} />;
                    }
                    return null;
                })}
            </div>

            {/* Footer Minimal Bawah */}
            <footer className="relative z-10 py-6 text-center text-xs text-white/85">
                <p>{contact.footer_copyright || '© 2026 VibeCoder AI Platform. Seluruh hak cipta dilindungi undang undang.'}</p>
            </footer>

            <GlobalPopupModal />
        </div>
    );
}
