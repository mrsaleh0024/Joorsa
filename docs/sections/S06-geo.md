# S06 — داده جغرافیایی (استان/شهر)

| | |
|---|---|
| **شناسه / برنچ** | `S06` · `feat/s06-geo` |
| **فاز / حجم** | 1A · S |
| **وابسته به** | S04 (انتخابگر وابسته)، S05 (`Settings`، helperهای نرمال‌سازی، rate limiter `static`) |
| **ماژول‌ها** | `Geo` |
| **مطالعه اجباری** | `00-MASTER.md` (بخش‌های ۴، ۵، ۱۰، ۱۱)، `05-DECISIONS.md` بخش ۹ مورد ۶، S04 بخش‌های ۳.۱ و ۴.۲، S05 بخش‌های ۴.۴ و ۴.۸ |

## ۱. هدف
فهرست رسمی استان و شهر را به‌عنوان **داده مرجع سراسری** در دیتابیس می‌گذارد و دو چیز به بقیه سیستم می‌دهد: endpointهای سبک و کش‌شده برای انتخابگر استان→شهر (S04) و کلید خارجی معتبر برای آدرس مشتری (S09) و snapshot آدرس فاکتور (S13). تصمیم‌ها: سطح **شهر** (نه شهرستان)، استان اول و شهر بعد از آن.

## ۲. خارج از محدوده
- آدرس کامل، کدپستی و ویرایش مشتری (S09/S13)؛ این بخش فقط استان/شهر و ابزار انتخاب را می‌دهد.
- شهرستان/بخش/روستا، مختصات جغرافیایی، نقشه و فاصله.
- رابط مدیریت ادمین برای ویرایش استان/شهر (به‌روزرسانی فقط با import فایل جدید).
- ترجمه انگلیسی نام‌ها؛ جستجوی فازی و alias نام‌های قدیمی (فقط تطابق دقیق بعد از نرمال‌سازی).

## ۳. مدل داده
جدول‌های **مرجع سراسری** هستند: **بدون `shop_id` و بدون `uid`** (استثنای آگاهانه از N1 و MASTER بخش ۵؛ داده حساس نیستند، URL با uid ندارند و بین همه فروشگاه‌ها مشترک‌اند؛ تست معماری S05 فقط جدول‌های با `shop_id` را بررسی می‌کند). پول و تاریخ ندارند.

### ۳.۱ `provinces`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `name` | string(60) | — | — | نام نمایشی |
| `normalized_name` | string(60) | — | — | **unique**؛ خروجی `Normalizer::normalizeText(name)` |
| `slug` | string(80) | — | — | **unique**؛ `normalized_name` با فاصله→`-` |
| `source_code` | string(20) | بله | — | **unique** (چند null مجاز)؛ شناسه پایدار منبع |
| `sort_order` | unsignedSmallInteger | — | 0 | ترتیب الفبای فارسی (بخش ۴.۲) |
| `is_active` | boolean | — | `true` | ایندکس `(is_active, sort_order)` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | UTC |

### ۳.۲ `cities`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `province_id` | unsignedBigInteger | — | — | FK → `provinces.id`، `restrictOnDelete` |
| `name` | string(100) | — | — | |
| `normalized_name` | string(100) | — | — | |
| `slug` | string(120) | — | — | **unique `(province_id, slug)`** |
| `county` | string(80) | بله | — | نام شهرستان؛ فقط برای تمایز نام‌های تکراری در یک استان |
| `source_code` | string(32) | بله | — | **unique** (چند null مجاز) |
| `sort_order` | unsignedInteger | — | 0 | ترتیب در استان |
| `is_active` | boolean | — | `true` | ایندکس `(province_id, is_active, sort_order)` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | UTC |

قید یکتایی اضافه: `UNIQUE (province_id, normalized_name, (coalesce(county, '')))` (ایندکس عبارتی PostgreSQL). ایندکس `pg_trgm` لازم نیست (حداکثر چند‌ده تا صد ردیف در هر استان و فیلتر در PHP). ستون رزروشده فاز ۲ ندارد.

