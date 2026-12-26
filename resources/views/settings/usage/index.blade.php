@extends('layouts.app')
@section('title', __('settings.usage_report'))
@section('content')
    <x-card :title="__('settings.usage_report')">
        <p class="text-body-secondary">{{ __('settings.usage_help') }}</p>
        <form class="row g-2 mb-3" method="GET">
            <div class="col-md-5">
                <label class="form-label" for="organisation_id">{{ __('settings.organisations') }}</label>
                <select class="form-select" id="organisation_id" name="organisation_id" required>
                    <option value="">{{ __('settings.organisations') }}</option>
                    @foreach ($organisations as $organisation)
                        <option value="{{ $organisation->id }}" @selected((string) $organisationId === (string) $organisation->id)>{{ $organisation->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="month">{{ __('settings.usage_month') }}</label>
                <input class="form-control" id="month" type="month" name="month" value="{{ $month }}" required>
            </div>
            <div class="col-md-2 d-flex align-items-end"><x-button>{{ __('settings.filter') }}</x-button></div>
        </form>

        @if ($report)
            <p>{{ __('settings.billing_plan') }}: {{ __('settings.billing_plan_'.$report['billing_plan']) }}</p>
            <x-table :headers="[__('settings.usage_metric'), __('settings.usage_value')]" :empty="false">
                <tr><td>{{ __('settings.usage_active_clinics') }}</td><td>{{ $report['active_clinics'] }}</td></tr>
                <tr><td>{{ __('settings.usage_active_mothers') }}</td><td>{{ $report['active_mothers'] }}</td></tr>
                <tr><td>{{ __('settings.usage_sms_sent') }}</td><td>{{ $report['sms_sent'] }}</td></tr>
                <tr><td>{{ __('settings.usage_subscription') }}</td><td>{{ $report['subscription_amount'] !== null ? (($report['currency'] ? $report['currency'].' ' : '').$report['subscription_amount']) : __('settings.usage_price_missing') }}</td></tr>
                <tr><td>{{ __('settings.usage_sms_amount') }}</td><td>{{ $report['sms_amount'] !== null ? (($report['currency'] ? $report['currency'].' ' : '').$report['sms_amount']) : __('settings.usage_price_missing') }}</td></tr>
                <tr><td>{{ __('settings.usage_setup') }}</td><td>{{ $report['setup_amount'] !== null && $report['setup_amount'] !== '' ? (($report['currency'] ? $report['currency'].' ' : '').$report['setup_amount']) : __('settings.usage_price_missing') }}</td></tr>
                <tr><td>{{ __('settings.usage_estimate') }}</td><td>{{ $report['estimated_amount'] !== null ? (($report['currency'] ? $report['currency'].' ' : '').$report['estimated_amount']) : __('settings.usage_price_missing') }}</td></tr>
            </x-table>
            @if ($report['prices_missing'])
                <div class="alert alert-warning mt-3">{{ __('settings.usage_prices_not_set') }}</div>
            @endif
            <div class="d-flex gap-2 mt-3">
                <a class="btn btn-outline-primary" href="{{ route('settings.usage.csv', ['organisation_id' => $report['organisation']->id, 'month' => $report['month']]) }}">{{ __('reports.csv') }}</a>
                <a class="btn btn-outline-primary" href="{{ route('settings.usage.pdf', ['organisation_id' => $report['organisation']->id, 'month' => $report['month']]) }}">{{ __('reports.pdf') }}</a>
            </div>
        @endif
    </x-card>
@endsection
