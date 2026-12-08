@php
    /*
     | Shop settings — the profile tab (S08 4.5/6), hosted in the
     | three-tab ui.tabs shell: profile | payments | contact. Logo,
     | name, sales profile (segmented), margin, social ids, the
     | read-only referral code with copy and the badge status.
     */
    $tabs = [
        'profile' => 'app.settings.shop',
        'payments' => 'app.settings.payments',
        'contact' => 'app.settings.contact_policy',
    ];
    $current = 'profile';
    $version = \App\Modules\Support\Services\OptimisticLock::version($shop);
@endphp

@extends('layouts.app')

@section('title', __('tenancy.settings.title'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-title font-bold text-primary">{{ __('tenancy.settings.title') }}</h1>

        <x-ui.tabs>
            @foreach($tabs as $key => $route)
                <x-ui.tab id="st-{{ $key }}" :label="__('tenancy.tabs.'.$key)" :selected="$current === $key">
                    @if($key === 'profile')
                        @if($shop->logo_path !== null)
                            <form method="POST" action="{{ route('app.settings.shop.logo.destroy') }}" class="mb-4 text-end" data-confirm-title="{{ __('tenancy.profile.logo.remove_title') }}" data-confirm-body="{{ __('tenancy.profile.logo.remove_body') }}" data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-small text-danger underline-offset-4 hover:underline">{{ __('tenancy.profile.logo.remove') }}</button>
                            </form>
                        @endif

                        <x-ui.form method="PUT" :action="route('app.settings.shop.update')" :warnUnsaved="true" enctype="multipart/form-data">
                            <input type="hidden" name="_version" value="{{ $version }}" />

                            <div class="flex items-center gap-4">
                                @if($shop->logo_path !== null)
                                    <img src="{{ $shop->logoUrl() }}" alt="{{ $shop->name }}" class="h-[72px] w-[72px] rounded-field border border-line object-contain" />
                                @else
                                    <div class="flex h-[72px] w-[72px] items-center justify-center rounded-field border border-dashed border-field bg-subtle">
                                        <x-icon name="store" size="24" class="text-ink-2" />
                                    </div>
                                @endif

                                <div class="flex flex-col gap-2">
                                    <label for="logo" class="text-small font-medium text-action cursor-pointer underline-offset-4 hover:underline">
                                        {{ __('tenancy.profile.logo.label') }}
                                    </label>
                                    <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="hidden" data-uploader-input />
                                </div>
                            </div>

                            <x-ui.field :label="__('tenancy.profile.name.label')" name="name" :hint="__('tenancy.profile.name.hint')" required>
                                <x-ui.input name="name" :value="$shop->name" data-rules="required|min:2|max:60" />
                            </x-ui.field>

                            <x-ui.field :label="__('tenancy.profile.sales_profile.label')" name="sales_profile" :hint="__('tenancy.profile.sales_profile.hint')" required>
                                <div x-data="segmentedInput(@json($shop->sales_profile->value))">
                                    <input type="hidden" name="sales_profile" value="{{ $shop->sales_profile->value }}" data-segmented-value data-rules="required" />
                                    <x-ui.segmented>
                                        @foreach(['consumable', 'apparel', 'durable', 'other'] as $sp)
                                            <x-ui.tab id="{{ $sp }}" :label="__('enums.sales_profile.'.$sp)" :selected="$shop->sales_profile->value === $sp">
                                                <p class="text-small text-ink-2" hidden></p>
                                            </x-ui.tab>
                                        @endforeach
                                    </x-ui.segmented>
                                </div>
                            </x-ui.field>

                            <x-ui.field :label="__('tenancy.profile.margin.label')" name="default_margin_percent" :hint="__('tenancy.profile.margin.hint')">
                                <x-ui.input name="default_margin_percent" inputmode="numeric" :value="$shop->default_margin_percent" data-rules="numeric" placeholder="۲۵" />
                            </x-ui.field>

                            <div class="rounded-card border border-line p-4">
                                <p class="text-small font-medium text-ink">{{ __('tenancy.profile.social.title') }}</p>
                                <p class="mt-1 text-caption text-ink-2">{{ __('tenancy.profile.social.hint') }}</p>

                                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                    @foreach(['instagram', 'telegram', 'bale', 'eitaa'] as $network)
                                        <x-ui.field :label="__('tenancy.profile.social.'.$network)" name="{{ $network }}_id">
                                            <x-ui.input name="{{ $network }}_id" identifier :value="$shop->{$network.'_id'}" dir="ltr" autocomplete="off" placeholder="@shop.name" />
                                        </x-ui.field>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line p-4">
                                <div>
                                    <p class="text-small text-ink-2">{{ __('tenancy.profile.referral.label') }}</p>
                                    <p class="mt-1 font-mono text-body text-ink" dir="ltr">{{ $shop->referral_code }}</p>
                                </div>
                                <x-ui.copy-button :value="$shop->referral_code" />
                            </div>

                            <div class="flex items-center justify-between gap-3 rounded-card border border-line p-4">
                                <x-ui.badge tone="{{ $shop->verified_at !== null ? 'success' : 'neutral' }}" icon="{{ $shop->verified_at !== null ? 'badge-check' : null }}">
                                    {{ $shop->verified_at !== null ? __('tenancy.profile.badge.verified') : __('tenancy.profile.badge.registered') }}
                                </x-ui.badge>
                                <p class="text-caption text-ink-2">{{ __('tenancy.profile.badge.help') }}</p>
                            </div>

                            <div class="flex justify-end">
                                <x-ui.button type="submit" icon="check">{{ __('tenancy.toast.settings_saved') }}</x-ui.button>
                            </div>
                        </x-ui.form>
                    @endif
                </x-ui.tab>
            @endforeach
        </x-ui.tabs>
    </div>
@endsection
