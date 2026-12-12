@php
    /*
     | Public shell (S04 section 4.5): single centered column ≤ 480px
     | for shop-facing pages (public invoice links, S13). Sections:
     |   title        — document title
     |   shop_header  — the <x-layout.public-header …/> of the shop
     |   public_body  — page content
     */
@endphp

@extends('layouts.base')

@section('robots', 'index, follow')

@section('content')
    <div class="mx-auto flex min-h-dvh w-full max-w-[30rem] flex-col px-4">
        @yield('shop_header')

        <div class="flex-1 py-4">
            @yield('public_body')
        </div>

        <x-layout.public-footer />
    </div>
@endsection
