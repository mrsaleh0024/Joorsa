@extends('layouts.error')

@section('title', __('errors.pages.500.title'))

@section('error_content')
    <div class="flex flex-col items-center px-4 py-10 text-center">
        <div class="h-24 w-24 text-ink-2" aria-hidden="true">
            @include('components.ui.illustrations.alert')
        </div>

        <h1 class="mt-5 text-title font-bold text-primary">{{ __('errors.pages.500.title') }}</h1>

        <p class="mt-2 max-w-sm text-body text-ink-2">{{ __('errors.pages.500.body') }}</p>

        <div class="mt-4 flex items-center gap-3 rounded-field border border-line bg-subtle px-3 py-2">
            <code class="text-small font-medium text-ink" dir="ltr">{{ $errorId ?? '—' }}</code>
            <x-ui.copy-button :value="($errorId ?? '-')" :label="__('ui.action.copy')" />
        </div>

        <div class="mt-6">
            <x-ui.button variant="secondary" href="/" data-back-link>{{ __('ui.action.home') }}</x-ui.button>
        </div>
    </div>
@endsection
