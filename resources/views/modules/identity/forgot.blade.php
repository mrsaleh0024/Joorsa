@php
    /*
     | Password recovery with a one-time code (S07 section 6): phone,
     | recovery code (auto-uppercase, LTR), new password — plus the
     | "no codes" collapsible pointing at support when the contact
     | is configured.
     */
    $supportContact = app(App\Modules\Support\Services\Settings::class)->getString('support.contact');
@endphp

@extends('layouts.auth')

@section('title', __('auth.forgot.title'))
@section('heading', __('auth.forgot.title'))
@section('subheading', __('auth.forgot.subtitle'))

@section('auth_body')
    <x-ui.form method="POST" :action="route('auth.forgot.store')" :warnUnsaved="false">
        <x-ui.field :label="__('auth.phone.label')" name="phone" :hint="__('auth.phone.hint')" required>
            <x-ui.phone-input name="phone" autocomplete="username" data-rules="required|phone" />
        </x-ui.field>

        <x-ui.field :label="__('auth.forgot.code.label')" name="code" :hint="__('auth.forgot.code.hint')" required>
            <x-ui.input
                name="code"
                identifier
                dir="ltr"
                autocomplete="off"
                :placeholder="__('auth.forgot.code.label')"
                class="!font-mono uppercase"
                data-rules="required"
            />
        </x-ui.field>

        <x-ui.field :label="__('auth.forgot.new_password.label')" name="password" :hint="__('auth.password.hint')" required>
            <x-ui.password-input name="password" autocomplete="new-password" data-rules="required" />
        </x-ui.field>

        <x-ui.button type="submit" icon="lock" class="w-full">{{ __('auth.forgot.submit') }}</x-ui.button>
    </x-ui.form>

    <details class="mt-6 rounded-card border border-line bg-surface p-4">
        <summary class="cursor-pointer text-small font-medium text-action">{{ __('auth.forgot.no_codes') }}</summary>
        <p class="mt-2 text-small text-ink-2">{{ __('auth.forgot.no_codes_body') }}</p>
        @if($supportContact !== null && $supportContact !== '')
            <p class="mt-1 text-small text-ink-2">{{ __('auth.forgot.contact', ['contact' => $supportContact]) }}</p>
        @endif
    </details>
@endsection

@section('footer')
    <p><a href="{{ route('auth.login') }}" class="text-action font-medium underline-offset-4 hover:underline">{{ __('auth.login.title') }}</a></p>
@endsection
