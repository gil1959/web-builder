import React, { useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { X, ArrowRight } from 'lucide-react';

function normalizePattern(p) {
    let val = (p || '').trim();
    if (!val) return '';
    if (!val.startsWith('/')) val = '/' + val;
    if (val.length > 1 && val.endsWith('/')) val = val.slice(0, -1);
    return val;
}

function normalizePath(path) {
    let val = (path || '/').trim();
    if (!val) val = '/';
    if (val.length > 1 && val.endsWith('/')) val = val.slice(0, -1);
    return val;
}

function pathMatches(pattern, rawPath) {
    const p = normalizePattern(pattern);
    const path = normalizePath(rawPath);
    if (!p) return false;

    if (p.includes('*')) {
        if (p.endsWith('/*')) {
            const base = p.slice(0, -2);
            if (path === base) return true;
        }
        const escaped = p.replace(/[.+?^${}()|[\]\\]/g, '\\$&');
        const re = new RegExp('^' + escaped.replace(/\*/g, '.*') + '$');
        return re.test(path);
    }

    if (path === p) return true;
    if (p === '/') return path === '/';
    return path.startsWith(p + '/');
}

function normalizeButtonHref(raw) {
    const u = (raw || '').trim();
    if (!u) return '/';
    if (/^www\./i.test(u)) return `https://${u}`;
    if (/^https?:\/\//i.test(u) || u.startsWith('/')) return u;
    return `/${u}`;
}

export default function GlobalPopupModal() {
    const { props, url } = usePage();
    const popup = props.site_settings?.popup_widget;
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        if (!popup || !popup.is_enabled || typeof window === 'undefined') {
            setVisible(false);
            return;
        }

        const nowIso = new Date().toISOString();
        if (popup.start_at && nowIso < popup.start_at) return;
        if (popup.end_at && nowIso > popup.end_at) return;

        const isMobile = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
        if (isMobile && !popup.show_on_mobile) return;
        if (!isMobile && !popup.show_on_desktop) return;

        const currentPath = window.location.pathname || '/';
        const includes = Array.isArray(popup.include_paths) ? popup.include_paths : [];
        const excludes = Array.isArray(popup.exclude_paths) ? popup.exclude_paths : [];

        const included = includes.length > 0 ? includes.some((pp) => pathMatches(pp, currentPath)) : true;
        const excluded = excludes.length > 0 ? excludes.some((pp) => pathMatches(pp, currentPath)) : false;
        if (!included || excluded) return;

        const storageKey = `vc_popup_${popup.id}_shown`;
        if (popup.frequency === 'once_per_session' && sessionStorage.getItem(storageKey)) {
            return;
        }
        if (popup.frequency === 'once_per_day') {
            const stamp = localStorage.getItem(storageKey);
            if (stamp) {
                try {
                    const last = new Date(stamp);
                    const now = new Date();
                    if (
                        last.getFullYear() === now.getFullYear() &&
                        last.getMonth() === now.getMonth() &&
                        last.getDate() === now.getDate()
                    ) {
                        return;
                    }
                } catch (e) {}
            }
        }

        const delayMs = Math.max(0, Number(popup.delay_seconds || 0)) * 1000;
        const timer = window.setTimeout(() => {
            setVisible(true);
            const nowStamp = new Date().toISOString();
            if (popup.frequency === 'once_per_session') {
                sessionStorage.setItem(storageKey, nowStamp);
            } else if (popup.frequency === 'once_per_day') {
                localStorage.setItem(storageKey, nowStamp);
            }
        }, delayMs);

        return () => window.clearTimeout(timer);
    }, [popup?.id, popup?.is_enabled, url]);

    if (!visible || !popup) {
        return null;
    }

    const renderButton = (text, link, isPrimary) => {
        if (!text || !link) return null;
        const href = normalizeButtonHref(link);
        const isExt = /^https?:\/\//i.test(href);
        const cls = isPrimary
            ? 'inline-flex items-center justify-center space-x-1.5 rounded-[10px] bg-honk-blue hover:bg-blue-600 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-soft transition'
            : 'inline-flex items-center justify-center rounded-[10px] border border-slate-300 bg-white hover:bg-slate-50 px-5 py-2.5 text-xs font-bold text-slate-700 transition';

        if (isExt) {
            return (
                <a
                    href={href}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={() => setVisible(false)}
                    className={cls}
                >
                    <span>{text}</span>
                    {isPrimary && <ArrowRight className="w-3.5 h-3.5" />}
                </a>
            );
        }

        return (
            <Link href={href} onClick={() => setVisible(false)} className={cls}>
                <span>{text}</span>
                {isPrimary && <ArrowRight className="w-3.5 h-3.5" />}
            </Link>
        );
    };

    return (
        <div
            className="fixed inset-0 z-[9990] flex items-center justify-center px-4 font-sans"
            role="dialog"
            aria-modal="true"
            aria-label={popup.title || popup.name || 'Pengumuman'}
        >
            <div
                className="absolute inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                onClick={() => setVisible(false)}
            />

            <div className="relative w-full max-w-lg rounded-[20px] bg-white shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
                <button
                    type="button"
                    onClick={() => setVisible(false)}
                    className="absolute right-3 top-3 z-10 w-9 h-9 rounded-full bg-white/95 hover:bg-white border border-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center shadow-sm transition"
                    aria-label="Tutup Pop-Up"
                >
                    <X className="w-4 h-4" />
                </button>

                {popup.image_url && (
                    <img
                        src={popup.image_url}
                        alt={popup.title || 'Popup visual'}
                        className="w-full h-48 sm:h-52 object-cover border-b border-slate-100"
                    />
                )}

                <div className="p-6 sm:p-7 space-y-4">
                    {popup.title && (
                        <h3 className="text-xl font-extrabold text-slate-900 tracking-tight pr-6">
                            {popup.title}
                        </h3>
                    )}

                    {popup.body_format === 'text' ? (
                        popup.body_text && (
                            <div className="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                                {popup.body_text}
                            </div>
                        )
                    ) : (
                        popup.body_html && (
                            <div
                                className="rich-content text-sm text-slate-700"
                                dangerouslySetInnerHTML={{ __html: popup.body_html }}
                            />
                        )
                    )}

                    {(popup.primary_button_text || popup.secondary_button_text) && (
                        <div className="pt-2 flex flex-col sm:flex-row gap-3">
                            {renderButton(popup.primary_button_text, popup.primary_button_link, true)}
                            {renderButton(popup.secondary_button_text, popup.secondary_button_link, false)}
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
