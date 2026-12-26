@extends('layouts.app')
@section('title', __('settings.members'))
@section('content')
    <x-card :title="$member->exists ? __('settings.edit') : __('settings.create')">
        <form method="POST" action="{{ $member->exists ? route('settings.members.update', $member) : route('settings.members.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($member->exists) @method('PUT') @endif
            <x-form.input name="name" :label="__('settings.member_name')" :value="$member->name" required />
            <x-form.input name="role" :label="__('settings.member_role')" :value="$member->role" required />
            <div class="mb-3">
                <label class="form-label" for="bio">{{ __('settings.member_bio') }}</label>
                <textarea class="form-control @error('bio') is-invalid @enderror" id="bio" name="bio" rows="4">{{ old('bio', $member->bio) }}</textarea>
                @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-form.input name="sort_order" type="number" :label="__('settings.member_sort')" :value="$member->sort_order ?? 0" />
            <div class="form-check mb-3">
                <input type="hidden" name="is_published" value="0">
                <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published" @checked(old('is_published', $member->is_published ?? true))>
                <label class="form-check-label" for="is_published">{{ __('settings.member_published') }}</label>
            </div>
            <x-form.input name="photo" type="file" :label="__('settings.member_photo')" />
            @if ($member->photo_path)
                <p><img src="{{ asset('storage/'.$member->photo_path) }}" alt="" width="96" height="96" class="rounded" style="object-fit: cover;"></p>
            @endif
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
