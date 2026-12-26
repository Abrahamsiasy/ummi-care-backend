@extends('layouts.app')
@section('title', __('settings.posts'))
@section('content')
    <x-card :title="__('settings.posts')">
        <p class="text-body-secondary">{{ __('settings.posts_help') }}</p>
        <a class="btn btn-primary mb-3" href="{{ route('settings.posts.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="[__('settings.post_title'), __('settings.post_type'), __('settings.member_published'), '']" :empty="$posts->isEmpty()" :paginator="$posts">
            @foreach ($posts as $post)
                <tr>
                    <td>{{ $post->title }}</td>
                    <td>{{ $post->type === 'blog' ? __('settings.post_blog') : __('settings.post_news') }}</td>
                    <td>{{ $post->is_published ? __('settings.yes') : __('settings.no') }}</td>
                    <td class="text-end">
                        <a href="{{ route('settings.posts.edit', $post) }}">{{ __('settings.edit') }}</a>
                        <form class="d-inline" method="POST" action="{{ route('settings.posts.destroy', $post) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-link btn-sm text-danger" type="submit">{{ __('layout.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
