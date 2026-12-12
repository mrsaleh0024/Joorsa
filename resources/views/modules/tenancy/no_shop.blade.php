@php
    /*
     | The no-active-membership page (S08 4.1/6): reached when a
     | user has no shop at all — or only suspended memberships,
     | which carry their own message.
     */
@endphp

@extends('layouts.app')

@section('title', __('tenancy.no_shop.title'))

@section('app_body')
    <div class="mx-auto max-w-xl">
        <div class="rounded-card border border-line bg-surface p-6 text-center">
            <x-icon name="circle-alert" size="40" class="mx-auto text-warning" />

            <h2 class="mt-4 text-title font-bold text-primary">{{ __('tenancy.no_shop.title') }}</h2>

            <p class="mt-2 text-body text-ink-2">
                {{ $suspended ? __('tenancy.no_shop.suspended') : __('tenancy.no_shop.body') }}
            </p>

            <form method="POST" action="{{ route('auth.logout') }}" class="mt-6 inline-block">
                @csrf
                <x-ui.button type="submit" variant="secondary" icon="log-out">
                    {{ __('tenancy.no_shop.logout') }}
                </x-ui.button>
            </form>
        </div>
    </div>
@endsection
