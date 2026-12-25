@extends('layouts.app')
@section('title', $title)
@section('content')
    <x-card :title="$title">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @can('create', \App\Models\Mother::class)
                <a class="btn btn-primary" href="{{ route('mothers.create') }}">{{ __('mothers.register') }}</a>
            @endcan
            @can('anonymise', \App\Models\Mother::class)
                <a class="btn btn-outline-secondary" href="{{ route('mothers.anonymise.index') }}">{{ __('mothers.anonymise_list') }}</a>
            @endcan
        </div>
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('mothers.search') }}"></div>
            <div class="col-md-2">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('mothers.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">{{ __('mothers.status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-check mt-2">
                <input class="form-check-input" type="checkbox" name="high_risk" value="1" id="high_risk" @checked(request('high_risk'))>
                <label class="form-check-label" for="high_risk">{{ __('mothers.high') }}</label>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary">{{ __('mothers.search') }}</button></div>
        </form>
        <x-table :headers="[__('mothers.number'), __('mothers.name'), __('mothers.age'), __('mothers.clinic'), __('mothers.primary_midwife'), __('mothers.weeks'), __('mothers.risk'), __('mothers.next_visit'), __('mothers.status')]" :paginator="$mothers" :empty="$mothers->isEmpty()">
            @foreach ($mothers as $mother)
                <tr>
                    <td><a href="{{ route('mothers.show', $mother) }}">{{ $mother->mother_number ?? __('mothers.pending_number') }}</a></td>
                    <td>{{ $mother->displayName() }}</td>
                    <td>{{ $mother->ageYears() }}</td>
                    <td>{{ $mother->facility?->name }}</td>
                    <td>{{ $mother->primaryMidwife?->displayName() ?? '—' }}</td>
                    <td>{{ $mother->activePregnancy?->gestationalAgeToday()['label'] ?? '—' }}</td>
                    <td>
                        @if ($mother->is_high_risk)
                            <span class="badge text-bg-danger">{{ __('mothers.high') }}</span>
                        @else
                            <span class="badge text-bg-success">{{ __('mothers.normal') }}</span>
                        @endif
                    </td>
                    <td>—</td>
                    <td>{{ $mother->status->value }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
