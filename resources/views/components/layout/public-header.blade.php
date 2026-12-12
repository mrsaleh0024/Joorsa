@props([
    'name' => null,
    'logo' => null,
    'verified' => false,
    'registered' => false,
])

{{--
    Shop identity header of the public shell (S04 section 4.5): logo
    (when the shop has one), the shop name and the trust marks
    (verified / registered). Purely presentational.
--}}
<header class="flex items-center justify-center gap-3 py-6">
    @if($logo)
        <img src="{{ $logo }}" alt="" class="h-12 w-12 rounded-field object-cover" />
    @endif

    <div class="flex flex-col items-center gap-1">
        <span class="text-title font-bold text-primary">{{ $name }}</span>

        <span class="flex items-center gap-2">
            @if($verified)
                <span class="inline-flex items-center gap-1 rounded-pill border border-success-line bg-success-soft px-2 py-0.5 text-caption font-bold text-success">
                    <x-icon name="badge-check" size="14" />
                    {{ __('ui.layout.shop_verified') }}
                </span>
            @elseif($registered)
                <span class="inline-flex items-center gap-1 rounded-pill border border-neutral-line bg-neutral-soft px-2 py-0.5 text-caption font-bold text-neutral">
                    {{ __('ui.layout.shop_registered') }}
                </span>
            @endif
        </span>
    </div>
</header>
