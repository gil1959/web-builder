import React, { useMemo } from 'react';
import SeoHead from '../../Components/SeoHead';
import LandingNavbar from '../../Components/LandingNavbar';
import LandingFooter from '../../Components/LandingFooter';
import DynamicSections from '../../Components/DynamicSections';
import PushNotificationWidget from '../../Components/PushNotificationWidget';
import GlobalPopupModal from '../../Components/GlobalPopupModal';
import ScrollReveal from '../../Components/ScrollReveal';
import { ShieldCheck, Layers } from 'lucide-react';

export default function PageView({ page, pageConfig = {}, customSections = [] }) {
    const customMap = useMemo(() => {
        const m = {};
        for (const s of customSections || []) m[`custom_${s.id}`] = s;
        return m;
    }, [customSections]);

    const orderedKeys = useMemo(() => {
        const defaults = ['hero', 'legal_content'];
        const base =
            Array.isArray(pageConfig?.section_order) && pageConfig.section_order.length > 0
                ? [...pageConfig.section_order]
                : [...defaults];
        for (const k of defaults) {
            if (!base.includes(k)) base.push(k);
        }
        for (const s of customSections || []) {
            const k = `custom_${s.id}`;
            if (!base.includes(k)) base.push(k);
        }
        return base;
    }, [pageConfig?.section_order, customSections]);

    const renderSection = (key) => {
        if (key === 'hero') {
            return (
                <section
                    key="hero"
                    className={`relative overflow-hidden ${
                        orderedKeys[0] === 'hero' ? 'pt-32 pb-16' : 'py-16'
                    }`}
                    style={{
                        backgroundColor: pageConfig.hero_bg_color || '#0b3b75',
                        backgroundImage:
                            'linear-gradient(135deg, rgba(10, 37, 77, 0.9) 0%, rgba(0, 119, 230, 0.8) 55%, rgba(11, 59, 117, 0.92) 100%)',
                        color: pageConfig.hero_text_color || '#ffffff',
                    }}
                >
                    <div
                        className="absolute inset-0 pointer-events-none opacity-15"
                        style={{
                            backgroundImage: 'radial-gradient(rgba(255,255,255,0.8) 1px, transparent 1px)',
                            backgroundSize: '26px 26px',
                        }}
                    />
                    <div className="hidden md:flex absolute top-8 right-12 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slow pointer-events-none">
                        <ShieldCheck className="w-6 h-6 text-white/90" />
                    </div>
                    <div className="hidden md:flex absolute bottom-6 right-28 w-10 h-10 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slower pointer-events-none">
                        <Layers className="w-5 h-5 text-sky-200" />
                    </div>

                    <ScrollReveal className="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
                        <h1 className="text-3xl sm:text-4xl font-extrabold tracking-tight">
                            {page.title}
                        </h1>
                        {pageConfig.subtitle && (
                            <p className="text-sm sm:text-base opacity-90 max-w-2xl leading-relaxed">
                                {pageConfig.subtitle}
                            </p>
                        )}
                    </ScrollReveal>
                </section>
            );
        }

        if (key === 'legal_content') {
            return (
                <main key="legal_content" className="flex-1 max-w-4xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-12">
                    <ScrollReveal className="bg-white rounded-[20px] border border-slate-200/90 shadow-soft p-6 sm:p-10 space-y-6">
                        {pageConfig.banner_image_path_url && (
                            <img
                                src={pageConfig.banner_image_path_url}
                                alt={page.title}
                                className="w-full max-h-64 object-cover rounded-[12px] border border-slate-200"
                            />
                        )}

                        <div
                            className="rich-content text-slate-800"
                            dangerouslySetInnerHTML={{ __html: page.content }}
                        />

                        <div className="pt-6 border-t border-slate-100 text-xs text-slate-400">
                            Terakhir diperbarui:{' '}
                            {new Date(page.updated_at).toLocaleDateString('id-ID', {
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric',
                            })}
                        </div>
                    </ScrollReveal>
                </main>
            );
        }

        const customSec = customMap[key];
        if (customSec) {
            return <DynamicSections key={key} sections={[customSec]} />;
        }

        return null;
    };

    return (
        <div
            className="min-h-screen flex flex-col font-sans text-slate-900"
            style={{ backgroundColor: pageConfig.bg_color || '#f4f8ff' }}
        >
            <SeoHead
                title={page.title}
                description={page.meta_description || null}
            />

            <LandingNavbar transparentOnTop={orderedKeys[0] === 'hero'} />

            <div className="flex-1 flex flex-col">
                {orderedKeys.map((k) => renderSection(k))}
            </div>

            <LandingFooter />
            <PushNotificationWidget />
            <GlobalPopupModal />
        </div>
    );
}
