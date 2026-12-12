@extends('layouts.app')

@section('title', $title)

@section('app_body')
    <div class="space-y-4 py-6">
        <p class="text-body text-ink">{{ $body }}</p>

        {{-- Long sample content: exercise scrolling, the sticky action
             bar and the tab bar overlap at every breakpoint. --}}
        @foreach(range(1, 12) as $block)
            <div class="rounded-card border border-line bg-surface p-4">
                <p class="text-small font-bold text-primary">بخش نمونه {{ $block }}</p>
                <p class="mt-2 text-small text-ink-2">این متن فقط برای پرکردن صفحه است؛ پوسته را در ۳۶۰، ۳۹۰، ۷۶۸ و ۱۲۸۰ پیکسل بررسی کنید.</p>
            </div>
        @endforeach
    </div>
@endsection

@if($actionBar)
    @section('action_bar')
        <x-ui.button icon="plus">{{ __('ui.nav.new_invoice') }}</x-ui.button>
    @endsection
@endif
