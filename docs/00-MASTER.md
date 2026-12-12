# جورسا (JOORSA) — سند اصلی توسعه (MASTER)

> **این سند را قبل از هر بخش کامل بخوان.** هر بخش (`Sxx`) فقط «چه چیزی» را اضافه می‌کند؛ «چطور» و قواعد کلی همیشه از این سند می‌آید.
> فایل‌های همراه: `01-DESIGN-SYSTEM.md` (ظاهر و رفتار UI)، `02-COPY-GUIDE.md` (لحن و متن‌ها)، `03-PRODUCT-SCOPE.md` (چرایی و محدوده)، `04-ROADMAP.md` (بخش‌ها و ترتیب).
> اصطلاحات فنی و نام کد انگلیسی است؛ متن‌های کاربر فارسی است.

---

## ۰. پروتکل کار با ابزار توسعه

وقتی کاربر گفت «بخش Sxx را شروع کن»:

1. این سند + `01` + `02` + فایل بخش (`docs/sections/Sxx-*.md`) را بخوان. سندهای دیگر فقط اگر فایل بخش ارجاع داده.
2. **قبل از کد**، در ۵ تا ۱۰ خط بنویس چه می‌سازی و اگر ابهام واقعی هست (نه ابهام جزئی) **بپرس و منتظر بمان**. ابهام جزئی را با پیش‌فرض منطقی و ذکر آن در خلاصه پایانی حل کن.
3. از `main` برنچ جدید با نام مشخص‌شده در فایل بخش بساز و طبق بخش ۱۶ کامیت کن.
4. فقط محدوده همان بخش را بساز. اگر چیزی از بخش قبلی ناقص یا خراب بود: کمترین اصلاح ممکن، در کامیت جدا (`fix(scope): …`)، و در خلاصه گزارش بده.
5. در پایان: چک‌لیست «تمام شد» (بخش ۱۷) را مرور کن، خلاصه تحویل بنویس (چه ساخته شد، چه تصمیمی گرفتی، چه چیزی عمداً نساختی)، **و متوقف شو**. ادغام در `main` فقط با تأیید کاربر.
6. هرگز تست سنگین ننویس مگر بخش از نوع QA باشد (بخش ۱۷).
7. **UI فقط به‌اندازه نیاز بخش:** قبل از ساخت هر کامپوننت بنویس کدام صفحه‌ی همین بخش از آن استفاده می‌کند. اگر پاسخ «هیچ‌کدام» است، نساز (N21).

---

## ۱. محصول در یک نگاه

جورسا یک **موتور هوشمند افزایش فروش و سود** برای فروشنده‌های چت‌محور (اینستاگرام، تلگرام، بله، ایتا) است. هسته آن **فاکتور و پیش‌فاکتور برنددار** است. از مسیر فاکتورها، مشتری و رفتار خرید او شکل می‌گیرد؛ سپس جورسا **فرصت‌های فروش از دست‌رفته یا نزدیک** را شناسایی می‌کند، پیگیری و کمپین را کنترل‌شده اجرا می‌کند و نشان می‌دهد چه مقدار فروش **واقعاً** از این اقدامات آمده است.

**غیرهدف‌ها (هرگز اضافه نشود):** CRM عمومی، چت‌بات، دستیار گفتگو با مشتری نهایی، مارکت‌پلیس، واسطه پول (پول هیچ‌وقت از ما رد نمی‌شود)، ارسال پیامک از طرف پلتفرم، اتصال غیررسمی به شبکه‌های اجتماعی (یوزربات، scraping).

جزئیات: `03-PRODUCT-SCOPE.md`.

---

## ۲. قوانین غیرقابل‌مذاکره

