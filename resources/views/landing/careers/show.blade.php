@extends('layouts.landing')

@section('title', $job->seoTitle())
@section('meta_description', $job->seoDescription())
@section('canonical', route('landing.careers.show', $job->slug))

@section('jsonld')
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'JobPosting',
    'title' => $job->title,
    'description' => $job->description,
    'datePosted' => optional($job->published_at)->toAtomString(),
    'validThrough' => optional($job->closes_at)->toAtomString(),
    'employmentType' => $job->employment_type,
    'hiringOrganization' => [
        '@type' => 'Organization',
        'name' => ($website['organisation'] ?? '') !== '' ? $website['organisation'] : ($branding['app_name'] ?? 'Ummi Care'),
        'sameAs' => url('/'),
    ],
    'jobLocation' => [
        '@type' => 'Place',
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => $job->location ?: ($website['city'] ?? null),
            'addressCountry' => $website['country'] ?? 'South Sudan',
        ],
    ],
]), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}
@endsection

@section('content')
    <article class="landing-section">
        <div class="container">
            <p class="landing-kicker">{{ __('landing.careers_title') }}</p>
            <h1>{{ $job->title }}</h1>
            <p class="text-secondary">{{ collect([$job->location, $job->employment_type])->filter()->implode(' · ') }}</p>
            <div class="landing-legal-body">{!! nl2br(e($job->description)) !!}</div>
            <p class="mt-4">{{ __('landing.careers_apply') }}</p>
            <p class="mb-0"><a href="{{ route('landing.careers') }}">{{ __('landing.back_to_list') }}</a></p>
        </div>
    </article>
@endsection
