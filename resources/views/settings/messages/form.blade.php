@extends('layouts.app')
@section('title', __('settings.messages'))
@section('content')
    <x-card>
        @if ($measure)
            <p>{{ __('settings.sms_parts', ['characters' => $measure['characters'], 'parts' => $measure['parts']]) }}</p>
            @if ($measure['warn'])<div class="alert alert-warning">More than 2 SMS parts.</div>@endif
        @endif
        <form method="POST" action="{{ $template->exists ? route('settings.messages.update', $template) : route('settings.messages.store') }}">
            @csrf
            @if ($template->exists) @method('PUT') @endif
            @unless ($template->exists)
                <x-form.select name="key" label="Key" :options="collect(\App\Enums\MessageTemplateKey::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" />
                <x-form.select name="language_code" label="Language" :options="$languages->pluck('name', 'code')" />
            @endunless
            <div class="mb-3">
                <label class="form-label">Body</label>
                <textarea class="form-control" name="body" rows="5">{{ old('body', $template->body) }}</textarea>
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
