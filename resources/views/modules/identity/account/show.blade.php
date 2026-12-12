@php
    /*
     | /app/account (S07 4.5): info card (editable name, read-only
     | phone), the password row, the recovery codes status with its
     | warning levels and logout with a light confirm.
     */
    $user = auth()->user();
@endphp

@extends('layouts.app')

@section('title', __('account.title'))

@section('app_body')
    <div class="mx-auto max-w-xl space-y-6">

        <div class="rounded-card border border-line bg-surface p-5">
            <h2 class="text-title font-bold text-primary">{{ __('account.info.title') }}</h2>

            <x-ui.form method="PUT" :action="route('app.account.profile.update')" class="mt-4">
                <x-ui.field :label="__('account.info.name.label')" name="name" :hint="__('account.info.name.hint')" required>
                    <x-ui.input name="name" :value="$user->name" data-rules="required|min:2|max:60" />
                </x-ui.field>

                <div class="mt-2 flex justify-end">
                    <x-ui.button type="submit" icon="check">{{ __('account.info.name.save') }}</x-ui.button>
                </div>
            </x-ui.form>

            <div class="mt-6 border-t border-line pt-4">
                <p class="text-small text-ink-2">{{ __('account.info.phone.label') }}</p>
                <p class="mt-1 text-body text-ink" dir="ltr">{{ $user->phone }}</p>
                <p class="mt-1 text-caption text-ink-2">{{ __('account.info.phone.note') }}</p>
            </div>
        </div>

        <div class="rounded-card border border-line bg-surface p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-title font-bold text-primary">{{ __('account.password.title') }}</h2>
                    <p class="mt-1 text-small text-ink-2">{{ __('auth.password.hint') }}</p>
                </div>
                <x-ui.button :href="route('app.account.password.edit')" variant="secondary" icon="lock">
                    {{ __('account.password.change') }}
                </x-ui.button>
            </div>
        </div>

        <div class="rounded-card border border-line bg-surface p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-title font-bold text-primary">{{ __('account.recovery.title') }}</h2>
                    <p class="mt-1 text-small text-ink-2">
                        {{ __('account.recovery.remaining', ['n' => fa_number($remaining)]) }}
                    </p>
                </div>
                <x-ui.button :href="route('app.account.recovery.show')" variant="secondary" icon="badge-check">
                    {{ __('account.recovery.regenerate') }}
                </x-ui.button>
            </div>

            @if($remaining === 0)
                <x-ui.alert tone="danger" class="mt-4">{{ __('account.recovery.empty') }}</x-ui.alert>
            @elseif($remaining <= 2)
                <x-ui.alert tone="warning" class="mt-4">
                    {{ __('account.recovery.warning', ['n' => fa_number($remaining)]) }}
                </x-ui.alert>
            @endif
        </div>

        <div class="rounded-card border border-line bg-surface p-5">
            <form method="POST" :action="route('auth.logout')" data-confirm-title="{{ __('account.logout.confirm_title') }}" class="text-start">
                @csrf
                <x-ui.button type="submit" variant="secondary" icon="log-out" tone="danger">
                    {{ __('account.logout') }}
                </x-ui.button>
            </form>
        </div>

    </div>
@endsection
