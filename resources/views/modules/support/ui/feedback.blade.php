@extends('layouts.base')

@section('title', __('ui.styleguide.title').' — '.__('ui.styleguide.feedback'))

@section('content')
    {{-- S03 hosts: production layouts get these from S04; the style guide mounts them itself --}}
    <x-ui.confirm-host />
    <x-ui.toast-host />

    <div class="mx-auto max-w-3xl px-4 py-10" x-data="uiDemo">

        <h1 class="text-heading font-bold text-primary">{{ __('ui.styleguide.feedback') }}</h1>
        <p class="mt-2 text-body text-ink-2">همه کامپوننت‌های لایه بازخورد S03؛ فقط در محیط local. روی ۳۶۰ و ۱۲۸۰ امتحان کنید.</p>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">Dialog و Bottom Sheet</h2>
        <p class="mt-2 text-body text-ink-2">با Esc، کلیک بیرون و دکمه بستن؛ در موبایل sheet و از ۷۶۸ به بالا modal.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-card border border-line bg-surface p-4">
            <x-ui.button command="show-modal" commandfor="sg-dialog-auto">باز کردن (auto)</x-ui.button>
            <x-ui.button variant="secondary" command="show-modal" commandfor="sg-dialog-sheet">همیشه sheet</x-ui.button>
            <x-ui.button variant="secondary" command="show-modal" commandfor="sg-dialog-modal">همیشه modal</x-ui.button>
            <x-ui.button variant="secondary" command="show-modal" commandfor="sg-dialog-dirty">فرم تغییر‌کرده</x-ui.button>
        </div>

        <x-ui.dialog id="sg-dialog-auto" title="دعوت همکار به تیم">
            <p class="text-body text-ink-2">یک لینک یک‌بارمصرف برای همکارتون می‌فرستیم؛ با زدنش عضو تیم می‌شه.</p>

            <x-slot:footer>
                <x-ui.button variant="secondary" command="close" commandfor="sg-dialog-auto">{{ __('ui.action.cancel') }}</x-ui.button>
                <x-ui.button icon="send">{{ __('ui.action.send') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>

        <x-ui.dialog id="sg-dialog-sheet" title="انتخاب دسته مشتری" variant="sheet">
            <p class="text-body text-ink-2">این variant در همه اندازه‌ها به‌صورت sheet پایین صفحه باز می‌شه.</p>

            <x-slot:footer>
                <x-ui.button command="close" commandfor="sg-dialog-sheet">{{ __('ui.action.confirm') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>

        <x-ui.dialog id="sg-dialog-modal" title="لینک فاکتور" variant="modal" :size="420">
            <p class="text-body text-ink-2">لینک عمومی این فاکتور برای مشتری:</p>
            <div class="mt-3 flex items-center justify-between gap-2 rounded-field border border-field bg-surface px-4 py-3">
                <code class="truncate text-small text-ink" dir="ltr">jorsa.ir/i/8fKq2mXw1bZa</code>
                <x-ui.copy-button value="https://jorsa.ir/i/8fKq2mXw1bZa" />
            </div>
        </x-ui.dialog>

        {{-- Dirty form: closedby=none + cancel guard via uiDialogGuard --}}
        <x-ui.dialog id="sg-dialog-dirty" title="یادداشت مشتری" variant="auto" :dismissible="false" x-data="uiDialogGuard">
            <form method="dialog">
                <x-ui.field label="یادداشت" hint="با Esc یا دکمه بستن امتحان کنید">
                    <x-ui.textarea name="sg_dialog_note" placeholder="مثلاً: دنبال رنگ آبی بود…" />
                </x-ui.field>
            </form>

            <x-slot:footer>
                <x-ui.button variant="secondary" command="close" commandfor="sg-dialog-dirty">{{ __('ui.action.close') }}</x-ui.button>
                <x-ui.button>ذخیره یادداشت</x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">تأیید (confirm)</h2>
        <p class="mt-2 text-body text-ink-2">با Promise؛ تأیید، انصراف، Esc و کلیک بیرون همه مسیرها را درست برمی‌گردانند.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-card border border-line bg-surface p-4">
            <x-ui.button variant="danger" icon="trash-2" x-on:click="confirmDanger">حذف فاکتور (مخرب)</x-ui.button>
            <x-ui.button icon="send" x-on:click="confirmPrimary">ارسال برای مشتری</x-ui.button>
        </div>

        <h3 class="mt-6 text-title-sm font-bold text-primary">اعلانی روی فرم</h3>
        <p class="mt-2 text-body text-ink-2">submit قطع می‌شه؛ فقط بعد از تأیید ادامه می‌ده و پاسخ سرور به‌صورت flash toast برمی‌گرده.</p>

        <form
            method="POST"
            action="{{ route('public.ui.feedback.submit') }}"
            class="mt-4 rounded-card border border-line bg-surface p-4"
            data-confirm-title="{{ __('ui.confirm.send_title') }}"
            data-confirm-body="{{ __('ui.confirm.send_body') }}"
            data-confirm-label="{{ __('ui.action.send') }}"
            data-confirm-tone="primary"
        >
            @csrf
            <p class="text-body text-ink">فرم نمونه با تأیید اعلانی و flash سمت سرور.</p>
            <div class="mt-4">
                <x-ui.button type="submit" icon="send">{{ __('ui.action.send') }}</x-ui.button>
            </div>
        </form>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">منو</h2>
        <p class="mt-2 text-body text-ink-2">با ← ↑↓ → و Esc؛ در لبه صفحه جابه‌جا نمی‌شه. منوی شلوغ در موبایل sheet می‌شه.</p>

        <div class="mt-4 flex flex-wrap items-center gap-6 rounded-card border border-line bg-surface p-4">
            <div class="flex flex-col items-center gap-2">
                <x-ui.menu id="sg-menu">
                    <x-ui.menu-item icon="pencil-line">{{ __('ui.action.edit') }}</x-ui.menu-item>
                    <x-ui.menu-item icon="copy">{{ __('ui.action.copy') }}</x-ui.menu-item>
                    <x-ui.menu-item icon="link">کپی لینک</x-ui.menu-item>
                    <x-ui.menu-separator />
                    <x-ui.menu-item icon="trash-2" danger>{{ __('ui.action.delete') }}</x-ui.menu-item>
                </x-ui.menu>
                <span class="text-caption text-ink-2">۴ آیتم</span>
            </div>

            <div class="flex flex-col items-center gap-2">
                <x-ui.menu id="sg-menu-crowded" icon="sliders-horizontal" label="فیلترها">
                    <x-ui.menu-item icon="house">امروز</x-ui.menu-item>
                    <x-ui.menu-item icon="receipt-text">فاکتورها</x-ui.menu-item>
                    <x-ui.menu-item icon="users">مشتری‌ها</x-ui.menu-item>
                    <x-ui.menu-item icon="package">محصولات</x-ui.menu-item>
                    <x-ui.menu-item icon="message-circle">استعلام‌ها</x-ui.menu-item>
                    <x-ui.menu-item icon="tag">دسته‌ها</x-ui.menu-item>
                    <x-ui.menu-item icon="users">تیم</x-ui.menu-item>
                    <x-ui.menu-item icon="sliders-horizontal">تنظیمات</x-ui.menu-item>
                </x-ui.menu>
                <span class="text-caption text-ink-2">۸ آیتم (موبایل: sheet)</span>
            </div>
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">Tooltip</h2>
        <p class="mt-2 text-body text-ink-2">فقط با موس/کیبورد (pointer: fine) بعد از ۴۰۰ms؛ در لمسی هرگز.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-card border border-line bg-surface p-4">
            <x-ui.icon-button icon="pencil" :label="__('ui.action.edit')" />
            <x-ui.icon-button icon="copy" :label="__('ui.action.copy')" variant="secondary" />
            <x-ui.icon-button icon="share-2" label="اشتراک‌گذاری لینک" variant="secondary" />
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">Toast</h2>
        <p class="mt-2 text-body text-ink-2">حداکثر ۳ تا هم‌زمان؛ danger تا بسته‌شدن دستی می‌مونه؛ تایمر با hover/focus می‌ایسته.</p>

        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-card border border-line bg-surface p-4">
            <x-ui.button variant="secondary" x-on:click="toastSuccess">success</x-ui.button>
            <x-ui.button variant="secondary" x-on:click="toastInfo">info</x-ui.button>
            <x-ui.button variant="secondary" x-on:click="toastWarning">warning</x-ui.button>
            <x-ui.button variant="secondary" x-on:click="toastDanger">danger</x-ui.button>
            <x-ui.button x-on:click="toastUndo">با «{{ __('ui.toast.undo') }}»</x-ui.button>
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">بج وضعیت</h2>

        <div class="mt-4 space-y-4 rounded-card border border-line bg-surface p-4">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.badge tone="neutral" icon="pencil-line">پیش‌نویس</x-ui.badge>
                <x-ui.badge tone="info" icon="send">ارسال‌شده</x-ui.badge>
                <x-ui.badge tone="warning" icon="clock">منتظر پرداخت</x-ui.badge>
                <x-ui.badge tone="warning" icon="hourglass">بررسی پرداخت</x-ui.badge>
                <x-ui.badge tone="success" icon="circle-check">پرداخت‌شده</x-ui.badge>
                <x-ui.badge tone="info" icon="truck">ارسال شد</x-ui.badge>
                <x-ui.badge tone="success" icon="package-check">تحویل شد</x-ui.badge>
                <x-ui.badge tone="neutral" icon="ban">لغوشده</x-ui.badge>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.badge tone="neutral">برچسب ساده</x-ui.badge>
                <x-ui.badge tone="action">اقدام</x-ui.badge>
                <x-ui.badge tone="growth" icon="trending-up">۳٬۲۰۰٬۰۰۰ تومان</x-ui.badge>
            </div>
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">چیپ‌ها</h2>

        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4">
            <div>
                <p class="mb-1.5 text-small font-medium text-ink">گروه چندانتخابی (با ورودی hidden برای فرم)</p>
                <x-ui.chip-group name="sg_filters" :values="['open']">
                    <x-ui.chip value="all">همه</x-ui.chip>
                    <x-ui.chip value="open">فاکتور ناتمام</x-ui.chip>
                    <x-ui.chip value="repurchase">خرید مجدد</x-ui.chip>
                    <x-ui.chip value="abandoned">سبد رهاشده</x-ui.chip>
                    <x-ui.chip value="expiring">نزدیک انقضا</x-ui.chip>
                    <x-ui.chip value="delivered">تحویل‌شده</x-ui.chip>
                </x-ui.chip-group>
            </div>

            <div>
                <p class="mb-1.5 text-small font-medium text-ink">گروه تک‌انتخابی</p>
                <x-ui.chip-group name="sg_status" mode="single">
                    <x-ui.chip value="all">همه</x-ui.chip>
                    <x-ui.chip value="paid">پرداخت‌شده</x-ui.chip>
                    <x-ui.chip value="cancelled">لغوشده</x-ui.chip>
                </x-ui.chip-group>
            </div>

            <div>
                <p class="mb-1.5 text-small font-medium text-ink">چیپ‌های چک‌باکسی (معنایی، بدون JS)</p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.chip name="sg_tags[]" value="vip">مشتری ویژه</x-ui.chip>
                    <x-ui.chip name="sg_tags[]" value="wholesale" checked>عمده‌فروش</x-ui.chip>
                    <x-ui.chip name="sg_tags[]" value="new">تازه‌وارد</x-ui.chip>
                </div>
            </div>

            <div>
                <p class="mb-1.5 text-small font-medium text-ink">حذف‌شدنی و لینکی</p>
                <div class="flex flex-wrap gap-2">
                    <x-ui.chip value="discount" removable remove-label="حذف برچسب تخفیف">تخفیف‌خور</x-ui.chip>
                    <x-ui.chip value="returned" removable remove-label="حذف برچسب مرجوعی">مرجوعی</x-ui.chip>
                    <x-ui.chip href="#chips" selected>لینک انتخاب‌شده</x-ui.chip>
                    <x-ui.chip href="#chips">لینک ساده</x-ui.chip>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">تب و Segmented</h2>

        <div class="mt-4 space-y-6 rounded-card border border-line bg-surface p-4">
            <x-ui.tabs hash="invoices">
                <x-ui.tab id="all" label="همه" selected>
                    <p class="text-body text-ink-2">همه فاکتورها؛ آدرس تب در hash ذخیره می‌شه.</p>
                </x-ui.tab>
                <x-ui.tab id="unpaid" label="پرداخت‌نشده">
                    <p class="text-body text-ink-2">فقط فاکتورهای در انتظار پرداخت.</p>
                </x-ui.tab>
                <x-ui.tab id="paid" label="پرداخت‌شده">
                    <p class="text-body text-ink-2">فاکتورهای تسویه‌شده.</p>
                </x-ui.tab>
            </x-ui.tabs>

            <x-ui.segmented>
                <x-ui.tab id="sg-kind-invoice" label="فاکتور" selected>
                    <p class="text-body text-ink-2">فاکتور معمولی بدون مهلت.</p>
                </x-ui.tab>
                <x-ui.tab id="sg-kind-offer" label="پیشنهاد ویژه">
                    <p class="text-body text-ink-2">پیش‌فاکتور با مهلت اعتبار.</p>
                </x-ui.tab>
            </x-ui.segmented>
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">دکمه کپی</h2>

        <div class="mt-4 flex flex-wrap items-center gap-4 rounded-card border border-line bg-surface p-4">
            <span class="text-body text-ink">شماره کارت</span>
            <code class="rounded-field border border-field bg-surface px-3 py-2 text-small text-ink" dir="ltr">6037-9975-1234-5678</code>
            <x-ui.copy-button value="6037997512345678" />
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">حالت خالی</h2>

        <div class="mt-4 space-y-4">
            <div class="rounded-card border border-line bg-surface">
                <x-ui.empty-state illustration="inbox" :title="__('ui.empty.today.title')" :body="__('ui.empty.today.body')">
                    <x-slot:action>
                        <x-ui.button icon="plus">{{ __('ui.action.new_invoice') }}</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-card border border-line bg-surface">
                    <x-ui.empty-state illustration="invoice" :title="__('ui.empty.invoices.title')" :body="__('ui.empty.invoices.body')" />
                </div>
                <div class="rounded-card border border-line bg-surface">
                    <x-ui.empty-state illustration="users" :title="__('ui.empty.customers.title')" :body="__('ui.empty.customers.body')">
                        <x-slot:action>
                            <x-ui.button variant="secondary" icon="plus">{{ __('ui.action.add_customer') }}</x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </div>
                <div class="rounded-card border border-line bg-surface">
                    <x-ui.empty-state illustration="search" :title="__('ui.empty.search.title')" :body="__('ui.empty.search.body')" />
                </div>
                <div class="rounded-card border border-line bg-surface">
                    <x-ui.empty-state illustration="box" :title="__('ui.empty.products.title')" :body="__('ui.empty.products.body')" />
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        <h2 class="mt-12 text-title font-bold text-primary">اسکلت</h2>
        <p class="mt-2 text-body text-ink-2">تغییر ملایم opacity؛ با prefers-reduced-motion ثابت.</p>

        <div class="mt-4 space-y-4 rounded-card border border-line bg-surface p-4" aria-busy="true">
            <x-ui.skeleton variant="line" width="40%" />
            <x-ui.skeleton variant="row" />
            <x-ui.skeleton variant="row" />
            <x-ui.skeleton variant="card" />
            <div class="flex items-center gap-3">
                <x-ui.skeleton variant="circle" width="3rem" height="3rem" />
                <x-ui.skeleton variant="line" width="12rem" />
            </div>
        </div>

        <p class="mt-12 text-caption text-ink-2">S03 — سیستم طراحی B: لایه‌ها و بازخورد</p>
    </div>
@endsection
