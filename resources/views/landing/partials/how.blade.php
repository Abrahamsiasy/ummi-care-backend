<section class="landing-section" id="how">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.how_title') }}</p>
        <h2>{{ __('landing.how_title') }}</h2>
        <p class="mb-4">{{ __('landing.how_lead') }}</p>
        <div class="row g-3">
            @foreach ([
                ['icon' => 'bi-person-plus', 'title' => 'landing.how_1_title', 'text' => 'landing.how_1_text'],
                ['icon' => 'bi-calendar2-week', 'title' => 'landing.how_2_title', 'text' => 'landing.how_2_text'],
                ['icon' => 'bi-chat-dots', 'title' => 'landing.how_3_title', 'text' => 'landing.how_3_text'],
                ['icon' => 'bi-phone', 'title' => 'landing.how_4_title', 'text' => 'landing.how_4_text'],
                ['icon' => 'bi-telephone', 'title' => 'landing.how_5_title', 'text' => 'landing.how_5_text'],
                ['icon' => 'bi-hospital', 'title' => 'landing.how_6_title', 'text' => 'landing.how_6_text'],
                ['icon' => 'bi-speedometer', 'title' => 'landing.how_7_title', 'text' => 'landing.how_7_text'],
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
