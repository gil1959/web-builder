import React, { useMemo, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import SeoHead from '../../Components/SeoHead';
import LandingNavbar from '../../Components/LandingNavbar';
import LandingFooter from '../../Components/LandingFooter';
import DynamicSections from '../../Components/DynamicSections';
import PushNotificationWidget from '../../Components/PushNotificationWidget';
import GlobalPopupModal from '../../Components/GlobalPopupModal';
import ScrollReveal from '../../Components/ScrollReveal';
import { Search, Calendar, Clock, Eye, ArrowRight, BookOpen, Layers, Sparkles } from 'lucide-react';

export default function Articles({
    articles = { data: [] },
    categories = [],
    filters = {},
    pageConfig = {},
    customSections = [],
}) {
    const [search, setSearch] = useState(filters.search || '');
    const activeCategory = filters.category || '';

    const applyFilter = (params = {}) => {
        const q = {
            search,
            category: activeCategory,
            ...params,
        };
        Object.keys(q).forEach((k) => {
            if (!q[k]) delete q[k];
        });
        router.get('/artikel', q, { preserveState: true, replace: true });
    };

    const handleSearch = (e) => {
        e.preventDefault();
        applyFilter({ search });
    };

    const customMap = useMemo(() => {
        const m = {};
        for (const s of customSections || []) m[`custom_${s.id}`] = s;
        return m;
    }, [customSections]);

    const orderedKeys = useMemo(() => {
        const defaults = ['hero', 'articles_list'];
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
                    className={`relative border-b border-blue-900/20 overflow-hidden ${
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
                    <div className="hidden lg:flex absolute top-8 right-12 w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slow pointer-events-none">
                        <Layers className="w-6 h-6 text-white/90" />
                    </div>
                    <div className="hidden lg:flex absolute bottom-8 right-28 w-10 h-10 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 items-center justify-center animate-float-slower pointer-events-none">
                        <Sparkles className="w-5 h-5 text-sky-200" />
                    </div>

                    <div className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                            <ScrollReveal className="lg:col-span-8 space-y-4">
                                <h1 className="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight">
                                    {pageConfig.hero_title || 'Artikel & Wawasan Teknologi'}
                                </h1>
                                <p className="text-base sm:text-lg opacity-90 max-w-2xl leading-relaxed">
                                    {pageConfig.hero_subtitle ||
                                        'Panduan praktis pengembangan aplikasi web, optimasi AI builder, dan strategi transformasi digital bisnis.'}
                                </p>

                                {/* Search Bar */}
                                <form onSubmit={handleSearch} className="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2 max-w-lg">
                                    <div className="relative flex-1">
                                        <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                        <input
                                            type="text"
                                            value={search}
                                            onChange={(e) => setSearch(e.target.value)}
                                            placeholder="Cari judul atau topik artikel..."
                                            className="w-full pl-10 pr-4 py-3 rounded-button bg-white text-slate-900 placeholder-slate-400 text-sm focus:outline-none shadow-soft"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        className="px-6 py-3 rounded-button bg-white text-honk-blue hover:bg-blue-50 font-bold text-xs uppercase tracking-wider transition shadow-soft"
                                    >
                                        Cari Artikel
                                    </button>
                                </form>
                            </ScrollReveal>

                            {pageConfig.hero_image_path_url && (
                                <ScrollReveal variant="zoom-in" className="lg:col-span-4">
                                    <img
                                        src={pageConfig.hero_image_path_url}
                                        alt={pageConfig.hero_title}
                                        className="w-full rounded-[16px] shadow-xl object-cover max-h-60 border border-white/20"
                                    />
                                </ScrollReveal>
                            )}
                        </div>
                    </div>
                </section>
            );
        }

        if (key === 'articles_list') {
            return (
                <main key="articles_list" className="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-12 space-y-8 text-slate-900">
                    {/* Category Filter Pills */}
                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={() => applyFilter({ category: '' })}
                            className={`px-4 py-2 rounded-button text-xs font-bold transition ${
                                !activeCategory
                                    ? 'bg-honk-blue text-white shadow-soft'
                                    : 'bg-white text-slate-600 border border-slate-200 hover:bg-blue-50 hover:text-honk-blue'
                            }`}
                        >
                            Semua Kategori
                        </button>
                        {categories.map((cat) => (
                            <button
                                key={cat.category}
                                type="button"
                                onClick={() => applyFilter({ category: cat.category })}
                                className={`px-4 py-2 rounded-button text-xs font-bold transition ${
                                    activeCategory === cat.category
                                        ? 'bg-honk-blue text-white shadow-soft'
                                        : 'bg-white text-slate-600 border border-slate-200 hover:bg-blue-50 hover:text-honk-blue'
                                }`}
                            >
                                {cat.category} ({cat.total})
                            </button>
                        ))}
                    </div>

                    {/* Articles Grid */}
                    {articles.data && articles.data.length > 0 ? (
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                            {articles.data.map((article, idx) => (
                                <ScrollReveal key={article.id} delay={(idx % 3) * 70} className="h-full">
                                    <Link
                                        href={`/artikel/${article.slug}`}
                                        className="group bg-white rounded-[16px] border border-slate-200/90 overflow-hidden shadow-soft hover:shadow-elevated hover:border-honk-blue/40 transition flex flex-col justify-between h-full"
                                    >
                                        <div>
                                            <div className="aspect-[16/10] bg-slate-100 overflow-hidden relative">
                                                {article.thumbnail_url || article.seo_image_url ? (
                                                    <img
                                                        src={article.thumbnail_url || article.seo_image_url}
                                                        alt={article.title}
                                                        className="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                                    />
                                                ) : (
                                                    <div className="w-full h-full bg-gradient-to-br from-blue-50 to-slate-100 flex items-center justify-center">
                                                        <BookOpen className="w-10 h-10 text-honk-blue/40" />
                                                    </div>
                                                )}
                                                {article.category && (
                                                    <span className="absolute top-3 left-3 px-2.5 py-1 rounded-button bg-honk-blue text-white text-[10px] font-bold uppercase tracking-wider shadow-sm">
                                                        {article.category}
                                                    </span>
                                                )}
                                            </div>

                                            <div className="p-6 space-y-3">
                                                <div className="flex items-center flex-wrap gap-3 text-[11px] text-slate-400 font-medium">
                                                    <span className="flex items-center space-x-1">
                                                        <Calendar className="w-3.5 h-3.5" />
                                                        <span>
                                                            {new Date(article.published_at || article.created_at).toLocaleDateString('id-ID', {
                                                                day: 'numeric',
                                                                month: 'short',
                                                                year: 'numeric',
                                                            })}
                                                        </span>
                                                    </span>
                                                    <span className="flex items-center space-x-1">
                                                        <Clock className="w-3.5 h-3.5" />
                                                        <span>{article.reading_time || 1} menit baca</span>
                                                    </span>
                                                    <span className="flex items-center space-x-1">
                                                        <Eye className="w-3.5 h-3.5" />
                                                        <span>{article.views_count || 0}</span>
                                                    </span>
                                                </div>

                                                <h2 className="font-extrabold text-lg text-slate-900 leading-snug group-hover:text-honk-blue transition line-clamp-2">
                                                    {article.title}
                                                </h2>

                                                <p className="text-xs text-slate-600 leading-relaxed line-clamp-3">
                                                    {article.excerpt}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="px-6 pb-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-honk-blue">
                                            <span>Baca Selengkapnya</span>
                                            <ArrowRight className="w-4 h-4 group-hover:translate-x-1 transition" />
                                        </div>
                                    </Link>
                                </ScrollReveal>
                            ))}
                        </div>
                    ) : (
                        <div className="bg-white rounded-[16px] border border-slate-200 p-14 text-center space-y-3 shadow-soft">
                            <BookOpen className="w-10 h-10 text-slate-300 mx-auto" />
                            <h3 className="font-bold text-base text-slate-800">Belum Ada Artikel yang Cocok</h3>
                            <p className="text-xs text-slate-500">
                                Silakan coba kata kunci lain atau pilih semua kategori artikel.
                            </p>
                        </div>
                    )}

                    {/* Pagination */}
                    {articles.links && articles.links.length > 3 && (
                        <div className="flex justify-center pt-4">
                            <div className="flex items-center flex-wrap gap-1">
                                {articles.links.map((link, idx) => (
                                    <Link
                                        key={idx}
                                        href={link.url || '#'}
                                        className={`px-3.5 py-2 rounded-button text-xs font-bold transition ${
                                            link.active
                                                ? 'bg-honk-blue text-white shadow-soft'
                                                : link.url
                                                ? 'bg-white border border-slate-200 text-slate-700 hover:bg-blue-50 hover:text-honk-blue'
                                                : 'text-slate-300 cursor-not-allowed'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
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
            className="min-h-screen flex flex-col font-sans"
            style={{ backgroundColor: pageConfig.bg_color || '#f4f8ff' }}
        >
            <SeoHead title="Artikel & Wawasan Teknologi" />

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
