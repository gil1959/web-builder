import React from 'react';
import { Head, usePage } from '@inertiajs/react';

export default function SeoHead({
    title,
    exactTitle = null,
    description = null,
    keywords = null,
    robots = null,
    ogType = 'website',
    ogTitle = null,
    ogDescription = null,
    ogImage = null,
}) {
    const { site_settings = {} } = usePage().props;
    const seo = site_settings.seo || {};
    const identity = site_settings.identity || {};

    const resolvedTitle = exactTitle
        ? `__RAW__${exactTitle}`
        : title || seo.meta_title || identity.site_name || 'VibeCoder PaaS';

    const resolvedOgTitle = ogTitle || exactTitle || title || seo.meta_title || identity.site_name || 'VibeCoder PaaS';
    const resolvedDesc = description !== null ? description : seo.meta_description || '';
    const resolvedKeywords = keywords !== null ? keywords : seo.meta_keywords || '';
    const resolvedRobots = robots !== null ? robots : seo.meta_robots || 'index, follow';

    let resolvedOgImage = ogImage !== null ? ogImage : seo.og_image_url || '';
    if (resolvedOgImage && typeof window !== 'undefined' && resolvedOgImage.startsWith('/')) {
        resolvedOgImage = `${window.location.origin}${resolvedOgImage}`;
    }

    return (
        <Head title={resolvedTitle}>
            {resolvedDesc && <meta name="description" content={resolvedDesc} head-key="description" />}
            {resolvedKeywords && <meta name="keywords" content={resolvedKeywords} head-key="keywords" />}
            {resolvedRobots && <meta name="robots" content={resolvedRobots} head-key="robots" />}
            <meta property="og:type" content={ogType || 'website'} head-key="og:type" />
            <meta property="og:title" content={resolvedOgTitle} head-key="og:title" />
            {resolvedDesc && (
                <meta
                    property="og:description"
                    content={ogDescription || resolvedDesc}
                    head-key="og:description"
                />
            )}
            {resolvedOgImage && <meta property="og:image" content={resolvedOgImage} head-key="og:image" />}
        </Head>
    );
}
