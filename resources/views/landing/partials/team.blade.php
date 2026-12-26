<section class="landing-section landing-section-alt" id="team">
    <div class="container">
        <p class="landing-kicker">{{ __('landing.team_title') }}</p>
        @if (($teamHeading ?? 'h2') === 'h1')
            <h1>{{ __('landing.team_title') }}</h1>
        @else
            <h2>{{ __('landing.team_title') }}</h2>
        @endif
        @if (($members ?? collect())->isNotEmpty())
            <p class="mb-4">{{ __('landing.team_members_lead') }}</p>
            <div class="row g-3">
                @foreach ($members as $member)
                    <div class="col-md-6 col-lg-4">
                        <article class="landing-card h-100">
                            @if ($member->photo_path)
                                <img class="landing-member-photo mb-3" src="{{ asset('storage/'.$member->photo_path) }}" alt="{{ $member->name }}" width="320" height="320" loading="lazy">
                            @else
                                <span class="landing-icon mb-3" aria-hidden="true"><i class="bi bi-person"></i></span>
                            @endif
                            <h3 class="h5 mb-1">{{ $member->name }}</h3>
                            <p class="landing-kicker mb-2">{{ $member->role }}</p>
                            @if ($member->bio)
                                <p class="mb-0">{{ $member->bio }}</p>
                            @endif
                        </article>
                    </div>
                @endforeach
            </div>
        @else
            <p class="mb-4">{{ __('landing.team_lead') }}</p>
            <div class="row g-3">
                @foreach ([
                    ['icon' => 'bi-heart-pulse', 'title' => 'landing.team_lead_role', 'text' => 'landing.team_lead_text'],
                    ['icon' => 'bi-laptop', 'title' => 'landing.team_tech_role', 'text' => 'landing.team_tech_text'],
                    ['icon' => 'bi-code-slash', 'title' => 'landing.team_dev_role', 'text' => 'landing.team_dev_text'],
                    ['icon' => 'bi-clipboard2-pulse', 'title' => 'landing.team_midwives_role', 'text' => 'landing.team_midwives_text'],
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
        @endif
        <article class="landing-card mt-3">
            <h3 class="h5">{{ __('landing.team_needed_title') }}</h3>
            <p class="mb-0">{{ __('landing.team_needed_text') }}</p>
        </article>
    </div>
</section>
