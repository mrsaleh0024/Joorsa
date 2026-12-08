@props([
    'illustration' => 'inbox',
    'title' => null,
    'body' => null,
])

@php
    /*
     | Empty state (S03 3.4, docs/01 section 6): a minimal monochrome
     | illustration, one inviting sentence and one action. Never a
     | blank page; texts always come from lang/fa (docs/02).
     |
     | The skeleton itself is aria-hidden; the container of the loading
     | area should carry aria-busy="true".
     */

    $allowed = ['invoice', 'users', 'box', 'search', 'inbox', 'alert'];

    if (! in_array($illustration, $allowed, true)) {
        throw new InvalidArgumentException("ui.empty-state: unknown illustration [{$illustration}].");
    }
@endphp

<div class="flex flex-col items-center px-6 py-10 text-center">
    <div class="inline-block w-20 text-ink-2" aria-hidden="true">
        @include('components.ui.illustrations.'.$illustration)
    </div>

    @if($title)
        <h2 class="mt-4 text-title font-bold text-primary">{{ $title }}</h2>
    @endif

    @if($body)
        <p class="mt-2 max-w-[36ch] text-body text-ink-2">{{ $body }}</p>
    @endif

    @isset($action)
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            {{ $action }}
        </div>
    @endisset
</div>
