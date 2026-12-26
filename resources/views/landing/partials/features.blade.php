<section class="landing-section landing-section-alt" id="features">
    <div class="container">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-6">
                <p class="landing-kicker">{{ __('landing.features_title') }}</p>
                <h2>{{ __('landing.features_title') }}</h2>
            </div>
            <div class="col-lg-6">
                <img class="landing-photo" src="{{ asset('images/landing/features-mother-baby.webp') }}" alt="{{ __('landing.features_image_alt') }}" width="1000" height="1500" loading="lazy">
            </div>
        </div>
        <div class="row g-3">
            @foreach ([
                ['icon' => 'bi-chat-heart', 'title' => 'landing.features_mothers_title', 'text' => 'landing.features_mothers_text'],
                ['icon' => 'bi-phone', 'title' => 'landing.features_midwives_title', 'text' => 'landing.features_midwives_text'],
                ['icon' => 'bi-people', 'title' => 'landing.features_supervisors_title', 'text' => 'landing.features_supervisors_text'],
                ['icon' => 'bi-bar-chart', 'title' => 'landing.features_partners_title', 'text' => 'landing.features_partners_text'],
            ] as $item)
                <div class="col-md-6">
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
