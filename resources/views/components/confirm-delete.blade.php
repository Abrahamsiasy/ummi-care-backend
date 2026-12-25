@props([
    'action',
    'id' => null,
])

@php
    $modalId = $id ?? 'confirm-delete-'.uniqid();
@endphp

<form method="POST" action="{{ $action }}" class="d-inline">
    @csrf
    @method('DELETE')
    <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
        {{ $slot->isEmpty() ? __('layout.delete') : $slot }}
    </button>

    <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-label" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="{{ $modalId }}-label">{{ __('layout.delete') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('layout.cancel') }}"></button>
                </div>
                <div class="modal-body">
                    {{ __('layout.confirm_delete') }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('layout.cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('layout.delete') }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
