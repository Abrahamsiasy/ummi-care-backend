@extends('layouts.landing')

@section('title', __('landing.careers_title'))
@section('meta_description', __('landing.careers_meta'))
@section('canonical', route('landing.careers'))

@section('content')
    <section class="landing-section">
        <div class="container">
            <p class="landing-kicker">{{ $branding['app_name'] ?? 'Ummi Care' }}</p>
            <h1>{{ __('landing.careers_title') }}</h1>
            <p class="text-secondary">{{ __('landing.careers_lead') }}</p>
            @if ($jobs->isEmpty())
                <p>{{ __('landing.careers_empty') }}</p>
            @else
                <div class="row g-3">
                    @foreach ($jobs as $job)
                        <div class="col-md-6">
                            <article class="landing-card h-100">
                                <h2 class="h4"><a href="{{ route('landing.careers.show', $job->slug) }}">{{ $job->title }}</a></h2>
                                <p class="mb-2 text-secondary">
                                    {{ collect([$job->location, $job->employment_type])->filter()->implode(' · ') }}
                                </p>
                                <p class="mb-0">{{ str($job->description)->limit(180) }}</p>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
