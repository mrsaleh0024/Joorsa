@extends('layouts.base')

@section('title', __('ui.styleguide.title'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="text-heading font-bold text-primary">{{ __('ui.styleguide.title') }}</h1>
        <p class="mt-2 text-body text-ink-2">فقط در محیط local؛ S03 و S04 صفحه‌های خودشان را اضافه می‌کنند.</p>

        <ul class="mt-6 space-y-2 text-body">
            <li>
                <a href="{{ route('public.ui.forms') }}" class="font-medium text-action underline underline-offset-4">فرم‌ها و کامپوننت‌های ورودی (S02)</a>
            </li>
            <li>
                <a href="{{ route('public.ui.feedback') }}" class="font-medium text-action underline underline-offset-4">{{ __('ui.styleguide.feedback') }} (S03)</a>
            </li>
        </ul>
    </div>
@endsection
