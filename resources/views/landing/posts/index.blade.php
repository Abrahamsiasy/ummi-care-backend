@extends('layouts.landing')

@section('title', $type === 'blog' ? __('landing.blog_title') : __('landing.news_title'))
@section('meta_description', $type === 'blog' ? __('landing.blog_meta') : __('landing.news_meta'))
@section('canonical', $type === 'blog' ? route('landing.blog') : route('landing.news'))

@section('content')
    <section class="landing-section">
        <div class="container">
            <p class="landing-kicker">{{ $branding['app_name'] ?? 'Ummi Care' }}</p>
            <h1>{{ $type === 'blog' ? __('landing.blog_title') : __('landing.news_title') }}</h1>
            <p class="text-secondary">{{ $type === 'blog' ? __('landing.blog_lead') : __('landing.news_lead') }}</p>
            <p>
                <a href="{{ route('landing.news') }}">{{ __('landing.news_title') }}</a>
                ·
                <a href="{{ route('landing.blog') }}">{{ __('landing.blog_title') }}</a>
            </p>
            @if ($posts->isEmpty())
                <p>{{ __('landing.posts_empty') }}</p>
            @else
                <div class="row g-3">
                    @foreach ($posts as $post)
                        <div class="col-md-6">
                            <article class="landing-card h-100">
                                @if ($post->cover_path)
                                    <img class="landing-member-photo mb-3" src="{{ asset('storage/'.$post->cover_path) }}" alt="" width="640" height="360" loading="lazy">
                                @endif
                                <p class="small text-secondary mb-1">{{ optional($post->published_at)->toFormattedDateString() }}</p>
                                <h2 class="h4">
                                    <a href="{{ $post->type === 'blog' ? route('landing.blog.show', $post->slug) : route('landing.news.show', $post->slug) }}">{{ $post->title }}</a>
                                </h2>
                                @if ($post->excerpt)
                                    <p class="mb-0">{{ $post->excerpt }}</p>
                                @endif
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
