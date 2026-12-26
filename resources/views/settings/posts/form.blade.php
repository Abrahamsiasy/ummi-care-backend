@extends('layouts.app')
@section('title', __('settings.posts'))
@section('content')
    <x-card :title="$post->exists ? __('settings.edit') : __('settings.create')">
        <form method="POST" action="{{ $post->exists ? route('settings.posts.update', $post) : route('settings.posts.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($post->exists) @method('PUT') @endif
            <div class="mb-3">
                <label class="form-label" for="type">{{ __('settings.post_type') }}</label>
                <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                    <option value="news" @selected(old('type', $post->type) === 'news')>{{ __('settings.post_news') }}</option>
                    <option value="blog" @selected(old('type', $post->type) === 'blog')>{{ __('settings.post_blog') }}</option>
                </select>
                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-form.input name="title" :label="__('settings.post_title')" :value="$post->title" required />
            <x-form.input name="slug" :label="__('settings.post_slug')" :value="$post->slug" />
            <x-form.input name="excerpt" :label="__('settings.post_excerpt')" :value="$post->excerpt" />
            <div class="mb-3">
                <label class="form-label" for="body">{{ __('settings.post_body') }}</label>
                <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="10" required>{{ old('body', $post->body) }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-form.input name="seo_title" :label="__('settings.seo_title')" :value="$post->seo_title" />
            <x-form.input name="seo_description" :label="__('settings.seo_description')" :value="$post->seo_description" />
            <x-form.input name="published_at" type="datetime-local" :label="__('settings.published_at')" :value="old('published_at', optional($post->published_at)->format('Y-m-d\\TH:i'))" />
            <div class="form-check mb-3">
                <input type="hidden" name="is_published" value="0">
                <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $post->is_published))>
                <label class="form-check-label" for="is_published">{{ __('settings.member_published') }}</label>
            </div>
            <x-form.input name="cover" type="file" :label="__('settings.post_cover')" />
            @if ($post->cover_path)
                <p><img src="{{ asset('storage/'.$post->cover_path) }}" alt="" width="160" class="rounded"></p>
            @endif
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
