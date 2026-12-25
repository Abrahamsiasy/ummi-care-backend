@extends('layouts.app')
@section('title', $staff->displayName())
@section('content')
    @if (session('temporary_password'))
        <div class="alert alert-warning">{{ __('staff.temporary_password', ['password' => session('temporary_password')]) }}</div>
    @endif
    @if ($licenceInvalid)
        <div class="alert alert-warning">{{ __('staff.licence_banner') }}</div>
    @endif
    <x-card :title="$staff->displayName()" class="mb-3">
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item"><a class="nav-link {{ $tab === 'profile' ? 'active' : '' }}" href="{{ route('staff.show', [$staff, 'tab' => 'profile']) }}">{{ __('staff.profile') }}</a></li>
            <li class="nav-item"><a class="nav-link {{ $tab === 'documents' ? 'active' : '' }}" href="{{ route('staff.show', [$staff, 'tab' => 'documents']) }}">{{ __('staff.documents') }}</a></li>
            <li class="nav-item"><a class="nav-link {{ $tab === 'assignments' ? 'active' : '' }}" href="{{ route('staff.show', [$staff, 'tab' => 'assignments']) }}">{{ __('staff.assignments') }}</a></li>
            @can('users.manage')
                <li class="nav-item"><a class="nav-link {{ $tab === 'devices' ? 'active' : '' }}" href="{{ route('staff.show', [$staff, 'tab' => 'devices']) }}">{{ __('staff.devices') }}</a></li>
            @endcan
            @can('audit.view')
                <li class="nav-item"><a class="nav-link {{ $tab === 'activity' ? 'active' : '' }}" href="{{ route('staff.show', [$staff, 'tab' => 'activity']) }}">{{ __('staff.activity') }}</a></li>
            @endcan
        </ul>

        @if ($tab === 'profile')
            <p>{{ __('staff.role') }}: {{ $staff->roleName() }}</p>
            <p>{{ __('staff.email') }}: {{ $staff->email ?? '—' }}</p>
            <p>{{ __('staff.phone') }}: {{ $staff->phone ?? '—' }}</p>
            <p>{{ __('staff.status') }}: {{ $staff->status?->value }}</p>
            <p>{{ __('staff.staff_number') }}: {{ $staff->staffProfile?->staff_number ?? '—' }}</p>
            <p>{{ __('staff.cadre') }}: {{ $staff->staffProfile?->cadre?->name ?? '—' }}</p>
            @if ($staff->staffProfile?->photo_path)
                <p><img src="{{ route('staff.photo', $staff) }}" alt="" style="max-height: 120px;"></p>
            @endif
            @can('update', $staff)
                <a class="btn btn-outline-primary" href="{{ route('staff.edit', $staff) }}">{{ __('settings.edit') }}</a>
            @endcan
            @can('resetPassword', $staff)
                <form class="d-inline" method="POST" action="{{ route('staff.reset-password', $staff) }}">@csrf<button class="btn btn-outline-secondary">{{ __('staff.reset_password') }}</button></form>
            @endcan
            @can('update', $staff)
                @if ($staff->status?->value === 'locked')
                    <form class="d-inline" method="POST" action="{{ route('staff.unlock', $staff) }}">@csrf<button class="btn btn-outline-secondary">{{ __('staff.unlock') }}</button></form>
                @endif
                @if ($staff->status?->value === 'inactive')
                    <form class="d-inline" method="POST" action="{{ route('staff.reactivate', $staff) }}">@csrf<button class="btn btn-success">{{ __('staff.reactivate') }}</button></form>
                @endif
            @endcan
            @can('deactivate', $staff)
                <form class="mt-3" method="POST" action="{{ route('staff.deactivate', $staff) }}">
                    @csrf
                    <x-form.input name="reason" :label="__('staff.deactivation_reason')" required />
                    <x-form.select name="replacement_midwife_id" :label="__('mothers.make_primary_for_all')" :options="\App\Models\User::role('midwife')->where('id', '!=', $staff->id)->pluck('name', 'id')" :placeholder="__('staff.none')" />
                    <button class="btn btn-danger">{{ __('staff.deactivate') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'documents')
            @can('create', [\App\Models\StaffDocument::class, $staff])
                <form class="mb-3" method="POST" action="{{ route('staff.documents.store', $staff) }}" enctype="multipart/form-data">
                    @csrf
                    <x-form.select name="staff_document_type_id" :label="__('staff.type')" :options="$types->pluck('name', 'id')" />
                    <x-form.input name="document_number" :label="__('staff.document_number')" />
                    <x-form.input name="issuing_body" :label="__('staff.issuing_body')" />
                    <x-form.input name="issue_date" type="date" :label="__('staff.issue_date')" />
                    <x-form.input name="expiry_date" type="date" :label="__('staff.expiry_date')" />
                    <div class="mb-3"><input class="form-control" type="file" name="file" required></div>
                    <x-button>{{ __('staff.upload') }}</x-button>
                </form>
            @endcan
            <x-table :headers="[__('staff.type'), __('staff.last4'), __('staff.issuer'), __('staff.issue'), __('staff.expiry'), __('staff.status'), '']">
                @foreach ($missingTypes as $type)
                    <tr>
                        <td>{{ $type->name }}</td>
                        <td colspan="5">{{ __('staff.required_missing') }}</td>
                        <td></td>
                    </tr>
                @endforeach
                @foreach ($staff->staffProfile?->documents ?? [] as $document)
                    <tr>
                        <td>{{ $document->type?->name }}</td>
                        <td>{{ $document->document_number_last4 ?? '—' }}</td>
                        <td>{{ $document->issuing_body ?? '—' }}</td>
                        <td>{{ $document->issue_date?->toDateString() ?? '—' }}</td>
                        <td>{{ $document->expiry_date?->toDateString() ?? '—' }}</td>
                        <td>{{ $document->verification_status->value }}</td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('staff.documents.download', $document) }}">{{ __('staff.download') }}</a>
                            @can('verify', $document)
                                <form class="d-inline" method="POST" action="{{ route('staff.documents.verify', $document) }}">@csrf<button class="btn btn-sm btn-success">{{ __('staff.verify') }}</button></form>
                                <form class="d-inline" method="POST" action="{{ route('staff.documents.reject', $document) }}">
                                    @csrf
                                    <input type="hidden" name="rejection_reason" value="Rejected">
                                    <button class="btn btn-sm btn-outline-danger">{{ __('staff.reject') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        @if ($tab === 'assignments')
            @can('update', $staff)
                <form class="row g-2 mb-3" method="POST" action="{{ route('staff.assignments.store', $staff) }}">
                    @csrf
                    <div class="col-md-4">
                        <select class="form-select" name="facility_id">
                            <option value="">{{ __('staff.clinic') }}</option>
                            @foreach ($facilities as $facility)
                                <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" name="area_id">
                            <option value="">{{ __('staff.area') }}</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="is_primary">
                        <label class="form-check-label" for="is_primary">{{ __('staff.primary') }}</label>
                    </div>
                    <div class="col-md-2"><x-button>{{ __('staff.assign') }}</x-button></div>
                </form>
            @endcan
            <x-table :headers="[__('staff.clinic'), __('staff.area'), __('staff.primary'), __('staff.start'), __('staff.end'), '']">
                @foreach ($staff->assignments as $assignment)
                    <tr>
                        <td>{{ $assignment->facility?->name ?? '—' }}</td>
                        <td>{{ $assignment->area?->name ?? '—' }}</td>
                        <td>{{ $assignment->is_primary ? __('staff.yes') : __('staff.no') }}</td>
                        <td>{{ $assignment->start_date?->toDateString() }}</td>
                        <td>{{ $assignment->end_date?->toDateString() ?? '—' }}</td>
                        <td>
                            @if ($assignment->end_date === null)
                                @can('update', $staff)
                                    <form method="POST" action="{{ route('staff.assignments.end', $assignment) }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('staff.end') }}</button></form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        @if ($tab === 'devices')
            <x-table :headers="[__('api.device_name'), __('api.platform'), __('api.app_version'), __('api.last_seen'), __('api.last_pull'), __('api.last_push'), __('api.revoked'), '']" :empty="$staff->devices->isEmpty()">
                @foreach ($staff->devices as $device)
                    <tr>
                        <td>{{ $device->name }}</td>
                        <td>{{ $device->platform }}</td>
                        <td>{{ $device->app_version }}</td>
                        <td>{{ $device->last_seen_at }}</td>
                        <td>{{ $device->last_pull_at ?? '—' }}</td>
                        <td>{{ $device->last_push_at ?? '—' }}</td>
                        <td>{{ $device->revoked_at ?? '—' }}</td>
                        <td>
                            @can('revoke', $device)
                                @if (! $device->revoked_at)
                                    <form method="POST" action="{{ route('staff.devices.revoke', $device) }}">
                                        @csrf
                                        <button class="btn btn-outline-danger btn-sm">{{ __('api.revoke') }}</button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif

        @if ($tab === 'activity')
            <p><a href="{{ route('audit.index', ['user_id' => $staff->id]) }}">{{ __('reports.open_audit') }}</a></p>
            <x-table :headers="[__('staff.when'), __('staff.action'), __('staff.record')]" :paginator="$auditRows">
                @foreach ($auditRows as $row)
                    <tr>
                        <td>{{ $row->created_at }}</td>
                        <td>{{ $row->action->value }}</td>
                        <td>{{ $row->auditable_type }} {{ $row->auditable_id }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
@endsection
