@extends('layouts.app')
@section('title', __('settings.tips'))
@section('content')
    <x-card :title="__('settings.tips')">
        <p class="text-body-secondary">{{ __('settings.tip_help') }}</p>
        <a class="btn btn-primary mb-3" href="{{ route('settings.tips.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="['Audience', 'Week', 'Language', __('settings.status'), __('settings.actions')]" :empty="$tips->isEmpty()" :paginator="$tips">
            @foreach ($tips as $tip)
                <tr>
                    <td>{{ $tip->audience->value }}</td>
                    <td>{{ $tip->week_number }}</td>
                    <td>{{ $tip->language_code }}</td>
                    <td>{{ $tip->status->value }}</td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.tips.edit', $tip) }}">{{ __('settings.edit') }}</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
