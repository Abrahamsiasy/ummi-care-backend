@extends('layouts.app')
@section('title', __('settings.members'))
@section('content')
    <x-card :title="__('settings.members')">
        <p class="text-body-secondary">{{ __('settings.members_help') }}</p>
        <a class="btn btn-primary mb-3" href="{{ route('settings.members.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="[__('settings.member_name'), __('settings.member_role'), __('settings.member_published'), '']" :empty="$members->isEmpty()" :paginator="$members">
            @foreach ($members as $member)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($member->photo_path)
                                <img src="{{ asset('storage/'.$member->photo_path) }}" alt="" width="36" height="36" class="rounded-circle" style="object-fit: cover;">
                            @endif
                            {{ $member->name }}
                        </div>
                    </td>
                    <td>{{ $member->role }}</td>
                    <td>{{ $member->is_published ? __('settings.yes') : __('settings.no') }}</td>
                    <td class="text-end">
                        <a href="{{ route('settings.members.edit', $member) }}">{{ __('settings.edit') }}</a>
                        <form class="d-inline" method="POST" action="{{ route('settings.members.destroy', $member) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-link btn-sm text-danger" type="submit">{{ __('layout.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
