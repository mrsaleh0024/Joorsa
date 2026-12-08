@php
    /*
     | The customer form (S09 6): three titled groups — contact,
     | delivery address (geo picker), and the "more" group (social
     | ids, tags, note, source, consent switch). Phones show only
     | for customers.view_phone roles; a masked role's form omits
     | both phone fields and the server drops anything sent. The
     | edit form carries the optimistic-lock _version.
     */
    $editing = $customer !== null;
    $canPhone = Gate::allows('customers.view_phone');
    $tags = $customer?->tags ?? [];
    $suggestions = array_column($popularTags, 'tag');
    $consent = $customer?->marketing_consent ?? false;
    $presenter = $customer !== null
        ? \App\Modules\Customers\Presenters\CustomerPresenter::for($customer)
        : null;
@endphp

@extends('layouts.app')

@section('title', __($editing ? 'customers.edit.title' : 'customers.create.title'))

@section('back', $editing ? route('app.customers.show', $customer->uid) : route('app.customers.index'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-title font-bold text-primary">{{ __($editing ? 'customers.edit.title' : 'customers.create.title') }}</h1>

        <x-ui.form method="POST" :action="$editing ? route('app.customers.update', $customer->uid) : route('app.customers.store')" :warnUnsaved="true">
            @if($editing)
                @method('PUT')
                <input type="hidden" name="_version" value="{{ \App\Modules\Support\Services\OptimisticLock::version($customer) }}" />
            @endif

            <fieldset class="space-y-4 rounded-card border border-line bg-surface p-4">
                <legend class="px-1 text-small font-medium text-ink">{{ __('customers.title') }}</legend>

                @if($canPhone)
                    <x-ui.field :label="__('customers.phone.label')" name="phone" :hint="__('customers.phone.hint')" required>
                        <x-ui.phone-input name="phone" :value="$presenter?->inputPhone()" data-rules="required" />
                    </x-ui.field>
                @endif

                <x-ui.field :label="__('customers.name.label')" name="name" :hint="__('customers.name.hint')">
                    <x-ui.input name="name" :value="$customer?->name" autocomplete="name" data-rules="min:2|max:80" />
                </x-ui.field>
            </fieldset>

            <fieldset class="mt-4 space-y-4 rounded-card border border-line bg-surface p-4">
                <legend class="px-1 text-small font-medium text-ink">{{ __('customers.address.group') }}</legend>

                <x-geo.province-city province-value="{{ $customer?->province_id }}" city-value="{{ $customer?->city_id }}" />

                <x-ui.field :label="__('customers.address.label')" name="address" :hint="__('customers.address.hint')">
                    <x-ui.textarea name="address" :value="$customer?->address" max-rows="4" data-rules="max:500" />
                </x-ui.field>

                <x-ui.field :label="__('customers.postal.label')" name="postal_code" :hint="__('customers.postal.hint')">
                    <x-ui.input name="postal_code" identifier dir="ltr" inputmode="numeric" :value="$customer?->postal_code" data-rules="max:10" />
                </x-ui.field>

                @if($canPhone)
                    <x-ui.field :label="__('customers.recipient.label')" name="recipient_phone" :hint="__('customers.recipient.hint')">
                        <x-ui.phone-input name="recipient_phone" :value="$presenter?->inputRecipientPhone()" />
                    </x-ui.field>
                @endif
            </fieldset>

            <fieldset class="mt-4 space-y-4 rounded-card border border-line bg-surface p-4">
                <legend class="px-1 text-small font-medium text-ink">{{ __('customers.social.group') }}</legend>
                <p class="text-caption text-ink-2">{{ __('customers.social.hint') }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach(['instagram', 'telegram', 'bale', 'eitaa'] as $network)
                        <x-ui.field :label="__('customers.social.'.$network)" name="{{ $network }}_id">
                            <x-ui.input name="{{ $network }}_id" identifier dir="ltr" :value="$customer?->{$network.'_id'}" placeholder="shop.name" />
                        </x-ui.field>
                    @endforeach
                </div>

                <x-ui.field :label="__('customers.tags.label')" name="tags" :hint="__('customers.tags.hint')">
                    <div x-data="tagsInput(@json($tags), @json($suggestions))" class="rounded-field border border-field bg-surface" x-bind:class="focused && 'border-action'" @focusout="focused = false">
                        <div class="flex flex-wrap items-center gap-2 p-2">
                            <template x-for="(tag, index) in tags" :key="tag">
                                <button type="button" class="ui-chip" :data-value="tag" x-on:click="remove(index)" :aria-label="'حذف ' + tag">
                                    <span x-text="tag"></span>
                                    <span class="ui-chip__x" aria-hidden="true"></span>
                                </button>
                            </template>

                            <input
                                type="text"
                                class="min-w-24 flex-1 bg-transparent py-2 text-body text-ink outline-none"
                                x-model="draft"
                                x-on:keydown="onKeydown"
                                placeholder="{{ __('customers.tags.placeholder') }}"
                                aria-label="{{ __('customers.tags.label') }}"
                                role="combobox"
                                aria-expanded="false"
                            />
                        </div>

                        <template x-if="matching.length > 0">
                            <ul class="border-t border-line py-1" role="listbox">
                                <template x-for="(tag, index) in matching" :key="tag">
                                    <li>
                                        <button type="button" class="w-full px-3 py-2 text-start text-small text-ink hover:bg-subtle" x-text="tag" x-on:click="commit(tag)" x-bind:aria-selected="focusedIndex === index" role="option"></button>
                                    </li>
                                </template>
                            </ul>
                        </template>

                        <template x-for="tag in tags" :key="tag">
                            <input type="hidden" name="tags[]" x-bind:value="tag" />
                        </template>
                    </div>
                </x-ui.field>

                <x-ui.field :label="__('customers.note.label')" name="note" :hint="__('customers.note.hint')">
                    <x-ui.textarea name="note" :value="$customer?->note" max-rows="6" data-rules="max:1000" />
                </x-ui.field>

                <x-ui.field :label="__('customers.source.label')" name="source_label" :hint="__('customers.source.hint')">
                    <x-ui.input name="source_label" :value="$customer?->source_label" data-rules="max:60" />
                </x-ui.field>

                <x-ui.switch name="marketing_consent" value="1" :checked="$consent">
                    {{ __('customers.consent.label') }}
                </x-ui.switch>
                <p class="mt-1 ps-11 text-caption text-ink-2">{{ __('customers.consent.hint') }}</p>
            </fieldset>

            <div class="mt-4 flex justify-end">
                <x-ui.button type="submit" icon="check">{{ __('customers.save') }}</x-ui.button>
            </div>
        </x-ui.form>
    </div>
@endsection
