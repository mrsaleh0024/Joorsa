@extends('layouts.base')

@section('title', __('ui.styleguide.title').' — '.__('ui.styleguide.errors'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">

        <h1 class="text-heading font-bold text-primary">صفحه‌های خطا</h1>
        <p class="mt-2 text-body text-ink-2">هر صفحه با دادهٔ نمونه؛ نسخهٔ واقعی با قطع DB و Redis هم رندر می‌شود (بدون وابستگی به نشست).</p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            @foreach([403, 404, 419, 429, 500, 503] as $code)
                <a href="{{ route('public.ui.errors', ['code' => $code]) }}" class="rounded-card border border-line bg-surface p-4 text-body font-medium text-action hover:bg-subtle">
                    خطای {{ $code }}
                    <span class="mt-1 block text-small font-normal text-ink-2">{{ __("errors.pages.{$code}.title") }}</span>
                </a>
            @endforeach
        </div>

        <p class="mt-8 text-body">
            <a href="{{ route('public.offline') }}" class="font-medium text-action underline underline-offset-4">صفحهٔ آفلاین (بدون نشست، کش عمومی)</a>
        </p>

    </div>
@endsection