### ۳.۳ فایل داده و شکل ورودی
- مسیر: `database/data/geo/iran-divisions.csv` (UTF-8 بدون BOM، جداکننده `,`، سرستون الزامی) + `database/data/geo/SOURCE.md`.
- ستون‌ها: `province_code` (اختیاری)، `province_name` (الزامی)، `city_code` (اختیاری)، `city_name` (الزامی)، `county` (اختیاری). ستون‌های اضافه نادیده گرفته می‌شوند.
- `SOURCE.md` **الزامی** است و باید این‌ها را داشته باشد: ناشر، سال/تاریخ snapshot، تاریخ دریافت، آدرس منبع، **مجوز یا شرایط استفاده (متن یا لینک)**، SHA-256 فایل، و هر تبدیلی که روی آن انجام شده.
- `database/data/geo/sample.csv`: ۵ استان و ۱۲ شهر نمونه (دست‌نویس، فقط برای local/CI/dev). در production استفاده نمی‌شود.

#### وضعیت منبع داده (نتیجه بررسی مجوز، ۱۶ آذر ۱۴۰۵)
- ریپوهای بررسی‌شده با برچسب MIT (`MrAlfak/List-of-provinces-and-cities-of-Iran` و `ildrm/iranian-cities-with-symbolic-elements`) در فایل `LICENSE` خودشان MIT هستند، **ولی همان ریپوها صریحاً می‌گویند خود داده از snapshot مرکز آمار ایران (۱۴۰۲) در ریپوی `sajaddp/list-of-cities-in-Iran` با مجوز GPL-3.0 مشتق شده است**؛ یعنی MIT فقط شامل کد و مستندات است.
- ناشر رسمی: مرکز آمار ایران (`amar.org.ir/geo`). مجوز بازاستفاده از این منبع در ریپوهای بررسی‌شده نوشته نشده است.
- **نتیجه:** دیتاستی با مجوز MIT/CC0 که برای خود داده روشن باشد پیدا نشد. طبق تصمیم تأییدشده، فایل را مالک تأمین می‌کند (پیش‌فرض)، یا مالک آگاهانه استفاده از داده مشتق‌شده با GPL-3.0 را می‌پذیرد (تصمیم حقوقی؛ این سند توصیه حقوقی نیست). تا رسیدن فایل، توسعه و CI با `sample.csv` پیش می‌رود و **S06 در production قابل‌استقرار نیست**.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ ایمپورت (`php artisan geo:import`)
1. گزینه‌ها: `--path=` (پیش‌فرض: `iran-divisions.csv`؛ در `local`/`testing` اگر نبود `sample.csv`؛ در production نبودن فایل ⇒ شکست)، `--dry-run` (فقط گزارش)، `--expect-provinces=` (پیش‌فرض `config('joorsa.geo.expect_provinces')` = ۳۱ و در حالت sample غیرفعال).
2. همه چیز در **یک تراکنش**؛ هر خطای اعتبارسنجی ⇒ rollback و هیچ تغییری. اعتبارسنجی‌ها: سرستون درست؛ `province_name`/`city_name` خالی نباشد؛ تعداد استان‌ها برابر مقدار انتظار؛ هر استان حداقل یک شهر؛ **هیچ استانی بیش از ۳۰۰ شهر** (سقف قرارداد S04)؛ حداقل کل شهرها `config('joorsa.geo.min_cities')` = ۱٬۳۰۰ (در sample غیرفعال)؛ کاراکتر عربی `ي/ك` و فاصله‌های اضافه **در نام ذخیره‌شده نرمال می‌شود** (`name` با `Normalizer::clean` (S05)؛ `normalized_name` با `normalizeText`).
3. **Idempotent و upsert:** کلید تطبیق استان: `source_code` اگر هست وگرنه `normalized_name`؛ شهر: `source_code` اگر هست وگرنه `(province_id, normalized_name, county)`. اجرای دوباره روی همان فایل: هیچ `id` تغییر نمی‌کند و هیچ ردیفی اضافه نمی‌شود.
4. **هیچ‌وقت حذف نمی‌شود:** ردیفی که در فایل جدید نیست `is_active=false` می‌شود (مشتریان قدیمی به آن ارجاع دارند)؛ دوباره ظاهر شد ⇒ فعال. تغییر نام با `source_code` یکسان ⇒ به‌روزرسانی نام.
5. **slug:** `normalized_name` با فاصله→`-`؛ تکرار در همان استان ⇒ `-` + slug شهرستان؛ باز هم تکرار ⇒ `-2`, `-3`.
6. پایان موفق: `Settings::set('geo.dataset_version', <۱۲ کاراکتر اول SHA-256 محتوای نرمال‌شده>)`؛ بدون تغییر محتوا ⇒ نسخه تغییر نمی‌کند. خروجی کنسول: تعداد استان/شهر جدید، به‌روزرسانی‌شده، غیرفعال، فعال‌شده.
7. `GeoSeeder` همین دستور را اجرا می‌کند و در `DatabaseSeeder` **همیشه** (حتی production) فراخوانده می‌شود، چون داده مرجع لازم است.

