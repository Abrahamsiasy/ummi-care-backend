<section class="landing-section landing-section-alt" id="story">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.story_title') }}</p>
        <h2>{{ __('landing.story_title') }}</h2>
        <p class="mb-4">{{ __('landing.story_lead') }}</p>
        <div class="row g-4">
            @foreach ([
                ['icon' => 'bi-clipboard2-pulse', 'title' => 'landing.story_1_title', 'text' => 'landing.story_1_text', 'image' => 'story-midwife-visit.webp', 'alt' => 'landing.story_1_alt', 'width' => 1200, 'height' => 861],
                ['icon' => 'bi-phone', 'title' => 'landing.story_2_title', 'text' => 'landing.story_2_text', 'image' => 'story-phone-sms.webp', 'alt' => 'landing.story_2_alt', 'width' => 1000, 'height' => 1500],
                ['icon' => 'bi-house-heart', 'title' => 'landing.story_3_title', 'text' => 'landing.story_3_text', 'image' => 'story-follow-up.webp', 'alt' => 'landing.story_3_alt', 'width' => 1200, 'height' => 799],
                ['icon' => 'bi-emoji-smile', 'title' => 'landing.story_4_title', 'text' => 'landing.story_4_text', 'image' => 'features-mother-baby.webp', 'alt' => 'landing.story_4_alt', 'width' => 1000, 'height' => 1500],
            ] as $step)
                <div class="col-md-6">
                    <article class="landing-card">
                        <img class="landing-photo mb-3" src="{{ asset('images/landing/'.$step['image']) }}" alt="{{ __($step['alt']) }}" width="{{ $step['width'] }}" height="{{ $step['height'] }}" loading="lazy">
                        <div class="d-flex gap-3">
                            <span class="landing-icon" aria-hidden="true"><i class="bi {{ $step['icon'] }}"></i></span>
                            <div>
                                <h3 class="h5">{{ __($step['title']) }}</h3>
                                <p class="mb-0">{{ __($step['text']) }}</p>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