| # | قانون |
|---|---|
| N1 | **Blade + Alpine.js**. **Vue به هیچ عنوان استفاده نمی‌شود** (نه فایل `.vue`، نه پلاگین Vite برای Vue، نه هیچ پکیجی که `vue` را به‌عنوان وابستگی بیاورد). React/Inertia/Livewire هم ممنوع. قبل از افزودن هر پکیج npm با `npm ls vue` مطمئن شو چیزی از Vue وارد پروژه نمی‌شود؛ خروجی باید خالی بماند. Alpine.js چیزی جدا از Vue است و فقط با attributeهای HTML روی Blade کار می‌کند. |
| N2 | **هیچ سرویس خارجی در زمان اجرا**: فونت، آیکون، اسکریپت، CDN، آنالیتیکس، captcha خارجی ممنوع. همه چیز self-host. (ابزار build مثل npm/composer مجاز است.) |
| N3 | **عناصر بومی مرورگر در مسیر اصلی فروشنده و مشتری دیده نشود** (سطح A): select، checkbox، radio، switch، date، file، اعتبارسنجی بومی، alert/confirm/prompt، focus ring و dialog. این‌ها همه استایل اختصاصی‌اند (`01` بخش ۱۱). **سطح B (تسهیل‌شده):** scrollbar سفارشی، tooltip سفارشی، `::selection`، بازنویسی autofill، نشانگر `details/summary` و `@view-transition`/prefetch **الزامی نیستند** و جزو DoD نیستند؛ فقط اگر هزینه‌شان تقریباً صفر است (چند خط CSS) اضافه شوند. **پنل سوپرادمین (S19، S31):** عناصر بومی مرورگر مجازند (با reset پایه و رنگ‌های برند)؛ کامپوننت آماده‌ی سیستم طراحی ارجح است ولی ساختن کامپوننت تازه برای ادمین ممنوع است. تصمیم: `05-DECISIONS.md` (D-001). |
| N4 | **موبایل اول** (۹۰٪+ کاربران موبایل). هر صفحه ابتدا در ۳۶۰px طراحی و تأیید می‌شود. |
| N5 | **راست‌به‌چپ و فارسی کامل**. فقط ویژگی‌های logical در CSS (`ms-*`، `ps-*`، `start-*`، `text-start`). ارقام فارسی در نمایش؛ ورودی فارسی/انگلیسی پذیرفته و نرمال می‌شود. تاریخ شمسی در نمایش، UTC در دیتابیس. |
| N6 | **دکمه‌های ثانویه فقط آیکون** (ویرایش، حذف، کپی، اشتراک، جستجو، فیلتر، بستن، بازگشت، بیشتر…). فقط CTA اصلی هر صفحه آیکون + متن کوتاه دارد. جزئیات در `01`. |
| N7 | **هر خطا شفاف و قابل‌اقدام**: بگوید مشکل چیست، کجاست، چطور درست می‌شود؛ به فیلد مشکل‌دار اسکرول و فوکوس کند. هیچ «خطایی رخ داد» بدون توضیح. |
| N8 | **وضعیت فقط با رنگ نیست**: همیشه رنگ + آیکون + متن. |
| N9 | **رنگ‌های خطا/هشدار/موفقیت/اطلاع جدا از رنگ برند** تعریف شده‌اند (`01`). از رنگ برند برای خطا استفاده نکن. |
| N10 | **Tailwind v4** برای استایل. فونت وزیرمتن (خودمیزبان، ارقام فارسی). |
| N11 | **امنیت پیش‌فرض بسته (deny by default)**: هر مسیر نیاز به احراز و مجوز صریح دارد مگر عمومی تعریف شود. |
| N12 | **همه داده‌های فروشگاه با `shop_id` ایزوله‌اند** (بخش ۶). هیچ کوئری tenant-owned بدون scope. |
| N13 | **ثبت داده هرگز متر/محدود نمی‌شود.** فقط خروجی‌های ارزش‌آفرین (AI، اتوماسیون، کمپین) در آینده سهمیه می‌گیرند. |
| N14 | **پیامک از طرف پلتفرم نمی‌رود.** (OTP ورود هم فعلاً نیست؛ بخش ۷.) |
| N15 | **پول از جورسا رد نمی‌شود.** وضعیت پرداخت = «تأیید توسط فروشنده». |
| N16 | **AI جایگزین منطق قطعی نمی‌شود.** قواعد و آمار قطعی اول؛ AI فقط توضیح/رتبه‌بندی نرم/متن/استخراج. |
| N17 | **ثبت فاکتور سریع و کم‌اصطکاک می‌ماند.** هیچ فیلد جدیدی مانع ساخت فاکتور نشود. |
| N18 | **رضایت و عدم‌تماس همیشه رعایت شود** (`ContactPolicy`، بخش ۴). |
| N19 | **سبک و سریع**: بودجه‌های بخش ۱۱ را رعایت کن؛ کتابخانه سنگین اضافه نکن. |
| N20 | هیچ `{!! !!}` در Blade مگر خروجی sanitize‌شده با allowlist و توجیه در کامنت. |
| N21 | **سیستم طراحی فریز است (D-001).** کامپوننت یا قابلیت UI تازه فقط وقتی ساخته می‌شود که **همان بخش** به آن نیاز مشخص دارد و در یک صفحه واقعی (نه فقط `/_ui`) استفاده می‌شود. ساخت پیش‌دستانه، صیقل اضافه، حالت‌های بدون مصرف و گسترش صفحه راهنما/دمو ممنوع است. تقویم شمسی و آپلودر ساخته شده‌اند و تا بخشی که اولین‌بار از آن‌ها استفاده می‌کند (تقویم: S12، آپلودر: S14) **هیچ کار اضافه‌ای** نمی‌گیرند. |

---

## ۳. استک و نسخه‌ها

| لایه | انتخاب |
|---|---|
| زبان/فریم‌ورک | PHP ≥ 8.3، Laravel (آخرین نسخه پایدار ≥ 12 هنگام شروع؛ در `composer.json` قفل شود) |
| دیتابیس | PostgreSQL ≥ 16 (extensions: `pg_trgm`) |
| کش/صف/نشست | Redis ≥ 7؛ Laravel Horizon برای صف |
| فرانت | Blade، Tailwind CSS v4 (پلاگین Vite)، **Alpine.js 3 نسخه CSP** (`@alpinejs/csp`)، Vite |
| تقویم شمسی | `morilog/jalali` (سمت سرور)؛ date-picker شمسی اختصاصی (سمت کلاینت) |
| فایل اکسل | `openspout/openspout` (سبک) — فقط بخش ورود داده |
| تصویر | GD (re-encode و حذف EXIF)؛ بدون سرویس خارجی |
| کیفیت | Pint (استایل)، Larastan (سطح ≥ 6، هدف 8)، Pest (برای تست‌های QA و تست معماری) |
| آیکون | Lucide (مجوز ISC) — SVGهای انتخاب‌شده داخل ریپو، کامپوننت `<x-icon>`؛ بدون فونت آیکون |
| فونت | وزیرمتن، نسخه **FD (ارقام فارسی)**، فایل از پکیج npm `vazirmatn` در زمان build کپی و subset می‌شود (`01`) |

