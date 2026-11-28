import React from 'react';
import { createRoot } from 'react-dom/client';
import { createInertiaApp, router } from '@inertiajs/react';
import axios from 'axios';

window.axios = axios;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;
axios.defaults.xsrfCookieName = 'XSRF-TOKEN';
axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN';

function syncCsrfToken(token) {
    if (!token) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
        meta.setAttribute('content', token);
    }
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token;
}

// Interceptor otomatis memastikan token CSRF selalu sinkron dan terkirim di setiap permintaan
axios.interceptors.request.use((config) => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (token) {
        config.headers['X-CSRF-TOKEN'] = token;
    }
    return config;
});

// Interceptor respon jika sesi mengalami 419 (CSRF mismatch)
axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response && error.response.status === 419) {
            console.warn('CSRF token mismatch detected, refreshing session...');
            window.location.reload();
        }
        return Promise.reject(error);
    }
);

let appName = 'VibeCoder PaaS';
let hasInitialNavigated = false;

function syncPageProps(page) {
    if (!page?.props) return;
    if (page.props.csrf_token) {
        syncCsrfToken(page.props.csrf_token);
    }
    const dynamicSiteName = page.props.site_settings?.identity?.site_name;
    if (dynamicSiteName) {
        appName = dynamicSiteName;
    }
    const tracking = page.props.site_settings?.tracking;
    if (tracking) {
        window.__TRACKING_CONFIG__ = {
            ga4: tracking.google_analytics_id || '',
            gtm: tracking.google_tag_manager_id || '',
            fb: tracking.facebook_pixel_id || '',
            tiktok: tracking.tiktok_pixel_id || '',
        };
    }
}

function fireSpaTracking(url) {
    const cfg = window.__TRACKING_CONFIG__ || {};
    const pagePath = url || window.location.pathname + window.location.search;
    const pageTitle = document.title;

    try {
        if (cfg.ga4 && typeof window.gtag === 'function') {
            window.gtag('config', cfg.ga4, {
                page_path: pagePath,
                page_title: pageTitle,
            });
        }
        if (cfg.gtm && Array.isArray(window.dataLayer)) {
            window.dataLayer.push({
                event: 'page_view',
                page_path: pagePath,
                page_title: pageTitle,
            });
        }
        if (cfg.fb && typeof window.fbq === 'function') {
            window.fbq('track', 'PageView');
        }
        if (cfg.tiktok && window.ttq && typeof window.ttq.page === 'function') {
            window.ttq.page();
        }
    } catch (e) {
        // Abaikan jika skrip analitik diblokir oleh adblocker
    }
}

router.on('success', (event) => {
    syncPageProps(event.detail?.page);
});

router.on('navigate', (event) => {
    syncPageProps(event.detail?.page);
    if (!hasInitialNavigated) {
        hasInitialNavigated = true;
        return;
    }
    fireSpaTracking(event.detail?.page?.url);
});

createInertiaApp({
    title: (title) => {
        if (!title) return appName;
        if (title.startsWith('__RAW__')) return title.slice(7);
        if (title.includes('|') || title.toLowerCase().includes(appName.toLowerCase())) {
            return title;
        }
        return `${title} | ${appName}`;
    },
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) {
            throw new Error(`Inertia page tidak ditemukan: ./Pages/${name}.jsx`);
        }
        return page;
    },
    setup({ el, App, props }) {
        syncPageProps(props.initialPage);
        const root = createRoot(el);
        root.render(<App {...props} />);
    },
    progress: {
        color: '#ffe400',
    },
});
