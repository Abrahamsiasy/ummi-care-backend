@extends('layouts.app')
@section('title', __('settings.messages'))
@section('content')
    <x-card :title="__('settings.messages')" class="mb-3">
        <p class="text-body-secondary">{{ __('settings.message_help') }}</p>
        <a class="btn btn-primary mb-3" href="{{ route('settings.messages.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="['Key', 'Language', 'Version', __('settings.status'), __('settings.actions')]" :empty="$templates->isEmpty()" :paginator="$templates">
            @foreach ($templates as $template)
                <tr>
                    <td>{{ $template->key->value }}</td>
                    <td>{{ $template->language_code }}</td>
                    <td>{{ $template->version }}</td>
                    <td>{{ $template->status->value }}</td>
                    <td>
                        <div class="d-flex flex-column align-items-start gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.messages.edit', $template) }}">{{ __('settings.edit') }}</a>
                            @if ($template->status->value === 'draft')
                                @can('approve', $template)
                                    <form method="POST" action="{{ route('settings.messages.approve', $template) }}">
                                        @csrf
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="privacy_confirmed" value="1" id="privacy_{{ $template->id }}">
                                            <label class="form-check-label" for="privacy_{{ $template->id }}">{{ __('settings.privacy_rule') }}</label>
                                        </div>
                                        <button class="btn btn-sm btn-success">{{ __('settings.approve') }}</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
    <x-card title="Translation status">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Key</th>
                        @foreach ($languages as $language)
                            <th>{{ $language->code }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grid as $key => $cols)
                        <tr>
                            <td>{{ $key }}</td>
                            @foreach ($languages as $language)
                                <td>{{ $cols[$language->code] ?? __('settings.missing') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
