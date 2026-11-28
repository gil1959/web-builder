@php
    $siteData = app(\App\Services\SiteSettingService::class)->getPublicData();
    $identity = $siteData['identity'] ?? [];
    $seo = $siteData['seo'] ?? [];
    $tracking = $siteData['tracking'] ?? [];
    $siteName = $identity['site_name'] ?? 'VibeCoder PaaS';
    $faviconUrl = $identity['favicon_url'] ?? null;
    $metaTitle = $seo['meta_title'] ?? ($siteName . ' | Platform Pembangun Aplikasi Web Cerdas');
    $metaDesc = $seo['meta_description'] ?? '';
    $metaKeywords = $seo['meta_keywords'] ?? '';
    $metaRobots = $seo['meta_robots'] ?? 'index, follow';
    $ogImage = $seo['og_image_url'] ?? '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ $metaTitle }}</title>

    @if(!empty($faviconUrl))
        <link rel="icon" href="{{ $faviconUrl }}">
        <link rel="shortcut icon" href="{{ $faviconUrl }}">
    @endif

    @if(!empty($metaDesc))
        <meta name="description" content="{{ $metaDesc }}" inertia="description">
    @endif
    @if(!empty($metaKeywords))
        <meta name="keywords" content="{{ $metaKeywords }}" inertia="keywords">
    @endif
    <meta name="robots" content="{{ $metaRobots }}" inertia="robots">
    <meta property="og:type" content="website" inertia="og:type">
    <meta property="og:title" content="{{ $metaTitle }}" inertia="og:title">
    @if(!empty($metaDesc))
        <meta property="og:description" content="{{ $metaDesc }}" inertia="og:description">
    @endif
    @if(!empty($ogImage))
        <meta property="og:image" content="{{ url($ogImage) }}" inertia="og:image">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        window.__TRACKING_CONFIG__ = {!! json_encode([
            'ga4' => $tracking['google_analytics_id'] ?? '',
            'gtm' => $tracking['google_tag_manager_id'] ?? '',
            'fb' => $tracking['facebook_pixel_id'] ?? '',
            'tiktok' => $tracking['tiktok_pixel_id'] ?? '',
        ]) !!};
    </script>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @inertiaHead

    {{-- Global Tracking Scripts (Head) --}}
    @if(!empty($tracking['google_tag_manager_id']))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ e($tracking['google_tag_manager_id']) }}');</script>
    @endif

    @if(!empty($tracking['google_analytics_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ e($tracking['google_analytics_id']) }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ e($tracking['google_analytics_id']) }}');</script>
    @endif

    @if(!empty($tracking['facebook_pixel_id']))
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ e($tracking['facebook_pixel_id']) }}');fbq('track','PageView');</script>
    @endif

    @if(!empty($tracking['tiktok_pixel_id']))
        <script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{};ttq._i[e]=[];ttq._i[e]._u=i;ttq._t=ttq._t||{};ttq._t[e]=+new Date;ttq._o=ttq._o||{};ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript";o.async=!0;o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load('{{ e($tracking['tiktok_pixel_id']) }}');ttq.page();}(window,document,'ttq');</script>
    @endif

    @if(!empty($tracking['custom_head_script']))
        {!! $tracking['custom_head_script'] !!}
    @endif
</head>
<body class="font-sans antialiased bg-slate-950 text-slate-100 min-h-screen selection:bg-blue-600 selection:text-white">
    @if(!empty($tracking['google_tag_manager_id']))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ e($tracking['google_tag_manager_id']) }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif

    @inertia

    @if(!empty($tracking['custom_body_script']))
        {!! $tracking['custom_body_script'] !!}
    @endif
</body>
</html>
