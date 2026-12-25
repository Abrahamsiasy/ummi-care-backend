@extends('layouts.app')
@section('title', __('settings.areas'))
@section('content')
    <x-card :title="__('settings.areas')">
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-4"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('settings.search') }}"></div>
            <div class="col-md-3">
                <select class="form-select" name="level">
                    <option value="">{{ __('settings.filter') }}</option>
                    @foreach (\App\Enums\AreaLevel::cases() as $level)
                        <option value="{{ $level->value }}" @selected(request('level') === $level->value)>{{ $level->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><x-button>{{ __('settings.filter') }}</x-button></div>
            <div class="col-md-3 text-end">
                @can('create', \App\Models\Area::class)
                    <a class="btn btn-primary" href="{{ route('settings.areas.create') }}">{{ __('settings.create') }}</a>
                    <a class="btn btn-outline-secondary" href="{{ route('settings.areas.import.form') }}">{{ __('settings.import') }}</a>
                @endcan
            </div>
        </form>

        <ul class="list-group mb-4">
            @foreach ($tree as $state)
                @include('settings.areas.node', ['node' => $state, 'areaService' => $areaService])
            @endforeach
        </ul>

        <x-table :headers="['Name', 'Level', 'Code', 'Active', '']" :empty="$areas->isEmpty()" :paginator="$areas">
            @foreach ($areas as $area)
                <tr>
                    <td>{{ $area->name }}</td>
                    <td>{{ $area->level->value }}</td>
                    <td>{{ $area->code }}</td>
                    <td>{{ $area->is_active ? 'Yes' : 'No' }}</td>
                    <td class="text-end">
                        <a href="{{ route('settings.areas.edit', $area) }}">{{ __('settings.edit') }}</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
