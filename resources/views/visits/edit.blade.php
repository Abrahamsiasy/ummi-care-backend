@extends('layouts.app')
@section('title', __('visits.edit'))
@section('content')
    <x-card :title="__('visits.edit')">
        <form method="POST" action="{{ route('visits.update', $visit) }}">
            @csrf
            @method('PUT')
            @include('visits._form')
            <button class="btn btn-primary">{{ __('visits.save') }}</button>
        </form>
    </x-card>
@endsection