**Alpine نسخه CSP:** منطق در `Alpine.data()` ثبت می‌شود؛ در attribute فقط خواندن property، `!prop` و صدا زدن متد با نام. هیچ منطق بلند inline.

---

## ۴. ساختار پروژه

```
app/
  Modules/
    Support/        # ابزارهای مشترک: Persian, Phone, Money, Jalali, Http (بدون منطق کسب‌وکار)
    Tenancy/        # Shop, Membership, Permission, scoping, Invitation
    Identity/       # User, auth, recovery codes, PhoneVerifier (contract)
    Geo/            # Province, City
    Customers/
    Catalog/
    Invoices/       # فاکتور/پیش‌فاکتور، صفحه عمومی مشتری، پرداخت (مدرک)، ارسال
    Leads/
    Opportunities/  # قواعد تشخیص فرصت، چرخه عمر
    Outreach/       # ContactPolicy، لاگ تماس، قالب پیام، صف
    Insights/       # آمار مشتری، پروفایل رفتاری، داشبورد
    Segments/
    Interests/
    DataExchange/   # ورود/خروج داده
    Ai/             # Gateway
    Admin/          # پنل سوپرادمین
  # فاز ۲ (فعلاً نساز): Campaigns, Attribution, Measurement, Automation, Channels
  Providers/ Http/ (فقط middleware سراسری) ...
resources/
  css/app.css          # @import tailwind + @theme (tokens) + @layer components
  js/app.js            # Alpine + ثبت کامپوننت‌ها
  js/components/*.js   # یک فایل برای هر کامپوننت Alpine
  js/lib/http.js       # fetch wrapper (CSRF، خطای یکنواخت)
  icons/*.svg          # آیکون‌های منتخب
  views/
    components/ui/     # کامپوننت‌های سیستم طراحی (<x-ui.button> …)
    layouts/           # public, auth, app, admin
    modules/<name>/    # صفحه‌های هر ماژول
lang/fa/               # validation.php, messages.php, ui.php, errors.php
database/migrations/   # پیشوند زمانی استاندارد؛ نام: create_<table>_table
docs/                  # همین مستندات
```

**داخل هر ماژول:** `Actions/ Contracts/ DTOs/ Enums/ Events/ Http/{Controllers,Requests,Middleware} Jobs/ Listeners/ Models/ Policies/ Queries/ Services/ routes.php`.

**قواعد لایه‌ها**

- Controller نازک: اعتبارسنجی با `FormRequest`، مجوز با Policy، کار اصلی در **Action** (کلاس تک‌وظیفه‌ای با `__invoke`/`handle`).
- ماژول‌ها با هم از طریق **Action عمومی، Contract، Event و DTO/Enum** حرف می‌زنند. **تغییر** داده ماژول دیگر فقط با Action همان ماژول. رابطه Eloquent، type-hint و خواندن از طریق `Queries` به مدل ماژول دیگر مجاز است؛ استفاده از `Http/Jobs/Listeners/Services/Policies` ماژول دیگر ممنوع. این قاعده با تست معماری Pest اجبار می‌شود (در S01).
- منطق در Blade ممنوع (فقط نمایش). فرمت‌دهی با helperها (`fa_number`, `money`, `jdate`).
- هر enum یک `PHP backed enum` در `Enums/` است؛ مقدارها در **Registry** (بخش ۱۳) ثابت‌اند.
- مسیرها: فروشنده `/app/*`، عمومی مشتری `/i/{code}`، ورود/ثبت‌نام `/login` `/register`، سوپرادمین `/{ADMIN_PATH}/*` (از env).

---

## ۵. قراردادهای دیتابیس

