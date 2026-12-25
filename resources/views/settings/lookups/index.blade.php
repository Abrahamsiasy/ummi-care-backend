@extends('layouts.app')
@section('title', __('settings.lookups'))
@section('content')
    <x-card :title="__('settings.lookups')">
        <p class="text-body-secondary">{{ __('settings.lookup_help') }}</p>
        <x-table :headers="[__('settings.lookups'), __('settings.type'), __('settings.values'), __('settings.status'), __('settings.actions')]" :empty="count($lists) === 0">
            @foreach ($lists as $list)
                <tr>
                    <td>
                        <a href="{{ route('settings.lookups.show', $list['slug']) }}">{{ $list['label'] }}</a>
                    </td>
                    <td>
                        @if ($list['clinical'])
                            <span class="badge text-bg-info">{{ __('settings.clinical') }}</span>
                        @else
                            <span class="badge text-bg-secondary">{{ __('settings.admin_list') }}</span>
                        @endif
                    </td>
                    <td>{{ $list['total'] }}</td>
                    <td>
                        @if ($list['clinical'] && $list['drafts'] > 0)
                            <span class="badge text-bg-warning">{{ __('settings.drafts_count', ['count' => $list['drafts']]) }}</span>
                        @elseif ($list['clinical'])
                            <span class="badge text-bg-success">{{ __('settings.approved_status') }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.lookups.show', $list['slug']) }}">{{ __('settings.open') }}</a>
                        @if ($list['clinical'] && $list['drafts'] > 0)
                            @can('approve', \App\Support\LookupRegistry::model($list['slug']))
                                <form class="d-inline" method="POST" action="{{ route('settings.lookups.approve-list', $list['slug']) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success">{{ __('settings.approve_all') }}</button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
