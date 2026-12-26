<section class="landing-section" id="pilot">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.pilot_title') }}</p>
        <h2>{{ __('landing.pilot_title') }}</h2>
        <p class="mb-4">{{ __('landing.pilot_lead') }}</p>
        <div class="row g-3">
            @foreach ([
                ['icon' => 'bi-geo-alt', 'title' => 'landing.pilot_1_title', 'text' => 'landing.pilot_1_text'],
                ['icon' => 'bi-arrow-up-right-circle', 'title' => 'landing.pilot_2_title', 'text' => 'landing.pilot_2_text'],
                ['icon' => 'bi-cash-coin', 'title' => 'landing.pilot_3_title', 'text' => 'landing.pilot_3_text'],
                ['icon' => 'bi-heart-pulse', 'title' => 'landing.pilot_4_title', 'text' => 'landing.pilot_4_text'],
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
