@extends('layouts.app')
@section('title', __('settings.tips'))
@section('content')
    <x-card :title="__('settings.tips')">
        @if ($measure)
            <p>{{ __('settings.sms_parts', ['characters' => $measure['characters'], 'parts' => $measure['parts']]) }}</p>
        @endif
        <form method="POST" action="{{ $tip->exists ? route('settings.tips.update', $tip) : route('settings.tips.store') }}">
            @csrf
            @if ($tip->exists) @method('PUT') @endif
            <x-form.select name="audience" label="Audience" :options="['pregnancy' => 'pregnancy', 'baby' => 'baby']" :value="$tip->audience?->value" />
            <x-form.input name="week_number" label="Week" :value="$tip->week_number" />
            <x-form.select name="language_code" label="Language" :options="$languages->pluck('name', 'code')" :value="$tip->language_code" />
            <div class="mb-3">
                <label class="form-label">Body</label>
                <textarea class="form-control" name="body" rows="4">{{ old('body', $tip->body) }}</textarea>
            </div>
            <x-form.input name="source" label="Source" :value="$tip->source" />
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
        @if ($tip->exists && $tip->status?->value === 'draft')
            @can('approve', $tip)
                <form class="mt-3" method="POST" action="{{ route('settings.tips.approve', $tip) }}">
                    @csrf
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="privacy_confirmed" value="1" id="privacy_confirmed">
                        <label class="form-check-label" for="privacy_confirmed">{{ __('settings.privacy_rule') }}</label>
                    </div>
                    <button class="btn btn-success">{{ __('settings.approve') }}</button>
                </form>
            @endcan
        @endif
    </x-card>
@endsection
