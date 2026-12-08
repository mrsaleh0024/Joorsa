<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Business and System Error Messages
    |--------------------------------------------------------------------------
    |
    | Stable error codes (docs/02-COPY-GUIDE section 4) thrown through
    | BusinessRuleException and the central error renderer (S05). Keys are
    | the stable codes; values are safe, user-facing Persian messages.
    |
    | Structure (populated by the sections that introduce each code):
    |
    |   'SESSION_EXPIRED' => '...',
    |   'PERMISSION_DENIED' => '...',
    |   'RATE_LIMITED' => '... :seconds ...',
    |   'NETWORK_OFFLINE' => '...',
    |   'NETWORK_TIMEOUT' => '...',
    |   'SERVER_ERROR' => '... :error_id ...',
    |   'CONFLICT' => '...',
    |   'UPLOAD_TOO_LARGE' => '... :max ...',
    |   'UPLOAD_TYPE' => '...',
    |   'INVOICE_ALREADY_PAID' => '...',
    |   'INVOICE_EXPIRED' => '...',
    |   'CUSTOMER_PHONE_EXISTS' => '... :name ...',
        'PRODUCT_EXISTS' => 'محصولی با این نام دارید: :name. بازش کنم؟',
    |   'CUSTOMER_DO_NOT_CONTACT' => '...',
    |   'CONTACT_DAILY_LIMIT' => '... :limit ...',
    |   'CONTACT_TOO_SOON' => '... :days ...',
    |   'SHOP_BLOCKED' => '...',
    |   'LINK_UNAVAILABLE' => '...',
    |
    */

    // Transport and session errors surfaced by http.js / ui-form (S02).
    'SESSION_EXPIRED' => 'نشستتون تموم شده، ولی چیزی از دست نرفته. ادامه بدید تا دوباره ارسال بشه.',
    'RATE_LIMITED' => 'تعداد تلاش‌ها زیاد بود. بعد از :seconds ثانیه دوباره امتحان کنید.',
    'NETWORK_OFFLINE' => 'اینترنت قطع به نظر می‌رسه. اطلاعاتتون نمونده از بین نمی‌ره؛ وصل که شدید دوباره بزنید.',
    'NETWORK_TIMEOUT' => 'جواب دیر رسید. یه بار دیگه امتحان کنید.',
    'SERVER_ERROR' => 'این مشکل از طرف ماست، نه شما. اگه تکرار شد، شناسه :error_id رو برای پشتیبانی بفرستید.',
    'CONFLICT' => 'این مورد هم‌زمان توسط کس دیگه‌ای تغییر کرد. نسخه جدید رو ببینید و دوباره بزنید.',

    // Central renderer codes (S05 section 8; 02 section 4 wording).
    'VALIDATION_FAILED' => 'چند مورد نیاز به اصلاح دارد.',
    'UNAUTHENTICATED' => 'برای ادامه وارد شوید.',
    'PERMISSION_DENIED' => 'به این بخش دسترسی ندارید. برای دسترسی با مالک فروشگاه صحبت کنید.',
    'NOT_FOUND' => 'این مورد پیدا نشد؛ شاید حذف یا جابه‌جا شده.',
    'SERVICE_UNAVAILABLE' => 'فعلاً در دسترس نیست؛ چند دقیقه دیگه دوباره امتحان کنید.',

    // Upload validation (server re-check; 02 section 4 wording).
    'UPLOAD_TYPE' => 'این نوع فایل پشتیبانی نمی‌شه؛ عکس JPG یا PNG بفرستید.',
    'UPLOAD_TOO_LARGE' => 'حجم فایل زیاده. عکس کوچک‌تری بفرستید (حداکثر :max مگابایت).',

    // Business codes (02 section 4).
    'INVOICE_ALREADY_PAID' => 'این فاکتور قبلاً پرداخت شده؛ دیگه قابل ویرایش نیست.',
    'INVOICE_EXPIRED' => 'مهلت این پیشنهاد تموم شده. از فروشنده بخواید لینک تازه بفرسته.',
    'CUSTOMER_PHONE_EXISTS' => 'مشتری‌ای با این شماره دارید: :name. بازش کنم؟',
    'CUSTOMER_DO_NOT_CONTACT' => 'این مشتری گفته پیام نمی‌خواد؛ پیگیری براش غیرفعاله.',
    'CONTACT_DAILY_LIMIT' => 'سقف پیگیری امروز (:limit نفر) پر شده. فردا ادامه بدید یا سقف رو در تنظیمات عوض کنید.',
    'CONTACT_TOO_SOON' => ':days روز پیش به این مشتری پیام دادید؛ کمی صبر کنید.',
    'SHOP_BLOCKED' => 'این فروشگاه فعلاً در دسترس نیست.',
    'TEAM_ALREADY_MEMBER' => 'این شماره همین حالا عضو فروشگاهتونه.',
    'INVITATION_EXPIRED' => 'مهلت این دعوت تموم شده. از مالک فروشگاه بخواید دوباره دعوتتون کنه.',
    'OWNER_PROTECTED' => 'دسترسی مالک فروشگاه قابل تغییر یا حذف نیست.',
    'PAYMENT_CARD_LIMIT' => 'حداکثر ۵ کارت می‌تونید ثبت کنید.',
    'LINK_UNAVAILABLE' => 'این لینک دیگه فعال نیست. از فروشنده یه لینک تازه بخواید.',

    // Full error pages (S04 section 4.6; central renderer S05 passes
    // the variables).
    'pages' => [
        '403' => ['title' => 'به این بخش دسترسی ندارید', 'body' => 'برای دسترسی با مالک فروشگاه صحبت کنید.'],
        '404' => ['title' => 'این صفحه پیدا نشد', 'body' => 'آدرس رو اشتباه زدید یا صفحه جابه‌جا شده.'],
        '409' => ['title' => 'مهلت این دعوت تموم شده', 'body' => 'از مالک فروشگاه بخواید دوباره دعوتتون کنه؛ لینک قبلی دیگه کار نمی‌کنه.'],
        '419' => ['title' => 'نشستتون تموم شده', 'body' => 'چیزی از دست نرفته؛ ادامه بدید تا دوباره ارسال بشه.'],
        '429' => ['title' => 'کمی صبر کنید', 'body' => 'بعد از چند ثانیه دوباره امتحان کنید.'],
        '500' => ['title' => 'این مشکل از طرف ماست، نه شما', 'body' => 'اگه تکرار شد، شناسه خطا رو برای پشتیبانی بفرستید.'],
        '503' => ['title' => 'فعلاً در دسترس نیست', 'body' => 'چند دقیقه دیگه دوباره امتحان کنید.'],
        'offline' => ['title' => 'اینترنت قطع است', 'body' => 'وصل که شدید، خودش ادامه پیدا می‌کنه.'],
    ],

];
