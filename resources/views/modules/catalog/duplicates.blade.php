@php
    /*
     | The duplicate review sheet (S10 4.6.2): one card per
     | suggestion — both names with price and use count, "merge"
     | (with a confirm) and "they are distinct".
     */
@endphp

@extends('layouts.app')

@section('title', __('catalog.dup.title'))

@section('back', route('app.catalog.index'))

@section('app_body')
    <div class="mx-auto max-w-2xl space-y-4">
        <h1 class="text-title font-bold text-primary">{{ __('catalog.dup.title') }}</h1>

        @forelse($suggestions as $suggestion)
            @php
                $keep = $suggestion->product;
                $absorb = $suggestion->duplicate;
            @endphp
            <div class="rounded-card border border-line bg-surface p-4">
                <p class="text-small text-ink-2">{{ __('catalog.dup.body', ['a' => $keep?->name ?? '—', 'b' => $absorb?->name ?? '—']) }}</p>

                <div class="mt-3 space-y-2">
                    @foreach([$keep, $absorb] as $side)
                        @if($side !== null)
                            <div class="flex items-center justify-between gap-3 rounded-field bg-subtle p-3">
                                <div class="min-w-0">
                                    <p class="truncate text-body font-medium text-ink">{{ $side->name }}</p>
                                    <p class="mt-0.5 text-caption text-ink-2">
                                        {{ money($side->price) }} · {{ __('catalog.count', ['n' => fa_number($side->use_count)]) }}
                                    </p>
                                </div>
                                @if($side->id === $keep?->id)
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-success-soft text-success-ink" role="img" aria-label="{{ __('catalog.dup.keeps') }}">
                                        <x-icon name="check" size="18" />
                                    </span>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="mt-3 flex justify-end gap-2">
                    <form method="POST" action="{{ route('app.catalog.duplicates.dismiss') }}">
                        @csrf
                        <input type="hidden" name="keep_uid" value="{{ $keep?->uid }}" />
                        <input type="hidden" name="duplicate_uid" value="{{ $absorb?->uid }}" />
                        <x-ui.button variant="secondary" type="submit">{{ __('catalog.dup.distinct') }}</x-ui.button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('app.catalog.duplicates.merge') }}"
                        data-confirm-title="{{ __('catalog.dup.merge_title', ['a' => $keep?->name, 'b' => $absorb?->name]) }}"
                        data-confirm-body="{{ __('catalog.dup.merge_body', ['a' => $keep?->name, 'b' => $absorb?->name]) }}"
                        data-confirm-tone="danger"
                    >
                        @csrf
                        <input type="hidden" name="keep_uid" value="{{ $keep?->uid }}" />
                        <input type="hidden" name="duplicate_uid" value="{{ $absorb?->uid }}" />
                        <x-ui.button type="submit" variant="danger" icon="git-merge">{{ __('catalog.dup.merge') }}</x-ui.button>
                    </form>
                </div>
            </div>
        @empty
            <x-ui.empty-state illustration="box" :title="__('catalog.empty.filtered')" />
        @endforelse
    </div>
@endsection
