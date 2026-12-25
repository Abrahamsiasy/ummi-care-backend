@extends('layouts.app')
@section('title', __('staff.expiring'))
@section('content')
    <x-card :title="__('staff.expiring')">
        <x-table :headers="[__('staff.staff'), __('staff.type'), __('staff.expiry'), __('staff.status')]" :empty="$documents->isEmpty()">
            @foreach ($documents as $document)
                <tr>
                    <td><a href="{{ route('staff.show', [$document->profile->user, 'tab' => 'documents']) }}">{{ $document->profile->user->displayName() }}</a></td>
                    <td>{{ $document->type?->name }}</td>
                    <td>{{ $document->expiry_date?->toDateString() }}</td>
                    <td>{{ $document->verification_status->value }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
