{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0">
    <channel>
        <title>{{ ($branding['app_name'] ?? 'Ummi Care').' news' }}</title>
        <link>{{ route('landing.news') }}</link>
        <description>{{ __('landing.news_meta') }}</description>
        @foreach ($posts as $post)
            <item>
                <title>{{ $post->title }}</title>
                <link>{{ $post->type === 'blog' ? route('landing.blog.show', $post->slug) : route('landing.news.show', $post->slug) }}</link>
                <guid>{{ $post->type === 'blog' ? route('landing.blog.show', $post->slug) : route('landing.news.show', $post->slug) }}</guid>
                <pubDate>{{ optional($post->published_at)->toRssString() }}</pubDate>
                <description>{{ $post->excerpt ?: $post->seoDescription() }}</description>
            </item>
        @endforeach
    </channel>
</rss>
