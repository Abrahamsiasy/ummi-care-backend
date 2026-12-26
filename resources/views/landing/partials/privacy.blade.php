<section class="landing-section landing-section-alt" id="privacy">
    <div class="container">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-6">
                <img class="landing-photo" src="{{ asset('images/landing/privacy-mother-baby.webp') }}" alt="{{ __('landing.privacy_image_alt') }}" width="1000" height="1400" loading="lazy">
            </div>
            <div class="col-lg-6">
                <p class="landing-kicker">{{ __('landing.privacy_title') }}</p>
                <h2>{{ __('landing.privacy_title') }}</h2>
                <p class="mb-0">{{ __('landing.privacy_lead') }}</p>
            </div>
        </div>
        <div class="row g-3">
            @foreach ([
                ['icon' => 'bi-shield-lock', 'title' => 'landing.privacy_1_title', 'text' => 'landing.privacy_1_text'],
                ['icon' => 'bi-file-earmark-check', 'title' => 'landing.privacy_2_title', 'text' => 'landing.privacy_2_text'],
                ['icon' => 'bi-journal-text', 'title' => 'landing.privacy_3_title', 'text' => 'landing.privacy_3_text'],
                ['icon' => 'bi-bar-chart', 'title' => 'landing.privacy_4_title', 'text' => 'landing.privacy_4_text'],
                ['icon' => 'bi-lock', 'title' => 'landing.privacy_5_title', 'text' => 'landing.privacy_5_text'],
            ] as $item)
                <div class="col-md-6 col-xl-4">
                    <article class="landing-card">
                        <span class="landing-icon mb-3" aria-hidden="true"><i class="bi {{ $item['icon'] }}"></i></span>
                        <h3 class="h5">{{ __($item['title']) }}</h3>
                        <p class="mb-0">{{ __($item['text']) }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
