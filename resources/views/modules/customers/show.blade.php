@php
    /*
     | The customer detail page (S09 6): header with the menu (edit,
     | do-not-contact, archive/restore), the contact and address
     | card, tags and note, consent with source, the purchases
     | placeholder (S11) and the timeline. Phone surfaces all run
     | through the presenter — the masked role sees the mask and no
     | call/copy affordances.
     */
    $canPhone = Gate::allows('customers.view_phone');
    $canEdit = Gate::allows('customers.edit');
    $consentSource = $customer->marketing_consent
        ? \App\Modules\Customers\Models\Consent::query()
            ->where('customer_id', $customer->id)
            ->where('kind', 'marketing')
            ->orderByDesc('recorded_at')
            ->value('source')
        : null;
@endphp

@extends('layouts.app')

@section('title', $presenter->name())

@section('back', route('app.customers.index'))

@section('actions')
    @if($canEdit)
        <x-ui.icon-button :href="route('app.customers.edit', $customer->uid)" icon="pencil-line" :label="__('customers.edit.title')" />
    @endif

    <x-ui.menu id="customer-menu" icon="ellipsis" aria-label="{{ __('ui.layout.more') }}">
        @if($canEdit)
            @if($customer->isDoNotContact())
                <form method="POST" action="{{ route('app.customers.contact.allow', $customer->uid) }}" data-confirm-title="{{ __('customers.dnc.allow_title') }}" data-confirm-body="{{ __('customers.dnc.allow_body') }}" data-confirm-tone="warning">
                    @csrf
                    <button type="submit" data-menu-item class="flex min-h-12 w-full items-center gap-3 px-4 text-body text-ink transition duration-120 ease-out hover:bg-subtle active:bg-action-subtle active:text-action">
                        <x-icon name="check" size="20" class="shrink-0" />
                        <span class="py-2">{{ __('customers.dnc.allow_confirm') }}</span>
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('app.customers.contact.block', $customer->uid) }}">
                    @csrf
                    <button type="submit" data-menu-item class="flex min-h-12 w-full items-center gap-3 px-4 text-body text-ink transition duration-120 ease-out hover:bg-subtle active:bg-action-subtle active:text-action">
                        <x-icon name="ban" size="20" class="shrink-0" />
                        <span class="py-2">{{ __('customers.dnc.label') }}</span>
                    </button>
                </form>
            @endif

            @if($customer->isArchived())
                <form method="POST" action="{{ route('app.customers.restore', $customer->uid) }}">
                    @csrf
                    <button type="submit" data-menu-item class="flex min-h-12 w-full items-center gap-3 px-4 text-body text-ink transition duration-120 ease-out hover:bg-subtle active:bg-action-subtle active:text-action">
                        <x-icon name="refresh-cw" size="20" class="shrink-0" />
                        <span class="py-2">{{ __('customers.archive.restore') }}</span>
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('app.customers.archive', $customer->uid) }}">
                    @csrf
                    <button type="submit" data-menu-item class="flex min-h-12 w-full items-center gap-3 px-4 text-body text-danger transition duration-120 ease-out hover:bg-danger-soft">
                        <x-icon name="circle-x" size="20" class="shrink-0" />
                        <span class="py-2">{{ __('customers.archive.action') }}</span>
                    </button>
                </form>
            @endif
        @endif
    </x-ui.menu>
@endsection

