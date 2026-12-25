@extends('layouts.app')
@section('title', __('reports.exports'))
@section('content')
    <x-card :title="__('reports.exports')">
        <x-table :headers="[__('reports.reports'), __('reports.status'), __('reports.rows'), __('reports.expires'), '']" :paginator="$exports" :empty="$exports->isEmpty()">
            @foreach ($exports as $export)
                <tr>
                    <td>{{ $export->report_key->value }}</td>
                    <td>{{ $export->status->value }}</td>
                    <td>{{ $export->rows_count ?? '—' }}</td>
                    <td>{{ $export->expires_at?->timezone(config('app.display_timezone'))->toDateTimeString() ?? '—' }}</td>
                    <td>
                        @if ($export->isDownloadable())
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.exports.download', $export) }}">{{ __('reports.download') }}</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
