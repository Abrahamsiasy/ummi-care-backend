<section class="landing-section" id="timeline">
    <div class="container">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-6">
                <p class="landing-kicker">{{ __('landing.timeline_title') }}</p>
                <h2>{{ __('landing.timeline_title') }}</h2>
                <p>{{ __('landing.timeline_lead') }}</p>
                <p class="mb-0 text-secondary">{{ __('landing.timeline_note') }}</p>
            </div>
            <div class="col-lg-6">
                <img class="landing-photo" src="{{ asset('images/landing/timeline-newborn.webp') }}" alt="{{ __('landing.timeline_image_alt') }}" width="1400" height="934" loading="lazy">
            </div>
        </div>
        <div class="landing-timeline">
            <article class="landing-timeline-item">
                <h3 class="h5">{{ __('landing.timeline_pregnancy') }}</h3>
                <p class="mb-0">{{ __('landing.timeline_pregnancy_text') }}</p>
            </article>
            <article class="landing-timeline-item">
                <h3 class="h5">{{ __('landing.timeline_birth') }}</h3>
                <p class="mb-0">{{ __('landing.timeline_birth_text') }}</p>
            </article>
            <article class="landing-timeline-item">
                <h3 class="h5">{{ __('landing.timeline_postnatal') }}</h3>
                <p class="mb-0">{{ __('landing.timeline_postnatal_text') }}</p>
            </article>
            <article class="landing-timeline-item">
                <h3 class="h5">{{ __('landing.timeline_vaccines') }}</h3>
                <p class="mb-0">{{ __('landing.timeline_vaccines_text') }}</p>
            </article>
        </div>
    </div>
</section>
