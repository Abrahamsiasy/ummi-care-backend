@extends('layouts.app')
@section('title', $baby->displayName())
@section('content')
    <x-card :title="$baby->displayName().' · '.($baby->baby_number ?? __('babies.pending_number'))" class="mb-3">
        <ul class="nav nav-tabs mb-3">
            @foreach (['summary','birth','growth','conditions','allergies','medications','vaccinations','illnesses','complications','schedule','visits'] as $name)
                <li class="nav-item"><a class="nav-link {{ $tab === $name ? 'active' : '' }}" href="{{ route('babies.show', [$baby, 'tab' => $name]) }}">{{ __('babies.'.$name) }}</a></li>
            @endforeach
            @can('audit.view')
                <li class="nav-item"><a class="nav-link {{ $tab === 'activity' ? 'active' : '' }}" href="{{ route('babies.show', [$baby, 'tab' => 'activity']) }}">{{ __('babies.activity') }}</a></li>
            @endcan
        </ul>

        @if ($tab === 'summary')
            <p>{{ __('babies.age') }}: {{ $baby->ageDays() }} d</p>
            <p>{{ __('babies.mother') }}: <a href="{{ route('mothers.show', $baby->mother) }}">{{ $baby->mother->displayName() }}</a></p>
            <p>{{ __('babies.status') }}: {{ $baby->status->value }}</p>
            <p>{{ __('babies.gestation') }}: {{ $baby->gestation_weeks_at_birth }} @if ($baby->is_preterm) · {{ __('babies.preterm') }} @endif</p>
            <p>{{ __('babies.birth_weight') }}: {{ $baby->birth_weight_g ?? '—' }} @if ($baby->is_low_birth_weight) · {{ __('babies.low_birth_weight') }} @endif</p>
            @foreach ($flags as $indicator => $flag)
                @if ($flag)
                    <div class="alert alert-warning">{{ $indicator }}: {{ __('babies.'.$flag) }}</div>
                @endif
            @endforeach
            @can('update', $baby)
                <form method="POST" action="{{ route('babies.update', $baby) }}" class="row">
                    @csrf
                    @method('PUT')
                    <div class="col-md-3"><x-form.input name="first_name" :label="__('mothers.first_name')" :value="$baby->first_name" /></div>
                    <div class="col-md-3"><x-form.input name="last_name" :label="__('mothers.last_name')" :value="$baby->last_name" /></div>
                    <div class="col-md-3"><x-form.select name="sex" :label="__('babies.sex')" :options="['female' => 'female', 'male' => 'male', 'undetermined' => 'undetermined']" :value="$baby->sex->value" /></div>
                    <div class="col-md-3"><x-form.input name="caregiver_name" :label="__('babies.caregiver_name')" :value="$baby->caregiver_name" /></div>
                    <div class="col-md-3"><x-form.input name="caregiver_relationship" :label="__('babies.caregiver_relationship')" :value="$baby->caregiver_relationship" /></div>
                    <div class="col-12"><button class="btn btn-primary">{{ __('mothers.saved') }}</button></div>
                </form>
            @endcan
            @can('changeStatus', $baby)
                <form method="POST" action="{{ route('babies.status', $baby) }}" class="row mt-3">
                    @csrf
                    <div class="col-md-3"><x-form.select name="status" :label="__('babies.status')" :options="['died' => 'died', 'transferred_out' => 'transferred_out', 'lost_to_follow_up' => 'lost_to_follow_up', 'alive' => 'alive']" /></div>
                    <div class="col-md-3"><x-form.input name="death_date" type="date" :label="__('babies.death_date')" /></div>
                    <div class="col-md-3"><x-form.input name="reason" :label="__('babies.reason')" /></div>
                    <div class="col-md-3 mt-4"><button class="btn btn-outline-danger">{{ __('babies.status') }}</button></div>
                </form>
            @endcan
        @endif

        @if ($tab === 'birth')
            @if ($locked && ! auth()->user()->can('visits.amend_locked'))
                <div class="alert alert-warning">{{ __('babies.edit_locked') }}</div>
            @endif
            @can('updateBirth', $baby)
                <form method="POST" action="{{ route('babies.birth', $baby) }}">
                    @csrf
                    @method('PUT')
                    <x-form.input name="gestation_weeks_at_birth" type="number" :label="__('babies.gestation')" :value="$baby->gestation_weeks_at_birth" />
                    <x-form.input name="birth_weight_g" type="number" :label="__('babies.birth_weight')" :value="$baby->birth_weight_g" />
                    <x-form.input name="birth_length_cm" :label="__('babies.length_cm')" :value="$baby->birth_length_cm" />
                    <x-form.select name="current_feeding_type" :label="__('babies.feeding')" :options="['exclusive_breastfeeding' => 'exclusive_breastfeeding', 'mixed' => 'mixed', 'replacement_only' => 'replacement_only', 'not_feeding' => 'not_feeding', 'unknown' => 'unknown']" :value="$baby->current_feeding_type?->value" />
                    <button class="btn btn-primary">{{ __('mothers.saved') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'growth')
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.growth.store', $baby) }}" class="row mb-3">
                    @csrf
                    <div class="col-md-3"><x-form.input name="measured_on" type="date" :label="__('babies.measured_on')" :value="now()->toDateString()" /></div>
                    <div class="col-md-2"><x-form.input name="weight_kg" :label="__('babies.weight_kg')" /></div>
                    <div class="col-md-2"><x-form.input name="length_cm" :label="__('babies.length_cm')" /></div>
                    <div class="col-md-2"><x-form.input name="head_circumference_cm" :label="__('babies.head_cm')" /></div>
                    @if ($baby->ageDays() >= $muacFromMonths * 30)
                        <div class="col-md-2"><x-form.input name="muac_cm" :label="__('babies.muac_cm')" /></div>
                    @endif
                    <div class="col-md-3"><x-form.select name="source" :label="__('babies.source')" :options="['project_visit' => 'project_visit', 'facility_record' => 'facility_record', 'card' => 'card']" value="card" /></div>
                    <div class="col-md-3 mt-4"><button class="btn btn-primary">{{ __('mothers.add') }}</button></div>
                </form>
            @endcan
            <x-table :headers="[__('babies.measured_on'), __('babies.age'), __('babies.weight_kg'), 'z', __('babies.length_cm'), 'z']">
                @foreach ($baby->growthMeasurements as $row)
                    <tr>
                        <td>{{ $row->measured_on?->toDateString() }}</td>
                        <td>{{ $row->age_days }}</td>
                        <td>{{ $row->weight_kg }}</td>
                        <td>{{ $row->weight_for_age_z }}</td>
                        <td>{{ $row->length_cm }}</td>
                        <td>{{ $row->length_for_age_z }}</td>
                    </tr>
                @endforeach
            </x-table>
            @if ($chart !== [])
                <svg viewBox="0 0 640 240" class="w-100 mt-3" role="img" aria-label="{{ __('babies.growth') }}">
                    @php
                        $maxAge = max(1, collect($chart)->max('age_days'));
                        $maxW = max(1, collect($chart)->max('median') + 1);
                        $line = function (string $key) use ($chart, $maxAge, $maxW) {
                            return collect($chart)->map(function ($point) use ($key, $maxAge, $maxW) {
                                $x = 40 + ($point['age_days'] / $maxAge) * 580;
                                $y = 220 - ($point[$key] / $maxW) * 200;
                                return $x.','.$y;
                            })->implode(' ');
                        };
                    @endphp
                    <polyline fill="none" stroke="#6c757d" points="{{ $line('median') }}" />
                    <polyline fill="none" stroke="#fd7e14" points="{{ $line('minus2') }}" />
                    <polyline fill="none" stroke="#dc3545" points="{{ $line('minus3') }}" />
                    @foreach ($baby->growthMeasurements as $row)
                        @if ($row->weight_kg)
                            <circle cx="{{ 40 + ($row->age_days / $maxAge) * 580 }}" cy="{{ 220 - ((float) $row->weight_kg / $maxW) * 200 }}" r="3" fill="#0d6efd" />
                        @endif
                    @endforeach
                </svg>
                <p class="small">{{ __('babies.median') }} · {{ __('babies.minus2') }} · {{ __('babies.minus3') }}</p>
            @endif
        @endif

        @if ($tab === 'conditions')
            <ul>
                @foreach ($baby->conditions as $condition)
                    <li>
                        @if ($condition->is_restricted && ! $canSensitive)
                            {{ __('mothers.restricted_record') }}
                        @else
                            {{ $condition->type?->name }}
                        @endif
                    </li>
                @endforeach
            </ul>
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.conditions.store', $baby) }}">
                    @csrf
                    <x-form.select name="condition_type_id" :label="__('babies.conditions')" :options="$conditionTypes->pluck('name', 'id')" />
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'allergies')
            <ul>@foreach ($baby->allergies as $allergy)<li>{{ $allergy->type?->name }}</li>@endforeach</ul>
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.allergies.store', $baby) }}">
                    @csrf
                    <x-form.select name="allergy_type_id" :label="__('babies.allergies')" :options="$allergyTypes->pluck('name', 'id')" />
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'medications')
            <ul>@foreach ($baby->medications as $medication)<li>{{ $medication->catalog?->name ?? $medication->name_free_text }}</li>@endforeach</ul>
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.medications.store', $baby) }}">
                    @csrf
                    <x-form.select name="medication_catalog_id" :label="__('babies.medications')" :options="$medicationsCatalog->pluck('name', 'id')" :placeholder="__('mothers.none')" />
                    <x-form.input name="name_free_text" :label="__('mothers.name')" />
                    <x-form.input name="frequency" :label="__('mothers.medications')" value="once_daily" />
                    <x-form.input name="start_date" type="date" :label="__('babies.measured_on')" :value="now()->toDateString()" />
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'vaccinations')
            <ul>@foreach ($baby->vaccinations as $vaccination)<li>{{ $vaccination->vaccine?->name }} #{{ $vaccination->dose_number }}</li>@endforeach</ul>
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.vaccinations.store', $baby) }}">
                    @csrf
                    <x-form.select name="vaccine_id" :label="__('babies.vaccinations')" :options="$vaccines->pluck('name', 'id')" />
                    <x-form.input name="dose_number" type="number" label="Dose" value="1" />
                    <x-form.input name="given_date" type="date" :label="__('babies.measured_on')" :value="now()->toDateString()" />
                    <x-form.select name="source" :label="__('babies.source')" :options="['card' => 'card', 'register' => 'register', 'mother_recall' => 'mother_recall', 'given_by_project' => 'given_by_project']" value="card" />
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'illnesses')
            <ul>@foreach ($baby->illnesses as $illness)<li>{{ $illness->type?->name }} · {{ $illness->outcome->value }}</li>@endforeach</ul>
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.illnesses.store', $baby) }}">
                    @csrf
                    <x-form.select name="illness_type_id" :label="__('babies.illnesses')" :options="$illnessTypes->pluck('name', 'id')" />
                    <x-form.input name="onset_date" type="date" :label="__('babies.measured_on')" :value="now()->toDateString()" />
                    <x-form.select name="severity" :label="__('mothers.risk')" :options="['mild' => 'mild', 'moderate' => 'moderate', 'severe' => 'severe', 'unknown' => 'unknown']" value="mild" />
                    <x-form.select name="treated_at" :label="__('babies.place')" :options="['home' => 'home', 'project_visit' => 'project_visit', 'facility' => 'facility', 'not_treated' => 'not_treated']" value="home" />
                    <x-form.select name="outcome" :label="__('babies.outcome')" :options="['recovered' => 'recovered', 'ongoing' => 'ongoing', 'referred' => 'referred', 'died' => 'died', 'unknown' => 'unknown']" value="ongoing" />
                    <x-form.input name="death_date" type="date" :label="__('babies.death_date')" />
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'complications')
            <ul>@foreach ($baby->complications as $complication)<li>{{ $complication->type?->name }}</li>@endforeach</ul>
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.complications.store', $baby) }}">
                    @csrf
                    <x-form.select name="complication_type_id" :label="__('babies.complications')" :options="$complicationTypes->pluck('name', 'id')" />
                    <x-form.input name="detected_date" type="date" :label="__('babies.measured_on')" :value="now()->toDateString()" />
                    <button class="btn btn-primary">{{ __('mothers.add') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'schedule')
            @include('schedules._timeline', [
                'items' => $scheduleItems,
                'pendingBanner' => $schedulePending,
            ])
            @can('recordHealth', $baby)
                <form method="POST" action="{{ route('babies.schedule.store', $baby) }}" class="mt-3">
                    @csrf
                    <x-form.select name="event_type" :label="__('schedule.event_type')" :options="['baby_checkup' => 'baby_checkup', 'other' => 'other']" />
                    <x-form.input name="label" :label="__('schedule.label')" />
                    <x-form.input name="due_date" type="date" :label="__('schedule.due_date')" />
                    <x-form.input name="window_before_days" type="number" :label="__('schedule.window_before')" value="0" />
                    <x-form.input name="window_after_days" type="number" :label="__('schedule.window_after')" value="7" />
                    <button class="btn btn-primary">{{ __('schedule.add_extra') }}</button>
                </form>
            @endcan
        @endif

        @if ($tab === 'visits')
            @include('visits._tab', ['visits' => $visits, 'createParams' => ['baby_id' => $baby->id, 'mother_id' => $baby->mother_id, 'visit_type' => 'baby_checkup']])
        @endif

        @if ($tab === 'activity')
            <p><a href="{{ route('audit.index', ['record_type' => 'baby', 'record_id' => $baby->id]) }}">{{ __('reports.open_audit') }}</a></p>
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
