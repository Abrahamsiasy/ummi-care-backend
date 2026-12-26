@extends('layouts.app')
@section('title', __('settings.website'))
@section('content')
    <x-card :title="__('settings.website')">
        <p class="text-body-secondary">{{ __('settings.website_help') }}</p>
        <form method="POST" action="{{ route('settings.website.update') }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <x-form.input name="organisation" :label="__('settings.website_organisation')" :value="$website['organisation']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="contact_email" type="email" :label="__('settings.website_email')" :value="$website['contact_email']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="contact_phone" :label="__('settings.website_phone')" :value="$website['contact_phone']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="country" :label="__('settings.website_country')" :value="$website['country']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="city" :label="__('settings.website_city')" :value="$website['city']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="address" :label="__('settings.website_address')" :value="$website['address']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="seo_title" :label="__('settings.seo_title')" :value="$website['seo_title']" />
                </div>
                <div class="col-md-6">
                    <x-form.input name="seo_description" :label="__('settings.seo_description')" :value="$website['seo_description']" />
                </div>
            </div>
            <div class="form-check mb-2">
                <input type="hidden" name="show_members_on_home" value="0">
                <input class="form-check-input" type="checkbox" name="show_members_on_home" value="1" id="show_members_on_home" @checked(old('show_members_on_home', $website['show_members_on_home']))>
                <label class="form-check-label" for="show_members_on_home">{{ __('settings.show_members_on_home') }}</label>
            </div>
            <div class="form-check mb-3">
                <input type="hidden" name="show_members_in_nav" value="0">
                <input class="form-check-input" type="checkbox" name="show_members_in_nav" value="1" id="show_members_in_nav" @checked(old('show_members_in_nav', $website['show_members_in_nav']))>
                <label class="form-check-label" for="show_members_in_nav">{{ __('settings.show_members_in_nav') }}</label>
            </div>
            <div class="mb-3">
                <label class="form-label" for="terms">{{ __('settings.website_terms') }}</label>
                <textarea class="form-control @error('terms') is-invalid @enderror" id="terms" name="terms" rows="8">{{ old('terms', $website['terms']) }}</textarea>
                <div class="form-text">{{ __('settings.website_terms_help') }}</div>
                @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="privacy">{{ __('settings.website_privacy') }}</label>
                <textarea class="form-control @error('privacy') is-invalid @enderror" id="privacy" name="privacy" rows="8">{{ old('privacy', $website['privacy']) }}</textarea>
                <div class="form-text">{{ __('settings.website_privacy_help') }}</div>
                @error('privacy')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-button>{{ __('settings.save') }}</x-button>
        </form>
    </x-card>
@endsection
