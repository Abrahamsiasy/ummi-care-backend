@extends('layouts.app')
@section('title', __('landing.admin_messages'))
@section('content')
    <x-card :title="__('landing.admin_messages')">
        <x-table :headers="[__('landing.admin_received'), __('landing.admin_from'), __('landing.admin_organisation'), __('landing.admin_email'), '']" :empty="$messages->isEmpty()" :empty-message="__('landing.admin_empty')" :paginator="$messages">
            @foreach ($messages as $item)
                <tr>
                    <td>{{ $item->created_at?->timezone(config('app.display_timezone', 'Africa/Juba'))->format('Y-m-d H:i') }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->organisation }}</td>
                    <td>{{ $item->email }}</td>
                    <td><a href="{{ route('contact-messages.show', $item) }}">{{ __('landing.admin_view') }}</a></td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
