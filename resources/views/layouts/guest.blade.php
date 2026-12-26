@php
    $branding = $branding ?? \App\Services\Settings::branding();
    $website = $website ?? app(\App\Services\WebsiteService::class)->publicDetails();
    $appName = $branding['app_name'] ?: 'Ummi Care';
    $logo = $branding['logo_path'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('auth.login')) · {{ $appName }}</title>
    <meta name="robots" content="noindex,nofollow">
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
    @include('layouts.partials.branding-head')
    @if (empty($branding['favicon_path']))
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
</head>
<body class="landing-body login-page">
    <a class="landing-skip" href="#content">{{ __('landing.skip_to_content') }}</a>
    <header class="landing-nav">
        <nav class="navbar" aria-label="{{ $appName }}">
            <div class="container">
                <a class="navbar-brand landing-brand d-flex align-items-center gap-2" href="{{ route('landing') }}">
                    @if (! empty($logo))
                        <img src="{{ asset('storage/'.$logo) }}" alt="{{ $appName }}">
                    @endif
                    <span>{{ $appName }}</span>
                </a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('landing') }}">{{ __('landing.back_home') }}</a>
            </div>
        </nav>
    </header>
    <main class="login-main" id="content">
        <div class="container">
            <div class="login-shell">
                <aside class="login-visual">
                    <img src="{{ asset('images/landing/hero-mother-baby.webp') }}" alt="{{ __('landing.hero_image_alt') }}" width="1200" height="1311">
                    <div class="login-visual-copy">
                        <p class="landing-kicker mb-1">{{ $appName }}</p>
                        <p class="login-visual-title">{{ __('landing.login_visual_title') }}</p>
                        <p class="mb-0">{{ __('landing.login_visual_text') }}</p>
                    </div>
                </aside>
                <div class="login-card">
                    <div class="login-brand mb-3">
                        @if (! empty($logo))
                            <img src="{{ asset('storage/'.$logo) }}" alt="{{ $appName }}">
                        @endif
                        <p class="landing-kicker mb-1">{{ $appName }}</p>
                        <h1 class="login-title">@yield('heading', __('landing.staff_login'))</h1>
                        @hasSection('lead')
                            <p class="login-lead mb-0">@yield('lead')</p>
                        @endif
                    </div>
                    @include('layouts.partials.flash')
                    @yield('content')
                    <p class="login-legal mb-0">
                        {{ __('landing.login_legal') }}
                        <a href="{{ route('landing.terms') }}">{{ __('landing.terms_title') }}</a>
                        {{ __('landing.and') }}
                        <a href="{{ route('landing.privacy') }}">{{ __('landing.privacy_page_title') }}</a>.
                    </p>
                </div>
            </div>
        </div>
    </main>
    <footer class="login-footer">
        <div class="container d-flex flex-wrap justify-content-between gap-2">
            <span>{{ __('landing.footer_copyright', ['year' => now()->year, 'name' => $appName]) }}</span>
            <span class="d-flex flex-wrap gap-3">
                <a href="{{ route('landing.terms') }}">{{ __('landing.terms_title') }}</a>
                <a href="{{ route('landing.privacy') }}">{{ __('landing.privacy_page_title') }}</a>
                <a href="{{ route('landing') }}">{{ __('landing.back_home') }}</a>
            </span>
        </div>
    </footer>
</body>
</html>
