<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Customer Texts
    |--------------------------------------------------------------------------
    | The list, the form, the detail page and the timeline (S09
    | section 8). Tone: شما, no exclamation marks.
    |
    */

    'title' => 'مشتری‌ها',
    'count' => ':n مشتری',

    'search.label' => 'جستجوی مشتری',
    'search.placeholder' => 'اسم یا شماره',
    'search.too_many' => 'نتیجه‌ها زیاده؛ دقیق‌تر جستجو کنید.',
    'search.min' => 'حداقل ۲ حرف بنویسید.',

    'filter.all' => 'همه',
    'filter.dnc' => 'پیام نده',
    'filter.consent' => 'رضایت دارد',
    'filter.suspect' => 'شماره مشکوک',
    'filter.archived' => 'بایگانی‌شده',
    'filter.tags' => 'برچسب‌ها',
    'filter.city' => 'استان و شهر',
    'filter.title' => 'فیلتر',

    'empty.title' => 'هنوز مشتری ندارید',
    'empty.body' => 'مشتری‌ها اولین فاکتور، اینجا جمع می‌شن. یا همین الان مشتری‌های قبلی رو وارد کنید.',
    'empty.cta' => 'افزودن مشتری',
    'empty.import' => 'ورود مشتری‌های قبلی',
    'empty.filtered' => 'با این فیلتر مشتری‌ای پیدا نشد.',

    'create.title' => 'مشتری جدید',
    'edit.title' => 'ویرایش مشتری',
    'save' => 'ذخیره',

    'phone.label' => 'شمارهٔ موبایل مشتری',
    'phone.hint' => 'پیگیری‌ها با همین شماره انجام می‌شه',
    'name.label' => 'نام مشتری',
    'name.hint' => 'اختیاری؛ توی پیام‌ها استفاده می‌شه',

    'address.group' => 'آدرس ارسال',
    'address.label' => 'آدرس',
    'address.hint' => 'محله، خیابان، پلاک و واحد',
    'postal.label' => 'کد پستی',
    'postal.hint' => '۱۰ رقم، بدون فاصله',
    'recipient.label' => 'شمارهٔ گیرنده (اگه فرق داره)',
    'recipient.hint' => 'برای هماهنگی ارسال',

    'social.group' => 'آیدی‌ها',
    'social.hint' => 'برای پیگیری از همون کانالی که مشتری ازش میاد',
    'social.instagram' => 'اینستاگرام',
    'social.telegram' => 'تلگرام',
    'social.bale' => 'بله',
    'social.eitaa' => 'ایتا',

    'tags.label' => 'برچسب‌ها',
    'tags.hint' => 'با Enter اضافه کنید؛ مثلاً «VIP» یا «عمده»',
    'tags.placeholder' => 'برچسب تازه',

    'note.label' => 'یادداشت',
    'note.hint' => 'فقط خودتون و تیم می‌بینید',

    'source.label' => 'منبع آشنایی',
    'source.hint' => 'مثلاً «اینستاگرام» یا «معرفی دوستان»',

    'consent.label' => 'رضایت دریافت پیام تبلیغاتی',
    'consent.hint' => 'فقط اگه خودش گفته یا تیک زده فعال کنید',
    'consent.granted' => 'رضایت: ثبت‌شده',
    'consent.none' => 'رضایت: ثبت‌نشده',
    'consent.source.public_form' => 'از صفحه فاکتور',
    'consent.source.seller' => 'ثبت شما',
    'consent.source.import' => 'از ورود سوابق',
    'consent.source.opt_out' => 'لغو توسط مشتری',

    'dnc.label' => 'پیام نده',
    'dnc.hint' => 'با فعال‌کردنش هیچ فرصت یا پیگیری‌ای برای این مشتری ساخته نمی‌شه.',
    'dnc.allow_title' => 'دوباره پیام دادن مجاز بشه؟',
    'dnc.allow_body' => 'اگه خودش خواسته پیام نگیره، این کار شکایت می‌آره.',
    'dnc.allow_confirm' => 'مجاز بشه',

    'badge.dnc' => 'پیام نده',
    'badge.suspect' => 'شماره مشکوک',
    'badge.archived' => 'بایگانی‌شده',

    'suspect.hint' => 'شماره قبلاً به‌عنوان اشتباه علامت خورده؛ بعد از ویرایش شماره، این علامت پاک می‌شه.',

    'phone.masked' => 'برای دیدن شماره کامل دسترسی ندارید.',

    'no_name' => 'بدون نام',
    'show_row' => 'نمایش پروندهٔ :name',

    'archive.toast' => 'مشتری حذف شد',
    'archive.undo' => 'برگرد',
    'archive.restored' => 'مشتری برگشت.',
    'archive.action' => 'حذف',
    'archive.restore' => 'بازگردانی',

    'archived_exists' => 'این شماره قبلاً حذف شده بود. برگردونمش؟',
    'exists_open' => 'باز کردن مشتری',

    'detail.purchases' => 'خریدها',
    'detail.purchases_empty' => 'هنوز خریدی ثبت نشده.',
    'detail.new_invoice' => 'فاکتور جدید برای این مشتری',

    'timeline.title' => 'سابقه',
    'timeline.empty' => 'هنوز اتفاقی ثبت نشده؛ از اولین فاکتور شروع می‌شه.',
    'timeline.created' => 'مشتری ساخته شد (:via)',
    'timeline.updated' => 'اطلاعات ویرایش شد',
    'timeline.archived' => 'مشتری حذف شد',
    'timeline.restored' => 'مشتری برگشت',
    'timeline.contact_blocked' => '«پیام نده» فعال شد',
    'timeline.contact_allowed' => 'پیام دادن دوباره مجاز شد',
    'timeline.consent_changed' => 'رضایت دریافت پیام تبلیغاتی عوض شد',

    'via.seller' => 'توسط شما',
    'via.public_form' => 'از صفحه فاکتور',
    'via.lead' => 'از استعلام',
    'via.import' => 'از ورود سوابق',

    'toast.saved' => 'ذخیره شد',
    'toast.blocked' => '«پیام نده» فعال شد',
    'toast.allowed' => 'پیام دادن مجاز شد',

];
