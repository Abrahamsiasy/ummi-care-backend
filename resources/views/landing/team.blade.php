@extends('layouts.landing')

@section('title', __('landing.team_title'))
@section('meta_description', __('landing.team_page_meta'))
@section('canonical', route('landing.team'))

@section('content')
    @include('landing.partials.team', ['teamHeading' => 'h1'])
@endsection
