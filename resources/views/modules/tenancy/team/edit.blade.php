@php
    /*
     | Edit a member's access (S08 4.10/6): the role chips (owner
     | locked) and, for custom, the grouped permission switches —
     | the same controls as the invite form, pre-filled.
     */
    $groups = [
        'shop' => ['shop.settings', 'team.manage'],
        'invoices' => ['invoices.view', 'invoices.create', 'invoices.send', 'invoices.cancel', 'payments.confirm', 'orders.ship'],
        'customers' => ['customers.view', 'customers.view_phone', 'customers.edit', 'customers.import', 'customers.export'],
        'products' => ['catalog.manage', 'leads.manage'],
        'opportunities' => ['opportunities.view', 'opportunities.handle', 'outreach.use'],
        'insights' => ['templates.manage', 'segments.manage', 'insights.view', 'ai.use'],
    ];
    $roles = ['manager', 'sales', 'packer', 'viewer', 'custom'];
    $current = $member->role->value;
@endphp

@extends('layouts.app')

@section('title', __('tenancy.team.member.edit'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-title font-bold text-primary">
            {{ __('tenancy.team.member.edit') }} — {{ $member->user->name }}
        </h1>

        <x-ui.form method="PUT" :action="route('app.team.update', $member)">
            <div class="rounded-card border border-line bg-surface p-4">
                <x-ui.field :label="__('tenancy.team.invite.role')" name="role" required>
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('tenancy.team.invite.role') }}">
                        @foreach($roles as $role)
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="{{ $role }}" class="peer sr-only" @checked($role === $current) x-on:change="custom = $event.target.value === 'custom'" />
                                <span class="inline-flex h-12 items-center rounded-button border border-field bg-surface px-4 text-control text-ink transition duration-120 peer-checked:border-action peer-checked:bg-action-subtle peer-checked:text-action peer-checked:font-medium">
                                    {{ __('tenancy.roles.'.$role) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </x-ui.field>

                <div x-data="{ custom: {{ $current === 'custom' ? 'true' : 'false' }} }">
                    @foreach($groups as $group => $keys)
                        <fieldset class="mt-4 rounded-field border border-line p-4" x-show="custom" x-cloak>
                            <legend class="px-1 text-small font-medium text-ink">{{ __('permissions.groups.'.$group) }}</legend>
                            <div class="space-y-2">
                                @foreach($keys as $key)
                                    <div>
                                        <x-ui.switch name="permissions[]" :value="$key" :checked="in_array($key, $member->permissions ?? [])">
                                            {{ __('permissions.labels.'.$key) }}
                                        </x-ui.switch>
                                        <p class="mt-1 ps-11 text-caption text-ink-2">{{ __('permissions.descriptions.'.$key) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>

                <div class="mt-4 flex justify-end">
                    <x-ui.button type="submit" icon="check">{{ __('tenancy.toast.member_updated') }}</x-ui.button>
                </div>
            </div>
        </x-ui.form>
    </div>
@endsection
