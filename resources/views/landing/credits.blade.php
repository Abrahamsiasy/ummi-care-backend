@extends('layouts.landing')

@section('title', __('landing.credits_title'))
@section('meta_description', __('landing.credits_lead'))

@section('content')
    <section class="landing-section">
        <div class="container">
            <p class="landing-kicker">{{ $branding['app_name'] ?? 'Ummi Care' }}</p>
            <h1>{{ __('landing.credits_title') }}</h1>
            <p class="text-secondary">{{ __('landing.credits_lead') }}</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('landing.credits_file') }}</th>
                            <th>{{ __('landing.credits_photographer') }}</th>
                            <th>{{ __('landing.credits_source') }}</th>
                            <th>{{ __('landing.credits_licence') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($credits as $credit)
                            <tr>
                                <td><code>{{ $credit['file'] }}</code></td>
                                <td>{{ $credit['photographer'] }}</td>
                                <td><a href="{{ $credit['source'] }}" rel="noopener noreferrer">{{ $credit['source'] }}</a></td>
                                <td><a href="{{ $credit['licence_url'] }}" rel="noopener noreferrer">{{ $credit['licence'] }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <a href="{{ route('landing') }}">{{ __('landing.back_home') }}</a>
        </div>
    </section>
@endsection
