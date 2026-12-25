@extends('layouts.app')
@section('title', $report['title'])
@section('content')
    <x-card :title="$report['title']" class="mb-3">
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

        @if ($report['chart'] !== [])
            <div class="mb-3">
                @foreach ($report['chart'] as $bar)
                    @php
                        $numeric = is_numeric($bar['value']) ? (float) $bar['value'] : 0;
                        $max = collect($report['chart'])->map(fn ($item) => is_numeric($item['value']) ? (float) $item['value'] : 0)->max() ?: 1;
                    @endphp
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <div class="small" style="min-width: 8rem;">{{ $bar['label'] }}</div>
                        <div class="uc-report-bar" style="width: {{ max(4, ($numeric / $max) * 100) }}%"></div>
                        <div class="small">{{ $bar['value'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        <x-table :headers="$report['headers']" :empty="$report['rows'] === []">
            @foreach ($report['rows'] as $row)
                <tr>
                    @foreach ($report['headers'] as $header)
                        <td>{{ $row[$header] ?? '' }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-table>

        @if ($canExport)
            <form method="POST" action="{{ route('reports.export', $key->value) }}" class="row g-2 mt-3">
                @csrf
                <input type="hidden" name="from" value="{{ $filters->from }}">
                <input type="hidden" name="to" value="{{ $filters->to }}">
                <input type="hidden" name="facility_id" value="{{ $filters->facilityId }}">
                <input type="hidden" name="area_id" value="{{ $filters->areaId }}">
                <div class="col-md-3">
                    <select class="form-select" name="format">
                        @if ($partner)
                            <option value="csv">{{ __('reports.csv') }}</option>
                            <option value="pdf">{{ __('reports.pdf') }}</option>
                        @else
                            <option value="csv">{{ __('reports.csv') }}</option>
                            <option value="xlsx">{{ __('reports.excel') }}</option>
                        @endif
                    </select>
                </div>
                <div class="col-md-3"><button class="btn btn-outline-primary">{{ __('reports.export') }}</button></div>
            </form>
        @endif
    </x-card>
@endsection