1. **کلید اصلی** `bigint` auto-increment؛ **کلید مسیر** (route key) برای موجودیت‌های قابل‌نمایش در URL: ستون `uid` (ULID، یکتا، ایندکس‌شده، با trait `HasUid`). در URL هرگز `id` متوالی نیاید.
2. **NOT NULL پیش‌فرض است.** `NULL` فقط وقتی غیبت معنای مشخص دارد (مثل `paid_confirmed_at`).
3. **کلید خارجی اجباری** با `ON DELETE` صریح؛ روی ستون‌های FK ایندکس.
4. **enum = ستون string + PHP enum + `CHECK` constraint** در migration.
5. **پول:** `bigint unsigned` به **تومان** (عدد صحیح). هرگز float. نمایش: `۱۲۰٬۰۰۰ تومان`.
6. **زمان:** `timestampTz`، همیشه UTC؛ `APP_TIMEZONE=UTC` و نشست دیتابیس هم UTC (`timezone` در `config/database.php`). نمایش با `DISPLAY_TIMEZONE=Asia/Tehran` از طریق helper (`jdate()`/`local_time()`)؛ منطق وابسته به ساعت محلی (مثل ساعات مجاز تماس، زمان‌بندی‌ها) با timezone صریح.
7. **موبایل:** فقط شماره موبایل ایران، ذخیره به شکل نرمال `09xxxxxxxxx` (۱۱ رقم) در `phone` + `phone_hash` (`HMAC-SHA256` با `PHONE_HASH_KEY`، ۶۴ کاراکتر) برای هویت مشترک آینده. یکتایی: `(shop_id, phone)` برای مشتری.
8. **بدون SoftDeletes.** وضعیت صریح (`status`/`archived_at`) یا حذف واقعی. حذف فروشگاه = آرشیو + job پاکسازی (S19).
9. **`jsonb` فقط برای داده واقعاً آزاد** (payload رویداد، پارامتر دلیل، تنظیمات). هر چیز قابل‌کوئری ستون جدا بگیرد.
10. **جدول tenant-owned:** `shop_id` NOT NULL + FK + ایندکس؛ ایندکس‌های ترکیبی با `shop_id` شروع شوند؛ یکتایی‌ها scoped به shop.
11. ستون‌های استاندارد: `created_at`, `updated_at`؛ برای رکوردهای کلیدی `created_by_membership_id` (nullable، FK).
12. ایندکس هم‌زمان با ستون در همان migration. برای جستجوی فارسی: ستون `search_text` نرمال‌شده + ایندکس GIN `pg_trgm`.
13. migration بازگشت‌پذیر و بدون تغییر مخرب روی داده؛ seeder دمو در `DemoSeeder` (هر بخش factory و بخش خودش را به آن اضافه می‌کند).
14. `Model::preventLazyLoading()`، `preventSilentlyDiscardingAttributes()` و `preventAccessingMissingAttributes()` در غیر production فعال؛ `$fillable` صریح (هرگز `$guarded = []`).

**ستون‌های رزروشده فازهای بعد** (nullable، الان در migrationهای مربوط ساخته می‌شوند تا بعداً migration سنگین نخواهیم)؛ فهرست در فایل هر بخش و `03-PRODUCT-SCOPE.md`.

---

## ۶. چندمستاجری و مجوزها

- **مستاجر = Shop.** مدل‌های tenant-owned از trait `BelongsToShop` استفاده می‌کنند: global scope روی `shop_id` + پر کردن خودکار هنگام ساخت.
- فروشگاه جاری از **membership فعال کاربر** و `session('current_shop_id')` می‌آید؛ هرگز از ورودی کاربر.
- دسترسی بدون scope فقط با `withoutShopScope()` در Admin و jobهای سیستمی، همراه لاگ ممیزی.
- **تست معماری (S01/S05):** هر مدلی با ستون `shop_id` باید trait را داشته باشد؛ هر مسیر `/app/*` پشت middleware `auth` + `shop.active` + `membership`.
- **مجوزها:** مدل ساده خودمان (نه پکیج). جدول `memberships`: `role` + `permissions` (آرایه کلید مجوز). `Gate::before`: owner همه چیز؛ بقیه بر اساس `permissions`. Policyها هم مالکیت shop را چک می‌کنند هم مجوز را. نقش‌های آماده و کلیدها در Registry.
- **ماسک شماره:** بدون `customers.view_phone`، شماره به شکل `۰۹۱۲•••۴۵۶۷` نمایش داده می‌شود و در HTML/JSON هم کامل نمی‌آید.
- **خروجی و ورود داده** فقط با `customers.export`/`customers.import` و ثبت در audit log.
- **تقویت اختیاری (S QA-D):** ارزیابی Row Level Security در PostgreSQL به‌عنوان لایه دوم؛ در v1 فقط scope + تست.

---

## ۷. احراز هویت

### کاربران فروشگاه
- **ثبت‌نام:** نام، شماره موبایل، رمز، نام فروشگاه، نوع فروش (`sales_profile`). **بلافاصله فعال**، بدون OTP. شماره `phone_verified_at = null`.
- **ورود:** شماره + رمز. **«مرا به خاطر بسپار»** (پیش‌فرض روشن؛ ۳۰ روز، `REMEMBER_DAYS`).
- **نشست:** Redis، `SESSION_LIFETIME=120` دقیقه عدم‌فعالیت (با remember: بازگشت خودکار)، کوکی `Secure`, `HttpOnly`, `SameSite=Lax`؛ regenerate هنگام ورود؛ خروج = حذف نشست.
- **Rate limit ورود:** ۵ تلاش/دقیقه برای هر (شماره+IP) و ۲۰/دقیقه برای IP؛ پیام عمومی بدون افشای وجود/عدم‌وجود شماره.
- **رمز:** حداقل ۸ کاراکتر، رد رمزهای رایج (فهرست محلی کوچک)، بدون قوانین ترکیبی اجباری؛ `Hash::needsRehash` هنگام ورود.
- **بازیابی رمز بدون پیامک/ایمیل:**
  1. هنگام ثبت‌نام **۸ کد بازیابی یک‌بارمصرف** نشان داده می‌شود (کپی + ذخیره تصویر). فقط hash ذخیره می‌شود. بازسازی در تنظیمات (با تأیید رمز).
  2. صفحه «فراموشی رمز»: شماره + یک کد بازیابی + رمز جدید.
  3. اگر کدها گم شد: پشتیبانی/سوپرادمین رمز موقت می‌سازد (`must_change_password`).
