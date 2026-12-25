@extends('layouts.app')
@section('title', __('mothers.register'))
@section('content')
    @if (session('duplicate_candidates'))
        <div class="alert alert-warning">
            <p>{{ __('mothers.duplicate_found') }}</p>
            <ul>
                @foreach (session('duplicate_candidates') as $candidate)
                    <li>
                        @if ($candidate['visible'] ?? false)
                            {{ $candidate['name'] }} · {{ $candidate['mother_number'] }} · {{ $candidate['clinic'] }}
                            <a href="{{ route('mothers.show', $candidate['id']) }}">{{ __('mothers.open_existing') }}</a>
                        @else
                            {{ $candidate['initials'] }} · {{ $candidate['birth_year'] }} · {{ $candidate['area'] }} · {{ $candidate['clinic'] }}
                            <span>{{ $candidate['note'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    <x-card :title="__('mothers.register')">
        <form method="POST" action="{{ route('mothers.store') }}">
            @csrf
            <h5>1. {{ __('mothers.consents') }}</h5>
            @foreach ($texts as $type => $text)
                <div class="border rounded p-2 mb-2">
                    <strong>{{ $type }}</strong>
                    <p class="small">{{ $text?->body }}</p>
                    <input type="hidden" name="consents[{{ $loop->index }}][consent_type]" value="{{ $type }}">
                    <input type="hidden" name="consents[{{ $loop->index }}][language_code]" value="{{ $language }}">
                    <select class="form-select mb-2" name="consents[{{ $loop->index }}][granted]">
                        <option value="1">{{ __('mothers.yes') }}</option>
                        <option value="0" @selected($type !== 'data_storage')>{{ __('mothers.no') }}</option>
                    </select>
                    <select class="form-select mb-2" name="consents[{{ $loop->index }}][method]">
                        <option value="verbal_witnessed">verbal_witnessed</option>
                        <option value="signed_paper">signed_paper</option>
                        <option value="thumbprint">thumbprint</option>
                    </select>
                    <input class="form-control mb-2" name="consents[{{ $loop->index }}][given_by_name]" placeholder="{{ __('mothers.guardian_name') }}">
                    <input class="form-control mb-2" name="consents[{{ $loop->index }}][given_by_relationship]" placeholder="{{ __('mothers.guardian_relationship') }}">
                    <select class="form-select" name="consents[{{ $loop->index }}][witnessed_by]">
                        <option value="">{{ __('mothers.witness') }}</option>
                        @foreach ($midwives as $staff)
                            <option value="{{ $staff->id }}" @selected(auth()->id() === $staff->id)>{{ $staff->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach

            <h5>2. {{ __('mothers.profile') }}</h5>
            <x-form.input name="first_name" :label="__('mothers.first_name')" required />
            <x-form.input name="middle_name" :label="__('mothers.middle_name')" />
            <x-form.input name="last_name" :label="__('mothers.last_name')" required />
            <x-form.input name="date_of_birth" type="date" :label="__('mothers.date_of_birth')" />
            <x-form.input name="age_years_at_registration" type="number" :label="__('mothers.age_years')" />
            <x-form.input name="phone" :label="__('mothers.phone')" />
            <x-form.select name="phone_type" :label="__('mothers.phone_type')" :options="['basic' => 'basic', 'smartphone' => 'smartphone', 'none' => 'none']" :placeholder="__('mothers.none')" />
            <x-form.select name="phone_owner" :label="__('mothers.phone_owner')" :options="['own' => 'own', 'partner' => 'partner', 'relative' => 'relative', 'neighbour' => 'neighbour', 'other' => 'other']" :placeholder="__('mothers.none')" />
            <x-form.select name="preferred_language_code" :label="__('mothers.language')" :options="$languages->pluck('name', 'code')" value="en" />
            <x-form.select name="area_id" :label="__('mothers.area')" :options="$areas->pluck('name', 'id')" />
            <x-form.input name="village" :label="__('mothers.village')" />
            <x-form.select name="facility_id" :label="__('mothers.clinic')" :options="$facilities->pluck('name', 'id')" />

            <h5>3. {{ __('mothers.duplicate_found') }}</h5>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="confirm_not_duplicate" value="1" id="confirm_not_duplicate" @checked(old('confirm_not_duplicate') || session('duplicate_candidates'))>
                <label class="form-check-label" for="confirm_not_duplicate">{{ __('mothers.different_person') }}</label>
            </div>

            <h5>4. {{ __('mothers.history') }}</h5>
            <x-form.input name="history[previous_pregnancies_count]" type="number" :label="'previous_pregnancies_count'" />
            <x-form.input name="history[previous_births_count]" type="number" :label="'previous_births_count'" />
            <x-form.input name="history[living_children_count]" type="number" :label="'living_children_count'" />
            <x-form.input name="history[caesarean_count]" type="number" :label="'caesarean_count'" />

            <h5>7. {{ __('mothers.pregnancies') }}</h5>
            <x-form.input name="pregnancy[lmp_date]" type="date" :label="__('mothers.lmp')" />
            <x-form.input name="pregnancy[edd_date]" type="date" :label="__('mothers.edd')" />
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="pregnancy[already_delivered]" value="1" id="already_delivered">
                <label class="form-check-label" for="already_delivered">{{ __('mothers.already_delivered') }}</label>
            </div>
            <x-form.input name="pregnancy[delivery_date]" type="date" :label="__('mothers.already_delivered')" />

            <h5>8. {{ __('mothers.confirm') }}</h5>
            @if ($switchedOff)
                <div class="alert alert-info">{{ __('mothers.switched_off_rules', ['rules' => implode(', ', $switchedOff)]) }}</div>
            @endif
            @unless (auth()->user()->hasRoleName(\App\Enums\RoleName::Midwife))
                <x-form.select name="primary_midwife_id" :label="__('mothers.primary_midwife')" :options="$midwives->mapWithKeys(fn ($m) => [$m->id => $m->displayName()])" :placeholder="__('mothers.none')" />
            @endunless
            <x-button>{{ __('mothers.confirm') }}</x-button>
        </form>
    </x-card>
@endsection
