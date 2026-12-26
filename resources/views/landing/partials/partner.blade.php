<section class="landing-section" id="partner">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <p class="landing-kicker">{{ __('landing.partner_title') }}</p>
                <h2>{{ __('landing.partner_title') }}</h2>
                <p>{{ __('landing.partner_lead') }}</p>
                <img class="landing-photo mb-4" src="{{ asset('images/landing/partner-community.webp') }}" alt="{{ __('landing.partner_image_alt') }}" width="1000" height="1500" loading="lazy">
                <div class="row g-3">
                    <div class="col-12">
                        <article class="landing-card">
                            <h3 class="h5">{{ __('landing.partner_funders') }}</h3>
                            <p class="mb-0">{{ __('landing.partner_funders_text') }}</p>
                        </article>
                    </div>
                    <div class="col-12">
                        <article class="landing-card">
                            <h3 class="h5">{{ __('landing.partner_ngos') }}</h3>
                            <p class="mb-0">{{ __('landing.partner_ngos_text') }}</p>
                        </article>
                    </div>
                    <div class="col-12">
                        <article class="landing-card">
                            <h3 class="h5">{{ __('landing.partner_clinics') }}</h3>
                            <p class="mb-0">{{ __('landing.partner_clinics_text') }}</p>
                        </article>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="landing-card">
                    @if (session('success'))
                        <div class="alert alert-success" role="status">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('landing.contact') }}" novalidate>
                        @csrf
                        <div class="hp-field" aria-hidden="true">
                            <label for="website">{{ __('landing.contact_honeypot') }}</label>
                            <input type="text" name="website" id="website" value="" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="name">{{ __('landing.contact_name') }}</label>
                            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required maxlength="150">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="organisation">{{ __('landing.contact_organisation') }}</label>
                            <input class="form-control @error('organisation') is-invalid @enderror" id="organisation" name="organisation" value="{{ old('organisation') }}" required maxlength="150">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="organisation_type">{{ __('landing.contact_organisation_type') }}</label>
                            <select class="form-select @error('organisation_type') is-invalid @enderror" id="organisation_type" name="organisation_type" required>
                                <option value="">{{ __('landing.contact_choose') }}</option>
                                @foreach (\App\Enums\OrganisationType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(old('organisation_type') === $type->value)>{{ __('landing.organisation_type_'.$type->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="interested_in">{{ __('landing.contact_interested_in') }}</label>
                            <select class="form-select @error('interested_in') is-invalid @enderror" id="interested_in" name="interested_in" required>
                                <option value="">{{ __('landing.contact_choose') }}</option>
                                @foreach (\App\Enums\ContactInterest::cases() as $interest)
                                    <option value="{{ $interest->value }}" @selected(old('interested_in') === $interest->value)>{{ __('landing.interested_in_'.$interest->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">{{ __('landing.contact_email') }}</label>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="150">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="message">{{ __('landing.contact_message') }}</label>
                            <textarea class="form-control @error('message') is-invalid @enderror" id="message" name="message" rows="5" required maxlength="5000">{{ old('message') }}</textarea>
                        </div>
                        <p class="small text-secondary">
                            {{ __('landing.contact_legal') }}
                            <a href="{{ route('landing.terms') }}">{{ __('landing.terms_title') }}</a>
                            {{ __('landing.and') }}
                            <a href="{{ route('landing.privacy') }}">{{ __('landing.privacy_page_title') }}</a>.
                        </p>
                        <button class="btn btn-primary" type="submit">{{ __('landing.contact_submit') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
