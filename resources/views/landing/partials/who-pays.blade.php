<section class="landing-section" id="who-pays">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.who_pays_title') }}</p>
        <h2>{{ __('landing.who_pays_title') }}</h2>
        <p class="lead">{{ __('landing.who_pays_pitch') }}</p>
        <p>{{ __('landing.who_pays_lead') }}</p>
        <div class="row g-3">
            <div class="col-md-6">
                <article class="landing-card">
                    <h3 class="h5">{{ __('landing.who_pays_mothers_title') }}</h3>
                    <p class="mb-0">{{ __('landing.who_pays_mothers_text') }}</p>
                </article>
            </div>
            <div class="col-md-6">
                <article class="landing-card">
                    <h3 class="h5">{{ __('landing.who_pays_customers_title') }}</h3>
                    <p class="mb-0">{{ __('landing.who_pays_customers_text') }}</p>
                </article>
            </div>
            @foreach ([
                ['title' => 'landing.who_pays_followup_title', 'text' => 'landing.who_pays_followup_text'],
                ['title' => 'landing.who_pays_reminders_title', 'text' => 'landing.who_pays_reminders_text'],
                ['title' => 'landing.who_pays_dashboard_title', 'text' => 'landing.who_pays_dashboard_text'],
                ['title' => 'landing.who_pays_reports_title', 'text' => 'landing.who_pays_reports_text'],
                ['title' => 'landing.who_pays_training_title', 'text' => 'landing.who_pays_training_text'],
            ] as $item)
                <div class="col-md-6 col-xl-4">
                    <article class="landing-card">
                        <h3 class="h5">{{ __($item['title']) }}</h3>
                        <p class="mb-0">{{ __($item['text']) }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
