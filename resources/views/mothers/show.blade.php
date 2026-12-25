@extends('layouts.app')
@section('title', $mother->displayName())
@section('content')
    @if (! $mother->hasDataStorageConsent())
        <div class="alert alert-warning">{{ $mother->status->value === 'inactive' ? __('mothers.consent_withdrawn') : __('mothers.no_consent') }}</div>
    @endif
    @if (! $mother->history_recorded_at)
        <div class="alert alert-info">{{ __('mothers.history_warning') }}</div>
    @endif
    <x-card :title="$mother->displayName().' · '.($mother->mother_number ?? __('mothers.pending_number'))" class="mb-3">
        @if ($mother->phone_may_be_wrong)
            <p><span class="badge text-bg-warning">{{ __('visits.phone_may_be_wrong') }}</span></p>
        @endif
        <ul class="nav nav-tabs mb-3">
            @foreach (['summary','profile','midwives','consents','pregnancies','deliveries','history','medications','allergies','complications','vaccinations','schedule','visits','messages'] as $name)
                <li class="nav-item"><a class="nav-link {{ $tab === $name ? 'active' : '' }}" href="{{ route('mothers.show', [$mother, 'tab' => $name]) }}">{{ __('mothers.'.$name) }}</a></li>
            @endforeach
            @can('audit.view')
                <li class="nav-item"><a class="nav-link {{ $tab === 'activity' ? 'active' : '' }}" href="{{ route('mothers.show', [$mother, 'tab' => 'activity']) }}">{{ __('mothers.activity') }}</a></li>
            @endcan
        </ul>

        @if ($tab === 'summary')
            <p>{{ __('mothers.clinic') }}: {{ $mother->facility?->name }}</p>
            <p>{{ __('mothers.primary_midwife') }}: {{ $mother->primaryMidwife?->displayName() ?? '—' }}</p>
            <p>{{ __('mothers.weeks') }}: {{ $mother->activePregnancy?->gestationalAgeToday()['label'] ?? '—' }}</p>
            <p>{{ __('mothers.risk') }}: {{ $mother->is_high_risk ? __('mothers.high') : __('mothers.normal') }}</p>
            @if ($mother->activePregnancy)
                <ul>
                    @foreach ($mother->activePregnancy->riskFactors as $row)
                        <li>{{ $row->factor?->name }} ({{ $row->source->value }})</li>
                    @endforeach
                </ul>
                @can('recordHealth', $mother)
                    <form method="POST" action="{{ route('mothers.risk', $mother) }}" class="mb-2">
                        @csrf
                        <select class="form-select mb-2" name="risk_level">
                            <option value="high">{{ __('mothers.high') }}</option>
                            <option value="normal">{{ __('mothers.normal') }}</option>
                        </select>
                        <input class="form-control mb-2" name="reason" placeholder="{{ __('mothers.reason') }}" required>
                        <button class="btn btn-outline-primary">{{ __('mothers.override_risk') }}</button>
                    </form>
                    <form method="POST" action="{{ route('mothers.risk.auto', $mother) }}">@csrf<button class="btn btn-outline-secondary">{{ __('mothers.return_auto') }}</button></form>
                @endcan
            @endif
            @can('transfer', $mother)
                <a class="btn btn-outline-primary mt-2" href="{{ route('mothers.transfer', $mother) }}">{{ __('mothers.transfer') }}</a>
            @endcan
        @endif

        @if ($tab === 'profile')
            <p>{{ __('mothers.phone') }}: {{ $mother->phone ?? '—' }}
                @if ($mother->phone_may_be_wrong)<span class="badge text-bg-warning">{{ __('visits.phone_may_be_wrong') }}</span>@endif
            </p>
            <p>{{ __('mothers.age') }}: {{ $mother->ageYears() }}</p>
            <p>{{ __('mothers.area') }}: {{ $mother->area?->name }}</p>
            @can('update', $mother)
                <a class="btn btn-outline-primary" href="{{ route('mothers.edit', $mother) }}">{{ __('mothers.profile') }}</a>
                <hr>
                <p>{{ __('api.pin_status') }}: {{ $mother->account?->status?->value ?? '—' }}</p>
                <form method="POST" action="{{ route('mothers.pin', $mother) }}">
                    @csrf
                    <x-form.input name="pin" type="password" :label="__('api.pin')" required />
                    <x-form.input name="pin_confirmation" type="password" :label="__('api.pin_confirm')" required />
                    <button class="btn btn-outline-primary">{{ __('api.set_pin') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'midwives')
            <x-table :headers="[__('mothers.primary_midwife'), __('mothers.status'), '']">
                @foreach ($mother->midwifeAssignments as $assignment)
                    <tr>
                        <td>{{ $assignment->midwife?->displayName() }} {{ $assignment->is_primary ? '('.__('mothers.primary_midwife').')' : '' }}</td>
                        <td>{{ $assignment->unassigned_at ? $assignment->unassigned_at : __('mothers.yes') }}</td>
                        <td>
                            @if (! $assignment->unassigned_at)
                                @can('assign', $mother)
                                    <form method="POST" action="{{ route('mothers.assignments.end', [$mother, $assignment]) }}">@csrf<button class="btn btn-sm btn-outline-danger">{{ __('mothers.end') }}</button></form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
            @can('assign', $mother)
                <form method="POST" action="{{ route('mothers.assignments.store', $mother) }}" class="mt-3">
                    @csrf
                    <select class="form-select mb-2" name="midwife_id">
                        @foreach ($midwives as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->displayName() }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'consents')
            <x-table :headers="[__('mothers.consent_type'), __('mothers.granted'), __('mothers.method')]">
                @foreach ($mother->consents as $consent)
                    <tr>
                        <td>{{ $consent->consent_type->value }}</td>
                        <td>{{ $consent->granted ? __('mothers.yes') : __('mothers.no') }}</td>
                        <td>{{ $consent->method->value }}</td>
                    </tr>
                @endforeach
            </x-table>
            @can('update', $mother)
                <form method="POST" action="{{ route('mothers.consents.withdraw', $mother) }}" class="mt-3">
                    @csrf
                    <select class="form-select mb-2" name="consent_type">
                        <option value="sms">sms</option>
                        <option value="data_storage">data_storage</option>
                    </select>
                    <input class="form-control mb-2" name="reason" required>
                    <button class="btn btn-outline-danger">{{ __('mothers.withdraw') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'pregnancies')
            @foreach ($mother->pregnancies as $pregnancy)
                <p>{{ $pregnancy->status->value }} · EDD {{ $pregnancy->edd_date?->toDateString() }} · {{ $pregnancy->gestationalAgeToday()['label'] }}</p>
            @endforeach
            @if ($mother->activePregnancy)
                @can('recordHealth', $mother)
                    <form method="POST" action="{{ route('mothers.pregnancy.update', $mother) }}">
                        @csrf
                        <x-form.input name="lmp_date" type="date" :label="__('mothers.lmp')" :value="$mother->activePregnancy->lmp_date?->toDateString()" />
                        <x-button>{{ __('mothers.saved') }}</x-button>
                    </form>
                @endcan
            @endif
        @endif

        @if ($tab === 'deliveries')
            @can('create', [\App\Models\Delivery::class, $mother])
                @if ($mother->pregnancies->contains(fn ($pregnancy) => in_array($pregnancy->status->value, ['active', 'delivered'], true) && ! $pregnancy->delivery))
                    <a class="btn btn-primary mb-3" href="{{ route('deliveries.create', $mother) }}">{{ __('babies.record_delivery') }}</a>
                @endif
            @endcan
            @forelse ($mother->deliveries as $delivery)
                <p>{{ $delivery->delivery_date?->toDateString() }} · {{ $delivery->delivery_mode->value }} · {{ $delivery->mother_outcome->value }}</p>
                <ul>
                    @foreach ($delivery->babies as $baby)
                        <li><a href="{{ route('babies.show', $baby) }}">{{ $baby->baby_number ?? __('babies.pending_number') }}</a> · {{ $baby->displayName() }} · {{ $baby->status->value }}</li>
                    @endforeach
                </ul>
                @can('update', $delivery)
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('deliveries.edit', $delivery) }}">{{ __('mothers.saved') }}</a>
                @endcan
                @can('delete', $delivery)
                    <form class="d-inline" method="POST" action="{{ route('deliveries.destroy', $delivery) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">{{ __('layout.delete') }}</button>
                    </form>
                @endcan
            @empty
                <p>{{ __('babies.no_delivery') }}</p>
            @endforelse
        @endif

        @if ($tab === 'history')
            @if (! $canSensitive && $restrictedConditions)
                <p>{{ __('mothers.restricted_records', ['count' => $restrictedConditions]) }}</p>
            @endif
            @if ($mother->obstetricHistory)
                <p>Caesarean: {{ $mother->obstetricHistory->caesarean_count }}</p>
            @endif
            <ul>
                @foreach ($mother->conditions as $condition)
                    @if ($condition->is_restricted && ! $canSensitive)
                        <li>{{ __('mothers.restricted_record') }}</li>
                    @else
                        <li>{{ $condition->type?->name }} ({{ $condition->status->value }})</li>
                    @endif
                @endforeach
            </ul>
            @can('recordHealth', $mother)
                <form method="POST" action="{{ route('mothers.history', $mother) }}">
                    @csrf
                    <x-form.input name="previous_pregnancies_count" type="number" label="previous_pregnancies_count" />
                    <x-form.input name="previous_births_count" type="number" label="previous_births_count" />
                    <x-form.input name="living_children_count" type="number" label="living_children_count" />
                    <x-form.input name="caesarean_count" type="number" label="caesarean_count" />
                    <x-button>{{ __('mothers.add') }}</x-button>
                </form>
                <form method="POST" action="{{ route('mothers.conditions.store', $mother) }}" class="mt-3">
                    @csrf
                    <select class="form-select mb-2" name="condition_type_id">
                        @foreach ($conditionTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                    <x-button>{{ __('mothers.add') }}</x-button>
                </form>
            @endcan
        @endif

        @if ($tab === 'medications')
            @if (! $canSensitive && $restrictedMeds)
                <p>{{ __('mothers.restricted_records', ['count' => $restrictedMeds]) }}</p>
            @endif
            <ul>
                @foreach ($mother->medications as $medication)
                    @if ($medication->is_restricted && ! $canSensitive)
                        <li>{{ __('mothers.restricted_record') }}</li>
                    @else
                        <li>{{ $medication->catalog?->name ?? $medication->name_free_text }} ({{ $medication->status->value }})</li>
                    @endif
                @endforeach
            </ul>
        @endif

        @if ($tab === 'allergies')
            <ul>
                @foreach ($mother->allergies as $allergy)
                    <li>{{ $allergy->type?->name }}</li>
                @endforeach
            </ul>
        @endif

        @if ($tab === 'complications')
            <ul>
                @foreach ($mother->complications as $complication)
                    <li>{{ $complication->type?->name }} ({{ $complication->severity->value }})</li>
                @endforeach
            </ul>
        @endif

        @if ($tab === 'vaccinations')
            <ul>
                @foreach ($mother->vaccinations as $vaccination)
                    <li>{{ $vaccination->vaccine?->name }} #{{ $vaccination->dose_number }} {{ $vaccination->given_date?->toDateString() }}</li>
                @endforeach
            </ul>
        @endif

        @if ($tab === 'schedule')
            @include('schedules._timeline', [
                'items' => $scheduleItems,
                'pendingBanner' => $schedulePending,
            ])
            @can('recordHealth', $mother)
                <form method="POST" action="{{ route('mothers.schedule.store', $mother) }}" class="mt-3">
                    @csrf
                    <x-form.select name="event_type" :label="__('schedule.event_type')" :options="['anc_contact' => 'anc_contact', 'pnc_contact' => 'pnc_contact', 'other' => 'other']" />
                    <x-form.input name="label" :label="__('schedule.label')" />
                    <x-form.input name="due_date" type="date" :label="__('schedule.due_date')" />
                    <x-form.input name="window_before_days" type="number" :label="__('schedule.window_before')" value="0" />
                    <x-form.input name="window_after_days" type="number" :label="__('schedule.window_after')" value="7" />
                    <button class="btn btn-primary">{{ __('schedule.add_extra') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'visits')
            @include('visits._tab', ['visits' => $visits, 'createParams' => ['mother_id' => $mother->id]])
        @endif
        @if ($tab === 'messages')
            @include('sms._mother_tab', [
                'smsMessages' => $smsMessages,
                'inboundMessages' => $inboundMessages,
            ])
        @endif

        @if ($tab === 'activity')
            <p><a href="{{ route('audit.index', ['record_type' => 'mother', 'record_id' => $mother->id]) }}">{{ __('reports.open_audit') }}</a></p>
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
