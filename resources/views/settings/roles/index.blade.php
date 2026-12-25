@extends('layouts.app')
@section('title', __('settings.roles'))
@section('content')
    @foreach ($roles as $role)
        <x-card :title="$role->name" class="mb-3">
            <form method="POST" action="{{ route('settings.roles.update', $role) }}">
                @csrf
                @method('PUT')
                <div class="row">
                    @foreach ($permissions as $permission)
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}"
                                    @checked($role->permissions->contains('name', $permission) || $role->name === 'super_admin')
                                    @disabled(in_array($role->name, $locked, true))>
                                <label class="form-check-label">{{ $permission }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
                @unless (in_array($role->name, $locked, true))
                    <x-button class="mt-3">{{ __('settings.save') }}</x-button>
                @endunless
            </form>
        </x-card>
    @endforeach
@endsection
