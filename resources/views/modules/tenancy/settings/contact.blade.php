@php
    /*
     | Shop settings — the contact policy tab (S08 4.7): the four
     | values with short hints and the reset-to-defaults button.
     */
@endphp

@extends('layouts.app')

@section('title', __('tenancy.settings.title'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-title font-bold text-primary">{{ __('tenancy.settings.title') }}</h1>

        <x-ui.tabs>
            <x-ui.tab id="st-contact" :label="__('tenancy.tabs.contact')" selected>
                <x-ui.alert tone="info" class="mb-4">{{ __('tenancy.contact.intro') }}</x-ui.alert>

                <div x-data="contactForm(@json(\App\Modules\Tenancy\DTOs\ContactPolicySettings::defaults()->toArray()))">
                <x-ui.form method="PUT" :action="route('app.settings.contact_policy.update')">
                    <div class="rounded-card border border-line bg-surface p-4">
                        <x-ui.field :label="__('tenancy.contact.daily_cap.label')" name="daily_cap" :hint="__('tenancy.contact.daily_cap.hint')" required>
                            <x-ui.input name="daily_cap" inputmode="numeric" :value="$policy->dailyCap" data-rules="required|integer" />
                        </x-ui.field>

                        <x-ui.field :label="__('tenancy.contact.min_gap.label')" name="min_gap_days" :hint="__('tenancy.contact.min_gap.hint')" required>
                            <x-ui.input name="min_gap_days" inputmode="numeric" :value="$policy->minGapDays" data-rules="required|integer" />
                        </x-ui.field>

                        <div class="grid grid-cols-2 gap-4">
                            <x-ui.field :label="__('tenancy.contact.hours.label')" name="hours_start" required>
                                <x-ui.input name="hours_start" inputmode="numeric" :value="$policy->hoursStart" data-rules="required|integer" />
                            </x-ui.field>

                            <x-ui.field label="—" name="hours_end" required>
                                <x-ui.input name="hours_end" inputmode="numeric" :value="$policy->hoursEnd" data-rules="required|integer" />
                            </x-ui.field>
                        </div>

                        <div class="mt-2 flex items-center justify-between">
                            <button type="button" class="text-small text-action underline-offset-4 hover:underline" x-on:click="resetDefaults">
                                {{ __('tenancy.contact.reset') }}
                            </button>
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

            <x-ui.tab id="st-payments-link" :label="__('tenancy.tabs.payments')">
                <p class="text-body text-ink-2">
                    <a href="{{ route('app.settings.payments') }}" class="text-action underline-offset-4 hover:underline">{{ __('tenancy.tabs.payments') }}</a>
                </p>
            </x-ui.tab>
        </x-ui.tabs>
    </div>
@endsection