- **دعوت عضو:** مالک دعوت می‌سازد (نام، شماره، نقش/مجوزها) ← لینک یک‌بارمصرف `/join/{token}` (hash در DB، انقضا ۷۲ ساعت) ← عضو رمز تعیین می‌کند. اگر شماره قبلاً کاربر دارد: ورود و پذیرش.
- **`PhoneVerifier` (Contract)** با پیاده‌سازی پیش‌فرض `NullPhoneVerifier` (غیرفعال) و پرچم `PHONE_VERIFICATION_ENABLED=false`. نقاط اتصال (ثبت‌نام، بازیابی رمز، تغییر شماره) از همین الان از Contract می‌گذرند تا اضافه‌کردن OTP بعداً فقط یک درایور باشد. جدول OTP را الان نساز.

### سوپرادمین (شما)
- نام کاربری و رمز در `.env`: `ADMIN_USERNAME` و `ADMIN_PASSWORD_HASH` (hash bcrypt؛ دستور `php artisan joorsa:admin-hash` برای تولید). فقط در `APP_ENV=local` اجازه `ADMIN_PASSWORD` متنی.
- Guard جداگانه `admin` با provider بدون جدول؛ نشست جدا، ۶۰ دقیقه عدم‌فعالیت و حداکثر ۸ ساعت، بدون remember؛ اثر انگشت `hash(username|passwordHash)` در نشست تا تغییر env همه نشست‌ها را باطل کند.
- مسیر پنل از `ADMIN_PATH` (پیش‌فرض غیرقابل‌حدس)، `noindex`، rate limit سخت‌تر، فهرست IP اختیاری `ADMIN_ALLOWED_IPS`.
- تمام اقدام‌های ادمین در audit log. TOTP (اپ احراز) برای آینده، بدون نیاز به پیامک.

---

## ۸. رویدادها، ممیزی و لاگ

- **`domain_events`** (append-only): `id`, `shop_id` (nullable), `type` (مثل `invoice.shared.v1`), `subject_type`, `subject_id`, `actor_type`, `actor_id`, `payload jsonb`, `occurred_at`. نوشتن با `EventRecorder::record()` **داخل همان تراکنش** تغییر وضعیت. اجرای listenerها بعد از commit و در صف.
- **منبع حقیقت آمار و تحلیل = رویدادها.** جدول‌های تجمیعی (مثل `customer_stats`) از رویدادها ساخته و قابل بازسازی‌اند.
- نام رویداد: `<موجودیت>.<عمل‌گذشته>.v<نسخه>`؛ تغییر ساختار payload = نسخه جدید.
- **`audit_logs`**: اقدام‌های حساس (ورود/خروج، تغییر نقش، export، دسترسی پشتیبانی، تغییر تنظیمات AI، block/delete). فیلدها: actor، shop، action، subject، دلیل (برای پشتیبانی اجباری)، IP hash، زمان.
- **استثنای FK دفترها (S05 14.1):** `domain_events` و `audit_logs` عمداً FK به `shops` ندارند — دفتر append-only است، ممیزی باید بعد از پاکسازی فروشگاه (S19) بماند و FK با `SET NULL` با تریگر ضد‌UPDATE ناسازگار است. حذف ردیف‌های یک فروشگاه فقط با job پاکسازی S19 انجام می‌شود؛ این دو جدول از قانون «کلید خارجی اجباری» (بخش ۵.۳) مستثنا هستند.
- لاگ برنامه ساختاریافته (JSON)، **بدون PII**: شماره ماسک، بدون آدرس/توکن/رمز. هر خطای سیستمی `error_id` (ULID) دارد.

---

## ۹. مدیریت خطا (قرارداد Backend)

- دو دسته: **خطای کاربر (4xx)** — لاگ سطح info/warning، قابل‌اصلاح؛ **خطای سیستم (5xx)** — لاگ error با `error_id`، پیام عمومی به کاربر.
- `BusinessRuleException` (با `code` پایدار مثل `INVOICE_ALREADY_PAID`، پیام فارسی ایمن برای کاربر، `field` اختیاری برای نگاشت به فیلد). کدها در `lang/fa/errors.php`.
- **قرارداد JSON برای fetch/Alpine:**
  ```json
  { "error": { "code": "VALIDATION_FAILED", "message": "…", "fields": { "phone": ["…"] }, "error_id": null } }
  ```
- وضعیت‌ها: `422` اعتبارسنجی، `401/403` احراز/مجوز، `404`، `409` تداخل هم‌زمانی (optimistic: `updated_at`)، `419` نشست/CSRF منقضی، `429` با `Retry-After`، `500`.
- رندر مرکزی در `bootstrap/app.php`: صفحه‌های HTML برندشده برای 403/404/419/429/500/503، JSON برای درخواست‌های fetch. هرگز stack trace یا مسیر فایل به کاربر.
- **هرگز swallow نکن** (`catch` خالی ممنوع): یا لاگ ساختاریافته یا re-throw با `cause`.
- عملیات حساس **idempotent** (دوبار کلیک/ارسال مجدد بی‌اثر): `idempotency key` یا قید یکتایی.
- رفتار UI خطاها در `01-DESIGN-SYSTEM.md` بخش ۷ (اسکرول به فیلد، پیام‌ها).

---

## ۱۰. امنیت

