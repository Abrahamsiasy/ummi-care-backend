@extends('layouts.app')
@section('title', __('staff.staff'))
@section('content')
    <x-card :title="__('staff.staff')">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @can('create', \App\Models\User::class)
                <a class="btn btn-primary" href="{{ route('staff.create') }}">{{ __('staff.create') }}</a>
            @endcan
        </div>
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-2">
                <select class="form-select" name="role">
                    <option value="">{{ __('staff.filter_role') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="cadre_id">
                    <option value="">{{ __('staff.filter_cadre') }}</option>
                    @foreach ($cadres as $cadre)
                        <option value="{{ $cadre->id }}" @selected(request('cadre_id') == $cadre->id)>{{ $cadre->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('staff.filter_clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="area_id">
                    <option value="">{{ __('staff.filter_area') }}</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">{{ __('staff.filter_status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="compliance">
                    <option value="">{{ __('staff.compliance') }}</option>
                    @foreach ($compliance as $item)
                        <option value="{{ $item->value }}" @selected(request('compliance') === $item->value)>{{ $item->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><x-button>{{ __('settings.filter') }}</x-button></div>
        </form>
        <x-table :headers="[__('staff.name'), __('staff.staff_number'), __('staff.role'), __('staff.primary_clinic'), __('staff.phone'), __('staff.compliance'), __('staff.last_login')]" :empty="$staff->isEmpty()" :paginator="$staff">
            @foreach ($staff as $row)
                <tr>
                    <td>
                        <a href="{{ route('staff.show', $row) }}">{{ $row->displayName() }}</a>
                        @if ($documents->licenceIsInvalid($row))
                            <span class="badge text-bg-warning">{{ __('staff.licence') }}</span>
                        @endif
                    </td>
                    <td>{{ $row->staffProfile?->staff_number ?? '—' }}</td>
                    <td>{{ $row->roleName() }}</td>
                    <td>{{ $row->activeAssignments->firstWhere('is_primary', true)?->facility?->name ?? '—' }}</td>
                    <td>{{ $row->phone ?? '—' }}</td>
                    <td>{{ $row->staffProfile ? $documents->complianceFor($row->staffProfile)->value : '—' }}</td>
                    <td>{{ $row->last_login_at?->timezone(config('app.display_timezone', 'Africa/Juba')) ?? '—' }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
