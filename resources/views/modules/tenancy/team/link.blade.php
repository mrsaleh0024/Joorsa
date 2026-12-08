@php
    /*
     | The one-time invitation link display (S08 4.8/6): the link,
     | copy-link, copy-the-ready-message and Web Share. The flash
     | was pulled by the controller — a refresh redirects to the
     | team page.
     */
@endphp

@extends('layouts.app')

@section('title', __('tenancy.team.invite.link_title'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-2 text-title font-bold text-primary">{{ __('tenancy.team.invite.link_title') }}</h1>
        <p class="mb-4 text-body text-ink-2">{{ __('tenancy.team.invite.link_body') }}</p>

        <div class="rounded-card border border-line bg-surface p-4">
            <p class="select-all break-all rounded-field border border-field bg-subtle px-3 py-3 text-small text-ink" dir="ltr">{{ $link }}</p>

            <div class="mt-4 flex flex-wrap items-center gap-3" x-data="inviteShare(@json($link), @json($message))">
                <x-ui.copy-button :value="$link" />
                <x-ui.button variant="secondary" icon="copy" type="button" x-on:click="copyMessage">
                    {{ __('tenancy.team.invite.copy_text') }}
                </x-ui.button>
                <x-ui.button variant="secondary" icon="share-2" type="button" x-on:click="share">
                    {{ __('tenancy.team.invite.share') }}
                </x-ui.button>
            </div>
        </div>
    </div>
@endsection
