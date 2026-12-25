@extends('layouts.app')

@section('title', __('layout.dashboard'))

@section('content')
    <x-card :title="__('layout.dashboard')">
        {{ __('layout.dashboard') }}
    </x-card>
@endsection
