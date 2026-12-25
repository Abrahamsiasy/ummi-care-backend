@extends('layouts.app')
@section('title', __('settings.consent'))
@section('content')
    <x-card>
        <form method="POST" action="{{ $text->exists ? route('settings.consent.update', $text) : route('settings.consent.store') }}">
            @csrf
            @if ($text->exists) @method('PUT') @endif
            @unless ($text->exists)
                <x-form.select name="consent_type" label="Type" :options="collect(\App\Enums\ConsentType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" />
                <x-form.select name="language_code" label="Language" :options="$languages->pluck('name', 'code')" />
            @endunless
            <div class="mb-3">
                <label class="form-label">Body</label>
                <textarea class="form-control" name="body" rows="6" @disabled($text->exists && $text->status->value !== 'draft')>{{ old('body', $text->body) }}</textarea>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
