import React, { useState } from 'react';
import { Link } from '@inertiajs/react';
import SeoHead from '../../Components/SeoHead';
import LandingNavbar from '../../Components/LandingNavbar';
import LandingFooter from '../../Components/LandingFooter';
import PushNotificationWidget from '../../Components/PushNotificationWidget';
import GlobalPopupModal from '../../Components/GlobalPopupModal';
import ScrollReveal from '../../Components/ScrollReveal';
import {
    Calendar,
    Clock,
    Eye,
    ArrowLeft,
    Share2,
    Copy,
    Check,
    Tag,
    BookOpen,
    ChevronRight,
} from 'lucide-react';

export default function ArticleDetail({ article, relatedArticles = [], pageConfig = {} }) {
    const [copied, setCopied] = useState(false);

    const currentUrl = typeof window !== 'undefined' ? window.location.href : `/artikel/${article.slug}`;
    const keywordsList = (article.meta_keywords || '')
        .split(',')
        .map((k) => k.trim())
        .filter(Boolean);

    const handleCopyLink = () => {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            navigator.clipboard.writeText(currentUrl);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        }
    };

    const seoTitle = article.social_title || article.title;
    const seoDesc = article.social_description || article.meta_description || article.excerpt || '';
    const seoImage = article.seo_image_url || article.thumbnail_url || '';

    return (
        <div
            className="min-h-screen flex flex-col font-sans text-slate-900"
            style={{ backgroundColor: pageConfig.bg_color || '#f4f8ff' }}
        >
            <SeoHead
                title={article.title}
                description={seoDesc || null}
                keywords={article.meta_keywords || null}
                ogType="article"
                ogTitle={seoTitle}
                ogDescription={seoDesc || null}
                ogImage={seoImage || null}
            />

            <LandingNavbar />

            <main className="flex-1 max-w-4xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10 space-y-8">
                {/* Breadcrumb */}
                <nav className="flex items-center space-x-2 text-xs text-slate-500 font-medium">
                    <Link href="/" className="hover:text-honk-blue transition">
                        Beranda
                    </Link>
                    <ChevronRight className="w-3.5 h-3.5" />
                    <Link href="/artikel" className="hover:text-honk-blue transition">
                        Artikel
                    </Link>
                    {article.category && (
                        <>
                            <ChevronRight className="w-3.5 h-3.5" />
                            <Link
                                href={`/artikel?category=${encodeURIComponent(article.category)}`}
                                className="hover:text-honk-blue transition"
                            >
                                {article.category}
                            </Link>
                        </>
                    )}
                </nav>

                {/* Article Container */}
                <article className="bg-white rounded-[20px] border border-slate-200/90 shadow-soft overflow-hidden">
                    {/* Header */}
                    <div className="p-6 sm:p-10 space-y-5 border-b border-slate-100">
                        <div className="flex items-center flex-wrap gap-2.5">
                            {article.category && (
                                <span className="px-3 py-1 rounded-button bg-blue-50 text-honk-blue border border-blue-200 text-xs font-bold uppercase tracking-wider">
                                    {article.category}
                                </span>
                            )}
                            <span className="text-xs text-slate-400 flex items-center space-x-1">
                                <Calendar className="w-3.5 h-3.5" />
                                <span>
                                    {new Date(article.published_at || article.created_at).toLocaleDateString('id-ID', {
                                        day: 'numeric',
                                        month: 'long',
                                        year: 'numeric',
                                    })}
                                </span>
                            </span>
                            <span className="text-xs text-slate-400 flex items-center space-x-1">
                                <Clock className="w-3.5 h-3.5" />
                                <span>{article.reading_time || 1} menit baca</span>
                            </span>
                            <span className="text-xs text-slate-400 flex items-center space-x-1">
                                <Eye className="w-3.5 h-3.5" />
                                <span>{article.views_count || 0} kali dibaca</span>
                            </span>
                        </div>

                        <h1 className="text-2xl sm:text-4xl font-extrabold text-slate-900 leading-tight tracking-tight">
                            {article.title}
                        </h1>

                        {article.author && (
                            <div className="flex items-center justify-between pt-2">
                                <div className="flex items-center space-x-3">
                                    {article.author.avatar_url ? (
                                        <img
                                            src={article.author.avatar_url}
                                            alt={article.author.name}
                                            className="w-10 h-10 rounded-full object-cover border border-slate-200"
                                        />
                                    ) : (
                                        <div className="w-10 h-10 rounded-full bg-honk-blue/10 text-honk-blue flex items-center justify-center font-bold text-xs uppercase">
                                            {article.author.name.slice(0, 2)}
                                        </div>
                                    )}
                                    <div>
                                        <p className="text-sm font-bold text-slate-900">{article.author.name}</p>
                                        <p className="text-xs text-slate-500">Tim Editorial</p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    onClick={handleCopyLink}
                                    className="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-button bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
                                >
                                    {copied ? (
                                        <>
                                            <Check className="w-3.5 h-3.5 text-emerald-600" />
                                            <span className="text-emerald-700">Tautan Disalin</span>
                                        </>
                                    ) : (
                                        <>
                                            <Share2 className="w-3.5 h-3.5" />
                                            <span>Bagikan</span>
                                        </>
                                    )}
                                </button>
                            </div>
                        )}
                    </div>

                    {/* Thumbnail Image */}
                    {(article.thumbnail_url || article.seo_image_url) && (
                        <div className="bg-slate-100 border-b border-slate-100">
                            <img
                                src={article.thumbnail_url || article.seo_image_url}
                                alt={article.title}
                                className="w-full max-h-[480px] object-cover"
                            />
                        </div>
                    )}

                    {/* Rich Text Body (1:1 identical rendering with Tiptap Editor) */}
                    <div className="p-6 sm:p-10">
                        <div
                            className="rich-content text-slate-800"
                            dangerouslySetInnerHTML={{ __html: article.content }}
                        />

                        {/* Keywords / Tags */}
                        {keywordsList.length > 0 && (
                            <div className="mt-10 pt-6 border-t border-slate-200 flex flex-wrap items-center gap-2">
                                <span className="flex items-center space-x-1 text-xs font-bold text-slate-500 mr-1">
                                    <Tag className="w-3.5 h-3.5" />
                                    <span>Topik:</span>
                                </span>
                                {keywordsList.map((kw, idx) => (
                                    <Link
                                        key={idx}
                                        href={`/artikel?search=${encodeURIComponent(kw)}`}
                                        className="px-2.5 py-1 rounded-button bg-slate-100 hover:bg-blue-50 hover:text-honk-blue text-xs font-semibold text-slate-600 transition"
                                    >
                                        {kw}
                                    </Link>
                                ))}
                            </div>
                        )}

                        {/* Share Strip */}
                        <div className="mt-8 p-4 rounded-[12px] bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <span className="text-xs font-bold text-slate-700">Bagikan artikel ini:</span>
                            <div className="flex items-center flex-wrap gap-2">
                                <a
                                    href={`https://wa.me/?text=${encodeURIComponent(article.title + ' - ' + currentUrl)}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="px-3 py-1.5 rounded-button bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition"
                                >
                                    WhatsApp
                                </a>
                                <a
                                    href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(currentUrl)}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="px-3 py-1.5 rounded-button bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition"
                                >
                                    Facebook
                                </a>
                                <a
                                    href={`https://twitter.com/intent/tweet?text=${encodeURIComponent(article.title)}&url=${encodeURIComponent(currentUrl)}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="px-3 py-1.5 rounded-button bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition"
                                >
                                    X / Twitter
                                </a>
                                <button
                                    type="button"
                                    onClick={handleCopyLink}
                                    className="inline-flex items-center space-x-1 px-3 py-1.5 rounded-button bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold transition"
                                >
                                    {copied ? <Check className="w-3.5 h-3.5 text-emerald-600" /> : <Copy className="w-3.5 h-3.5" />}
                                    <span>{copied ? 'Tersalin' : 'Salin Link'}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>

                {/* Related Articles */}
                {relatedArticles.length > 0 && (
                    <section className="space-y-4 pt-4">
                        <div className="flex items-center justify-between">
                            <h2 className="text-xl font-extrabold text-slate-900">Artikel Terkait Lainnya</h2>
                            <Link
                                href="/artikel"
                                className="inline-flex items-center space-x-1 text-xs font-bold text-honk-blue hover:underline"
                            >
                                <ArrowLeft className="w-3.5 h-3.5" />
                                <span>Semua Artikel</span>
                            </Link>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                            {relatedArticles.map((rel) => (
                                <Link
                                    key={rel.id}
                                    href={`/artikel/${rel.slug}`}
                                    className="bg-white rounded-[14px] border border-slate-200 overflow-hidden shadow-soft hover:shadow-elevated transition group"
                                >
                                    <div className="h-36 bg-slate-100 overflow-hidden">
                                        {rel.thumbnail_url || rel.seo_image_url ? (
                                            <img
                                                src={rel.thumbnail_url || rel.seo_image_url}
                                                alt={rel.title}
                                                className="w-full h-full object-cover group-hover:scale-105 transition"
                                            />
                                        ) : (
                                            <div className="w-full h-full flex items-center justify-center bg-slate-100">
                                                <BookOpen className="w-8 h-8 text-slate-300" />
                                            </div>
                                        )}
                                    </div>
                                    <div className="p-4 space-y-2">
                                        {rel.category && (
                                            <span className="text-[10px] font-bold uppercase text-honk-blue">
                                                {rel.category}
                                            </span>
                                        )}
                                        <h3 className="font-bold text-sm text-slate-900 line-clamp-2 group-hover:text-honk-blue transition">
                                            {rel.title}
                                        </h3>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </main>

            <LandingFooter />
            <PushNotificationWidget />
            <GlobalPopupModal />
        </div>
    );
}
