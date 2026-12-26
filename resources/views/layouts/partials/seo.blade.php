@php
    $seoTitle = trim($__env->yieldContent('title', $website['seo_title'] ?: __('landing.page_title')));
    $seoDescription = trim($__env->yieldContent('meta_description', $website['seo_description'] ?: __('landing.meta_description')));
    $seoCanonical = trim($__env->yieldContent('canonical', url()->current()));
    $seoImage = trim($__env->yieldContent('og_image', $ogImage));
    $seoType = trim($__env->yieldContent('og_type', 'website'));
    $seoRobots = trim($__env->yieldContent('robots', 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1'));
    $fullTitle = $seoTitle.' · '.$appName;
@endphp
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<meta name="googlebot" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoCanonical }}">
<link rel="alternate" type="application/rss+xml" title="{{ $appName }} news" href="{{ route('landing.feed') }}">
<link rel="sitemap" type="application/xml" href="{{ route('landing.sitemap') }}">
<meta property="og:site_name" content="{{ $appName }}">
<meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">
<meta property="og:type" content="{{ $seoType }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
@hasSection('jsonld')
    <script type="application/ld+json">@yield('jsonld')</script>
@else
    @include('landing.partials.schema-org')
@endif
