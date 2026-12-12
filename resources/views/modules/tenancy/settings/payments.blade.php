@php
    /*
     | Shop settings — the payments tab (S08 4.6): the card rows
     | (bank, grouped Persian number, holder, copy of the raw latin
     | digits, edit, delete) with a max of five, plus the free-text
     | note with a character counter.
     */
@endphp

@extends('layouts.app')

@section('title', __('tenancy.settings.title'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-title font-bold text-primary">{{ __('tenancy.settings.title') }}</h1>

        <x-ui.tabs>
            <x-ui.tab id="st-payments" :label="__('tenancy.tabs.payments')" selected>
                <div class="space-y-4">
                    @forelse($cards as $card)
                        <div class="rounded-card border border-line bg-surface p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-small text-ink-2">{{ $card->bank_name ?? 'کارت' }}</p>
                                    <p class="mt-1 font-mono text-body text-ink" dir="ltr">{{ $card->persianNumber() }}</p>
                                    <p class="mt-1 text-small text-ink">{{ $card->holder_name }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-ui.copy-button :value="$card->card_number" />
                                    <form method="POST" action="{{ route('app.settings.payments.cards.destroy', $card) }}" data-confirm-title="{{ __('tenancy.payments.delete_title') }}" data-confirm-body="{{ __('tenancy.payments.delete_body') }}" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="ghost" icon="circle-x" tone="danger" aria-label="{{ __('tenancy.payments.delete_title') }}" />
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-card border border-line bg-surface p-6 text-center">
                            <p class="text-body text-ink-2">{{ __('tenancy.payments.empty') }}</p>
                        </div>
                    @endforelse

                    @if($cards->count() < 5)
                        <x-ui.form method="POST" :action="route('app.settings.payments.cards.store')">
                            <div class="rounded-card border border-line bg-surface p-4">
                                <p class="text-small font-medium text-ink">{{ __('tenancy.payments.add') }}</p>

                                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                    <x-ui.field :label="__('tenancy.payments.card.number')" name="card_number" required>
                                        <x-ui.input name="card_number" identifier dir="ltr" inputmode="numeric" autocomplete="cc-number" placeholder="6037 9975 1234 5678" data-rules="required" />
                                    </x-ui.field>

                                    <x-ui.field :label="__('tenancy.payments.card.holder')" name="holder_name" required>
                                        <x-ui.input name="holder_name" autocomplete="cc-name" data-rules="required|min:2|max:60" />
                                    </x-ui.field>

                                    <x-ui.field :label="__('tenancy.payments.card.bank')" name="bank_name">
                                        <x-ui.input name="bank_name" data-rules="max:40" />
                                    </x-ui.field>
                                </div>

                                <div class="mt-2 flex justify-end">
                                    <x-ui.button type="submit" icon="plus">{{ __('tenancy.payments.add') }}</x-ui.button>
                                </div>
                            </div>
                        </x-ui.form>
                    @endif

                    <x-ui.form method="PUT" :action="route('app.settings.payments.update')">
                        <div class="rounded-card border border-line bg-surface p-4">
                            <x-ui.field :label="__('tenancy.payments.note.label')" name="payment_note" :hint="__('tenancy.payments.note.hint')" required>
                                <x-ui.textarea name="payment_note" :value="$shop->payment_note" max-rows="5" data-rules="required" />
                            </x-ui.field>

                            <div class="flex justify-end">
                                <x-ui.button type="submit" icon="check">{{ __('tenancy.toast.settings_saved') }}</x-ui.button>
                            </div>
                        </div>
                    </x-ui.form>
                </div>
            </x-ui.tab>

            <x-ui.tab id="st-profile-link" :label="__('tenancy.tabs.profile')">
                <p class="text-body text-ink-2">
                    <a href="{{ route('app.settings.shop') }}" class="text-action underline-offset-4 hover:underline">{{ __('tenancy.tabs.profile') }}</a>
                </p>
            </x-ui.tab>

            <x-ui.tab id="st-contact-link" :label="__('tenancy.tabs.contact')">
                <p class="text-body text-ink-2">
                    <a href="{{ route('app.settings.contact_policy') }}" class="text-action underline-offset-4 hover:underline">{{ __('tenancy.tabs.contact') }}</a>
                </p>
            </x-ui.tab>
        </x-ui.tabs>
    </div>
@endsection
