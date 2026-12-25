@extends('layouts.app')
@section('title', __('settings.partners'))
@section('content')
    <x-card :title="__('settings.partners')">
        <form class="mb-3" method="GET"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('settings.search') }}"></form>
        <a class="btn btn-primary mb-3" href="{{ route('settings.partners.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="['Name', 'Type', 'Status', '']" :empty="$partners->isEmpty()" :paginator="$partners">
            @foreach ($partners as $partner)
                <tr>
                    <td>{{ $partner->name }}</td>
                    <td>{{ $partner->type->value }}</td>
                    <td>{{ $partner->status->value }}</td>
                    <td><a href="{{ route('settings.partners.edit', $partner) }}">{{ __('settings.edit') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
