@extends('layouts.app')
@section('title', __('settings.organisations'))
@section('content')
    <x-card :title="__('settings.organisations')">
        <p class="text-body-secondary">{{ __('settings.organisations_help') }}</p>
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-4"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ __('settings.search') }}"></div>
            <div class="col-md-3">
                <select class="form-select" name="type">
                    <option value="">{{ __('settings.type') }}</option>
                    @foreach (\App\Enums\OrganisationType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ __('settings.organisation_type_'.$type->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">{{ __('settings.status') }}</option>
                    @foreach (\App\Enums\OrganisationStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ __('settings.organisation_status_'.$status->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><x-button>{{ __('settings.filter') }}</x-button></div>
        </form>
        <a class="btn btn-primary mb-3" href="{{ route('settings.organisations.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="[__('settings.organisation_name'), __('settings.type'), __('settings.status'), __('settings.billing_plan'), __('settings.clinics_count'), '']" :empty="$organisations->isEmpty()" :paginator="$organisations">
            @foreach ($organisations as $organisation)
                <tr>
                    <td><a href="{{ route('settings.organisations.show', $organisation) }}">{{ $organisation->name }}</a></td>
                    <td>{{ __('settings.organisation_type_'.$organisation->type->value) }}</td>
                    <td>{{ __('settings.organisation_status_'.$organisation->status->value) }}</td>
                    <td>{{ __('settings.billing_plan_'.$organisation->billing_plan->value) }}</td>
                    <td>{{ $organisation->facilities_count }}</td>
                    <td><a href="{{ route('settings.organisations.edit', $organisation) }}">{{ __('settings.edit') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
