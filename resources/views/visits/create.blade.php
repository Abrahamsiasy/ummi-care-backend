@extends('layouts.app')
@section('title', __('visits.record'))
@section('content')
    <x-card :title="__('visits.record')">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <select class="form-select" name="mother_id">
                    <option value="">{{ __('visits.mother') }}</option>
                    @foreach ($mothers as $row)
                        <option value="{{ $row->id }}" @selected($mother?->id == $row->id)>{{ $row->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="visit_type">
                    @foreach (['anc','pnc_mother','baby_checkup','sick_mother','sick_baby'] as $value)
                        <option value="{{ $value }}" @selected($type->value === $value)>{{ $value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-outline-primary">{{ __('visits.filter') }}</button></div>
        </form>
        @if ($mother)
            <form method="POST" action="{{ route('visits.store') }}">
                @csrf
                @include('visits._form')
                <button class="btn btn-primary">{{ __('visits.save') }}</button>
            </form>
            <a class="btn btn-outline-primary mt-3" href="{{ route('visits.joint.create', ['mother_id' => $mother->id]) }}">{{ __('visits.joint') }}</a>
        @endif
    </x-card>
@endsection
