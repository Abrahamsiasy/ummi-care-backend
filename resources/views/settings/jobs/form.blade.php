@extends('layouts.app')
@section('title', __('settings.jobs'))
@section('content')
    <x-card :title="$job->exists ? __('settings.edit') : __('settings.create')">
        <form method="POST" action="{{ $job->exists ? route('settings.jobs.update', $job) : route('settings.jobs.store') }}">
            @csrf
            @if ($job->exists) @method('PUT') @endif
            <x-form.input name="title" :label="__('settings.job_title')" :value="$job->title" required />
            <x-form.input name="slug" :label="__('settings.post_slug')" :value="$job->slug" />
            <x-form.input name="location" :label="__('settings.job_location')" :value="$job->location" />
            <x-form.input name="employment_type" :label="__('settings.job_type')" :value="$job->employment_type" />
            <div class="mb-3">
                <label class="form-label" for="description">{{ __('settings.job_description') }}</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="10" required>{{ old('description', $job->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-form.input name="seo_title" :label="__('settings.seo_title')" :value="$job->seo_title" />
            <x-form.input name="seo_description" :label="__('settings.seo_description')" :value="$job->seo_description" />
            <x-form.input name="published_at" type="datetime-local" :label="__('settings.published_at')" :value="old('published_at', optional($job->published_at)->format('Y-m-d\\TH:i'))" />
            <x-form.input name="closes_at" type="datetime-local" :label="__('settings.closes_at')" :value="old('closes_at', optional($job->closes_at)->format('Y-m-d\\TH:i'))" />
            <div class="form-check mb-3">
                <input type="hidden" name="is_published" value="0">
                <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $job->is_published))>
                <label class="form-check-label" for="is_published">{{ __('settings.member_published') }}</label>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
