@extends('layouts.app')
@section('title', $staff->exists ? __('settings.edit') : __('staff.create'))
@section('content')
    <x-card :title="$staff->exists ? __('settings.edit') : __('staff.create')">
        <form method="POST" action="{{ $staff->exists ? route('staff.update', $staff) : route('staff.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($staff->exists) @method('PUT') @endif
            <x-form.input name="first_name" :label="__('staff.first_name')" :value="$staff->staffProfile?->first_name" required />
            <x-form.input name="middle_name" :label="__('staff.middle_name')" :value="$staff->staffProfile?->middle_name" />
            <x-form.input name="last_name" :label="__('staff.last_name')" :value="$staff->staffProfile?->last_name" required />
            <x-form.input name="email" type="email" :label="__('staff.email')" :value="$staff->email" />
            <x-form.input name="phone" :label="__('staff.phone')" :value="$staff->phone" />
            <x-form.select name="role" :label="__('staff.role')" :options="$roles->mapWithKeys(fn ($role) => [$role->value => $role->value])" :value="$staff->roleName()" />
            @unless ($staff->exists)
                <x-form.input name="temporary_password" type="password" :label="__('staff.temporary_password_label')" />
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="invite" value="1" id="invite">
                    <label class="form-check-label" for="invite">{{ __('staff.invite') }}</label>
                </div>
            @endunless
            <x-form.select name="cadre_id" :label="__('staff.cadre')" :options="$cadres->pluck('name', 'id')" :value="$staff->staffProfile?->cadre_id" :placeholder="__('staff.none')" />
            <x-form.select name="partner_organization_id" :label="__('staff.partner')" :options="$partners->pluck('name', 'id')" :value="$staff->staffProfile?->partner_organization_id" :placeholder="__('staff.none')" />
            <x-form.select name="sex" :label="__('staff.sex')" :options="['female' => 'female', 'male' => 'male']" :value="$staff->staffProfile?->sex?->value" :placeholder="__('staff.none')" />
            <x-form.input name="qualification" :label="__('staff.qualification')" :value="$staff->staffProfile?->qualification" />
            <x-form.select name="employment_type" :label="__('staff.employment_type')" :options="collect(\App\Enums\EmploymentType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" :value="$staff->staffProfile?->employment_type?->value" :placeholder="__('staff.none')" />
            @unless ($staff->exists)
                <x-form.select name="facility_id" :label="__('staff.clinic')" :options="$facilities->pluck('name', 'id')" :placeholder="__('staff.none')" />
                <x-form.select name="area_id" :label="__('staff.area')" :options="$areas->pluck('name', 'id')" :placeholder="__('staff.none')" />
            @endunless
            <div class="mb-3">
                <label class="form-label">{{ __('staff.photo') }}</label>
                <input class="form-control" type="file" name="photo" accept=".jpg,.jpeg,.png">
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