- **XSS:** فقط `{{ }}`؛ **CSP**: `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'`. هدرهای `X-Content-Type-Options`, `Referrer-Policy: same-origin` (صفحه عمومی: `no-referrer`), `Permissions-Policy` حداقلی، HSTS در production.
- **CSRF:** توکن برای همه POST؛ fetch با هدر `X-CSRF-TOKEN`؛ 419 → پیام دوستانه + حفظ ورودی.
- **IDOR/BOLA:** scope + Policy + `uid`. هر مسیر دارای شناسه، مالکیت را در لایه داده چک کند.
- **Mass assignment:** `$fillable` صریح و `validated()` فقط.
- **آپلود (مدرک پرداخت، لوگو):** سمت کلاینت کوچک‌سازی (حداکثر ۱۶۰۰px، JPEG) ← سمت سرور بررسی MIME واقعی، بازرمزگذاری با GD (حذف EXIF)، نام تصادفی، ذخیره در دیسک **خصوصی**، تحویل فقط از مسیر مجازشده با `Cache-Control: private`. سقف حجم ورودی `UPLOAD_MAX_KB`.
- **لینک عمومی فاکتور:** `code` تصادفی ۱۲ کاراکتر base62 (CSPRNG)، rate limit، `noindex`، بدون ارجاع‌دهنده؛ فروشگاه مسدود = «در دسترس نیست».
- **فرم‌های عمومی:** honeypot + حداقل زمان پر کردن + rate limit؛ بدون captcha خارجی.
- **Rate limitها (نام‌دار):** `login`, `register` (۳/ساعت/IP), `public-submit`, `uploads`, `search`, `admin-login`.
- **اسرار:** فقط env یا ستون `encrypted` (کلید API هوش مصنوعی)؛ هرگز در لاگ/پاسخ؛ نمایش ماسک‌شده.
- **SSRF:** هیچ URL ورودی کاربر fetch نمی‌شود.
- **کش:** صفحه‌های احراز‌شده `Cache-Control: no-store`.
- **حریم خصوصی مشتری:** رضایت (`consents`) ثبت می‌شود؛ استنباط رفتاری فقط روی **محصول/دسته** و **هرگز** داده حساس (سلامت، مذهب، …)؛ داده اظهارشده توسط استنباطی بازنویسی نمی‌شود.
- پیش از ارسال به AI: شماره، نام و آدرس **ماسک** می‌شوند.
- `composer audit` و `npm audit --omit=dev` در QA.

---

## ۱۱. عملکرد (بودجه‌ها)

| معیار | هدف |
|---|---|
| صفحه عمومی مشتری | HTML ≤ ۳۰KB gz، CSS ≤ ۲۰KB gz، JS ≤ ۴۵KB gz (شامل Alpine)، فونت ≤ ۱۰۰KB (دو تا سه وزن) |
| LCP روی 4G ضعیف/گوشی میان‌رده | ≤ ۲.۵ ثانیه؛ INP ≤ ۲۰۰ms؛ CLS ≤ ۰.۱ |
| صفحه‌های لیست | ≤ ۲۰ کوئری، بدون N+1، صفحه‌بندی `simplePaginate`/cursor |
| پاسخ سرور | TTFB هدف ≤ ۲۰۰ms برای صفحه‌های عادی |

**ابزار:** `config:cache`, `route:cache`, `view:cache`, OPcache، کش Redis برای جستجوهای تکراری (استان/شهر، مجوزها)، انتخاب ستون‌های لازم، ایندکس برای هر `WHERE/ORDER BY` مهم، `fetchPriority` و `preload` فونت، تصاویر WebP با ابعاد صریح و `loading=lazy`، assetهای hash‌دار با `Cache-Control: immutable`.
**جابه‌جایی سریع:** prefetch لمس/hover برای لینک‌های داخلی، `@view-transition` (cross-fade کوتاه، `prefers-reduced-motion` رعایت شود) به‌عنوان بهبود تدریجی، اسکلت بارگذاری برای بخش‌های fetch‌شده، **بدون کتابخانه نمودار** (نمودار با SVG/CSS).

---

## ۱۲. قرارداد هوش مصنوعی (از فاز مربوط)

- تنظیمات AI **داخل پنل سوپرادمین و جدول settings** (نه env): `base_url` (سازگار با OpenAI)، `api_key` (رمزگذاری‌شده)، مدل‌های `fast` و `strong`، timeout، سقف توکن، فعال/غیرفعال، قیمت هر ۱M توکن (برای برآورد هزینه)، سهمیه ماهانه پیش‌فرض هر فروشگاه.
- لایه `AiGateway` فقط یک رابط دارد: `run(TaskKey, input, shop)`. هر وظیفه در **رجیستری** تعریف است: مدل پیش‌فرض، نسخه پرامپت، JSON schema خروجی، سقف توکن، TTL کش، هزینه سهمیه.
- خروجی فقط **JSON معتبر با schema**؛ نامعتبر = یک بار تلاش با مدل قوی‌تر، سپس خطای شفاف.
- **cascade** مدل ارزان ← قوی، کش با hash محتوا، ثبت هر مصرف در `ai_usage_logs` (shop، task، توکن، هزینه برآوردی، مدت، موفق/ناموفق).
- فروشنده همیشه خروجی AI را **تأیید** می‌کند؛ هیچ اقدام حساس خودکار از AI بیرون نمی‌آید. اصلاحات فروشنده برای ارزیابی ذخیره می‌شود.

---

