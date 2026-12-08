@php
    /*
     | The public join page (S08 4.9/6): shop header (logo/name),
     | "inviter invited you as ROLE", and the single password form
     | — existing users type theirs, new users pick one (name
     | pre-filled). A logged-in user of another phone sees the
     | notice + logout instead.
     */
@endphp

@extends('layouts.auth')

@section('title', __('tenancy.join.title', ['shop' => $shopName]))
@section('heading', __('tenancy.join.title', ['shop' => $shopName]))
@section('subheading', __('tenancy.join.body', ['inviter' => $inviterName, 'role' => $roleLabel]))

@section('auth_body')
    @if($otherAccount)
        <div class="rounded-card border border-line bg-surface p-6 text-center">
            <p class="text-body text-ink">{{ __('tenancy.join.other_account') }}</p>

            <form method="POST" action="{{ route('auth.logout') }}" class="mt-4 inline-block">
                @csrf
                <x-ui.button type="submit" variant="secondary" icon="log-out">
                    {{ __('tenancy.blocked.logout') }}
                </x-ui.button>
            </form>
        </div>
    @else
        <div class="mb-4 flex items-center justify-center gap-3 rounded-card border border-line bg-surface p-4">
            @if($shopLogoUrl !== null)
                <img src="{{ $shopLogoUrl }}" alt="{{ $shopName }}" class="h-12 w-12 rounded-field object-contain" />
            @endif
            <div class="text-start">
                <p class="text-body font-medium text-ink">{{ $shopName }}</p>
                <p class="text-small text-ink-2">{{ $roleLabel }}</p>
            </div>
        </div>

        <x-ui.form method="POST" :action="route('auth.join.accept', ['token' => request()->route('token')])" :warnUnsaved="false">
            @unless($existingUser)
                <x-ui.field :label="__('tenancy.join.name.label')" name="invited_name" required>
                    <x-ui.input name="invited_name" :value="$prefilledName" data-rules="required|min:2|max:60" />
                </x-ui.field>
            @endunless

            <x-ui.field :label="__($existingUser ? 'tenancy.join.password_existing' : 'tenancy.join.password_new')" name="password" :hint="__('auth.password.hint')" required>
                <x-ui.password-input name="password" autocomplete="{{ $existingUser ? 'current-password' : 'new-password' }}" data-rules="required" />
            </x-ui.field>

            <x-ui.button type="submit" icon="check" class="w-full">{{ __('tenancy.join.submit') }}</x-ui.button>
        </x-ui.form>
    @endif
@endsection
