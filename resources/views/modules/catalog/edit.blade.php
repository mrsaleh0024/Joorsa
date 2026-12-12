@php
    /*
     | The product edit page (S10 6): the form, the last 20 price
     | history rows (old ← new with source and time), the
     | read-only aliases, the active/inactive toggle and the
     | optimistic _version.
     */
@endphp

@extends('layouts.app')

@section('title', __('catalog.edit.title'))

@section('back', route('app.catalog.index'))

@section('app_body')
    <div class="mx-auto max-w-2xl space-y-4">
        <div class="rounded-card border border-line bg-surface p-4">
            <div class="flex items-start justify-between gap-3">
                <h1 class="min-w-0 flex-1 truncate text-title font-bold text-primary">{{ $product->name }}</h1>

                @if($product->is_active)
                    <x-ui.badge tone="success" icon="check">{{ __('catalog.active.label') }}</x-ui.badge>
                @else
                    <x-ui.badge tone="neutral">{{ __('catalog.filter.inactive') }}</x-ui.badge>
                @endif
            </div>

            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-small text-ink-2">
                <span>{{ money($product->price) }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ __('catalog.unit.'.$product->unit) }}</span>
                @if($product->category)
                    <span aria-hidden="true">·</span>
                    <span>{{ $product->category }}</span>
                @endif
                <span aria-hidden="true">·</span>
                <span>{{ $product->last_used_at !== null ? __('catalog.last_used', ['time' => jrelative($product->last_used_at)]) : __('catalog.never_used') }}</span>
            </div>
        </div>

        <x-ui.form method="POST" :action="route('app.catalog.update', $product->uid)" :warnUnsaved="true">
            @method('PUT')
            <input type="hidden" name="_version" value="{{ \App\Modules\Support\Services\OptimisticLock::version($product) }}" />

            <div class="space-y-4 rounded-card border border-line bg-surface p-4">
                <x-ui.field :label="__('catalog.name.label')" name="name" :hint="__('catalog.name.hint')" required>
                    <x-ui.input name="name" :value="$product->name" data-rules="min:2|max:120" />
                </x-ui.field>

                <x-ui.field :label="__('catalog.price.label')" name="price" :hint="__('catalog.price.hint')" required>
                    <x-ui.money-input name="price" :value="(string) $product->price" />
                </x-ui.field>

                <x-ui.field :label="__('catalog.unit.label')" name="unit" required>
                    <x-ui.select name="unit" identifier :value="$product->unit" :options="[
                        ['value' => 'piece', 'label' => __('catalog.unit.piece')],
                        ['value' => 'pack', 'label' => __('catalog.unit.pack')],
                        ['value' => 'box', 'label' => __('catalog.unit.box')],
                        ['value' => 'pair', 'label' => __('catalog.unit.pair')],
                        ['value' => 'set', 'label' => __('catalog.unit.set')],
                    ]" />
                </x-ui.field>

                <x-ui.field :label="__('catalog.category.label')" name="category" :hint="__('catalog.category.hint')">
                    <x-ui.input name="category" :value="$product->category" :placeholder="__('catalog.category.placeholder')" data-rules="max:40" />

                    @if(count($categories) > 0)
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($categories as $category)
                                <button type="button" class="ui-chip" x-data x-on:click="$el.closest('[data-field]').querySelector('input').value = '{{ $category['name'] }}'">
                                    {{ $category['name'] }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </x-ui.field>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                @if($product->is_active)
                    <form method="POST" action="{{ route('app.catalog.deactivate', $product->uid) }}">
                        @csrf
                        <x-ui.button variant="secondary" type="submit">{{ __('catalog.active.deactivate') }}</x-ui.button>
                    </form>
                @else
                    <form method="POST" action="{{ route('app.catalog.activate', $product->uid) }}">
                        @csrf
                        <x-ui.button variant="secondary" type="submit">{{ __('catalog.active.activate') }}</x-ui.button>
                    </form>
                @endif

                <x-ui.button type="submit" icon="check">{{ __('catalog.save') }}</x-ui.button>
            </div>
        </x-ui.form>

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('catalog.history.title') }}</h2>

            @if($history->isEmpty())
                <p class="mt-3 text-body text-ink-2">{{ __('catalog.history.empty') }}</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach($history as $change)
                        <li class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-small text-ink" dir="rtl">
                                    @if($change->old_price === null)
                                        {{ __('catalog.history.initial', ['new' => money($change->new_price)]) }}
                                    @else
                                        {{ __('catalog.history.row', ['old' => money($change->old_price), 'new' => money($change->new_price)]) }}
                                    @endif
                                </p>
                                <p class="mt-0.5 text-caption text-ink-2">
                                    {{ __('catalog.history.source.'.$change->source) }} · {{ jrelative($change->changed_at) }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('catalog.aliases.title') }}</h2>
            <p class="mt-1 text-caption text-ink-2">{{ __('catalog.aliases.hint') }}</p>

            @if($aliases->isEmpty())
                <p class="mt-3 text-body text-ink-2">—</p>
            @else
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($aliases as $alias)
                        <span class="ui-chip" data-value="{{ $alias->name }}">{{ $alias->name }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
