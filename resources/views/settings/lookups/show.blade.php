@extends('layouts.app')
@section('title', $label)
@section('content')
    <x-card :title="$label">
        @if ($clinical)
            <p class="text-body-secondary">{{ __('settings.lookup_help') }}</p>
        @endif
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-4">
                <input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('settings.search') }}">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="is_active">
                    <option value="">{{ __('settings.filter') }}</option>
                    <option value="1" @selected(request('is_active') === '1')>Active</option>
                    <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                </select>
            </div>
            @if ($clinical)
                <div class="col-md-3">
                    <select class="form-select" name="is_draft">
                        <option value="">Draft / approved</option>
                        <option value="1" @selected(request('is_draft') === '1')>{{ __('settings.draft') }}</option>
                        <option value="0" @selected(request('is_draft') === '0')>{{ __('settings.approved_status') }}</option>
                    </select>
                </div>
            @endif
            <div class="col-md-2"><x-button>{{ __('settings.filter') }}</x-button></div>
        </form>
        <div class="d-flex flex-wrap gap-2 mb-3">
            @can('create', $model)
                <a class="btn btn-primary" href="{{ route('settings.lookups.create', $list) }}">{{ __('settings.create') }}</a>
            @endcan
            @if ($clinical && $draftCount > 0)
                @can('approve', $model)
                    <form method="POST" action="{{ route('settings.lookups.approve-list', $list) }}">
                        @csrf
                        <button class="btn btn-success">{{ __('settings.approve_all') }} ({{ $draftCount }})</button>
                    </form>
                @endcan
            @endif
        </div>
        <x-table :headers="['Code', 'Name', 'Active', 'Status', __('settings.actions')]" :empty="$records->isEmpty()" :paginator="$records">
            @foreach ($records as $record)
                <tr>
                    <td>{{ $record->code }}</td>
                    <td>{{ $record->name }}</td>
                    <td>{{ $record->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        @if ($record->is_draft)
                            <span class="badge text-bg-warning">{{ __('settings.draft') }}</span>
                        @else
                            <span class="badge text-bg-success">{{ __('settings.approved_status') }}</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.lookups.edit', [$list, $record->id]) }}">{{ __('settings.edit') }}</a>
                        @if ($clinical && $record->is_draft)
                            @can('approve', $record)
                                <form class="d-inline" method="POST" action="{{ route('settings.lookups.approve', [$list, $record->id]) }}">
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
