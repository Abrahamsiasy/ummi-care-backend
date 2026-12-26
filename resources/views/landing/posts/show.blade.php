@extends('layouts.landing')

@section('title', $post->seoTitle())
@section('meta_description', $post->seoDescription())
@section('og_type', 'article')
@section('og_image', $post->cover_path ? asset('storage/'.$post->cover_path) : url('images/landing/hero-mother-baby.webp'))
@section('canonical', $post->type === 'blog' ? route('landing.blog.show', $post->slug) : route('landing.news.show', $post->slug))

@section('jsonld')
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => $post->type === 'blog' ? 'BlogPosting' : 'NewsArticle',
    'headline' => $post->title,
    'description' => $post->seoDescription(),
    'datePublished' => optional($post->published_at)->toAtomString(),
    'dateModified' => optional($post->updated_at)->toAtomString(),
    'image' => $post->cover_path ? asset('storage/'.$post->cover_path) : url('images/landing/hero-mother-baby.webp'),
    'mainEntityOfPage' => url()->current(),
    'author' => [
        '@type' => 'Organization',
        'name' => ($website['organisation'] ?? '') !== '' ? $website['organisation'] : ($branding['app_name'] ?? 'Ummi Care'),
    ],
], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}
@endsection

@section('content')
    <article class="landing-section">
        <div class="container">
            <p class="landing-kicker">{{ $post->type === 'blog' ? __('landing.blog_title') : __('landing.news_title') }}</p>
            <h1>{{ $post->title }}</h1>
            <p class="text-secondary">{{ optional($post->published_at)->toFormattedDateString() }}</p>
            @if ($post->cover_path)
                <img class="landing-photo mb-4" src="{{ asset('storage/'.$post->cover_path) }}" alt="" width="1200" height="675">
            @endif
            @if ($post->excerpt)
                <p class="lead">{{ $post->excerpt }}</p>
            @endif
            <div class="landing-legal-body">{!! nl2br(e($post->body)) !!}</div>
            <p class="mt-4 mb-0">
                <a href="{{ $post->type === 'blog' ? route('landing.blog') : route('landing.news') }}">{{ __('landing.back_to_list') }}</a>
            </p>
        </div>
    </article>
@endsection
