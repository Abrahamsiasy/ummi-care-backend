@extends('layouts.landing')

@section('title', __('landing.funding_title'))
@section('meta_description', __('landing.funding_meta'))
@section('canonical', route('landing.funding'))

@section('content')
    <section class="landing-hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <p class="landing-kicker">{{ __('landing.nav_funding') }}</p>
                    <h1>{{ __('landing.funding_title') }}</h1>
                    <p class="lead mt-3">{{ __('landing.funding_lead') }}</p>
                    <p>{{ __('landing.funding_status') }}</p>
                    <a class="btn btn-primary btn-lg" href="{{ route('landing') }}#partner">{{ __('landing.funding_cta') }}</a>
                </div>
                <div class="col-lg-5">
                    <img class="landing-hero-photo" src="{{ asset('images/landing/problem-rural-clinic.webp') }}" alt="{{ __('landing.problem_image_alt') }}" width="1400" height="934">
                </div>
            </div>
        </div>
    </section>

    @include('landing.partials.problem')

    <section class="landing-section landing-section-alt">
        <div class="container">
            <h2>{{ __('landing.funding_need_title') }}</h2>
            <p>{{ __('landing.funding_need_text') }}</p>
            <div class="row g-3 mt-2">
                @foreach ([
                    ['title' => 'landing.funding_need_1_title', 'text' => 'landing.funding_need_1_text'],
                    ['title' => 'landing.funding_need_2_title', 'text' => 'landing.funding_need_2_text'],
                    ['title' => 'landing.funding_need_3_title', 'text' => 'landing.funding_need_3_text'],
                    ['title' => 'landing.funding_need_4_title', 'text' => 'landing.funding_need_4_text'],
                ] as $item)
                    <div class="col-md-6">
                        <article class="landing-card">
                            <h3 class="h5">{{ __($item['title']) }}</h3>
                            <p class="mb-0">{{ __($item['text']) }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="landing-section">
        <div class="container">
            <h2>{{ __('landing.funding_not_title') }}</h2>
            <p class="mb-0">{{ __('landing.funding_not_text') }}</p>
        </div>
    </section>
@endsection
