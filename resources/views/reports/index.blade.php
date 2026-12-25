@extends('layouts.app')
@section('title', __('reports.reports'))
@section('content')
    <x-card :title="__('reports.reports')">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2"><input class="form-control" type="date" name="from" value="{{ $filters->from }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="to" value="{{ $filters->to }}"></div>
            <div class="col-md-3">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('reports.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected($filters->facilityId == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="area_id">
                    <option value="">{{ __('reports.area') }}</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected($filters->areaId == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary">{{ __('reports.filter') }}</button></div>
        </form>
        <div class="list-group">
            @foreach ($keys as $key)
                <a class="list-group-item list-group-item-action" href="{{ route('reports.show', array_merge(['report' => $key->value], request()->query())) }}">
                    {{ __('reports.'.$key->value) === 'reports.'.$key->value ? __('reports.kpi.'.$key->value) : __('reports.'.$key->value) }}
                </a>
            @endforeach
        </div>
        @can('reports.export')
            <a class="btn btn-outline-primary mt-3" href="{{ route('reports.exports.index') }}">{{ __('reports.exports') }}</a>
        @endcan
    </x-card>
@endsection