### ۴.۲ ترتیب
`sort_order` با `\Collator::create('fa_IR')` (افزونه `intl` از S01) هنگام import محاسبه و ذخیره می‌شود؛ ترتیب همه جا (endpointها و Blade) از ستون است نه از مرتب‌سازی دیتابیس (کالیشن پیش‌فرض Postgres برای فارسی قابل‌اتکا نیست). نتیجه: «آ…» قبل از «ا…»، «پ» بعد از «ب».

### ۴.۳ خواندن و کش (`Geo\Queries\GeoQueries`)
- `provinces(): array<{id,name}>` و `cities(int $provinceId, ?string $q): array<{id,name,hint}>` فقط ردیف‌های `is_active`.
- کش Redis با کلید شامل نسخه: `geo:v{version}:provinces` و `geo:v{version}:cities:{provinceId}` (TTL ۳۰ روز)؛ تغییر `geo.dataset_version` کش را عملاً باطل می‌کند.
- `q` سمت سرور: `normalizeText(q)` (حداکثر ۴۰ کاراکتر) و فیلتر «شامل» روی `normalized_name` در PHP؛ ترتیب نتایج: شروع‌شدن با عبارت، سپس شامل‌شدن.
- **`hint`** (شهرستان) فقط وقتی پر می‌شود که نام شهر **در همان استان** تکراری باشد؛ وگرنه `null`.

### ۴.۴ تحویل (endpointها)
قرارداد S04 بخش ۳.۱: `{ "items": [ { "value": "<id>", "label": "<name>", "hint": null } ] }`.
- `GET /geo/provinces`: همه استان‌های فعال.
- `GET /geo/cities?province_id={id}&q={text}`: `province_id` الزامی و عدد صحیح مثبت؛ استان ناموجود/غیرفعال یا نامعتبر ⇒ `422 VALIDATION_FAILED` با `fields.province_id`؛ `q` اختیاری.
- هدرها: `Cache-Control: public, max-age=86400, stale-while-revalidate=604800`، `ETag: W/"{version}-{key}"` و پاسخ `304` برای `If-None-Match`. **بدون کوکی** (`Set-Cookie` هرگز).
- مسیرها در گروه `public` (بدون session/CSRF/کوکی) با `throttle:static`.

