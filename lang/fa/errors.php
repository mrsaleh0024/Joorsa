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

    // Upload validation (S04 client pipeline; server re-checks).
    'UPLOAD_TYPE' => 'این فایل عکس نیست؛ فقط JPG، PNG یا WebP انتخاب کنید.',
    'UPLOAD_TOO_LARGE' => 'حجم عکس از سقف :max بیشتره؛ عکس کوچک‌تری انتخاب کنید.',

    // Full error pages (S04 section 4.6; central renderer S05 passes
    // the variables).
    'pages' => [
        '403' => ['title' => 'به این بخش دسترسی ندارید', 'body' => 'برای دسترسی با مالک فروشگاه صحبت کنید.'],
        '404' => ['title' => 'این صفحه پیدا نشد', 'body' => 'آدرس رو اشتباه زدید یا صفحه جابه‌جا شده.'],
        '419' => ['title' => 'نشستتون تموم شده', 'body' => 'چیزی از دست نرفته؛ ادامه بدید تا دوباره ارسال بشه.'],
        '429' => ['title' => 'کمی صبر کنید', 'body' => 'بعد از چند ثانیه دوباره امتحان کنید.'],
        '500' => ['title' => 'این مشکل از طرف ماست، نه شما', 'body' => 'اگه تکرار شد، شناسه خطا رو برای پشتیبانی بفرستید.'],
        '503' => ['title' => 'فعلاً در دسترس نیست', 'body' => 'چند دقیقه دیگه دوباره امتحان کنید.'],
        'offline' => ['title' => 'اینترنت قطع است', 'body' => 'وصل که شدید، خودش ادامه پیدا می‌کنه.'],
    ],

];
