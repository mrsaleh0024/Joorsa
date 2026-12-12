@extends('layouts.base')

@section('title', __('ui.styleguide.title').' — '.__('ui.styleguide.uploader'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">

        <h1 class="text-heading font-bold text-primary">آپلودر عکس</h1>
        <p class="mt-2 text-body text-ink-2">پردازش کامل سمت کلاینت (کوچک‌سازی، EXIF، JPEG)؛ سرور بازم بررسی می‌کند. فقط local.</p>

        <div class="mt-8 rounded-card border border-line bg-surface p-4">
            <x-ui.form ajax action="/_ui/fake/upload" :warn-unsaved="false">
                <x-ui.field label="عکس فاکتور" hint="حداکثر ۶ مگابایت بعد از فشرده‌سازی؛ عکس ۴۰۰۰×۳۰۰۰ خودش به ≤۱۶۰۰ پیکسل کوچک می‌شود.">
                    <x-ui.uploader name="photo" />
                </x-ui.field>

                <x-ui.field label="نام فاکتور">
                    <x-ui.input name="invoice_name" data-rules="required|min:3" placeholder="مثلاً فاکتور دیوار" />
                </x-ui.field>

                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit">ارسال</x-ui.button>
                </div>
            </x-ui.form>
        </div>

        <div class="mt-8 space-y-4 rounded-card border border-line bg-surface p-4">
            <p class="text-small font-medium text-ink">حالت فشرده (فقط آیکون، با label):</p>
            <x-ui.uploader name="photo_compact" compact />
        </div>

        <div class="mt-8 rounded-card border border-line bg-surface p-4">
            <p class="text-small font-medium text-ink">آزمون‌های دستی:</p>
            <ul class="mt-3 list-inside list-disc space-y-2 text-small text-ink-2">
                <li>فایلی با پسوند .jpg ولی محتوای غیرعکس ⇒ خطای نوع (بررسی بایت‌های ابتدایی، نه پسوند).</li>
                <li>عکس شفاف PNG ⇒ زمینه سفید.</li>
                <li>عکس با چرخش EXIF ⇒ جهت اصلاح می‌شود.</li>
                <li>قطع اینترنت هنگام ارسال ⇒ خطای شبکه + «تلاش مجدد» (فرم دوباره ارسال می‌شود و عکس می‌ماند).</li>
            </ul>
        </div>

    </div>
@endsection
