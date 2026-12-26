@php
    $currency = $pricing['currency'] ?? '';
    $priceLabel = function (?string $amount) use ($currency): string {
        if ($amount === null || $amount === '') {
            return __('landing.plans_contact');
        }
        $formatted = number_format((float) $amount, 2, '.', ',');

        return $currency !== '' ? $currency.' '.$formatted : $formatted;
    };
@endphp
<section class="landing-section landing-section-alt" id="plans">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.plans_title') }}</p>
        <h2>{{ __('landing.plans_title') }}</h2>
        <p>{{ __('landing.plans_lead') }}</p>
        <div class="row g-3">
            <div class="col-md-6 col-xl-3">
                <article class="landing-card">
                    <h3 class="h5">{{ __('landing.plans_clinic_title') }}</h3>
                    <p>{{ __('landing.plans_clinic_text') }}</p>
                    <p class="fw-semibold mb-0">{{ $priceLabel($pricing['per_clinic_month'] ?? '') }}</p>
                </article>
            </div>
            <div class="col-md-6 col-xl-3">
                <article class="landing-card">
                    <h3 class="h5">{{ __('landing.plans_mother_title') }}</h3>
                    <p>{{ __('landing.plans_mother_text') }}</p>
                    <p class="fw-semibold mb-0">{{ $priceLabel($pricing['per_mother_month'] ?? '') }}</p>
                </article>
            </div>
            <div class="col-md-6 col-xl-3">
                <article class="landing-card">
                    <h3 class="h5">{{ __('landing.plans_setup_title') }}</h3>
                    <p>{{ __('landing.plans_setup_text') }}</p>
                    <p class="fw-semibold mb-0">{{ $priceLabel($pricing['setup_fee'] ?? '') }}</p>
                </article>
            </div>
            <div class="col-md-6 col-xl-3">
                <article class="landing-card">
                    <h3 class="h5">{{ __('landing.plans_reports_title') }}</h3>
                    <p>{{ __('landing.plans_reports_text') }}</p>
                    <p class="fw-semibold mb-0">{{ __('landing.plans_contact') }}</p>
                </article>
            </div>
        </div>
        <p class="mt-3 mb-0">{{ __('landing.plans_sms') }}</p>
    </div>
</section>
