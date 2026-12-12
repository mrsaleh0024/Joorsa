@extends('layouts.base')

@section('title', __('ui.styleguide.title').' — '.__('ui.styleguide.layouts'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">

        <h1 class="text-heading font-bold text-primary">پوسته‌های صفحه</h1>
        <p class="mt-2 text-body text-ink-2">هر پوسته با محتوای واقعی و ناوبری کامل؛ در ۳۶۰، ۳۹۰، ۷۶۸ و ۱۲۸۰ بررسی کنید.</p>

        <ul class="mt-6 space-y-3 text-body">
            <li>
                <a href="{{ route('app.today') }}" class="font-medium text-action underline underline-offset-4">app — امروز (با action bar)</a>
                <p class="text-small text-ink-2">پوستهٔ اپ: top bar + tab bar موبایل + sidebar دسکتاپ + نوار اقدام چسبان.</p>
            </li>
            <li>
                <a href="{{ route('app.invoices.index') }}" class="font-medium text-action underline underline-offset-4">app — فاکتورها (بدون action bar)</a>
            </li>
            <li>
                <a href="{{ route('app.today', ['role' => 'limited']) }}" class="font-medium text-action underline underline-offset-4">app — نقش محدود (با Gate شبیه‌سازی‌شده)</a>
                <p class="text-small text-ink-2">آیتم‌های بدون مجوز حذف می‌شوند و چیدمان tab bar بهم نمی‌ریزد.</p>
            </li>
            <li>
                <a href="{{ route('public.ui.layouts.auth') }}" class="font-medium text-action underline underline-offset-4">auth — ورود</a>
            </li>
            <li>
                <a href="{{ route('public.ui.layouts.public') }}" class="font-medium text-action underline underline-offset-4">public — فاکتور عمومی</a>
            </li>
            <li>
                <a href="{{ route('public.ui.layouts.admin') }}" class="font-medium text-action underline underline-offset-4">admin — پنل مدیریت</a>
            </li>
        </ul>

    </div>
@endsection
