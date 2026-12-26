@if (($posts ?? collect())->isNotEmpty())
    <section class="landing-section" id="news">
        <div class="container">
            <p class="landing-kicker">{{ __('landing.news_title') }}</p>
            <h2>{{ __('landing.news_title') }}</h2>
            <p class="mb-4">{{ __('landing.news_home_lead') }}</p>
            <div class="row g-3">
                @foreach ($posts as $post)
                    <div class="col-md-4">
                        <article class="landing-card h-100">
                            @if ($post->cover_path)
                                <img class="landing-member-photo mb-3" src="{{ asset('storage/'.$post->cover_path) }}" alt="" width="640" height="360" loading="lazy">
                            @endif
                            <p class="landing-kicker mb-2">{{ $post->type === 'blog' ? __('landing.blog_title') : __('landing.news_title') }}</p>
                            <h3 class="h5">
                                <a href="{{ $post->type === 'blog' ? route('landing.blog.show', $post->slug) : route('landing.news.show', $post->slug) }}">{{ $post->title }}</a>
                            </h3>
                            @if ($post->excerpt)
                                <p class="mb-0">{{ $post->excerpt }}</p>
                            @endif
                        </article>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 mb-0"><a href="{{ route('landing.news') }}">{{ __('landing.news_all') }}</a></p>
        </div>
    </section>
@endif
