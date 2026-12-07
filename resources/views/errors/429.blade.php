@extends('layouts.error')

@section('title', __('errors.pages.429.title'))

@section('error_content')
    <div x-data="errorCountdown" data-seconds="{{ $retryAfter ?? 30 }}" class="flex flex-col items-center px-4 py-10 text-center">
        <div class="h-24 w-24 text-ink-2" aria-hidden="true">
            @include('components.ui.illustrations.inbox')
        </div>

        <h1 class="mt-5 text-title font-bold text-primary">{{ __('errors.pages.429.title') }}</h1>

        <p data-countdown-text class="mt-2 max-w-sm text-body text-ink-2" role="status"></p>

        <div class="mt-6">
            <x-ui.button variant="secondary" href="{{ url()->current() }}" data-countdown-retry disabled>{{ __('ui.form.retry') }}</x-ui.button>
        </div>
    </div>
@endsection
