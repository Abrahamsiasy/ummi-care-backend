@extends('layouts.app')
@section('title', __('settings.schedules'))
@section('content')
    <x-card :title="__('settings.schedules')">
        <a class="btn btn-primary mb-3" href="{{ route('settings.schedules.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="['Name', 'Applies to', 'Version', 'Status', '']" :empty="$templates->isEmpty()" :paginator="$templates">
            @foreach ($templates as $template)
                <tr>
                    <td><a href="{{ route('settings.schedules.show', $template) }}">{{ $template->name }}</a></td>
                    <td>{{ $template->applies_to->value }}</td>
                    <td>{{ $template->version }}</td>
                    <td>{{ $template->status->value }}</td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.schedules.show', $template) }}">{{ __('settings.open') }}</a>
                        @if ($template->status->value === 'draft')
                            @can('approve', $template)
                                <form class="d-inline" method="POST" action="{{ route('settings.schedules.approve', $template) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success">{{ __('settings.approve') }}</button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
