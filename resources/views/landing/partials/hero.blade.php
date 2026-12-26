@php
    $appName = $branding['app_name'] ?? 'Ummi Care';
@endphp
<section class="landing-hero" id="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <p class="landing-kicker">{{ $appName }}</p>
                <h1>{{ __('landing.hero_promise') }}</h1>
                <p class="lead mt-3">{{ __('landing.hero_subtext') }}</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-primary btn-lg" href="{{ route('landing.funding') }}">{{ __('landing.hero_funding') }}</a>
                    <a class="btn btn-outline-primary btn-lg" href="#problem">{{ __('landing.hero_problem') }}</a>
                    <a class="btn btn-outline-primary btn-lg" href="#how">{{ __('landing.hero_how') }}</a>
                </div>
            </div>
            <div class="col-lg-6">
                <img
                    class="landing-hero-photo"
                    src="{{ asset('images/landing/hero-mother-baby.webp') }}"
                    alt="{{ __('landing.hero_image_alt') }}"
                    width="1200"
                    height="1310"
                    fetchpriority="high"
                >
            </div>
        </div>
    </div>
</section>