@section('app_body')
    <div class="mx-auto max-w-2xl space-y-4">
        <div class="rounded-card border border-line bg-surface p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="truncate text-title font-bold text-primary">{{ $presenter->name() }}</h1>
                    <p class="mt-1 text-body text-ink-2" dir="ltr">{{ $presenter->phone() }}</p>
                    @unless($canPhone)
                        <p class="mt-1 text-caption text-ink-2">{{ __('customers.phone.masked') }}</p>
                    @endunless
                </div>

                @if($canPhone && $presenter->telLink())
                    <div class="flex shrink-0 items-center gap-1">
                        <a href="{{ $presenter->telLink() }}" class="flex h-12 w-12 items-center justify-center rounded-button text-action hover:bg-action-subtle" aria-label="تماس">
                            <x-icon name="phone" size="20" />
                        </a>
                        @if($presenter->copyValue())
                            <span data-copy="{{ $presenter->copyValue() }}">
                                <button type="button" class="flex h-12 w-12 items-center justify-center rounded-button text-action hover:bg-action-subtle" aria-label="کپی شماره" x-data="uiCopy" x-on:click="copy">
                                    <x-icon name="copy" size="20" />
                                </button>
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if($customer->isDoNotContact())
                    <x-ui.badge tone="danger" icon="ban">{{ __('customers.badge.dnc') }}</x-ui.badge>
                @endif

                @if($customer->phone_suspect_at !== null)
                    <x-ui.badge tone="warning" icon="circle-alert">{{ __('customers.badge.suspect') }}</x-ui.badge>
                @endif

                @if($customer->isArchived())
                    <x-ui.badge tone="neutral">{{ __('customers.badge.archived') }}</x-ui.badge>
                @endif

                @foreach(($customer->tags ?? []) as $tag)
                    <span class="text-caption text-ink-2">#{{ $tag }}</span>
                @endforeach
            </div>

            @if($customer->phone_suspect_at !== null)
                <x-ui.alert tone="warning" class="mt-3">{{ __('customers.suspect.hint') }}</x-ui.alert>
            @endif
        </div>

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('customers.address.group') }}</h2>

            <dl class="mt-3 space-y-2 text-body">
                @if($customer->province?->name || $customer->city?->name)
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-2">{{ __('customers.filter.city') }}</dt>
                        <dd class="text-ink">{{ trim(($customer->province?->name ?? '').(($customer->province && $customer->city) ? ' · ' : '').($customer->city?->name ?? '')) }}</dd>
                    </div>
                @endif

                @if($customer->address)
                    <div>
                        <dt class="text-ink-2">{{ __('customers.address.label') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-ink">{{ $customer->address }}</dd>
                    </div>
                @endif

                @if($customer->postal_code)
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-2">{{ __('customers.postal.label') }}</dt>
                        <dd class="text-ink" dir="ltr">{{ fa_number($customer->postal_code) }}</dd>
                    </div>
                @endif

                @if($presenter->recipientPhone())
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-2">{{ __('customers.recipient.label') }}</dt>
                        <dd class="text-ink" dir="ltr">{{ $presenter->recipientPhone() }}</dd>
                    </div>
                @endif

                @foreach(['instagram', 'telegram', 'bale', 'eitaa'] as $network)
                    @if($customer->{$network.'_id'})
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-2">{{ __('customers.social.'.$network) }}</dt>
                            <dd class="text-ink" dir="ltr">@{{ $customer->{$network.'_id'} }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('customers.source.label') }}</h2>
            <p class="mt-3 text-body text-ink">{{ $customer->source_label ?? '—' }}</p>
        </div>

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('customers.consent.granted') }}</h2>
            <p class="mt-3 text-body {{ $customer->marketing_consent ? 'text-ink' : 'text-ink-2' }}">
                {{ $customer->marketing_consent ? __('customers.consent.granted') : __('customers.consent.none') }}
                @if($consentSource !== null)
                    <span class="text-small text-ink-2">({{ __('customers.consent.source.'.$consentSource) }})</span>
                @endif
            </p>
        </div>

        @if($customer->note)
            <div class="rounded-card border border-line bg-surface p-4">
                <h2 class="text-small font-medium text-ink-2">{{ __('customers.note.label') }}</h2>
                <p class="mt-3 whitespace-pre-line text-body text-ink">{!! nl2br(e($customer->note)) !!}</p>
            </div>
        @endif

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('customers.detail.purchases') }}</h2>
            <p class="mt-3 text-body text-ink-2">{{ __('customers.detail.purchases_empty') }}</p>
            @if($canCreateInvoice)
                <div class="mt-3">
                    <x-ui.button :href="route('app.invoices.create', ['customer' => $customer->uid])" icon="plus" variant="secondary">
                        {{ __('customers.detail.new_invoice') }}
                    </x-ui.button>
                </div>
            @endif
        </div>

        <div class="rounded-card border border-line bg-surface p-4">
            <h2 class="text-small font-medium text-ink-2">{{ __('customers.timeline.title') }}</h2>

            @if($timeline->isEmpty())
                <p class="mt-3 text-body text-ink-2">{{ __('customers.timeline.empty') }}</p>
            @else
                <ol class="mt-4 space-y-4" data-timeline>
                    @foreach($timeline as $item)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-subtle text-ink-2">
                                <x-icon :name="$item->icon" size="18" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-small text-ink">{{ $item->title }}</p>
                                <p class="mt-0.5 text-caption text-ink-2">{{ jrelative($item->at) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>
@endsection
