import React from 'react';
import { Link } from '@inertiajs/react';
import { ArrowRight, Sparkles } from 'lucide-react';
import ScrollReveal from './ScrollReveal';

export default function DynamicSections({ sections = [] }) {
    if (!sections || sections.length === 0) {
        return null;
    }

    const renderCta = (section) => {
        if (!section.cta_text) return null;
        const href = section.cta_url || '/';
        const isExternal = href.startsWith('http');
        const className =
            'inline-flex items-center space-x-2 px-6 py-3 rounded-button bg-honk-blue text-white hover:bg-blue-600 font-bold text-xs uppercase tracking-wider shadow-soft transition';

        if (isExternal) {
            return (
                <a href={href} target="_blank" rel="noopener noreferrer" className={className}>
                    <span>{section.cta_text}</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                </a>
            );
        }

        return (
            <Link href={href} className={className}>
                <span>{section.cta_text}</span>
                <ArrowRight className="w-3.5 h-3.5" />
            </Link>
        );
    };

    return (
        <>
            {sections.map((section) => {
                const bg = section.bg_color || '#ffffff';
                const fg = section.text_color || '#0f172a';
                const cards = section.metadata?.cards || [];

                return (
                    <section
                        key={section.id}
                        style={{ backgroundColor: bg, color: fg }}
                        className="relative py-16 sm:py-20 border-t border-black/5 overflow-hidden"
                    >
                        <div
                            className="absolute inset-0 pointer-events-none opacity-[0.04]"
                            style={{
                                backgroundImage: 'radial-gradient(currentColor 1px, transparent 1px)',
                                backgroundSize: '24px 24px',
                            }}
                        />
                        <ScrollReveal className="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                            {section.layout === 'left-image' || section.layout === 'right-image' ? (
                                <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                                    <div
                                        className={`lg:col-span-6 space-y-5 ${
                                            section.layout === 'left-image' ? 'lg:order-2' : 'lg:order-1'
                                        }`}
                                    >
                                        {section.title && (
                                            <h2 className="text-3xl font-extrabold tracking-tight leading-tight">
                                                {section.title}
                                            </h2>
                                        )}
                                        {section.subtitle && (
                                            <p className="text-base opacity-85 leading-relaxed">
                                                {section.subtitle}
                                            </p>
                                        )}
                                        {section.content && (
                                            <div
                                                className="rich-content opacity-90"
                                                dangerouslySetInnerHTML={{ __html: section.content }}
                                            />
                                        )}
                                        {section.cta_text && <div className="pt-2">{renderCta(section)}</div>}
                                    </div>

                                    <div
                                        className={`lg:col-span-6 ${
                                            section.layout === 'left-image' ? 'lg:order-1' : 'lg:order-2'
                                        }`}
                                    >
                                        {section.image_url ? (
                                            <img
                                                src={section.image_url}
                                                alt={section.title || 'Section illustration'}
                                                className="w-full rounded-[16px] shadow-elevated object-cover max-h-[440px]"
                                            />
                                        ) : (
                                            <div className="w-full h-64 rounded-[16px] bg-black/5 border border-black/10 flex items-center justify-center text-xs opacity-60">
                                                Belum ada gambar section
                                            </div>
                                        )}
                                    </div>
                                </div>
                            ) : section.layout === 'cards' ? (
                                <div className="space-y-10">
                                    <div className="text-center max-w-3xl mx-auto space-y-3">
                                        {section.title && (
                                            <h2 className="text-3xl font-extrabold tracking-tight">{section.title}</h2>
                                        )}
                                        {section.subtitle && (
                                            <p className="text-base opacity-80">{section.subtitle}</p>
                                        )}
                                    </div>

                                    {section.content && (
                                        <div
                                            className="rich-content max-w-3xl mx-auto text-center opacity-90"
                                            dangerouslySetInnerHTML={{ __html: section.content }}
                                        />
                                    )}

                                    {cards.length > 0 && (
                                        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                                            {cards.map((card, idx) => (
                                                <div
                                                    key={idx}
                                                    className="p-6 rounded-panel bg-white/90 text-slate-900 border border-slate-200 shadow-soft space-y-2"
                                                >
                                                    <h3 className="font-bold text-base">{card.title}</h3>
                                                    <p className="text-sm text-slate-600 leading-relaxed">
                                                        {card.description}
                                                    </p>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    {section.cta_text && <div className="text-center pt-2">{renderCta(section)}</div>}
                                </div>
                            ) : section.layout === 'banner' ? (
                                <div className="rounded-[20px] p-8 sm:p-12 border border-black/10 bg-black/5 flex flex-col md:flex-row md:items-center md:justify-between gap-8">
                                    <div className="space-y-3 max-w-2xl">
                                        {section.title && (
                                            <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight">
                                                {section.title}
                                            </h2>
                                        )}
                                        {section.subtitle && (
                                            <p className="text-sm sm:text-base opacity-85 leading-relaxed">
                                                {section.subtitle}
                                            </p>
                                        )}
                                        {section.content && (
                                            <div
                                                className="rich-content text-sm opacity-90"
                                                dangerouslySetInnerHTML={{ __html: section.content }}
                                            />
                                        )}
                                    </div>
                                    <div className="flex items-center space-x-4 flex-shrink-0">
                                        {section.image_url && (
                                            <img
                                                src={section.image_url}
                                                alt={section.title || ''}
                                                className="w-24 h-24 rounded-[12px] object-cover shadow-soft hidden sm:block"
                                            />
                                        )}
                                        {renderCta(section)}
                                    </div>
                                </div>
                            ) : (
                                /* center default */
                                <div className="max-w-4xl mx-auto text-center space-y-5">
                                    {section.title && (
                                        <h2 className="text-3xl font-extrabold tracking-tight">{section.title}</h2>
                                    )}
                                    {section.subtitle && (
                                        <p className="text-base opacity-85 leading-relaxed">{section.subtitle}</p>
                                    )}
                                    {section.image_url && (
                                        <div className="py-2">
                                            <img
                                                src={section.image_url}
                                                alt={section.title || ''}
                                                className="mx-auto rounded-[16px] shadow-elevated max-h-[420px] object-cover"
                                            />
                                        </div>
                                    )}
                                    {section.content && (
                                        <div
                                            className="rich-content text-left max-w-3xl mx-auto opacity-95"
                                            dangerouslySetInnerHTML={{ __html: section.content }}
                                        />
                                    )}
                                    {section.cta_text && <div className="pt-3">{renderCta(section)}</div>}
                                </div>
                            )}
                        </ScrollReveal>
                    </section>
                );
            })}
        </>
    );
}
