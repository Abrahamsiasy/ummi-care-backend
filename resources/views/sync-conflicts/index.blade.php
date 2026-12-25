@extends('layouts.app')
@section('title', __('api.conflicts'))
@section('content')
    <x-card :title="__('api.conflicts')">
        <x-table :headers="[__('api.entity'), __('api.record'), __('api.fields'), __('api.client_values'), __('api.server_values'), '']" :paginator="$conflicts" :empty="$conflicts->isEmpty()">
            @foreach ($conflicts as $conflict)
                <tr>
                    <td>{{ $conflict->entity }}</td>
                    <td>{{ $conflict->record_uuid }}</td>
                    <td>{{ implode(', ', $conflict->fields ?? []) }}</td>
                    <td><pre class="mb-0">{{ json_encode($conflict->client_values, JSON_PRETTY_PRINT) }}</pre></td>
                    <td><pre class="mb-0">{{ json_encode($conflict->server_values, JSON_PRETTY_PRINT) }}</pre></td>
                    <td>
                        <form class="d-inline" method="POST" action="{{ route('sync-conflicts.keep', $conflict) }}">
                            @csrf
                            <button class="btn btn-outline-secondary btn-sm">{{ __('api.keep_server') }}</button>
                        </form>
                        <form class="d-inline" method="POST" action="{{ route('sync-conflicts.apply', $conflict) }}">
                            @csrf
                            <button class="btn btn-primary btn-sm">{{ __('api.apply_client') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
