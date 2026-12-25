@extends('layouts.app')
@section('title', __('staff.my_profile'))
@section('content')
    @if ($licenceInvalid)
        <div class="alert alert-warning">{{ __('staff.licence_banner') }}</div>
    @endif
    <x-card :title="__('staff.my_profile')" class="mb-3">
        <p>{{ $staff->displayName() }}</p>
        <p>{{ __('staff.role') }}: {{ $staff->roleName() }}</p>
        <p>{{ __('staff.phone') }}: {{ $staff->phone ?? '—' }}</p>
        <p>{{ __('staff.email') }}: {{ $staff->email ?? '—' }}</p>
        @if ($staff->staffProfile?->photo_path)
            <p><img src="{{ route('staff.photo', $staff) }}" alt="" style="max-height: 120px;"></p>
        @endif
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            <x-form.input name="current_password" type="password" :label="__('staff.current_password')" required />
            <x-form.input name="password" type="password" :label="__('auth.password_label')" required />
            <x-form.input name="password_confirmation" type="password" :label="__('staff.confirm_password')" required />
            <x-button>{{ __('staff.change_password') }}</x-button>
        </form>
    </x-card>
    @if ($allowSelfUpload && $staff->staffProfile)
        <x-card :title="__('staff.documents')">
            <form method="POST" action="{{ route('profile.documents.store') }}" enctype="multipart/form-data">
                @csrf
                <x-form.select name="staff_document_type_id" :label="__('staff.type')" :options="$types->pluck('name', 'id')" />
                <x-form.input name="document_number" :label="__('staff.document_number')" />
                <x-form.input name="issuing_body" :label="__('staff.issuing_body')" />
                <x-form.input name="issue_date" type="date" :label="__('staff.issue_date')" />
                <x-form.input name="expiry_date" type="date" :label="__('staff.expiry_date')" />
                <div class="mb-3"><input class="form-control" type="file" name="file" required></div>
                <x-button>{{ __('staff.upload') }}</x-button>
            </form>
        </x-card>
    @endif
@endsection
