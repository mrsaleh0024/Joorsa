@php
    /*
     | The one-time recovery code display (S07 4.6): 2×4 grid,
     | monospace, LTR. The codes come from the encrypted session
     | flash that this page consumes — refresh or back-navigation
     | lands on the account page instead. Copy-all and image export
     | run entirely client-side.
     */
@endphp

@extends('layouts.auth')

@section('title', __('auth.codes.title'))
@section('heading', __('auth.codes.title'))

@section('subheading', __('auth.codes.body').' '.__('auth.codes.skip_body'))

@section('auth_body')
    <div x-data="recoveryCodes(@json($codes), @json(route('app.home')))" class="space-y-6">
        <div class="grid grid-cols-2 gap-3" dir="ltr">
            @foreach($codes as $code)
                <p class="select-all rounded-field border border-field bg-surface px-3 py-3 text-center font-mono text-body tracking-wide text-ink">
                    {{ $code }}
                </p>
            @endforeach
        </div>

        <div class="flex gap-3">
            <x-ui.button icon="copy" class="flex-1" x-on:click="copyAll" type="button">
                {{ __('auth.codes.copy_all') }}
            </x-ui.button>
            <x-ui.button variant="secondary" icon="download" class="flex-1" x-on:click="saveImage" type="button">
                {{ __('auth.codes.save_image') }}
            </x-ui.button>
        </div>

        <x-ui.button variant="secondary" class="w-full" x-on:click="saved" type="button" data-autofocus>
            {{ __('auth.codes.confirm') }}
        </x-ui.button>
    </div>
@endsection
