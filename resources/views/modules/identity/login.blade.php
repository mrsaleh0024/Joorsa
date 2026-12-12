@php
    /*
     | Login (S07 section 6): phone + password + remember, with the
     | rotating tagline under the subtitle. The generic failure lands
     | as the ui-form alert; nothing reveals whether the phone exists.
     */
    $tagline = __('auth.tagline.'.array_rand(__('auth.tagline')));
@endphp

@extends('layouts.auth')

@section('title', __('auth.login.title'))
@section('heading', __('auth.login.title'))
@section('subheading', __('auth.login.subtitle').' — '.$tagline)

@section('auth_body')
    <x-ui.form method="POST" :action="route('auth.login.store')" :warnUnsaved="false">
        <x-ui.field :label="__('auth.phone.label')" name="phone" :hint="__('auth.phone.hint')" required>
            <x-ui.phone-input
                name="phone"
                autocomplete="username"
                data-rules="required|phone"
            />
        </x-ui.field>

        <x-ui.field :label="__('auth.password.label')" name="password" :hint="__('auth.password.hint')" required>
            <x-ui.password-input name="password" data-rules="required" />
        </x-ui.field>

        <div>
            <x-ui.checkbox name="remember" checked>
                {{ __('auth.remember') }}
            </x-ui.checkbox>
            <p class="mt-1 ps-9 text-caption text-ink-2">{{ __('auth.remember.hint') }}</p>
        </div>

        <div class="flex items-center justify-between gap-3">
            <x-ui.button type="submit" icon="log-out" class="flex-1">{{ __('auth.login.submit') }}</x-ui.button>
        </div>

        <p class="text-center">
            <a href="{{ route('auth.forgot') }}" class="text-small text-action underline-offset-4 hover:underline">
                {{ __('auth.forgot.link') }}
            </a>
        </p>
    </x-ui.form>
@endsection

@section('footer')
    <p>{{ __('auth.login.register_cta') }}
        <a href="{{ route('auth.register') }}" class="text-action font-medium underline-offset-4 hover:underline">
            {{ __('auth.login.register_link') }}
        </a>
    </p>
@endsection
