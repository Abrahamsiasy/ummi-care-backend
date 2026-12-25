@extends('layouts.app')
@section('title', __('reports.audit'))
@section('content')
    <x-card :title="__('reports.audit')">
        <p class="text-body-secondary">{{ __('reports.no_edit') }}</p>
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2">
                <select class="form-select" name="user_id">
                    <option value="">{{ __('reports.user') }}</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="action">
                    <option value="">{{ __('reports.action') }}</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action->value }}" @selected(request('action') === $action->value)>{{ $action->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input class="form-control" name="record_type" value="{{ request('record_type') }}" placeholder="{{ __('reports.record_type') }}"></div>
            <div class="col-md-1"><input class="form-control" name="record_id" value="{{ request('record_id') }}" placeholder="{{ __('reports.record_id') }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
            <div class="col-md-2">
                <select class="form-select" name="channel">
                    <option value="">{{ __('reports.channel') }}</option>
                    @foreach ($channels as $channel)
                        <option value="{{ $channel->value }}" @selected(request('channel') === $channel->value)>{{ $channel->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary">{{ __('reports.filter') }}</button></div>
        </form>
        <x-table :headers="[__('reports.when'), __('reports.user'), __('reports.action'), __('reports.record_type'), __('reports.record_id'), __('reports.channel')]" :paginator="$rows" :empty="$rows->isEmpty()">
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->created_at?->timezone(config('app.display_timezone'))->toDateTimeString() }}</td>
                    <td>{{ $row->user?->name ?? '—' }}</td>
                    <td>{{ $row->action->value }}</td>
                    <td>{{ $row->auditable_type }}</td>
                    <td>{{ $row->auditable_id }}</td>
                    <td>{{ $row->channel->value }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
