@extends('layouts.app')
@section('title', __('sms.log'))
@section('content')
    <x-card :title="__('sms.daily_totals')" class="mb-3">
        <div class="row">
            <div class="col-6 col-md-2">{{ __('sms.sent') }}: {{ $totals['sent'] }}</div>
            <div class="col-6 col-md-2">{{ __('sms.delivered') }}: {{ $totals['delivered'] }}</div>
            <div class="col-6 col-md-2">{{ __('sms.failed') }}: {{ $totals['failed'] }}</div>
            <div class="col-6 col-md-2">{{ __('sms.skipped') }}: {{ $totals['skipped'] }}</div>
            <div class="col-6 col-md-2">{{ __('sms.queued') }}: {{ $totals['queued'] }}</div>
            <div class="col-6 col-md-2">{{ __('sms.cost') }}: {{ $totals['cost'] }}</div>
        </div>
    </x-card>
    <x-card :title="__('sms.log')">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">{{ __('sms.status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="type">
                    <option value="">{{ __('sms.type') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="facility_id">
                    <option value="">{{ __('sms.clinic') }}</option>
                    @foreach ($facilities as $facility)
                        <option value="{{ $facility->id }}" @selected(request('facility_id') == $facility->id)>{{ $facility->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
            <div class="col-md-2"><button class="btn btn-primary">{{ __('sms.filter') }}</button></div>
        </form>
        <x-table :headers="[__('sms.date'), __('sms.mother_number'), __('sms.type'), __('sms.language'), __('sms.status'), __('sms.parts'), __('sms.cost'), '']" :paginator="$messages" :empty="$messages->isEmpty()">
            @foreach ($messages as $message)
                <tr>
                    <td>{{ $message->created_at?->timezone(config('app.display_timezone', 'Africa/Juba')) }}</td>
                    <td>{{ $message->mother?->mother_number ?? '—' }}</td>
                    <td>{{ $message->message_type->value }}</td>
                    <td>{{ $message->language_code }}</td>
                    <td>{{ $message->status->value }}</td>
                    <td>{{ $message->parts_count }}</td>
                    <td>{{ $message->cost ?? '—' }}</td>
                    <td><a href="{{ route('sms.show', $message) }}">{{ __('sms.detail') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
    @if ($unmatched->isNotEmpty())
        <x-card :title="__('sms.unmatched')" class="mt-3">
            <x-table :headers="[__('sms.date'), __('sms.body'), __('sms.stop')]">
                @foreach ($unmatched as $row)
                    <tr>
                        <td>{{ $row->received_at?->timezone(config('app.display_timezone', 'Africa/Juba')) }}</td>
                        <td>{{ $row->body }}</td>
                        <td>{{ $row->is_stop ? __('sms.stop') : '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    @endif
@endsection
