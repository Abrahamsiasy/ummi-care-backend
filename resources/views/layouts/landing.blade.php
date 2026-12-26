@php
    $branding = $branding ?? \App\Services\Settings::branding();
    $website = $website ?? app(\App\Services\WebsiteService::class)->publicDetails();
    $appName = $branding['app_name'] ?: 'Ummi Care';
    $logo = $branding['logo_path'] ?? null;
    $ogImage = url('images/landing/hero-mother-baby.webp');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials.seo')
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
    @include('layouts.partials.branding-head')
    @if (empty($branding['favicon_path']))
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
</head>
<body class="landing-body">
    <a class="landing-skip" href="#content">{{ __('landing.skip_to_content') }}</a>
    <header class="landing-nav sticky-top">
        <nav class="navbar navbar-expand-xl" aria-label="{{ $appName }}">
            <div class="container">
                <a class="navbar-brand landing-brand d-flex align-items-center gap-2" href="{{ route('landing') }}">
                    @if (! empty($logo))
                        <img src="{{ asset('storage/'.$logo) }}" alt="{{ $appName }}">
                    @endif
                    <span>{{ $appName }}</span>
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="{{ __('landing.menu') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="landingNav">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                        <li class="nav-item"><a class="nav-link" href="{{ route('landing.funding') }}">{{ __('landing.nav_funding') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('landing') }}#problem">{{ __('landing.nav_problem') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('landing') }}#how">{{ __('landing.nav_how') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('landing.news') }}">{{ __('landing.nav_news') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('landing.careers') }}">{{ __('landing.nav_careers') }}</a></li>
                        @if ($website['show_members_in_nav'])
                            <li class="nav-item"><a class="nav-link" href="{{ route('landing.team') }}">{{ __('landing.nav_team') }}</a></li>
                        @endif
                        <li class="nav-item"><a class="nav-link" href="{{ route('landing') }}#partner">{{ __('landing.nav_partner') }}</a></li>
                        <li class="nav-item">
                            <a class="btn btn-outline-primary btn-sm" href="{{ route('login') }}">{{ __('landing.staff_login') }}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main id="content">
        @yield('content')
    </main>
    <footer class="landing-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        @if (! empty($logo))
                            <img src="{{ asset('storage/'.$logo) }}" alt="{{ $appName }}" style="max-height: 36px;">
                        @endif
                        <strong>{{ $appName }}</strong>
                    </div>
                    <p class="text-muted-footer mb-0">{{ __('landing.footer_description') }}</p>
                </div>
                <div class="col-md-5">
                    <ul class="list-unstyled mb-0 landing-footer-links">
                        <li><a href="{{ route('landing.funding') }}">{{ __('landing.nav_funding') }}</a></li>
                        <li><a href="{{ route('landing') }}#problem">{{ __('landing.nav_problem') }}</a></li>
                        <li><a href="{{ route('landing') }}#how">{{ __('landing.nav_how') }}</a></li>
                        <li><a href="{{ route('landing.news') }}">{{ __('landing.nav_news') }}</a></li>
                        <li><a href="{{ route('landing.blog') }}">{{ __('landing.nav_blog') }}</a></li>
                        <li><a href="{{ route('landing.careers') }}">{{ __('landing.nav_careers') }}</a></li>
                        @if ($website['show_members_in_nav'])
                            <li><a href="{{ route('landing.team') }}">{{ __('landing.nav_team') }}</a></li>
                        @endif
                        <li><a href="{{ route('landing') }}#partner">{{ __('landing.nav_partner') }}</a></li>
                        <li><a href="{{ route('landing') }}#faq">{{ __('landing.nav_faq') }}</a></li>
                        <li><a href="{{ route('login') }}">{{ __('landing.staff_login') }}</a></li>
                        <li><a href="{{ route('landing.credits') }}">{{ __('landing.footer_credits') }}</a></li>
                        <li><a href="{{ route('landing.terms') }}">{{ __('landing.terms_title') }}</a></li>
                        <li><a href="{{ route('landing.privacy') }}">{{ __('landing.privacy_page_title') }}</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    @if ($website['organisation'] !== '')
                        <p class="mb-1">{{ $website['organisation'] }}</p>
                    @endif
                    @if ($website['location_line'] !== '')
                        <p class="text-muted-footer mb-1">{{ $website['location_line'] }}</p>
                    @else
                        <p class="text-muted-footer mb-1">{{ __('landing.footer_location_pending') }}</p>
                    @endif
                    @if ($website['contact_email'] !== '')
                        <p class="mb-1"><a href="mailto:{{ $website['contact_email'] }}">{{ $website['contact_email'] }}</a></p>
                    @else
                        <p class="text-muted-footer mb-1">{{ __('landing.footer_contact') }}</p>
                    @endif
                    @if ($website['contact_phone'] !== '')
                        <p class="mb-1">{{ $website['contact_phone'] }}</p>
                    @endif
                    <p class="mb-0">{{ __('landing.footer_copyright', ['year' => now()->year, 'name' => $appName]) }}</p>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