## ۱۳. رجیستری قراردادها (منبع یگانه نام‌ها)

**Enumها** (مقدار string دقیق همین‌ها)

| Enum | مقادیر |
|---|---|
| `invoice.kind` | `invoice`, `offer` |
| `invoice.status` | `draft`, `sent`, `awaiting_payment`, `payment_review`, `paid`, `shipped`, `delivered`, `cancelled`, `expired` |
| `invoice.attribution_type` | `none`, `recovered`, `influenced`, `direct_link`*, `direct_code`* |
| `lead.status` | `new`, `contacted`, `quoted`, `won`, `lost` |
| `opportunity.type` | `invoice_not_opened`, `invoice_viewed_no_info`, `invoice_info_no_payment`, `payment_needs_confirmation`, `offer_expiring`, `delivered_feedback`, `lead_followup`, `repurchase_due`†, `valuable_inactive`†, `interest_available`†, `cross_sell`‡ |
| `opportunity.status` | `open`, `snoozed`, `done`, `dismissed`, `expired` |
| `opportunity.outcome` | `no_answer`, `interested`, `will_pay_later`, `paid_elsewhere`, `not_interested`, `wrong_number`, `converted` |
| `opportunity.suggested_action` | `send_message`, `call`, `resend_link`, `confirm_payment`, `update_offer`, `create_invoice` |
| `contact.channel` | `sms`, `whatsapp`, `telegram`, `bale`, `eitaa`, `instagram`, `call`, `other` |
| `customer.contact_status` | `allowed`, `do_not_contact` |
| `attribute.source` | `declared`, `seller`, `inferred` |
| `confidence` | `low`, `medium`, `high` |
| `shop.sales_profile` | `consumable`, `apparel`, `durable`, `other` |
| `shop.status` | `active`, `blocked`, `archived` |
| `user.status` / `membership.status` | `active`, `blocked` / `active`, `suspended` |

\* فاز ۲ · † فاز ۱B · ‡ فاز ۳

**مجوزها:** `shop.settings`, `team.manage`, `invoices.view`, `invoices.create`, `invoices.send`, `invoices.cancel`, `payments.confirm`, `orders.ship`, `customers.view`, `customers.view_phone`, `customers.edit`, `customers.import`, `customers.export`, `catalog.manage`, `leads.manage`, `opportunities.view`, `opportunities.handle`, `outreach.use`, `templates.manage`, `segments.manage`, `insights.view`, `ai.use`.

**نقش‌های آماده:** `owner` (همه)، `manager` (همه جز `team.manage` و `shop.settings`)، `sales` (فاکتور، مشتری+شماره، استعلام، فرصت‌ها، پیگیری، محصولات)، `packer` (`invoices.view`, `orders.ship`, `customers.view` بدون شماره)، `viewer` (فقط‌خواندنی بدون شماره)، `custom`.

**رویدادها (v1):** `shop.created`, `member.invited`, `member.joined`, `member.removed`, `customer.created`, `customer.updated`, `customer.contact_blocked`, `customer.contact_allowed`, `lead.created`, `lead.status_changed`, `product.created`, `product.price_changed`, `invoice.created`, `invoice.shared`, `invoice.viewed` (اولین بار)، `invoice.info_completed`, `invoice.proof_submitted`, `invoice.payment_confirmed`, `invoice.payment_rejected`, `invoice.shipped`, `invoice.delivered`, `invoice.cancelled`, `invoice.expired`, `offer.accepted`, `rating.submitted`, `source.answered`, `opportunity.detected`, `opportunity.outcome_set`, `opportunity.converted`, `opportunity.closed`, `outreach.marked_sent`, `interest.added`, `interest.fulfilled`, `attribute.inferred`, `import.completed`, `ai.task_run`.

---

## ۱۴. متغیرهای محیطی (`.env.example` را کامل کن)

```
APP_NAME=جورسا
APP_URL=
APP_TIMEZONE=UTC
DISPLAY_TIMEZONE=Asia/Tehran
APP_LOCALE=fa
DB_CONNECTION=pgsql  # DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
REDIS_HOST=          # SESSION_DRIVER=redis CACHE_STORE=redis QUEUE_CONNECTION=redis
SESSION_LIFETIME=120
REMEMBER_DAYS=30
PHONE_HASH_KEY=      # رشته تصادفی بلند؛ بعد از انتشار تغییرش نده
ADMIN_PATH=          # مثلا panel-x7k2 (غیرقابل‌حدس)
ADMIN_USERNAME=
ADMIN_PASSWORD_HASH= # php artisan joorsa:admin-hash
ADMIN_ALLOWED_IPS=   # اختیاری، با کاما
PHONE_VERIFICATION_ENABLED=false
UPLOAD_MAX_KB=6144
```

---

## ۱۵. فایل‌های برند

پوشه `resources/brand/` (کپی از بسته لوگو). **لوگوها خام‌اند و سنگین** (مثلاً ۲۴۱KB)؛ در S02 با اسکریپت build به WebP/PNG بهینه و ابعاد مناسب تبدیل شوند.

