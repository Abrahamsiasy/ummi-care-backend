<section class="landing-section landing-section-alt" id="faq">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.faq_title') }}</p>
        <h2 class="mb-4">{{ __('landing.faq_title') }}</h2>
        <div class="accordion" id="landingFaq">
            @for ($i = 1; $i <= 15; $i++)
                <div class="accordion-item">
                    <h3 class="accordion-header" id="faqHeading{{ $i }}">
                        <button class="accordion-button {{ $i === 1 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse{{ $i }}" aria-expanded="{{ $i === 1 ? 'true' : 'false' }}" aria-controls="faqCollapse{{ $i }}">
                            {{ __('landing.faq_'.$i.'_q') }}
                        </button>
                    </h3>
                    <div id="faqCollapse{{ $i }}" class="accordion-collapse collapse {{ $i === 1 ? 'show' : '' }}" aria-labelledby="faqHeading{{ $i }}" data-bs-parent="#landingFaq">
                        <div class="accordion-body">{{ __('landing.faq_'.$i.'_a') }}</div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
</section>
