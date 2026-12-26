@extends('layouts.landing')

@section('title', $title)
@section('meta_description', $lead)

@section('content')
    <section class="landing-section">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-lg-4">
                    <img class="landing-photo" src="{{ asset('images/landing/privacy-mother-baby.webp') }}" alt="{{ __('landing.privacy_image_alt') }}" width="1000" height="1400">
                </div>
                <div class="col-lg-8">
                    <p class="landing-kicker">{{ $branding['app_name'] ?? 'Ummi Care' }}</p>
                    <h1>{{ $title }}</h1>
                    <p class="text-secondary">{{ $lead }}</p>
                    <div class="landing-legal-body">{!! nl2br(e($body)) !!}</div>
                    <p class="mt-4 mb-0"><a href="{{ route('landing') }}">{{ __('landing.back_home') }}</a></p>
                </div>
            </div>
        </div>
    </section>
@endsection
