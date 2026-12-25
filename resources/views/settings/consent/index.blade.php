@extends('layouts.app')
@section('title', __('settings.consent'))
@section('content')
    <x-card :title="__('settings.consent')">
        @can('create', \App\Models\ConsentText::class)
            <a class="btn btn-primary mb-3" href="{{ route('settings.consent.create') }}">{{ __('settings.create') }}</a>
        @endcan
        <x-table :headers="['Type', 'Language', 'Version', 'Status', '']" :empty="$texts->isEmpty()" :paginator="$texts">
            @foreach ($texts as $text)
                <tr>
                    <td>{{ $text->consent_type->value }}</td>
                    <td>{{ $text->language_code }}</td>
                    <td>{{ $text->version }}</td>
                    <td>{{ $text->status->value }}</td>
                    <td>
                        @can('update', $text)
                            <a href="{{ route('settings.consent.edit', $text) }}">{{ __('settings.edit') }}</a>
                        @endcan
                        @if ($text->status->value === 'draft')
                            @can('approve', $text)
                                <form class="d-inline" method="POST" action="{{ route('settings.consent.approve', $text) }}">@csrf<button class="btn btn-sm btn-success">{{ __('settings.approve') }}</button></form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
