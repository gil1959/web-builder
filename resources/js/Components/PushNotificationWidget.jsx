import React, { useEffect, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { Bell, BellRing, X, CheckCircle2, ExternalLink } from 'lucide-react';

function normalizeActionUrl(rawUrl) {
    let u = (rawUrl || '').trim();
    if (!u || u === '#') return '/';
    if (/^www\./i.test(u)) {
        return `https://${u}`;
    }
    if (/^https?:\/\//i.test(u) || u.startsWith('/')) {
        return u;
    }
    return `/${u}`;
}

function isExternalActionUrl(url) {
    if (!/^https?:\/\//i.test(url)) return false;
    if (typeof window === 'undefined') return true;
    try {
        return new URL(url).origin !== window.location.origin;
    } catch (e) {
        return true;
    }
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

export default function PushNotificationWidget() {
    const { site_settings } = usePage().props;
    const widget = site_settings?.push_widget;

    const [isOpen, setIsOpen] = useState(false);
    const [notifications, setNotifications] = useState([]);
    const [permission, setPermission] = useState(
        typeof Notification !== 'undefined' ? Notification.permission : 'default'
    );
    const [isSubscribed, setIsSubscribed] = useState(false);
    const [isBusy, setIsBusy] = useState(false);
    const [statusMessage, setStatusMessage] = useState(null);

    useEffect(() => {
        if (!widget?.is_enabled) return;

        fetchFeed();
        checkSubscriptionState();
    }, [widget?.is_enabled]);

    const fetchFeed = async () => {
        try {
            const res = await axios.get('/push/feed');
            if (res.data?.notifications) {
                setNotifications(res.data.notifications);
            }
        } catch (e) {}
    };

    const checkSubscriptionState = async () => {
        if (typeof window === 'undefined' || !('serviceWorker' in navigator) || !('PushManager' in window)) {
            return;
        }
        try {
            const reg = await navigator.serviceWorker.getRegistration('/sw.js');
            if (reg) {
                reg.update().catch(() => {});
                const sub = await reg.pushManager.getSubscription();
                if (sub) {
                    setIsSubscribed(true);
                }
            }
        } catch (e) {}
    };

    const handleSubscribe = async () => {
        setIsBusy(true);
        setStatusMessage(null);

        try {
            if (typeof Notification === 'undefined') {
                setStatusMessage({ type: 'error', text: 'Peramban Anda tidak mendukung Web Notification.' });
                return;
            }

            const perm = await Notification.requestPermission();
            setPermission(perm);

            if (perm !== 'granted') {
                setStatusMessage({
                    type: 'error',
                    text: 'Izin notifikasi ditolak pada browser. Aktifkan lewat pengaturan situs browser Anda.',
                });
                return;
            }

            if ('serviceWorker' in navigator && 'PushManager' in window && widget?.vapid_public_key) {
                const registration = await navigator.serviceWorker.register('/sw.js');
                await navigator.serviceWorker.ready;

                let subscription = await registration.pushManager.getSubscription();
                if (!subscription) {
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(widget.vapid_public_key),
                    });
                }

                const jsonSub = subscription.toJSON();
                await axios.post('/push/subscribe', jsonSub);
                setIsSubscribed(true);
                setStatusMessage({
                    type: 'success',
                    text: 'Notifikasi browser berhasil diaktifkan untuk perangkat ini.',
                });

                try {
                    registration.showNotification('Notifikasi Diaktifkan', {
                        body: 'Anda akan menerima pembaruan penting secara langsung di perangkat ini.',
                    });
                } catch (e) {}
            } else {
                setIsSubscribed(true);
                setStatusMessage({ type: 'success', text: 'Izin notifikasi berhasil disimpan.' });
            }
        } catch (err) {
            setStatusMessage({
                type: 'error',
                text: 'Gagal mendaftarkan layanan push browser: ' + (err.message || 'Periksa izin HTTPS/localhost'),
            });
        } finally {
            setIsBusy(false);
        }
    };

    const handleUnsubscribe = async () => {
        setIsBusy(true);
        try {
            if ('serviceWorker' in navigator) {
                const reg = await navigator.serviceWorker.getRegistration('/sw.js');
                const sub = reg ? await reg.pushManager.getSubscription() : null;
                if (sub) {
                    await axios.post('/push/unsubscribe', { endpoint: sub.endpoint });
                    await sub.unsubscribe();
                }
            }
            setIsSubscribed(false);
            setStatusMessage({ type: 'success', text: 'Langganan push notifikasi dinonaktifkan.' });
        } catch (e) {
            setIsSubscribed(false);
        } finally {
            setIsBusy(false);
        }
    };

    if (!widget?.is_enabled) {
        return null;
    }

    const posClass = widget.position === 'bottom-left' ? 'left-5' : 'right-5';
    const accent = widget.accent_color || '#008fff';

    return (
        <div className={`fixed bottom-5 ${posClass} z-50 font-sans`}>
            {/* Popover Panel */}
            {isOpen && (
                <div className="mb-3 w-80 sm:w-96 bg-white text-slate-900 rounded-[16px] shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in">
                    {/* Header */}
                    <div
                        className="px-4 py-3.5 text-white flex items-center justify-between"
                        style={{ backgroundColor: accent }}
                    >
                        <div className="flex items-center space-x-2">
                            <BellRing className="w-4 h-4" />
                            <h4 className="font-bold text-sm">{widget.title || 'Pembaruan & Pengumuman'}</h4>
                        </div>
                        <button
                            type="button"
                            onClick={() => setIsOpen(false)}
                            className="p-1 rounded hover:bg-white/20 transition"
                            aria-label="Tutup widget notifikasi"
                        >
                            <X className="w-4 h-4" />
                        </button>
                    </div>

                    {/* Opt-In Box */}
                    <div className="p-4 bg-slate-50 border-b border-slate-200 space-y-2.5 text-xs">
                        <p className="text-slate-600 leading-relaxed">
                            {widget.prompt_text}
                        </p>

                        {statusMessage && (
                            <div
                                className={`p-2.5 rounded-button text-[11px] font-semibold border ${
                                    statusMessage.type === 'success'
                                        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
                                        : 'bg-rose-50 border-rose-200 text-rose-800'
                                }`}
                            >
                                {statusMessage.text}
                            </div>
                        )}

                        {isSubscribed && permission === 'granted' ? (
                            <div className="flex items-center justify-between bg-emerald-50 border border-emerald-200 rounded-button px-3 py-2">
                                <span className="flex items-center space-x-1.5 text-emerald-800 font-bold text-[11px]">
                                    <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                                    <span>Notifikasi Push Aktif</span>
                                </span>
                                <button
                                    type="button"
                                    onClick={handleUnsubscribe}
                                    disabled={isBusy}
                                    className="text-[11px] text-rose-600 hover:underline font-semibold"
                                >
                                    Nonaktifkan
                                </button>
                            </div>
                        ) : (
                            <button
                                type="button"
                                onClick={handleSubscribe}
                                disabled={isBusy}
                                className="w-full py-2 px-3 rounded-button text-white font-bold text-xs uppercase tracking-wider shadow-soft transition flex items-center justify-center space-x-1.5 disabled:opacity-50"
                                style={{ backgroundColor: accent }}
                            >
                                <Bell className="w-3.5 h-3.5" />
                                <span>{isBusy ? 'Mengaktifkan...' : 'Aktifkan Notifikasi Sekarang'}</span>
                            </button>
                        )}
                    </div>

                    {/* Feed Notifikasi Terbaru */}
                    <div className="max-h-64 overflow-y-auto divide-y divide-slate-100">
                        {notifications.length === 0 ? (
                            <div className="p-6 text-center text-xs text-slate-400">
                                Belum ada pengumuman terbaru.
                            </div>
                        ) : (
                            notifications.map((item) => {
                                const normalizedUrl = normalizeActionUrl(item.action_url);
                                const isExt = isExternalActionUrl(normalizedUrl);
                                return (
                                    <a
                                        key={item.id}
                                        href={normalizedUrl}
                                        target={isExt ? '_blank' : undefined}
                                        rel={isExt ? 'noopener noreferrer' : undefined}
                                        onClick={(e) => {
                                            setIsOpen(false);
                                            if (!isExt) {
                                                e.preventDefault();
                                                router.visit(normalizedUrl);
                                            }
                                        }}
                                        className="block p-3.5 hover:bg-blue-50/50 transition space-y-1 cursor-pointer"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <span className="font-bold text-xs text-slate-900">{item.title}</span>
                                            <ExternalLink className="w-3 h-3 text-honk-blue flex-shrink-0 mt-0.5" />
                                        </div>
                                        <p className="text-[11px] text-slate-600 leading-relaxed">{item.body}</p>
                                        <p className="text-[10px] text-slate-400 font-mono">
                                            {new Date(item.sent_at || item.created_at).toLocaleString('id-ID')}
                                        </p>
                                    </a>
                                );
                            })
                        )}
                    </div>
                </div>
            )}

            {/* Floating Bell Trigger Button */}
            <button
                type="button"
                onClick={() => setIsOpen((p) => !p)}
                className="w-12 h-12 rounded-full text-white shadow-xl flex items-center justify-center hover:scale-105 transition relative border-2 border-white"
                style={{ backgroundColor: accent }}
                title={widget.title || 'Notifikasi'}
                aria-label="Buka Widget Push Notifikasi"
            >
                {isOpen ? <X className="w-5 h-5" /> : <Bell className="w-5 h-5" />}
                {!isOpen && notifications.length > 0 && (
                    <span className="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center border-2 border-white shadow-sm">
                        {notifications.length > 9 ? '9+' : notifications.length}
                    </span>
                )}
            </button>
        </div>
    );
}
