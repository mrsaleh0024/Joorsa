@props([
    'icon' => null,
    'label' => null,
    'variant' => 'ghost',
])

@php
    if ($label === null || $label === '') {
        throw new InvalidArgumentException('ui.icon-button requires a Persian label for aria-label and the tooltip (N6).');
    }

    $base = 'inline-flex h-12 w-12 items-center justify-center rounded-button'
        .' transition duration-120 ease-out active:scale-[.98]'
        .' disabled:pointer-events-none disabled:active:scale-100';

    $variants = [
        'ghost' => 'text-action hover:bg-action-subtle active:text-action-pressed disabled:text-ink-disabled',
        'secondary' => 'border border-field bg-surface text-ink hover:bg-subtle'
            .' active:bg-action-subtle active:text-action'
            .' disabled:border-line disabled:text-ink-disabled',
        'danger' => 'text-danger hover:bg-danger-soft active:bg-danger-soft disabled:text-ink-disabled',
        'primary' => 'bg-action text-on-dark hover:bg-action-hover active:bg-action-pressed'
            .' disabled:bg-subtle disabled:text-ink-disabled',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['ghost']);
@endphp

<button
    type="button"
    class="{{ $classes }}"
    aria-label="{{ $label }}"
    data-tooltip="{{ $label }}"
    {{ $attributes }}
>
    <x-icon :name="$icon" size="20" />
</button>
