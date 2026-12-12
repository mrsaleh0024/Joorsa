@php
    /*
     | The customer rows fragment (S09 4.5/6): rendered standalone
     | for the ?fragment=1 "more" fetch and inside the list page.
     | Phones ALWAYS through the presenter; call/copy icons render
     | only for roles with customers.view_phone.
     |
     | The card is a DIV, not an anchor: the call/copy affordances
     | inside would be nested anchors — invalid HTML that browsers
     | split apart, gutting the card body. Instead the name link
     | stretches over the whole card (::after) and the buttons sit
     | on top with their own targets.
     */
    $canPhone = Gate::allows('customers.view_phone');
@endphp

@foreach($customers as $customer)
    @php($presenter = App\Modules\Customers\Presenters\CustomerPresenter::for($customer))

    <div class="group relative rounded-card border border-line bg-surface p-4 transition duration-120 hover:bg-subtle" data-customer-row="{{ $customer->uid }}">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <a
                    href="{{ route('app.customers.show', $customer->uid) }}"
                    class="after:absolute after:inset-0 after:content-['']"
                    aria-label="{{ __('customers.show_row', ['name' => $presenter->name()]) }}"
                >
                    <p class="truncate text-body font-medium text-ink">{{ $presenter->name() }}</p>
                    <p class="mt-1 text-small text-ink-2" dir="ltr">{{ $presenter->phone() }}</p>
                </a>
            </div>

            @if($canPhone && $presenter->telLink())
                <span class="relative z-10 flex shrink-0 items-center gap-1">
                    <a href="{{ $presenter->telLink() }}" class="flex h-12 w-12 items-center justify-center rounded-button text-action hover:bg-action-subtle" aria-label="تماس با {{ $presenter->name() }}">
                        <x-icon name="phone" size="20" />
                    </a>
                    @if($presenter->copyValue())
                        <span data-copy="{{ $presenter->copyValue() }}">
                            <button type="button" class="flex h-12 w-12 items-center justify-center rounded-button text-action hover:bg-action-subtle" aria-label="کپی شماره" x-data="uiCopy" x-on:click="copy">
                                <x-icon name="copy" size="20" />
                            </button>
                        </span>
                    @endif
                </span>
            @endif
        </div>

        <div class="mt-2 flex flex-wrap items-center gap-2">
            @if($customer->city?->name)
                <span class="text-small text-ink-2">{{ $customer->city->name }}</span>
            @endif

            @if($customer->isDoNotContact())
                <x-ui.badge tone="danger" icon="ban">{{ __('customers.badge.dnc') }}</x-ui.badge>
            @endif

            @if($customer->phone_suspect_at !== null)
                <x-ui.badge tone="warning" icon="circle-alert">{{ __('customers.badge.suspect') }}</x-ui.badge>
            @endif

            @if($customer->isArchived())
                <x-ui.badge tone="neutral">{{ __('customers.badge.archived') }}</x-ui.badge>
            @endif

            @foreach(array_slice($customer->tags ?? [], 0, 2) as $tag)
                <span class="text-caption text-ink-2">#{{ $tag }}</span>
            @endforeach
        </div>
    </div>
@endforeach

@if(isset($nextCursor) && $nextCursor !== null && count($customers) > 0)
    <div data-next-cursor="{{ $nextCursor }}" hidden></div>
@endif
