@php
    /*
     | Auth shell (S04 section 4.5): horizontal logo, one centered
     | column ≤ 400px, no navigation. Sections:
     |   title       — document title
     |   heading     — the h1
     |   subheading  — one supporting line (optional)
     |   auth_body   — the form
     |   footer      — links below the form (optional)
     */
@endphp

@extends('layouts.base')

@section('content')
    <div class="mx-auto flex min-h-dvh w-full max-w-[25rem] flex-col justify-center px-4 py-10">
        <div class="flex justify-center pb-8">
            <x-brand.logo variant="horizontal" />
        </div>

        <div class="text-center">
            <h1 class="text-heading font-bold text-primary">@yield('heading')</h1>

            @hasSection('subheading')
                <p class="mt-2 text-body text-ink-2">@yield('subheading')</p>
            @endif
        </div>

        <div class="mt-8">
            @yield('auth_body')
        </div>

        @hasSection('footer')
            <div class="mt-8 space-y-3 text-center text-body">
                @yield('footer')
            </div>
        @endif
    </div>
@endsection
