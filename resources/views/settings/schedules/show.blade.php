@extends('layouts.app')
@section('title', $template->name)
@section('content')
    <x-card :title="$template->name" class="mb-3">
        <p>Status: {{ $template->status->value }} · Version {{ $template->version }}</p>
        <p>Source: {{ $template->source_reference }}</p>
        @if ($template->status->value === 'draft')
            @can('approve', $template)
                <form method="POST" action="{{ route('settings.schedules.approve', $template) }}">@csrf<button class="btn btn-success">{{ __('settings.approve') }}</button></form>
            @endcan
        @endif
        <form class="mt-2" method="POST" action="{{ route('settings.schedules.copy', $template) }}">@csrf<button class="btn btn-outline-secondary">{{ __('settings.copy_version') }}</button></form>
        @if ($template->status->value === 'approved')
            @can('applyTemplate', \App\Models\ScheduleItem::class)
                <form class="mt-2" method="POST" action="{{ route('settings.schedules.apply', $template) }}">@csrf<button class="btn btn-outline-primary">{{ __('schedule.apply_template') }}</button></form>
            @endcan
        @endif
    </x-card>
    <x-card :title="'Items'" class="mb-3">
        <x-table :headers="['Seq', 'Label', 'Anchor', 'Offset', 'Window']" :empty="$template->items->isEmpty()">
            @foreach ($template->items as $item)
                <tr>
                    <td>{{ $item->sequence }}</td>
                    <td>{{ $item->label }}</td>
                    <td>{{ $item->anchor->value }}</td>
                    <td>{{ $item->offset_months }}m {{ $item->offset_days }}d</td>
                    <td>-{{ $item->window_before_days }} / +{{ $item->window_after_days }}</td>
                </tr>
            @endforeach
        </x-table>
        @if ($template->isEditable())
            <form method="POST" action="{{ route('settings.schedules.items.store', $template) }}" class="mt-3">
                @csrf
                <x-form.input name="sequence" label="Sequence" />
                <x-form.input name="label" label="Label" />
                <x-form.select name="event_type" label="Event" :options="collect(\App\Enums\ScheduleEventType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" />
                <x-form.select name="anchor" label="Anchor" :options="collect(\App\Enums\ScheduleAnchor::cases())->mapWithKeys(fn ($c) => [$c->value => $c->value])" />
                <x-form.input name="offset_days" label="Offset days" value="0" />
                <x-form.input name="offset_months" label="Offset months" value="0" />
                <x-form.select name="vaccine_id" label="Vaccine" :options="$vaccines->pluck('name', 'id')" placeholder="None" />
                <x-form.input name="dose_number" label="Dose number" />
                <x-button>{{ __('settings.save') }}</x-button>
            </form>
        @endif
    </x-card>
    <x-card :title="__('settings.preview')">
        <form method="GET">
            <x-form.input name="preview_date" type="date" label="LMP or birth date" :value="request('preview_date')" />
            <x-button>{{ __('settings.preview') }}</x-button>
        </form>
        @if ($preview)
            <x-table :headers="['Label', 'Due', 'Window start', 'Window end']">
                @foreach ($preview as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td>{{ $row['due_date'] }}</td>
                        <td>{{ $row['window_start'] }}</td>
                        <td>{{ $row['window_end'] }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
@endsection
