@php
    /*
     | Password change form (S07 4.5): current + fresh password.
     | Reachable for a must-change-password user too (exempt from
     | the password.fresh gate).
     */
@endphp

@extends('layouts.app')

@section('title', __('account.password.title'))

@section('app_body')
    <div class="mx-auto max-w-xl">
        <div class="rounded-card border border-line bg-surface p-5">
            <h2 class="text-title font-bold text-primary">{{ __('account.password.title') }}</h2>

            <x-ui.form method="PUT" :action="route('app.account.password.update')" class="mt-4">
                <x-ui.field :label="__('account.password.current.label')" name="current_password" required>
                    <x-ui.password-input name="current_password" autocomplete="current-password" data-rules="required" />
                </x-ui.field>

                <x-ui.field :label="__('account.password.new.label')" name="password" :hint="__('auth.password.hint')" required>
                    <x-ui.password-input name="password" autocomplete="new-password" data-rules="required" />
                </x-ui.field>

                <div class="mt-2 flex justify-end">
                    <x-ui.button type="submit" icon="lock">{{ __('account.password.submit') }}</x-ui.button>
                </div>
            </x-ui.form>
        </div>
    </div>
@endsection
