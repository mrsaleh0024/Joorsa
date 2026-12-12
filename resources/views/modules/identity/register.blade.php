@php
    /*
     | Registration (S07 section 6): six fields in the spec order —
     | name, phone, password, shop name, sales profile (segmented),
     | optional margin — plus the hidden honeypot (company) and the
     | encrypted _ts issued with the form. A duplicate phone shows
     | the login/recovery links under the form.
     */
    $profile = old('sales_profile', 'consumable');
@endphp

@extends('layouts.auth')

@section('title', __('auth.register.title'))
@section('heading', __('auth.register.title'))
@section('subheading', __('auth.register.subtitle'))

@section('auth_body')
    <x-ui.form method="POST" :action="route('auth.register.store')" :warnUnsaved="false">
        <input type="hidden" name="_ts" value="{{ Illuminate\Support\Facades\Crypt::encryptString((string) now()->timestamp) }}" />
        {{-- The honeypot: humans never see this field --}}
        <div class="hidden" aria-hidden="true">
            <label for="company">company</label>
            <input type="text" id="company" name="company" tabindex="-1" autocomplete="off" />
        </div>

        <x-ui.field :label="__('auth.register.name.label')" name="name" :hint="__('auth.register.name.hint')" required>
            <x-ui.input name="name" autocomplete="name" data-rules="required|min:2|max:60" />
        </x-ui.field>

        <x-ui.field :label="__('auth.phone.label')" name="phone" :hint="__('auth.phone.hint')" required>
            <x-ui.phone-input name="phone" autocomplete="username" data-rules="required|phone" />
        </x-ui.field>

        <x-ui.field :label="__('auth.password.label')" name="password" :hint="__('auth.password.hint')" required>
            <x-ui.password-input name="password" autocomplete="new-password" data-rules="required" />
        </x-ui.field>

        <x-ui.field :label="__('auth.register.shop_name.label')" name="shop_name" :hint="__('auth.register.shop_name.hint')" required>
            <x-ui.input name="shop_name" autocomplete="organization" data-rules="required|min:2|max:60" />
        </x-ui.field>

        <x-ui.field :label="__('auth.register.sales_profile.label')" name="sales_profile" :hint="__('auth.register.sales_profile.hint')" required>
            <div x-data="segmentedInput(@json($profile))">
                <input type="hidden" name="sales_profile" value="{{ $profile }}" data-segmented-value data-rules="required" />
                <x-ui.segmented>
                    <x-ui.tab id="consumable" :label="__('enums.sales_profile.consumable')" :selected="$profile === 'consumable'">
                        <p class="text-small text-ink-2" hidden></p>
                    </x-ui.tab>
                    <x-ui.tab id="apparel" :label="__('enums.sales_profile.apparel')" :selected="$profile === 'apparel'">
                        <p class="text-small text-ink-2" hidden></p>
                    </x-ui.tab>
                    <x-ui.tab id="durable" :label="__('enums.sales_profile.durable')" :selected="$profile === 'durable'">
                        <p class="text-small text-ink-2" hidden></p>
                    </x-ui.tab>
                    <x-ui.tab id="other" :label="__('enums.sales_profile.other')" :selected="$profile === 'other'">
                        <p class="text-small text-ink-2" hidden></p>
                    </x-ui.tab>
                </x-ui.segmented>
            </div>
        </x-ui.field>

        <x-ui.field :label="__('auth.register.margin.label')" name="margin_percent" :hint="__('auth.register.margin.hint')">
            <x-ui.input name="margin_percent" inputmode="numeric" data-rules="numeric" placeholder="۲۵" />
        </x-ui.field>

        <x-ui.button type="submit" icon="plus" class="w-full">{{ __('auth.register.submit') }}</x-ui.button>

        @if($errors->has('phone'))
            <p class="text-center text-small text-ink-2">
                <a href="{{ route('auth.login') }}" class="text-action underline-offset-4 hover:underline">وارد بشید</a>
                یا
                <a href="{{ route('auth.forgot') }}" class="text-action underline-offset-4 hover:underline">رمزتون رو بازیابی کنید</a>
            </p>
        @endif
    </x-ui.form>
@endsection

@section('footer')
    <p>{{ __('auth.register.login_link') }}
        <a href="{{ route('auth.login') }}" class="text-action font-medium underline-offset-4 hover:underline">{{ __('auth.login.title') }}</a>
    </p>
@endsection
