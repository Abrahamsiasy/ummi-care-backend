@extends('layouts.app')
@section('title', __('schedule.pending'))
@section('content')
    <x-card :title="__('schedule.pending')">
        <x-table :headers="[__('schedule.record'), __('schedule.kind'), __('schedule.why')]" :empty="$rows->isEmpty()">
            @foreach ($rows as $row)
                <tr>
                    <td>
                        @if ($row['url'])
                            <a href="{{ $row['url'] }}">{{ $row['record'] }}</a>
                        @else
                            {{ $row['record'] }}
                        @endif
                    </td>
                    <td>{{ $row['kind'] }}</td>
                    <td>{{ $row['why'] }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
