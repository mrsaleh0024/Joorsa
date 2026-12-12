<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | UI Texts
    |--------------------------------------------------------------------------
    |
    | Visible UI strings (labels, navigation, actions, empty states).
    | All texts users see come from lang/fa files — never hard-coded in
    | Blade or JS (docs/02-COPY-GUIDE). Section files append their own
    | keys here.
    |
    */

    // Brand / landing (S01 keeps a minimal home page).
    'app.tagline' => 'موتور هوشمند افزایش فروش برای فروشنده‌های پیام‌رسان',

    // Common actions.
    'action.back' => 'بازگشت',
    'action.close' => 'بستن',
    'action.search' => 'جستجو',
    'action.copy' => 'کپی',
    'action.edit' => 'ویرایش',
    'action.delete' => 'حذف',
    'action.share' => 'اشتراک‌گذاری',
    'action.more' => 'بیشتر',
    'action.filter' => 'فیلتر',
    'action.send' => 'ارسال',
    'action.add' => 'افزودن',
    'action.home' => 'صفحه اصلی',
    'action.cancel' => 'انصراف',
    'action.confirm' => 'تأیید',
    'action.stay' => 'ماندن',
    'action.leave' => 'خروج',

    // Forms (S02).
    'required' => 'الزامی',
    'password.show' => 'نمایش رمز',
    'password.hide' => 'پنهان‌کردن رمز',
    'money.unit' => 'تومان',
    'textarea.counter' => ':used از :max کاراکتر',
    'form.retry' => 'تلاش دوباره',
    'form.continue' => 'ادامه',
    'form.error_summary' => ':count مورد نیاز به اصلاح داره.',
    'form.unsaved' => 'تغییراتتون ذخیره نشده.',
    'form.offline_bar' => 'اینترنت قطع به نظر می‌رسه؛ اطلاعاتتون نمونده از بین نمی‌ره.',
    'form.submitting' => 'در حال ارسال',

    // Dialogs and confirmations (S03).
    'dialog.close' => 'بستن',
    'confirm.unsaved_title' => 'تغییراتتون ذخیره نشده. خارج بشید؟',
    'confirm.unsaved_body' => 'اگه خارج بشید، چیزی که نوشتون نمونه.',

    // Empty states (S03; texts from docs/02 section 4).
    'empty.invoices.title' => 'هنوز فاکتوری نساختید',
    'empty.invoices.body' => 'اولین فاکتورتون کمتر از یه دقیقه طول می‌کشه.',
    'empty.customers.title' => 'مشتری‌ها اینجا جمع می‌شن',
    'empty.customers.body' => 'با اولین فاکتور، مشتری‌ها خودشون اضافه می‌شن؛ یا همین الان مشتری‌های قبلی رو وارد کنید.',
    'empty.today.title' => 'امروز فرصت باز ندارید',
    'empty.today.body' => 'فاکتور تازه بفرستید تا جورسا براتون زیر نظر بگیره.',
    'empty.search.title' => 'چیزی پیدا نشد',
    'empty.search.body' => 'املای دیگه‌ای امتحان کنید.',
    'empty.products.title' => 'لیست محصولات خالیه',
    'empty.products.body' => 'لازم نیست از اول لیست بسازید؛ با هر فاکتور خودش پر می‌شه.',
    'action.new_invoice' => 'فاکتور جدید',
    'action.add_customer' => 'افزودن مشتری',

    // Copy feedback (S03).
    'copy.done' => 'کپی شد',
    'copy.failed' => 'کپی نشد؛ متن رو دستی انتخاب کنید',

    // Toasts and confirmations (S03; texts from docs/02 section 4).
    'toast.saved' => 'ذخیره شد',
    'list.load_failed' => 'بارگذاری نشد؛ دوباره امتحان کنید.',
    'toast.link_copied' => 'لینک کپی شد',
    'toast.offer_expiring' => 'مهلت این پیشنهاد ویژه رو به تمومه',
    'toast.not_saved' => 'ذخیره نشد؛ یه بار دیگه امتحان کنید',
    'toast.customer_deleted' => 'مشتری حذف شد',
    'toast.customer_restored' => 'مشتری برگردونده شد',
    'toast.undo' => 'برگرد',
    'confirm.delete_invoice_title' => 'این فاکتور حذف بشه؟',
    'confirm.delete_invoice_body' => 'حذف قابل برگشت نیست.',
    'confirm.send_title' => 'برای مشتری ارسال بشه؟',
    'confirm.send_body' => 'لینک فاکتور برای مشتری فرستاده می‌شه.',
    'confirm.logout_title' => 'از حسابتون خارج بشید؟',
    'confirm.logout_body' => 'برای برگشتن دوباره وارد می‌شید.',

    // Style guide (local only).
    'styleguide.title' => 'راهنمای استایل',
    'styleguide.forms' => 'فرم‌ها',
    'styleguide.feedback' => 'بازخورد و لایه‌ها',
    'styleguide.selects' => 'انتخابگرها و تقویم',
    'styleguide.uploader' => 'آپلودر',
    'styleguide.layouts' => 'پوسته‌های صفحه',
    'styleguide.errors' => 'صفحه‌های خطا',

    // Select (S04).
    'select.placeholder' => 'انتخاب کنید',
    'select.search' => 'جستجو',
    'select.empty' => 'چیزی پیدا نشد؛ املای دیگه‌ای امتحان کنید.',
    'select.loading' => 'در حال بارگذاری…',
    'select.error' => 'لیست بارگذاری نشد. دوباره امتحان کنید.',
    'select.retry' => 'تلاش دوباره',
    'select.dependent_hint' => 'اول :parent رو انتخاب کنید',
    'select.clear' => 'پاک کردن انتخاب',
    'select.too_many' => 'نتیجه‌ها زیاده؛ برای دیدن بقیه جستجو کنید.',

    // Calendar (S04).
    'calendar.placeholder' => 'انتخاب تاریخ',
    'calendar.months' => ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
    'calendar.weekdays' => ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'],
    'calendar.weekdays_short' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
    'calendar.today' => 'امروز',
    'calendar.tomorrow' => 'فردا',
    'calendar.plus7' => '۷ روز بعد',
    'calendar.prev_month' => 'ماه قبل',
    'calendar.next_month' => 'ماه بعد',
    'calendar.choose_month' => 'انتخاب ماه',
    'calendar.choose_year' => 'انتخاب سال',
    'calendar.clear' => 'پاک کردن تاریخ',

    // Uploader (S04).
    'uploader.choose' => 'انتخاب عکس',
    'uploader.replace' => 'تعویض عکس',
    'uploader.remove' => 'حذف عکس',
    'uploader.processing' => 'در حال آماده‌سازی عکس…',
    'uploader.uploading' => 'در حال ارسال… :percent٪',
    'uploader.decode_failed' => 'این عکس باز نشد؛ عکس دیگه‌ای انتخاب کنید.',
    'uploader.final_size' => 'حجم نهایی: :size',

    // Navigation (S04; route names are the contract of S07+).
    'nav.today' => 'امروز',
    'nav.invoices' => 'فاکتورها',
    'nav.new_invoice' => 'فاکتور جدید',
    'nav.customers' => 'مشتری‌ها',
    'nav.catalog' => 'محصولات',
    'nav.leads' => 'استعلام‌ها',
    'nav.segments' => 'دسته‌ها',
    'nav.team' => 'تیم',
    'nav.settings' => 'تنظیمات',
    'nav.help' => 'راهنما',
    'nav.logout' => 'خروج',

    // Layout chrome (S04).
    'layout.skip' => 'پرش به محتوا',
    'layout.back' => 'بازگشت',
    'layout.menu' => 'منو',
    'layout.more' => 'بیشتر',
    'layout.menu' => 'منو',
    'layout.offline' => 'اینترنت قطع است',
    'layout.online_again' => 'دوباره وصل شدید',
    'layout.powered_by' => 'ساخته‌شده با جورسا',
    'layout.shop_verified' => 'تأییدشده',
    'layout.shop_registered' => 'ثبت‌شده در جورسا',
    'layout.admin_badge' => 'پنل مدیریت',

    // Money units (S05 4.8) — used by money()/money_compact().
    'toman' => 'تومان',
    'million' => 'میلیون',
    'billion' => 'میلیارد',

    // Relative time (S05 4.8) — used by jrelative(); :n and :time
    // arrive with Persian digits.
    'time.just_now' => 'همین الان',
    'time.minutes_ago' => ':n دقیقه پیش',
    'time.hours_ago' => ':n ساعت پیش',
    'time.today_at' => 'امروز :time',
    'time.yesterday_at' => 'دیروز :time',
    'time.days_ago' => ':n روز پیش',
    'time.minutes_later' => ':n دقیقه دیگه',
    'time.hours_later' => ':n ساعت دیگه',
    'time.tomorrow_at' => 'فردا :time',
    'time.days_later' => ':n روز دیگه',

];