### ۴.۵ اعتبارسنجی و برچسب
- **`Geo\Rules\CityInProvince($provinceId, ?int $keepCityId = null)`:** شهر وجود دارد، **متعلق به همان استان** است و فعال است؛ استثنا: `keepCityId` (فرم ویرایش وقتی شهر قدیمی غیرفعال شده). نقض ⇒ `validation.city_in_province`.
- قاعده `exists:provinces,id` برای استان با `is_active=true` (همان `Geo\Rules\ActiveProvince`).
- **`Geo\Support\GeoLabel::format(?int $provinceId, ?int $cityId): ?string`**: «شهر، استان» (مثلاً «ری، تهران»)؛ اگر نام شهر و استان برابر باشد فقط یک‌بار («تهران»)؛ برای ردیف **غیرفعال هم** برچسب می‌دهد؛ شناسه ناموجود ⇒ `null`.
- **`Geo\Support\GeoResolver`** (برای S21 import): `findProvince(string $name): ?Province` و `findCity(int $provinceId, string $name): ?City` با تطابق دقیق روی `normalized_name` (بدون فازی)؛ نتیجه مبهم (دو شهر هم‌نام با شهرستان متفاوت) ⇒ `null`.

### ۴.۶ جزء Blade `<x-geo.province-city>`
فیلدهای استان و شهر را با `ui.select` (S04) سیم‌کشی می‌کند تا بخش‌های S08/S09/S13 دوباره‌کاری نکنند.
- props: `province-name` (پیش‌فرض `province_id`)، `city-name` (پیش‌فرض `city_id`)، `province-value`, `city-value`, `required`, `disabled`.
- **استان:** `ui.select` **local** با همه استان‌ها (حدود ۳۱ گزینه، رندر سمت سرور، بدون fetch)، جستجوپذیر.
- **شهر:** `ui.select` remote با `source="/geo/cities"`, `source-param="province_id"`, `depends-on="#{province-id}"`؛ تا انتخاب استان غیرفعال با راهنمای `select.dependent_hint` (والد = «استان»).
- در فرم ویرایش، `selected-label` شهر از `GeoLabel` پر می‌شود تا متن محرک بدون انتظار برای fetch نمایش داده شود.
- خطاهای `province_id` و `city_id` زیر هر فیلد (`ui.field`).

## ۵. مسیرها و دسترسی
| متد | مسیر | نام | مجوز / Policy | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/geo/provinces` | `geo.provinces` | عمومی، گروه `public` (بدون session) | `static` | فهرست استان‌ها؛ ETag/۳۰۴ |
| GET | `/geo/cities` | `geo.cities` | عمومی، گروه `public` | `static` | `?province_id=&q=`؛ ETag/۳۰۴ |

داده عمومی و بدون PII است؛ هیچ مسیر نوشتن وجود ندارد. تنها راه تغییر داده `geo:import` است (CLI).

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)
جریان کاربر:
```
استان [ انتخاب کنید ▾ ]      ← sheet با جستجو، ۳۱ گزینه
شهر   [ اول استان رو انتخاب کنید ]  (غیرفعال)
   ↓ انتخاب «اصفهان»
