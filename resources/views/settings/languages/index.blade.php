@extends('layouts.app')
@section('title', __('settings.languages'))
@section('content')
    <x-card :title="__('settings.languages')">
        <a class="btn btn-primary mb-3" href="{{ route('settings.languages.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="['Code', 'Name', 'SMS', 'Missing templates', '']" :empty="$languages->isEmpty()" :paginator="$languages">
            @foreach ($languages as $language)
                <tr>
                    <td>{{ $language->code }}</td>
                    <td>{{ $language->name }}</td>
                    <td>{{ $language->sms_enabled ? 'Yes' : 'No' }}</td>
                    <td>{{ implode(', ', $missing[$language->code] ?? []) ?: '—' }}</td>
                    <td><a href="{{ route('settings.languages.edit', $language) }}">{{ __('settings.edit') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
