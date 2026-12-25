@extends('layouts.app')
@section('title', __('settings.clinics'))
@section('content')
    <x-card :title="__('settings.clinics')">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary" href="{{ route('settings.facilities.create') }}">{{ __('settings.create') }}</a>
            <a class="btn btn-outline-secondary" href="{{ route('settings.facilities.import.form') }}">{{ __('settings.import') }}</a>
        </div>
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('settings.search') }}"></div>
            <div class="col-md-3">
                <select class="form-select" name="area_id">
                    <option value="">Area</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="facility_type_id">
                    <option value="">Type</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected(request('facility_type_id') == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">Status</option>
                    @foreach (\App\Enums\FacilityStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><x-button>{{ __('settings.filter') }}</x-button></div>
        </form>
        <x-table :headers="['Name', 'Code', 'Type', 'Area', 'Status', __('settings.actions')]" :empty="$facilities->isEmpty()" :paginator="$facilities">
            @foreach ($facilities as $facility)
                <tr>
                    <td><a href="{{ route('settings.facilities.show', $facility) }}">{{ $facility->name }}</a></td>
                    <td>{{ $facility->code }}</td>
                    <td>{{ $facility->type?->name }}</td>
                    <td>{{ $facility->area?->name }}</td>
                    <td>{{ $facility->status->value }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('settings.facilities.edit', $facility) }}">{{ __('settings.edit') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
