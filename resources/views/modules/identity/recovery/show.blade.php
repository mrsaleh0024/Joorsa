@php
    /*
     | Recovery codes status (S07 4.5): remaining count, the warning
     | levels and the regeneration form guarded by the current
     | password.
     */
@endphp

@extends('layouts.app')

@section('title', __('account.recovery.title'))

@section('app_body')
    <div class="mx-auto max-w-xl space-y-6">
        <div class="rounded-card border border-line bg-surface p-5">
            <h2 class="text-title font-bold text-primary">{{ __('account.recovery.title') }}</h2>
            <p class="mt-1 text-small text-ink-2">
                {{ __('account.recovery.remaining', ['n' => fa_number($remaining)]) }}
            </p>

            @if($remaining === 0)
                <x-ui.alert tone="danger" class="mt-4">{{ __('account.recovery.empty') }}</x-ui.alert>
            @elseif($remaining <= 2)
                <x-ui.alert tone="warning" class="mt-4">
                    {{ __('account.recovery.warning', ['n' => fa_number($remaining)]) }}
                </x-ui.alert>
            @endif

            <x-ui.form method="POST" :action="route('app.account.recovery.store')" class="mt-6"
                data-confirm-title="{{ __('account.recovery.confirm_title') }}"
                data-confirm-body="{{ __('account.recovery.confirm_body') }}"
                data-confirm-label="{{ __('account.recovery.confirm_label') }}"
                data-confirm-tone="danger">
                <x-ui.field :label="__('account.recovery.current.label')" name="current_password" required>
                    <x-ui.password-input name="current_password" autocomplete="current-password" data-rules="required" />
                </x-ui.field>

                <div class="flex justify-end">
                    <x-ui.button type="submit" icon="refresh-cw">{{ __('account.recovery.regenerate') }}</x-ui.button>
                </div>
            </x-ui.form>
        </div>
    </div>
@endsection
