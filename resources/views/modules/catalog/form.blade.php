@php
    /*
     | The product form (S10 6): the quick sheet — name, price
     | (money input), unit select, category with suggested chips.
     */
@endphp

@extends('layouts.app')

@section('title', __('catalog.create.title'))

@section('back', route('app.catalog.index'))

@section('app_body')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-title font-bold text-primary">{{ __('catalog.create.title') }}</h1>

        <x-ui.form method="POST" :action="route('app.catalog.store')" :warnUnsaved="true">
            <div class="space-y-4 rounded-card border border-line bg-surface p-4">
                <x-ui.field :label="__('catalog.name.label')" name="name" :hint="__('catalog.name.hint')" required>
                    <x-ui.input name="name" data-rules="min:2|max:120" />
                </x-ui.field>

                <x-ui.field :label="__('catalog.price.label')" name="price" :hint="__('catalog.price.hint')" required>
                    <x-ui.money-input name="price" />
                </x-ui.field>

                <x-ui.field :label="__('catalog.unit.label')" name="unit" required>
                    <x-ui.select name="unit" identifier :options="[
                        ['value' => 'piece', 'label' => __('catalog.unit.piece')],
                        ['value' => 'pack', 'label' => __('catalog.unit.pack')],
                        ['value' => 'box', 'label' => __('catalog.unit.box')],
                        ['value' => 'pair', 'label' => __('catalog.unit.pair')],
                        ['value' => 'set', 'label' => __('catalog.unit.set')],
                    ]" />
                </x-ui.field>

                <x-ui.field :label="__('catalog.category.label')" name="category" :hint="__('catalog.category.hint')">
                    <x-ui.input name="category" :placeholder="__('catalog.category.placeholder')" data-rules="max:40" />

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

            <div class="mt-4 flex justify-end">
                <x-ui.button type="submit" icon="check">{{ __('catalog.save') }}</x-ui.button>
            </div>
        </x-ui.form>
    </div>
@endsection
