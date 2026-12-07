@extends('layouts.base')

@section('title', __('ui.styleguide.title').' — '.__('ui.styleguide.forms'))

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-10">

        <h1 class="text-heading font-bold text-primary">فرم‌ها و کامپوننت‌های ورودی</h1>
        <p class="mt-2 text-body text-ink-2">همه کامپوننت‌های S02 در همه حالت‌ها؛ فقط در محیط local.</p>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">دکمه‌ها</h2>

        <div class="mt-4 space-y-4 rounded-card border border-line bg-surface p-4">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button>ذخیره</x-ui.button>
                <x-ui.button variant="secondary">انصراف</x-ui.button>
                <x-ui.button variant="ghost">بیشتر</x-ui.button>
                <x-ui.button variant="danger">حذف</x-ui.button>
                <x-ui.button disabled>غیرفعال</x-ui.button>
                <x-ui.button loading>در حال ارسال</x-ui.button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button icon="send">ارسال برای مشتری</x-ui.button>
                <x-ui.button variant="secondary" iconEnd="chevron-down">گزینه‌ها</x-ui.button>
                <x-ui.button href="#" variant="ghost">لینک دکمه‌شکل</x-ui.button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.icon-button icon="pencil" :label="__('ui.action.edit')" />
                <x-ui.icon-button icon="trash-2" :label="__('ui.action.delete')" variant="danger" />
                <x-ui.icon-button icon="search" :label="__('ui.action.search')" variant="secondary" />
                <x-ui.icon-button icon="plus" :label="__('ui.action.add')" variant="primary" />
            </div>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">فیلدهای متنی</h2>

        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4">
            <x-ui.field label="اسمتون چیه؟" hint="همونی که همکارهاتون صداتون می‌کنن" required>
                <x-ui.input name="sg_name" placeholder="مثلاً نیلوفر" data-rules="required|min:3|max:50" autocomplete="name" />
            </x-ui.field>

            <x-ui.field label="با خطا" hint="حالت خطای ایستا" error="این فیلد نباید خالی باشه.">
                <x-ui.input name="sg_error" value="" />
            </x-ui.field>

            <x-ui.field label="غیرفعال">
                <x-ui.input name="sg_disabled" value="غیرقابل ویرایش" disabled />
            </x-ui.field>

            <x-ui.field label="شناسه (لاتین و بدون تصحیح املای مرورگر)">
                <x-ui.input name="sg_identifier" identifier placeholder="username" dir="ltr" autocomplete="off" />
            </x-ui.field>

            <x-ui.field label="یه رمز که فقط خودتون بدونید" hint="حداقل ۸ کاراکتر" required>
                <x-ui.password-input name="sg_password" autocomplete="new-password" data-rules="required|min:8" />
            </x-ui.field>

            <x-ui.field label="یادداشت" hint="کادر خودکار بزرگ می‌شود" required>
                <x-ui.textarea name="sg_note" maxlength="200" max-rows="5" data-rules="required" placeholder="یادداشت سفارش…" />
            </x-ui.field>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">شماره و مبلغ</h2>

        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4">
            <x-ui.field label="شمارهٔ موبایلتون" hint="با ۰۹ شروع می‌شه؛ فرمتش خودش درست می‌شه" required>
                <x-ui.phone-input name="sg_phone" data-rules="required|phone" placeholder="۰۹۱۲ ۳۴۵ ۶۷۸۹" />
            </x-ui.field>

            <x-ui.field label="کد پستی ۱۰ رقمی" hint="برای ارسال با پست لازمه">
                <x-ui.phone-input name="sg_postal_code" data-rules="postal_code" placeholder="۱۲۳۴۵۶۷۸۹۰" autocomplete="postal-code" />
            </x-ui.field>

            <x-ui.field label="مبلغ فاکتور" hint="جداکننده هزارگان خودش گذاشته می‌شه" required>
                <x-ui.money-input name="sg_amount" data-rules="required|integer|gt:0" placeholder="۱۲۰۰۰۰۰" />
            </x-ui.field>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">انتخاب‌ها</h2>

        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4">
            <div>
                <p class="mb-1.5 text-small font-medium text-ink">چک‌باکس</p>
                <x-ui.checkbox name="sg_consent" checked>می‌خوام از خبر تخفیف‌ها باخبر بشم</x-ui.checkbox>
                <x-ui.checkbox name="sg_consent2" disabled>گزینه غیرفعال</x-ui.checkbox>
            </div>

            <div>
                <p class="mb-1.5 text-small font-medium text-ink">رادیو</p>
                <x-ui.radio name="sg_type" value="invoice" checked>فاکتور</x-ui.radio>
                <x-ui.radio name="sg_type" value="offer">پیشنهاد ویژه</x-ui.radio>
            </div>

            <div>
                <p class="mb-1.5 text-small font-medium text-ink">سوییچ</p>
                <x-ui.switch name="sg_switch" checked>پیگیری خودکار فرصت‌ها</x-ui.switch>
            </div>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">هشدارها</h2>

        <div class="mt-4 space-y-4">
            <x-ui.alert tone="success" title="پرداخت تأیید شد">مبلغ به موجودی فروش اضافه شد.</x-ui.alert>
            <x-ui.alert tone="warning" title="مهلت رو به اتمامه">این پیشنهاد ویژه تا ۲۴ ساعت دیگه اعتبار داره.</x-ui.alert>
            <x-ui.alert tone="danger" title="پرداخت تأیید نشد">عکس رسید واضح نیست؛ یه بار دیگه بفرستید.</x-ui.alert>
            <x-ui.alert tone="info" title="لینک کپی شد">لینک فاکتور برای اشتراک‌گذاری آماده‌ست.</x-ui.alert>
            <x-ui.alert tone="neutral">این سفارش هنوز ارسال نشده.</x-ui.alert>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">فرم نمونه — چهار فیلد خراب</h2>
        <p class="mt-2 text-body text-ink-2">دکمه را بزنید: اسکرول به اولین فیلد خراب، فوکوس، هایلایت ۱.۵ ثانیه‌ای و خلاصه خطا.</p>

        <div class="mt-4 rounded-card border border-line bg-surface p-4">
            <x-ui.form action="{{ route('public.ui.forms.submit') }}">

                <x-ui.field label="اسم مشتری" required>
                    <x-ui.input name="demo_name" data-rules="required|min:3" />
                </x-ui.field>

                <x-ui.field label="شمارهٔ موبایلتون" required>
                    <x-ui.phone-input name="demo_phone" data-rules="required|phone" />
                </x-ui.field>

                <x-ui.field label="کد پستی ۱۰ رقمی">
                    <x-ui.phone-input name="demo_postal_code" data-rules="postal_code" />
                </x-ui.field>

                <x-ui.field label="مبلغ سفارش" required>
                    <x-ui.money-input name="demo_amount" data-rules="required|integer|gt:0" />
                </x-ui.field>

                <x-ui.field label="آدرس کامل" hint="تا بسته‌تون یک‌راست بیاد دم در" required>
                    <x-ui.textarea name="demo_address" max-rows="4" data-rules="required" />
                </x-ui.field>

                <x-ui.button type="submit" icon="send">ثبت اطلاعات</x-ui.button>
            </x-ui.form>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        <h2 class="mt-12 text-title font-bold text-primary">فرم AJAX و خطاهای شبکه</h2>
        <p class="mt-2 text-body text-ink-2">هر دکمه یک سناریوی واقعی را از سمت سرور اجرا می‌کند.</p>

        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4" x-data="uiSandbox">

            <x-ui.form ajax action="{{ route('public.ui.simulate', '422') }}" scroll-offset="72">
                <x-ui.field label="شمارهٔ موبایلتون" required>
                    <x-ui.phone-input name="demo_phone" data-rules="required|phone" />
                </x-ui.field>

                <x-ui.field label="کد پستی ۱۰ رقمی">
                    <x-ui.phone-input name="demo_postal_code" data-rules="postal_code" />
                </x-ui.field>

                <x-ui.button type="submit">ارسال (پاسخ 422)</x-ui.button>
            </x-ui.form>

            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="secondary" data-sim="419" x-on:click="simulate" x-bind:data-loading="busy" x-bind:disabled="busy">419 نشست منقضی</x-ui.button>
                <x-ui.button variant="secondary" data-sim="429" x-on:click="simulate" x-bind:data-loading="busy" x-bind:disabled="busy">429 محدودیت تعداد</x-ui.button>
                <x-ui.button variant="secondary" data-sim="500" x-on:click="simulate" x-bind:data-loading="busy" x-bind:disabled="busy">500 خطای سرور</x-ui.button>
                <x-ui.button variant="secondary" data-sim="slow" x-on:click="simulate" x-bind:data-loading="busy" x-bind:disabled="busy">Timeout (20s)</x-ui.button>
                <x-ui.button variant="secondary" data-sim="offline" x-on:click="simulate" x-bind:data-loading="busy" x-bind:disabled="busy">قطع اینترنت</x-ui.button>
            </div>

            <div x-show="filled" x-cloak class="rounded-card border border-line bg-subtle p-4 text-small" aria-live="polite">
                <p><span class="font-bold text-ink">kind:</span> <span x-text="result.kind" dir="ltr"></span></p>
                <p><span class="font-bold text-ink">status:</span> <span x-text="result.status" dir="ltr"></span></p>
                <p><span class="font-bold text-ink">code:</span> <span x-text="result.code !== null ? result.code : '—'" dir="ltr"></span></p>
                <p><span class="font-bold text-ink">retryAfter:</span> <span x-text="result.retryAfter !== null ? result.retryAfter : '—'" dir="ltr"></span></p>
                <p class="mt-1"><span class="font-bold text-ink">message:</span> <span x-text="result.message"></span></p>
            </div>
        </div>

        <p class="mt-12 text-caption text-ink-2">S02 — سیستم طراحی A: پایه و فرم‌ها</p>
    </div>
@endsection
