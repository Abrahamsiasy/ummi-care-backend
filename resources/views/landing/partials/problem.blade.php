<section class="landing-section" id="problem">
    <div class="container">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-6">
                <p class="landing-kicker">{{ __('landing.problem_title') }}</p>
                <h2>{{ __('landing.problem_title') }}</h2>
                <p>{{ __('landing.problem_lead') }}</p>
                <p class="mb-0">{{ __('landing.problem_distance') }}</p>
            </div>
            <div class="col-lg-6">
                <img
                    class="landing-photo"
                    src="{{ asset('images/landing/problem-rural-clinic.webp') }}"
                    alt="{{ __('landing.problem_image_alt') }}"
                    width="1400"
                    height="934"
                    loading="lazy"
                >
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_mmr_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_mmr_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_mmr_url') }}" rel="noopener noreferrer">{{ __('landing.stat_mmr_source') }}</a></p>
                </article>
            </div>
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_neonatal_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_neonatal_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_neonatal_url') }}" rel="noopener noreferrer">{{ __('landing.stat_neonatal_source') }}</a></p>
                </article>
            </div>
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_anc_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_anc_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_mics_url') }}" rel="noopener noreferrer">{{ __('landing.stat_mics_source') }}</a></p>
                </article>
            </div>
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_anc4_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_anc4_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_mics_url') }}" rel="noopener noreferrer">{{ __('landing.stat_mics_source') }}</a></p>
                </article>
            </div>
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_facility_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_facility_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_mics_url') }}" rel="noopener noreferrer">{{ __('landing.stat_mics_source') }}</a></p>
                </article>
            </div>
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_pnc_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_pnc_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_mics_url') }}" rel="noopener noreferrer">{{ __('landing.stat_mics_source') }}</a></p>
                </article>
            </div>
            <div class="col-md-6 col-xl-4">
                <article class="landing-stat">
                    <strong>{{ __('landing.stat_phone_value') }}</strong>
                    <p class="mb-2">{{ __('landing.stat_phone_label') }}</p>
                    <p class="source mb-0">{{ __('landing.source_label') }}: <a href="{{ __('landing.stat_mics_url') }}" rel="noopener noreferrer">{{ __('landing.stat_mics_source') }}</a></p>
                </article>
            </div>
        </div>
    </div>
</section>
