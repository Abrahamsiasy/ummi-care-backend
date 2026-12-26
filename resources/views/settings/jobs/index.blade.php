@extends('layouts.app')
@section('title', __('settings.jobs'))
@section('content')
    <x-card :title="__('settings.jobs')">
        <p class="text-body-secondary">{{ __('settings.jobs_help') }}</p>
        <a class="btn btn-primary mb-3" href="{{ route('settings.jobs.create') }}">{{ __('settings.create') }}</a>
        <x-table :headers="[__('settings.job_title'), __('settings.job_location'), __('settings.member_published'), '']" :empty="$jobs->isEmpty()" :paginator="$jobs">
            @foreach ($jobs as $job)
                <tr>
                    <td>{{ $job->title }}</td>
                    <td>{{ $job->location }}</td>
                    <td>{{ $job->is_published ? __('settings.yes') : __('settings.no') }}</td>
                    <td class="text-end">
                        <a href="{{ route('settings.jobs.edit', $job) }}">{{ __('settings.edit') }}</a>
                        <form class="d-inline" method="POST" action="{{ route('settings.jobs.destroy', $job) }}">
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
