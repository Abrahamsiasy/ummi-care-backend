@extends('layouts.app')
@section('title', __('settings.import'))
@section('content')
    <x-card :title="__('settings.import')">
        @if (! empty($errorsList))
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errorsList as $error)
                        <li>Row {{ $error['row'] }}, {{ $error['column'] }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="POST" action="{{ route('settings.areas.import') }}" enctype="multipart/form-data">
            @csrf
            <x-form.input name="file" type="file" label="CSV" required />
            @if (! empty($preview))
                <input type="hidden" name="confirm" value="1">
                <p>{{ count($preview) }} rows ready.</p>
                <x-button>{{ __('settings.confirm_import') }}</x-button>
            @else
                <x-button>Dry run</x-button>
            @endif
        </form>
    </x-card>
@endsection