| کاربرد | فایل | توضیح |
|---|---|---|
| هدر صفحه‌های ورود/ثبت‌نام و پنل | `01-logo-horizontal-color-transparent` | نمایش حدود ۱۲۰–۱۶۰px؛ نسخه 2x WebP، هدف ≤ ۱۵KB |
| فوتر صفحه عمومی («با جورسا») | `04-symbol-transparent` + متن | کوچک، ≤ ۶KB |
| بارگذاری/اسپلش | `04-symbol-transparent` | |
| سطح تیره | `07-logo-dark-ui-transparent-white-type` | |
| تک‌رنگ | `09`/`10`, `18`/`19` | |
| آیکون PWA | `12-pwa-icon-512`, `13-pwa-icon-192` | **`purpose: "any maskable"`** (نماد داخل ۸۰٪ مرکز است و تأیید شد) |
| iOS | `14-apple-touch-icon-180` | |
| favicon | `17-favicon.ico`, `15`, `16` | |
| آیکون اصلی | `11-app-icon-1024` | منبع تولید دیگر آیکون‌ها |

نکته: لوگوی منبع raster است؛ برای SVG واقعی باید بعداً بازطراحی دستی شود. تا آن زمان هیچ جا «SVG لوگو» فرض نکن.

---

## ۱۶. گیت و کامیت

**برنچ:** از `main` به‌روز: `feat/s10-invoices-builder` (فرمت: `feat/sNN-slug`)، برای QA: `chore/qa-a-hardening`، برای اصلاح: `fix/<scope>-<slug>`.
**کامیت‌ها:** Conventional Commits، **انگلیسی**، هر کامیت یک تغییر منطقی و کامل (کد کار می‌کند، Pint پاس)، بدون WIP/«fix typo» در تاریخچه نهایی.

```
<type>(<scope>): <imperative summary ≤ 72 chars>

<body: چرا این تغییر؛ تصمیم‌های مهم؛ در صورت نیاز محدودیت‌ها>

Refs: S10
```

- `type`: `feat`, `fix`, `refactor`, `perf`, `style`, `docs`, `test`, `chore`, `build`, `ci`.
- `scope`: نام ماژول (`invoices`, `identity`, `tenancy`, `ui`, `db`, `admin`, …).
- نمونه‌ها: `feat(invoices): add invoice and invoice_items schema with funnel timestamps` · `feat(ui): add custom combobox with keyboard support` · `perf(customers): index search_text with pg_trgm` · `fix(tenancy): scope membership lookup by shop`.
- ترتیب پیشنهادی کامیت‌های یک بخش: migration/مدل ← Action/Policy ← Controller/Request ← View/کامپوننت ← متن‌ها/lang ← DemoSeeder/factory ← اصلاحات.
- **PR**: عنوان `[S10] Invoices A — model and builder`؛ بدنه: هدف، چه ساخته شد، تصمیم‌ها، چه عمداً ساخته نشد، چک‌لیست «تمام شد»، اسکرین‌شات‌های ۳۶۰ و ۱۲۸۰.
- **ادغام:** rebase روی `main` سپس merge با `--no-ff` (کامیت merge: `merge: S10 invoices A (#12)`) تا کامیت‌های اتمی حفظ شوند. بعد از هر QA: تگ `v0.N.0`.
- هرگز `.env`، کلید، یا داده واقعی کامیت نشود. `main` فقط با تأیید کاربر.

---

## ۱۷. تعریف «تمام شد» (DoD)

**بخش‌های ساخت (S):**

- [ ] همه معیارهای پذیرش فایل بخش برآورده است.
- [ ] موبایل: در ۳۶۰، ۳۹۰، ۷۶۸ و ۱۲۸۰ بررسی شد؛ بدون اسکرول افقی؛ هدف‌های لمسی ≥ ۴۸px؛ RTL درست.
- [ ] `npm ls vue` خالی است (N1).
- [ ] هیچ عنصر پیش‌فرض مرورگر دیده نمی‌شود (N3)؛ آیکون‌ها طبق قاعده N6؛ همه متن‌ها از `lang/fa` و مطابق `02`.
- [ ] هر صفحه/کامپوننت: حالت **loading، خالی، خطا، موفق** و **آفلاین/خطای شبکه** (برای fetch) دارد.
- [ ] خطاها طبق `01` بخش ۷ (پیام شفاف + اسکرول + فوکوس).
- [ ] مجوز و scope: Policy برای هر مسیر؛ جدول جدید `shop_id` دارد؛ بدون N+1 (`preventLazyLoading` بدون خطا).
- [ ] Pint و Larastan پاس؛ بدون `dd`/`console.log`/کد مرده؛ کامیت‌ها طبق بخش ۱۶.
- [ ] `DemoSeeder` و factoryهای مربوط به‌روز شد.
- [ ] **تست خودکار جدید نمی‌نویسی** (فقط تست معماری موجود باید سبز بماند).

**بخش‌های QA:** فقط اینها: ۱) نوشتن Pest feature/unit test برای بخش‌های قبلی (ایزوله‌سازی shop، ماتریس مجوزها، ماشین‌های وضعیت، helperها، قواعد فرصت با ساعت ثابت، پیام‌های خطا)؛ ۲) بهینه‌سازی کوئری و بودجه‌های بخش ۱۱؛ ۳) مرور امنیتی با چک‌لیست بخش ۱۰ و `composer audit`/`npm audit`؛ ۴) پاک‌کاری کد، حذف تکرار و کد مرده، یکدست‌سازی متن‌ها. **ویژگی جدید اضافه نمی‌شود.**
