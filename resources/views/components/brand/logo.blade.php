@props([
    'variant' => 'horizontal',
    'height' => 40,
])

@php
    $logo = \App\Modules\Support\Services\BrandAssets::logo($variant, (int) $height);
@endphp

<img
    src="{{ $logo['src'] }}"
    srcset="{{ $logo['srcset'] }}"
    sizes="{{ $logo['width'] }}px"
    width="{{ $logo['width'] }}"
    height="{{ $logo['height'] }}"
    alt="جورسا"
    decoding="async"
    {{ $attributes }}
/>
