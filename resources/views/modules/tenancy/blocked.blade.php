@php
    /*
     | The shop usability page (S08 4.1/6): blocked shows the
     | seller-visible reason and offers switching (when possible)
     | or logout; archived shows its own copy without a reason.
     */
@endphp

@extends('layouts.app')

@section('title', __('tenancy.blocked.title'))

@section('app_body')
    <div class="mx-auto max-w-xl">
        <div class="rounded-card border border-line bg-surface p-6 text-center">
            <x-icon name="ban" size="40" class="mx-auto text-danger" />

            <h2 class="mt-4 text-title font-bold text-primary">{{ __('tenancy.blocked.title') }}</h2>

            <p class="mt-2 text-body text-ink-2">
                {{ $blocked && $reason !== null && $reason !== '' ? __('tenancy.blocked.reason', ['reason' => $reason]) : __('tenancy.blocked.archived') }}
            </p>

            <p class="mt-1 text-small text-ink-2">{{ __('tenancy.blocked.help') }}</p>

            <div class="mt-6 flex items-center justify-center gap-3">
                @if(count(auth()->user()->memberships()->where('status', 'active')->get()) > 1)
                    <x-ui.button :href="route('app.home')" icon="layout-dashboard">
                        {{ __('tenancy.blocked.switch') }}
                    </x-ui.button>
                @endif

                <form method="POST" action="{{ route('auth.logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" icon="log-out">
                        {{ __('tenancy.blocked.logout') }}
                    </x-ui.button>
                </form>
            </div>
        </div>
    </div>
@endsection
