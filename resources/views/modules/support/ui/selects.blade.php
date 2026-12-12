@extends('layouts.base')

@section('title', __('ui.styleguide.title').' — '.__('ui.styleguide.selects'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">

        <h1 class="text-heading font-bold text-primary">انتخابگرها</h1>
        <p class="mt-2 text-body text-ink-2">همه حالت‌های ui.select؛ موبایل sheet و دسکتاپ popover؛ فقط در محیط local.</p>

        {{-- 20-option searchable local select --}}
        <h2 class="mt-12 text-title font-bold text-primary">جستجوپذیر (۲۰ گزینه)</h2>
        <div class="mt-4 rounded-card border border-line bg-surface p-4">
            <x-ui.field label="دستهٔ محصول" hint="با ۲۰ گزینه؛ جستجو خودکار فعال است. ی/ي و ک/ك و ارقام فارسی/لاتین معادل‌اند.">
                <x-ui.select
                    name="sg_select_category"
                    searchable="auto"
                    clearable
                    :options="collect(range(1, 20))->map(fn ($i) => ['value' => (string) $i, 'label' => 'دستهٔ شمارهٔ '.mb_str_pad((string) $i, 2, '۰', STR_PAD_LEFT)])->all()"
                />
            </x-ui.field>
        </div>

        {{-- 5..8 options, no search --}}
        <h2 class="mt-12 text-title font-bold text-primary">بدون جستجو (۶ گزینه)</h2>
        <div class="mt-4 rounded-card border border-line bg-surface p-4">
            <x-ui.field label="واحد ارسال">
                <x-ui.select
                    name="sg_select_unit"
                    :options="[
                        ['value' => 'post', 'label' => 'پست پیشتاز'],
                        ['value' => 'express', 'label' => 'پیک موتوری'],
                        ['value' => 'tipax', 'label' => 'تیپاکس', 'hint' => '۲ تا ۳ روز'],
                        ['value' => 'self', 'label' => 'تحویل حضوری'],
                        ['value' => 'cargo', 'label' => 'باربری'],
                        ['value' => 'international', 'label' => 'ارسال خارج', 'disabled' => true],
                    ]"
                />
            </x-ui.field>
        </div>

        {{-- Province -> city from the fake endpoints --}}
        <h2 class="mt-12 text-title font-bold text-primary">استان ← شهر (وابسته، ریموت)</h2>
        <div class="mt-4 rounded-card border border-line bg-surface p-4">
            <div class="space-y-6">
                <x-ui.field label="استان">
                    <x-ui.select
                        name="province"
                        source="/_ui/fake/provinces"
                        param="parent"
                        clearable
                    />
                </x-ui.field>

                <x-ui.field label="شهر" hint="تا استان را انتخاب نکنید غیرفعال است؛ تغییر استان شهر را پاک می‌کند.">
                    <x-ui.select
                        name="city"
                        source="/_ui/fake/cities"
                        param="province"
                        dependsOn="#province-select"
                        clearable
                    />
                </x-ui.field>
            </div>

        {{-- Real geo picker (S06): live /geo endpoints, server-rendered provinces --}}
        <h2 class="mt-12 text-title font-bold text-primary">استان ← شهر (واقعی، جئو)</h2>
        <div class="mt-4 rounded-card border border-line bg-surface p-4">
            <div class="space-y-6">
                <x-geo.province-city province-name="geo_province" city-name="geo_city" />

                <x-geo.province-city
                    province-name="geo_province_edit"
                    city-name="geo_city_edit"
                    province-value="3"
                    city-value="5"
                />

                <p class="text-caption text-ink-2">
                    نمونهٔ اول با endpoint واقعی <code>/geo/cities</code> کار می‌کند؛ نمونهٔ دوم حالت ویرایش است و
                    برچسب شهر بلافاصله از دیتابیس روی دکمه می‌نشیند.
                </p>
            </div>
        </div>

            <p class="mt-4 text-caption text-ink-2">با slow=1 اسکلت و با fail=1 پیام خطا + «تلاش دوباره» می‌بینید و مقدار قبلی از بین نمی‌رود:</p>
            <div class="mt-2">
                <x-ui.field label="شهر (کند)">
                    <x-ui.select name="city_slow" source="/_ui/fake/cities?slow=1" param="province" dependsOn="#province-select" />
                </x-ui.field>
                <x-ui.field label="شهر (خراب)">
                    <x-ui.select name="city_fail" source="/_ui/fake/cities?fail=1" param="province" dependsOn="#province-select" />
                </x-ui.field>
            </div>
        </div>

        {{-- Calendar --}}
        <h2 class="mt-12 text-title font-bold text-primary">تقویم شمسی</h2>
        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4">
            <x-ui.field label="تاریخ سررسید" hint="مقدار مخفی همیشه میلادی YYYY-MM-DD است؛ میانبرها بلافاصله انتخاب و می‌بندند.">
                <x-ui.calendar name="sg_due_at" shortcuts="today,tomorrow,plus7" clearable />
            </x-ui.field>

            <x-ui.field label="با مقدار اولیه (۱۴۰۵/۰۹/۱۶)">
                <x-ui.calendar name="sg_initial_date" value="2026-12-07" />
            </x-ui.field>

            <x-ui.field label="با بازهٔ مجاز" hint="خارج از بازه غیرقابل‌انتخاب است؛ شروع روی ماه معتبر.">
                <x-ui.calendar name="sg_ranged" min="2026-12-01" max="2027-01-31" shortcuts="today" />
            </x-ui.field>
        </div>

    </div>
@endsection