شهر   [ انتخاب کنید ▾ ]      ← بارگذاری ۱۱۴ شهر (اسکلت کوتاه)، جستجو
```
- `/_ui/select` (S04) یک نمونه واقعی با `<x-geo.province-city>` و داده sample/واقعی اضافه می‌کند؛ endpointهای ساختگی S04 برای شبیه‌سازی کندی و خطا (`slow=1`, `fail=1`) می‌مانند.

## ۷. حالت‌ها
| حالت | رفتار |
|---|---|
| بارگذاری شهرها | اسکلت ردیف‌ها در sheet (S04)؛ با کش مرورگر عملاً آنی |
| خالی | «چیزی پیدا نشد؛ املای دیگه‌ای امتحان کنید.» (S04) |
| خطای endpoint/شبکه | پیام + «تلاش دوباره»؛ مقدار قبلی از بین نمی‌رود (S04) |
| استان انتخاب‌نشده | شهر غیرفعال با راهنما |
| شهر قدیمی غیرفعال‌شده در فرم ویرایش | برچسب نمایش داده می‌شود؛ تا تغییر استان معتبر می‌ماند (`keepCityId`) |
| فایل داده ناقص در import | شکست کامل با پیام روشن، بدون تغییر دیتابیس |

## ۸. متن‌ها
`lang/fa/geo.php` (لحن `02`، «شما»):

| کلید | متن |
|---|---|
| `province.label` | استان |
| `city.label` | شهر |
| `province.placeholder` | استان را انتخاب کنید |
| `city.placeholder` | شهر را انتخاب کنید |
| `city.disabled_hint` | اول استان رو انتخاب کنید |
| `city.duplicate_hint` | شهرستان :county |

`lang/fa/validation.php`: `city_in_province` «شهر انتخاب‌شده در این استان نیست؛ دوباره انتخاب کنید.»، `active_province` «استان انتخاب‌شده معتبر نیست.»

خروجی CLI (فارسی با شناسه‌های انگلیسی): «۳۱ استان و ۱٬۴۵۰ شهر خوانده شد؛ ۰ جدید، ۰ به‌روزرسانی، ۰ غیرفعال.»

## ۹. رویدادها و ممیزی
رویداد دامنه‌ای ندارد. اجرای `geo:import` یک خط لاگ ساخت‌یافته (`geo.imported` با شمارنده‌ها و `dataset_version`) می‌نویسد؛ ردیف `audit_logs` لازم نیست چون CLI توسط مالک/استقرار اجرا می‌شود و نام جدید `AuditAction` اضافه نمی‌کنیم.

## ۱۰. امنیت و عملکرد
- **مسیرها:** فقط خواندنی، پارامتر `province_id` عدد صحیح محدود و `q` حداکثر ۴۰ کاراکتر؛ `throttle:static`؛ پاسخ بدون کوکی و بدون PII؛ خروجی JSON با escape استاندارد (S04 با `textContent` رندر می‌کند).
- **یکپارچگی:** import تراکنشی، حذف ممنوع، FK با `restrictOnDelete`.
- **عملکرد:** هر پاسخ از Redis؛ حجم پاسخ شهرها ≤ ۱۲ کیلوبایت خام (≈ ۳ کیلوبایت gzip)؛ مرورگر ۲۴ ساعت کش می‌کند و با ETag اعتبارسنجی؛ هیچ کوئری دیتابیس روی مسیر کش‌شده.
- **حریم خصوصی:** هیچ داده مشتری در این بخش نیست.

## ۱۱. معیارهای پذیرش
- [ ] `php artisan migrate:fresh --seed` با `sample.csv` در local/CI موفق است و فقط ۵ استان و ۱۲ شهر می‌سازد؛ در production بدون `iran-divisions.csv` `geo:import` با پیام روشن **شکست می‌خورد** و DB را تغییر نمی‌دهد.
- [ ] با فایل واقعی: ۳۱ استان، حداقل ۱٬۳۰۰ شهر، هیچ استانی بیش از ۳۰۰ شهر؛ هیچ `ي/ك` عربی یا فاصله اضافه در `name`؛ `normalized_name` برای همه ردیف‌ها پر است.
- [ ] اجرای دوباره `geo:import` روی همان فایل: هیچ `id` عوض نمی‌شود، تعداد ردیف‌ها ثابت و `geo.dataset_version` بدون تغییر است؛ فایل با یک شهر کمتر ⇒ همان شهر `is_active=false` (حذف نشده)؛ برگشتن شهر ⇒ دوباره فعال با همان `id`.
- [ ] فایل با سرستون غلط، نام خالی، تعداد استان اشتباه یا استان بدون شهر ⇒ شکست کامل بدون هیچ تغییری (`--dry-run` فقط گزارش می‌دهد).
- [ ] ترتیب فارسی: نام‌های «آ…» قبل از «ا…» و «پ» بعد از «ب» در `provinces`؛ همین ترتیب در پاسخ endpoint و `<x-geo.province-city>`.
- [ ] `GET /geo/provinces` و `GET /geo/cities?province_id=` قرارداد S04 (`items[].value/label/hint`) را برمی‌گردانند؛ هدر `Cache-Control: public, max-age=86400…`، `ETag` و بدون `Set-Cookie`؛ درخواست با `If-None-Match` ⇒ `304`.
- [ ] `province_id` غایب، غیرعددی یا ناموجود ⇒ `422` با `fields.province_id`؛ `q=يزد` (با «ي» عربی) شهر/استان «یزد» را پیدا می‌کند؛ `q` بیش از ۴۰ کاراکتر ⇒ ۴۲۲.
- [ ] `hint` فقط برای نام تکراری در همان استان پر است (و برای بقیه `null`)؛ دو شهر هم‌نام با شهرستان متفاوت هر دو در لیست‌اند و `slug` هر دو یکتاست.
- [ ] `CityInProvince`: شهر استان دیگر، شهر غیرفعال و شهر ناموجود رد می‌شوند؛ با `keepCityId` شهر غیرفعال قدیمی در ویرایش معتبر می‌ماند.
- [ ] `GeoLabel::format` برای «ری/تهران» ⇒ «ری، تهران»، برای «تهران/تهران» ⇒ «تهران»، برای شهر غیرفعال ⇒ برچسب می‌دهد، برای شناسه ناموجود ⇒ `null`.
- [ ] `<x-geo.province-city>` در ۳۶۰ و ۱۲۸۰: شهر تا انتخاب استان غیرفعال؛ تغییر استان شهر را پاک و لیست جدید را بارگذاری می‌کند؛ در حالت ویرایش متن شهر **بدون** انتظار برای fetch نمایش داده می‌شود؛ بعد از اولین بار، تکرار انتخاب همان استان درخواست شبکه‌ای نمی‌فرستد (کش مرورگر/حافظه).
- [ ] `composer check` سبز؛ `npm ls vue` خالی؛ هیچ درخواست خارجی؛ `SOURCE.md` با تمام فیلدهای بخش ۳.۳ موجود است (برای فایل واقعی).

## ۱۲. پلن کامیت (پیشنهادی)
1. `feat(geo): add provinces and cities migrations`
2. `feat(geo): add models with active scope and slug rules`
3. `feat(geo): add division importer with validation and upsert`
4. `feat(geo): add geo:import command, seeder and sample dataset`
5. `feat(geo): add cached queries and dataset version`
6. `feat(geo): add public provinces and cities endpoints with etag`
7. `feat(geo): add city rule, label formatter and resolver`
8. `feat(geo): add province-city blade component`
9. `feat(ui): add real geo demo to local style guide`
10. `docs(geo): add data source notes`

## ۱۳. DemoSeeder و داده نمونه
`GeoSeeder` seeder واقعی است (نه دمو). در local/CI با `sample.csv`: ۵ استان (تهران، اصفهان، خراسان رضوی، فارس، آذربایجان شرقی) و ۱۲ شهر، شامل **یک جفت شهر هم‌نام با شهرستان متفاوت** برای آزمودن `hint`. DemoSeeder‌های بعدی (S08 به بعد) از همین داده استفاده می‌کنند.

## ۱۴. سوال‌های باز / فرض‌ها
1. **تصمیم مالک — منبع داده (مانع استقرار، نه مانع توسعه):**
   - گزینه الف (پیش‌فرض): شما فایل را از منبع رسمی (مرکز آمار ایران یا وزارت کشور) تهیه و شرایط استفاده را تأیید می‌کنید؛ من آن را به CSV بخش ۳.۳ تبدیل و `SOURCE.md` را کامل می‌کنم.
   - گزینه ب: استفاده آگاهانه از داده مشتق‌شده با GPL-3.0 (تصمیم حقوقی شماست).
2. **فرض:** داده در حد snapshot سال ۱۴۰۲ کافی است؛ تغییرات تقسیمات بعدی با import فایل تازه اعمال می‌شود (بدون رابط ادمین در فاز ۱).
3. **فرض:** `config/joorsa.php` کلیدهای `geo.expect_provinces` (۳۱) و `geo.min_cities` (۱۳۰۰) را می‌گیرد.
4. **فرض:** `ui.select` (S04) باید prop `selected-label` را داشته باشد (برای نمایش فوری مقدار در حالت remote)؛ در همین بخش به S04 اضافه شد.
