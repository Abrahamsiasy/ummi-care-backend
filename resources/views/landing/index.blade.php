@extends('layouts.landing')

@section('title', ($website['seo_title'] ?? '') !== '' ? $website['seo_title'] : __('landing.page_title'))
@section('meta_description', ($website['seo_description'] ?? '') !== '' ? $website['seo_description'] : __('landing.meta_description'))
@section('canonical', route('landing'))

@section('content')
    @include('landing.partials.hero')
    @include('landing.partials.problem')
    @include('landing.partials.story')
    @include('landing.partials.how')
    @include('landing.partials.features')
    @include('landing.partials.timeline')
    @include('landing.partials.privacy')
    @include('landing.partials.pilot')
    @if ($showMembersOnHome ?? true)
        @include('landing.partials.team')
    @endif
    @include('landing.partials.news')
    @include('landing.partials.partner')
    @include('landing.partials.faq')
    @include('landing.partials.schema-faq')
@endsection
