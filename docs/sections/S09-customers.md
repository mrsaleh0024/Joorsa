# S09 — مشتری‌ها

| | |
|---|---|
| **شناسه / برنچ** | `S09` · `feat/s09-customers` |
| **فاز / حجم** | 1A · M |
| **وابسته به** | S08 (مجوزها، فروشگاه جاری)؛ از S05 (helperهای شماره/نرمال‌سازی، رویداد، ممیزی)، S06 (`<x-geo.province-city>`) و S03/S04 (چیپ، بج، sheet، empty-state) استفاده می‌کند |
| **ماژول‌ها** | `Customers` (+ `Support\Social`) |
| **مطالعه اجباری** | `00-MASTER.md` (N1، N9–N12، N18؛ بخش‌های ۵، ۶، ۸، ۱۰)، `03-PRODUCT-SCOPE.md` بخش‌های ۷، ۹، ۱۰، `05-DECISIONS.md` (بخش‌های ۱، ۴، ۹)، `02-COPY-GUIDE.md` (برچسب‌ها، حالت خالی، toast)، S05 (بخش‌های ۴.۲، ۴.۸)، S06 (بخش ۴.۶)، S08 (بخش‌های ۴.۲ و ۴.۳) |

## ۱. هدف
فهرست مشتری‌های هر فروشگاه: ساخت و ویرایش سریع، **یکتایی شماره در فروشگاه**، جستجوی فازی فارسی، فیلتر با چیپ، برچسب و یادداشت، **«پیام نده»**، **ثبت رضایت** (`consents`)، **ماسک شماره** برای نقش‌های بدون `customers.view_phone` و صفحه جزئیات با تایم‌لاین جایگاه‌دار. این بخش مرجع «مشتری» برای فاکتور، استعلام، ورود سوابق و فرصت‌هاست؛ Actionهای عمومی آن را همه صدا می‌زنند.

## ۲. خارج از محدوده
- آمار و ارزش مشتری، سلامت، علاقه‌ها و کارت هوشمند (S22/S23/S25/S28)؛ اینجا فقط جایگاه و قرارداد تایم‌لاین.
- ورود/خروج انبوه (S21)، دسته‌های ذخیره‌شده (S24)، قالب پیام و صف پیگیری (S26/S27)، فاکتور (S11).
- **حذف دائمی** و ناشناس‌سازی مشتری، ادغام مشتری‌های تکراری، تعیین مشتری پرریسک (S28).
- OTP/تأیید شماره (`phone_verified_at` همیشه null).

## ۳. مدل داده
همه جدول‌ها tenant-owned (`BelongsToShop`)، `timestampTz(6)` UTC، enum با `CHECK`.

### ۳.۱ `customers`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `uid` | char(26) | — | — | unique؛ `HasUid` |
| `shop_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete` |
| `phone` | char(11) | — | — | نرمال؛ `CHECK (phone ~ '^09[0-9]{9}$')`؛ **unique `(shop_id, phone)`** |
| `phone_hash` | char(64) | — | — | HMAC-SHA256 (`Phone::hash`)؛ ایندکس (هویت مشترک آینده) |
| `name` | string(80) | بله | — | بعد از `Normalizer::clean`؛ null = «بدون نام» |
| `recipient_phone` | char(11) | بله | — | همان `CHECK` |
| `province_id` | unsignedBigInteger | بله | — | FK → `provinces` `restrictOnDelete` |
| `city_id` | unsignedBigInteger | بله | — | FK → `cities` `restrictOnDelete`؛ `CHECK (city_id IS NULL OR province_id IS NOT NULL)` |
| `address` | string(500) | بله | — | |
| `postal_code` | char(10) | بله | — | `CHECK (postal_code ~ '^[0-9]{10}$')` |
| `instagram_id`, `telegram_id`, `bale_id`, `eitaa_id` | string(32) | بله | — | شکل کانونی `SocialHandle` |
| `tags` | jsonb | — | `'[]'` | آرایه رشته؛ ≤ ۱۰ مورد، هرکدام ≤ ۲۴ نویسه؛ ایندکس GIN `jsonb_path_ops` |
| `note` | string(1000) | بله | — | |
| `source_label` | string(60) | بله | — | منبع آشنایی (در S14 هم پر می‌شود) |
| `contact_status` | string(16) | — | `'allowed'` | `CHECK` (`allowed`,`do_not_contact`) |
| `contact_status_changed_at` | timestampTz(6) | بله | — | |
| `marketing_consent` | boolean | — | `false` | مشتق از آخرین ردیف `consents` |
| `phone_verified_at` | timestampTz(6) | بله | — | در v1 همیشه null |
| `phone_suspect_at` | timestampTz(6) | بله | — | با نتیجه `wrong_number` (S18) پر؛ با ویرایش شماره پاک |
| `search_text` | text | — | `''` | **بدون شماره**؛ نام + برچسب‌ها + شهر + استان + آیدی‌ها + منبع؛ `Normalizer::searchText` |
| `archived_at` | timestampTz(6) | بله | — | جایگزین حذف (بخش ۴.۶) |
| `created_by_membership_id` | unsignedBigInteger | بله | — | FK `nullOnDelete` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | |

**ایندکس‌ها:** unique `(shop_id, phone)`؛ جزئی `(shop_id, created_at DESC, id DESC) WHERE archived_at IS NULL` (فهرست پیش‌فرض)؛ جزئی `(shop_id) WHERE contact_status = 'do_not_contact'`؛ `(shop_id, city_id)`؛ `(phone_hash)`؛ GIN `search_text gin_trgm_ops`؛ GIN `phone gin_trgm_ops`؛ GIN `tags jsonb_path_ops`.

**بررسی خودکار در migration:** پیش از ساخت ایندکس‌ها، `similarity('نیلوفر','نیلوفرا') > 0` سنجیده می‌شود؛ اگر `0` بود migration با پیام روشن شکست می‌خورد («pg_trgm برای حروف فارسی نیاز به پایگاه‌داده با `LC_CTYPE` یونیکد دارد؛ پایگاه‌داده را با `C.UTF-8` یا `en_US.UTF-8` بسازید»).

### ۳.۲ `consents` (دفتر رضایت؛ فقط افزودنی)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `shop_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete` |
| `customer_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete`؛ ایندکس `(customer_id, kind, recorded_at DESC)` |
| `kind` | string(12) | — | `'marketing'` | `CHECK` (`marketing`) |
| `granted` | boolean | — | — | |
| `source` | string(12) | — | — | `CHECK` (`public_form`,`seller`,`import`,`opt_out`) |
| `invoice_id` | unsignedBigInteger | بله | — | بدون FK در S09؛ FK را S11 اضافه می‌کند |
| `recorded_by_membership_id` | unsignedBigInteger | بله | — | FK `nullOnDelete` |
| `recorded_at` | timestampTz(6) | — | `now()` | |

بدون `updated_at` و ویرایش. آخرین ردیف هر `(customer_id, kind)` تعیین‌کننده است و `customers.marketing_consent` را همان تراکنش همگام می‌کند.

### ۳.۳ Registry و پیکربندی
مقدارهای جدید (به Registry اضافه شد): `consent.kind` = `marketing`؛ `consent.source` = `public_form`, `seller`, `import`, `opt_out`؛ `customer.creation_source` = `seller`, `public_form`, `lead`, `import` (فقط در payload رویداد). morph alias: `customer`. `config/joorsa.php`: `customers.page_size=30`، `customers.search_limit=50`، `customers.tags_max=10`، `customers.tag_length=24`، `customers.similarity_threshold=0.3`.

### ۳.۴ `SocialHandle` مشترک
نرمال‌ساز آیدی شبکه‌ها (قواعد S08 بخش ۴.۵) در **`Support\Social\SocialHandle`** قرار می‌گیرد تا S08 (فروشگاه) و S09 (مشتری) هر دو از آن استفاده کنند: `normalize(SocialNetwork $n, ?string $input): ?string`، `isValid`، `url(SocialNetwork, string): string`. `SocialNetwork` = `instagram`, `telegram`, `bale`, `eitaa`.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ فیلدها و اعتبارسنجی
- **شماره** (اجباری): `ir_mobile` بعد از نرمال‌سازی؛ **یکتا در فروشگاه (شامل بایگانی‌شده‌ها)**. **نام**: اختیاری، ۲ تا ۸۰ نویسه.
- **شماره گیرنده**: اختیاری؛ برابر شماره مشتری ⇒ خطا `recipient_same`.
- **استان/شهر**: هر دو یا هیچ؛ `ActiveProvince` و `CityInProvince(keepCityId)` (S06). **آدرس** ≤ ۵۰۰؛ **کدپستی** ۱۰ رقم.
- **آیدی‌ها**: `SocialHandle`؛ نامعتبر ⇒ `social_id`.
- **برچسب‌ها**: هرکدام با `clean`، بدون `,`، ۱ تا ۲۴ نویسه؛ تکراری (بعد از `normalizeText`) یکی می‌شود؛ حداکثر ۱۰.
- **یادداشت** ≤ ۱۰۰۰؛ **منبع آشنایی** ≤ ۶۰.
- مقدارهای ارسال‌نشده دست‌نخورده می‌مانند؛ `null` صریح مقدار را پاک می‌کند.
- **`search_text`** هنگام هر نوشتن بازسازی می‌شود (نام، برچسب‌ها، نام شهر و استان از S06، آیدی‌ها، منبع؛ **بدون شماره و بدون آدرس**).

### ۴.۲ یکتایی شماره و `FindOrCreate`
- ساخت با شماره‌ای که در همین فروشگاه هست (حتی بایگانی‌شده یا شرط رقابتی دیتابیس) ⇒ `CUSTOMER_PHONE_EXISTS` روی فیلد `phone` با `meta.customer_uid` و (برای بایگانی‌شده) `meta.archived=true`؛ UI «بازش کنم؟» یا برای بایگانی‌شده «برگردونمش؟».
- **`FindOrCreateCustomer`** (برای S11/S13/S16/S21): با شماره نرمال، مشتری موجود را برمی‌گرداند و **فقط فیلدهای خالی** (`name`, `province/city`, `address`, `postal_code`, `recipient_phone`, آیدی‌ها, `source_label`) را پر می‌کند؛ هرگز `phone`, `contact_status`, `tags`, `note` را بازنویسی نمی‌کند. بایگانی‌شده ⇒ **بازگردانی** (`archived_at=null`) چون مشتری دوباره فعال شده؛ `contact_status` همان می‌ماند. خروجی `{customer, created, restored}`. اگر مشتری تیک رضایت زده، `RecordConsent` ثبت می‌شود (تیک‌نزدن هرگز رضایت قبلی را لغو نمی‌کند).

### ۴.۳ ماسک شماره
- **منبع حقیقت:** `Customers\Presenters\CustomerPresenter`. بدون `customers.view_phone`: همه جا (HTML، JSON، لینک، `data-*`، title) فقط `۰۹۱۲•••۴۵۶۷` (S05 `Phone::mask`)؛ لینک‌های `tel:`/`sms:` و دکمه کپی شماره **رندر نمی‌شوند**.
- `Customer::$hidden = ['phone','phone_hash','recipient_phone']` تا در `toArray()/JSON` نیاید؛ view ها فقط از Presenter می‌خوانند (**تست معماری** `PhoneMaskTest`: grep روی `resources/views/modules/customers/**` برای `->phone` و `->recipient_phone` بیرون از Presenter شکست می‌خورد).
- بدون `customers.view_phone`: فیلدهای شماره و شماره گیرنده در فرم ویرایش **نمایش داده نمی‌شوند** و سرور مقدار ارسالی را نادیده می‌گیرد (حتی در درخواست دستکاری‌شده).
- ویرایش شماره: فقط با `customers.edit` **و** `customers.view_phone`؛ ثبت `phone_hash` تازه، `phone_suspect_at=null`، `phone_verified_at=null`، بررسی یکتایی و رویداد `customer.updated` (`changed` شامل `phone`).

### ۴.۴ جستجو
1. ورودی با `normalizeText`؛ حداقل ۲ نویسه؛ نتیجه حداکثر ۵۰ ردیف **بدون صفحه‌بندی** (پیام «نتیجه‌ها زیاد است؛ دقیق‌تر جستجو کنید»). نویسه‌های خاص `% _ \` در الگوی `ILIKE` escape می‌شوند.
2. **متن:** شرط `search_text ILIKE '%q%' OR search_text % q` با `pg_trgm.similarity_threshold = 0.3` (فقط داخل همان کوئری با `set_config(..., true)`).
3. **رقم:** ورودی فقط‌رقمی ≥ ۳ رقم: با `customers.view_phone` ⇒ `phone LIKE '%q%'` (و `recipient_phone`)؛ **بدون آن ⇒ فقط وقتی ۱۱ رقم کامل است** و تطبیق دقیق `phone = q` (جلوگیری از حدس رقم‌به‌رقم شماره از روی نتیجه). ترتیب: تطبیق دقیق شماره، شروع‌شدن `search_text` با عبارت، بیشترین `similarity`، جدیدتر.
4. با جستجو، فیلتر بایگانی/وضعیت هم اعمال می‌شود؛ بایگانی‌شده‌ها فقط با فیلتر «بایگانی‌شده».
5. `throttle:search` روی درخواست دارای `q`.

### ۴.۵ فهرست و فیلتر
- فیلتر چیپ **تک‌انتخابی**: همه (غیربایگانی) · پیام نده · رضایت دارد · شماره مشکوک · بایگانی‌شده. فیلترهای افزودنی: برچسب‌ها (چندتایی، «هرکدام»، با `tags ?| array[...]`) و استان/شهر (sheet).
- مرتب‌سازی پایدار `created_at DESC, id DESC` با **صفحه‌بندی keyset** (`cursor`) و ۳۰ ردیف؛ دکمه «بیشتر» قطعه HTML بعدی را fetch و اضافه می‌کند (بدون infinite-scroll خودکار). بالای فهرست تعداد کل فیلتر جاری («۱۲۴ مشتری»).
- ردیف: نام (یا «بدون نام»)، شماره (کامل/ماسک)، شهر، بج‌ها (پیام نده، شماره مشکوک)، حداکثر ۲ برچسب؛ اقدام‌های آیکونی فقط برای مجاز: تماس (`tel:`)، کپی شماره.

### ۴.۶ بایگانی به‌جای حذف
- «حذف» در UI = **بایگانی** (`archived_at`) با تأیید ندارد ولی **Undo** دارد: toast «مشتری حذف شد» + «برگرد» (کامپوننت `customer-undo.js` رویداد `joorsa:toast-action` را می‌گیرد و `restore` را POST می‌کند). ممیزی `customers.deleted` (`meta.mode='archive'`) و رویداد `customer.updated` (`changed=['archived_at']`).
- بایگانی‌شده: از فهرست پیش‌فرض، جستجو، دسته‌ها، فرصت‌ها و فاکتور جدید حذف می‌شود (Scope **`notArchived`** برای بخش‌های بعدی الزامی)؛ شماره همچنان رزرو است؛ **بازگردانی** از جزئیات یا فیلتر «بایگانی‌شده».
- بایگانی مشتری **بسته‌شدن فرصت‌های باز او** را (S17) از طریق همان رویداد `customer.updated` می‌خواهد.

### ۴.۷ «پیام نده»
- `BlockContact`/`AllowContact` (`customers.edit`): `contact_status`، `contact_status_changed_at`، رویدادهای `customer.contact_blocked`/`customer.contact_allowed`. بازگرداندن به «مجاز» با تأیید (خطر شکایت). برای S17/S27: `CUSTOMER_DO_NOT_CONTACT` هنگام تلاش برای پیگیری.
- بایگانی و «پیام نده» مستقل‌اند.

### ۴.۸ رضایت (`consents`)
- `RecordConsent(Customer, bool $granted, ConsentSource, Actor, ?int $invoiceId)`: ردیف جدید + همگام‌سازی `marketing_consent` در یک تراکنش؛ تغییر مقدار ⇒ رویداد `customer.updated` (`changed=['marketing_consent']`). درخواست هم‌مقدار با آخرین رضایت ردیف جدید نمی‌سازد.
- فروشنده فقط با `customers.edit` و سوییچ «رضایت دریافت پیام تبلیغاتی» (منبع `seller`) آن را عوض می‌کند. نمایش: «رضایت: ثبت‌شده» با منبع («از صفحه فاکتور» / «ثبت شما» / «از ورود سوابق») یا «ثبت‌نشده».
- رضایت **تراکنشی را محدود نمی‌کند** (قاعده `03` بخش ۷)؛ فقط نشان در صف پیگیری (S27).

### ۴.۹ تایم‌لاین جایگاه‌دار
- قرارداد: `Customers\Contracts\TimelineProvider::items(Customer $c, int $limit): iterable<TimelineItem>`؛ DTO `TimelineItem` = `at`, `icon`, `title`, `subtitle?`, `href?`. ارائه‌دهنده‌ها با تگ `customers.timeline` ثبت می‌شوند و فروشنده فقط آیتم‌های مجاز خودش را می‌بیند.
- **ارائه‌دهنده S09** از `domain_events` با `subject_type='customer'`: ساخته‌شدن (با منبع)، ویرایش، «پیام نده» فعال/مجاز، بایگانی/بازگردانی، تغییر رضایت. متن‌ها از `lang`؛ payload فاقد PII.
- ۳۰ مورد آخر، جدیدترین بالا، زمان با `jrelative`. S15/S27/S28 ارائه‌دهنده می‌افزایند.

### ۴.۱۰ Actionهای عمومی (برای سایر ماژول‌ها)
`CreateCustomer`، `UpdateCustomer`، `FindOrCreateCustomer`، `ArchiveCustomer`، `RestoreCustomer`، `BlockContact`، `AllowContact`، `RecordConsent`. همه `Actor` می‌گیرند، در تراکنش اجرا و رویداد ثبت می‌کنند. `CustomerData` DTO با «فیلد ارسال‌نشده ≠ null». رویداد `customer.created` (payload: `creation_source`) و `customer.updated` (payload: `changed` فقط نام فیلدها).

## ۵. مسیرها و دسترسی
| متد | مسیر | نام | مجوز / Policy | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/app/customers` | `app.customers.index` | `customers.view` | `search` با `q` | فهرست؛ `?cursor=` قطعه HTML بعدی |
| GET | `/app/customers/create` | `app.customers.create` | `customers.edit` | — | |
| POST | `/app/customers` | `app.customers.store` | `customers.edit` | — | `CUSTOMER_PHONE_EXISTS` |
| GET | `/app/customers/{customer}` | `app.customers.show` | `customers.view` + Policy | — | شامل بایگانی‌شده |
| GET/PUT | `/app/customers/{customer}/edit` · `/app/customers/{customer}` | `app.customers.edit` / `.update` | `customers.edit` + Policy | — | قفل خوش‌بینانه `_version` |
| POST | `/app/customers/{customer}/archive` · `/restore` | `app.customers.archive` / `.restore` | `customers.edit` | — | JSON هم می‌پذیرد (Undo) |
| POST | `/app/customers/{customer}/contact-block` · `/contact-allow` | `app.customers.contact.block` / `.allow` | `customers.edit` | — | |
| PUT | `/app/customers/{customer}/consent` | `app.customers.consent` | `customers.edit` | — | سوییچ |

`CustomerPolicy` از `ShopOwnedPolicy` (S08): `view`, `update`, `archive` ⇒ مجوز + `owns($customer)`؛ همه با `uid` و `ShopScope` (IDOR ⇒ ۴۰۴). فقط‌خواندنی‌ها (`viewer`, `packer`) دکمه‌های نوشتن را نمی‌بینند و مسیرها ۴۰۳ می‌دهند.

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)
**فهرست**
```
[ ⌕ اسم یا شماره ........ ]  [ ⚙ فیلتر ]
( همه ) پیام نده  رضایت دارد  شماره مشکوک  بایگانی‌شده     ← چیپ‌ها، اسکرول افقی
۱۲۴ مشتری
┌ نیلوفر مرادی             ۰۹۱۲•••۴۵۶۷  ┐   ← ماسک اگر مجوز نیست
│ تهران · [پیام نده] · #VIP #عمده    ☎ ⧉ │   ← فقط آیکون
└────────────────────────────────────────┘
[ بیشتر ]                       [ ＋ مشتری جدید ]
```
**فرم (ساخت/ویرایش)** سه گروه با تیتر: ۱) شماره، نام؛ ۲) آدرس ارسال: `<x-geo.province-city>`، آدرس، کدپستی، شماره گیرنده؛ ۳) بیشتر: آیدی‌ها، برچسب‌ها (`tags-input`: Enter/ویرگول اضافه، چیپ قابل‌حذف، پیشنهاد از ۲۰ برچسب پرتکرار فروشگاه)، یادداشت، منبع آشنایی، سوییچ رضایت. دکمه «ذخیره» در action bar.
**جزئیات:** سربرگ (نام، شماره + کپی/تماس، بج‌ها، منوی `⋯`: ویرایش، پیام نده، بایگانی)؛ کارت «اطلاعات تماس و آدرس»؛ «برچسب‌ها و یادداشت»؛ «رضایت و منبع»؛ جایگاه خریدها («هنوز خریدی ثبت نشده» + CTA «فاکتور جدید برای این مشتری» فقط اگر مسیر `app.invoices.create` هست و `invoices.create` دارد)؛ **تایم‌لاین**. stackهای Blade `customer_summary` و `customer_sections` برای S22/S28.
**sheet فیلتر:** برچسب‌ها (چیپ چندانتخابی) و استان/شهر.

## ۷. حالت‌ها
| صفحه | loading | خالی | خطا | موفق | آفلاین |
|---|---|---|---|---|---|
| فهرست | اسکلت ردیف | بدون مشتری: empty-state + CTA؛ بدون نتیجه جستجو/فیلتر: «چیزی پیدا نشد» | `ui.alert` + تلاش دوباره | — | بنر شبکه، فهرست قبلی می‌ماند |
| «بیشتر» | دکمه `loading` | دکمه پنهان | «بارگذاری نشد؛ دوباره امتحان کنید» | ردیف‌های تازه | همان |
| فرم | دکمه `loading` | — | خطای فیلد؛ `CUSTOMER_PHONE_EXISTS` با «بازش کنم؟» | toast + redirect | داده حفظ |
| جزئیات | — | تایم‌لاین خالی | ۴۰۴ | — | — |
| بایگانی | — | — | — | toast با «برگرد» | — |

## ۸. متن‌ها
`lang/fa/customers.php` (لحن «شما»؛ برچسب‌ها طبق 02):

| کلید | متن |
|---|---|
| `title` / `count` | مشتری‌ها / :n مشتری |
| `search.label` / `search.placeholder` | جستجوی مشتری / اسم یا شماره *(02)* |
| `search.too_many` | نتیجه‌ها زیاده؛ دقیق‌تر جستجو کنید. |
| `search.min` | حداقل ۲ حرف بنویسید. |
| `filter.all` / `.dnc` / `.consent` / `.suspect` / `.archived` | همه / پیام نده / رضایت دارد / شماره مشکوک / بایگانی‌شده |
| `filter.tags` / `.city` / `.title` | برچسب‌ها / استان و شهر / فیلتر |
| `empty.title` | هنوز مشتری ندارید |
| `empty.body` | مشتری‌ها اولین فاکتور، اینجا جمع می‌شن. یا همین الان مشتری‌های قبلی رو وارد کنید. *(02)* |
| `empty.cta` / `empty.import` | افزودن مشتری / ورود مشتری‌های قبلی |
| `empty.filtered` | با این فیلتر مشتری‌ای پیدا نشد. |
| `create.title` / `edit.title` / `save` | مشتری جدید / ویرایش مشتری / ذخیره |
| `phone.label` / `.hint` | شمارهٔ موبایل مشتری / پیگیری‌ها با همین شماره انجام می‌شه |
| `name.label` / `.hint` | نام مشتری / اختیاری؛ توی پیام‌ها استفاده می‌شه |
| `address.group` | آدرس ارسال |
| `address.label` / `.hint` | آدرس / محله، خیابان، پلاک و واحد |
| `postal.label` / `.hint` | کد پستی / ۱۰ رقم، بدون فاصله |
| `recipient.label` / `.hint` | شمارهٔ گیرنده (اگه فرق داره) / برای هماهنگی ارسال |
| `social.group` / `.hint` | آیدی‌ها / برای پیگیری از همون کانالی که مشتری ازش میاد |
| `tags.label` / `.hint` / `.placeholder` | برچسب‌ها / با Enter اضافه کنید؛ مثلاً «VIP» یا «عمده» / برچسب تازه |
| `note.label` / `.hint` | یادداشت / فقط خودتون و تیم می‌بینید |
| `source.label` / `.hint` | منبع آشنایی / مثلاً «اینستاگرام» یا «معرفی دوستان» |
| `consent.label` / `.hint` | رضایت دریافت پیام تبلیغاتی / فقط اگه خودش گفته یا تیک زده فعال کنید |
| `consent.granted` / `.none` | رضایت: ثبت‌شده / رضایت: ثبت‌نشده |
| `consent.source.public_form` / `.seller` / `.import` / `.opt_out` | از صفحه فاکتور / ثبت شما / از ورود سوابق / لغو توسط مشتری |
| `dnc.label` / `.hint` | پیام نده / با فعال‌کردنش هیچ فرصت یا پیگیری‌ای برای این مشتری ساخته نمی‌شه. |
| `dnc.allow_title` / `.allow_body` / `.allow_confirm` | دوباره پیام دادن مجاز بشه؟ / اگه خودش خواسته پیام نگیره، این کار شکایت می‌آره. / مجاز بشه |
| `badge.dnc` / `badge.suspect` / `badge.archived` | پیام نده / شماره مشکوک / بایگانی‌شده |
| `suspect.hint` | شماره قبلاً به‌عنوان اشتباه علامت خورده؛ بعد از ویرایش شماره، این علامت پاک می‌شه. |
| `phone.masked` | برای دیدن شماره کامل دسترسی ندارید. |
| `no_name` | بدون نام |
| `archive.toast` / `archive.undo` | مشتری حذف شد / برگرد *(02)* |
| `archive.restored` | مشتری برگشت. |
| `archive.action` / `restore.action` | حذف / بازگردانی |
| `archived_exists` | این شماره قبلاً حذف شده بود. برگردونمش؟ |
| `exists_open` | باز کردن مشتری |
| `detail.purchases` / `.purchases_empty` | خریدها / هنوز خریدی ثبت نشده. |
| `detail.new_invoice` | فاکتور جدید برای این مشتری |
| `timeline.title` / `.empty` | سابقه / هنوز اتفاقی ثبت نشده؛ از اولین فاکتور شروع می‌شه. |
| `timeline.created` | مشتری ساخته شد (:via) |
| `timeline.updated` / `.archived` / `.restored` | اطلاعات ویرایش شد / مشتری حذف شد / مشتری برگشت |
| `timeline.contact_blocked` / `.contact_allowed` | «پیام نده» فعال شد / پیام دادن دوباره مجاز شد |
| `timeline.consent_changed` | رضایت دریافت پیام تبلیغاتی عوض شد |
| `via.seller` / `.public_form` / `.lead` / `.import` | توسط شما / از صفحه فاکتور / از استعلام / از ورود سوابق |
| `toast.saved` / `.blocked` / `.allowed` | ذخیره شد / «پیام نده» فعال شد / پیام دادن مجاز شد |

`lang/fa/validation.php`: `recipient_same` «همون شمارهٔ خود مشتریه؛ لازم نیست دوباره بنویسید.»، `tags_max` «حداکثر ۱۰ برچسب می‌تونید بگذارید.»، `tag_length` «هر برچسب حداکثر ۲۴ حرف باشه.»، `tag_chars` «برچسب نباید ویرگول داشته باشه.»، `geo_pair` «استان و شهر رو با هم انتخاب کنید.». `attributes`: `recipient_phone`→«شمارهٔ گیرنده»، `postal_code`→«کد پستی»، `tags`→«برچسب‌ها».

## ۹. رویدادها و ممیزی
- **رویدادها (Registry):** `customer.created.v1` (`creation_source`)، `customer.updated.v1` (`changed`: نام فیلدها)، `customer.contact_blocked.v1`، `customer.contact_allowed.v1`؛ `subject_type='customer'`؛ بازیگر `membership` (یا `customer` برای `public_form` از S13). **بدون PII** (`PayloadGuard`).
- **ممیزی:** `customers.deleted` هنگام بایگانی (`meta.mode='archive'`). (بازگردانی، رضایت و ویرایش ممیزی جدا ندارند؛ رویداد کافی است.)
- **Registry جدید:** `consent.kind`, `consent.source`, `customer.creation_source`.

## ۱۰. امنیت و عملکرد
- **N1/IDOR:** `uid` + `ShopScope` + `CustomerPolicy`؛ آزمون دسترسی با uid فروشگاه دیگر.
- **حریم خصوصی:** ماسک ساختاری (Presenter + `$hidden` + تست معماری)؛ جستجوی رقمی بدون `view_phone` فقط با ۱۱ رقم کامل؛ شماره/آدرس/نام در لاگ و ممیزی نمی‌آید (`PiiScrubber`)؛ رضایت ثبت‌شده با منبع.
- **XSS:** همه فیلدهای آزاد (نام، برچسب، یادداشت، آدرس، منبع) در Blade با `{{ }}` و یادداشت با `nl2br(e())`.
- **Mass assignment:** فقط FormRequest با فهرست سفید؛ `phone` برای نقش ماسک‌شده نادیده.
- **عملکرد:** فهرست پیش‌فرض با ایندکس جزئی و keyset؛ جستجو ≤ ۵۰ ردیف با GIN؛ **p95 جستجو ≤ ۱۵۰ms و بارگذاری فهرست ≤ ۸۰ms روی ۲۰٬۰۰۰ مشتری**؛ شمارنده کل با یک `count(*)` همان فیلتر؛ پیشنهاد برچسب‌ها ۲۰ مورد پرتکرار با کش ۵ دقیقه‌ای Redis (کلید شامل `shop_id`)؛ بدون N+1 (شهر/استان با `with` یا join).
- **همزمانی:** `OptimisticLock` روی ویرایش؛ یکتایی شماره با قید دیتابیس.

## ۱۱. معیارهای پذیرش
**داده و یکتایی**
- [ ] migration روی دیتابیس با locale نامناسب با پیام روشن شکست می‌خورد (`similarity` فارسی = ۰)؛ روی دیتابیس درست سبز و همه ایندکس‌ها ساخته می‌شود.
- [ ] شماره با ارقام فارسی/`+98`/`0098` به یک مقدار نرمال می‌رسد؛ ساخت دوم ⇒ `CUSTOMER_PHONE_EXISTS` با `meta.customer_uid`؛ دو ساخت هم‌زمان ⇒ فقط یکی؛ شماره بایگانی‌شده ⇒ `meta.archived=true` و پیام «برگردونمش؟»؛ همان شماره در فروشگاه دیگر آزاد است.
- [ ] `customers.phone_hash` برابر `Phone::hash(phone)` است؛ ویرایش شماره `phone_hash` را به‌روز و `phone_suspect_at` را پاک می‌کند.
- [ ] استان بدون شهر یا شهر استان دیگر ⇒ خطا؛ آیدی `@Shop.Name` و `instagram.com/shop.name` یکسان ذخیره می‌شوند؛ ۱۱ برچسب یا برچسب ۲۵ حرفی یا دارای ویرگول ⇒ خطا؛ برچسب‌های «VIP» و «vip » یکی می‌شوند.
- [ ] `search_text` فاقد هر رقمِ شماره است و با تغییر نام/برچسب/شهر بازسازی می‌شود.

**ماسک و مجوز**
- [ ] نقش `viewer`/`packer`/`custom` بدون `customers.view_phone`: در HTML فهرست، جزئیات، فرم و پاسخ‌های JSON هیچ شماره کامل (و `tel:`/`sms:`/دکمه کپی) نیست؛ `PhoneMaskTest` سبز؛ ارسال `phone` در درخواست ویرایش نادیده گرفته می‌شود.
- [ ] نقش `sales` همه‌چیز را می‌بیند؛ `packer` بدون `customers.edit` دکمه‌ها و مسیرهای نوشتن را ۴۰۳ می‌بیند؛ uid مشتری فروشگاه دیگر ⇒ ۴۰۴ برای هر ۹ مسیر بخش ۵.
- [ ] جستجوی `۰۹۱۲۳` برای کاربر بدون `view_phone` هیچ نتیجه‌ای از شماره نمی‌دهد؛ جستجوی ۱۱ رقم کامل همان مشتری را پیدا می‌کند.

**جستجو و فهرست**
- [ ] جستجوی «نیلوفر»، «نیلوفر»(با ي/ی)، «نیلو»، غلط‌نوشت «نیلفر» و «۴۵۶۷» (برای مجاز) مشتری درست را می‌یابد؛ ورودی `100%` یا `a_b` بی‌خطا و بدون wildcard اضافه؛ ورودی ۱ حرفی ⇒ پیام حداقل؛ بیش از ۵۰ نتیجه ⇒ ۵۰ ردیف + پیام.
- [ ] چیپ‌ها: «پیام نده»، «رضایت دارد»، «شماره مشکوک»، «بایگانی‌شده» فقط ردیف‌های همان وضعیت؛ «همه» بایگانی‌شده ندارد؛ فیلتر برچسب «هرکدام» و استان/شهر درست و ترکیب‌پذیر.
- [ ] keyset: ۳۰ ردیف در هر صفحه، بدون تکرار/جاافتادگی هنگام افزودن مشتری جدید بین دو صفحه؛ شمارنده کل درست.
- [ ] روی ۲۰٬۰۰۰ مشتری (دستور local `joorsa:demo-customers --count=20000`): p95 جستجو ≤ ۱۵۰ms و فهرست ≤ ۸۰ms؛ `EXPLAIN` از ایندکس‌های GIN/جزئی استفاده می‌کند.

**رفتارها**
- [ ] بایگانی ⇒ از فهرست/جستجو/فیلتر «همه» حذف، ممیزی `customers.deleted`، رویداد `customer.updated`، toast با «برگرد» که با کلیک مشتری را برمی‌گرداند؛ شماره همچنان رزرو است؛ `FindOrCreateCustomer` برای شماره بایگانی‌شده آن را بازمی‌گرداند (`restored=true`) و `contact_status` را دست نمی‌زند.
- [ ] `FindOrCreateCustomer` روی مشتری موجود فقط فیلدهای خالی را پر می‌کند و `name`/`address` پر را بازنویسی نمی‌کند؛ شماره/برچسب/یادداشت/`contact_status` دست‌نخورده.
- [ ] «پیام نده» فعال ⇒ بج، رویداد `customer.contact_blocked`، نمایش در تایم‌لاین؛ بازگرداندن به مجاز تأیید می‌خواهد و رویداد `customer.contact_allowed` می‌دهد.
- [ ] رضایت: هر تغییر یک ردیف `consents` (`source=seller`) و همگام شدن `marketing_consent`؛ ثبت هم‌مقدار ردیف تازه نمی‌سازد؛ `FindOrCreate` با تیک رضایت ردیف `public_form` می‌نویسد؛ بدون تیک رضایت قبلی را لغو نمی‌کند.
- [ ] تایم‌لاین رویدادهای S09 را با متن فارسی و `jrelative` نشان می‌دهد، بیش از ۳۰ مورد را کوتاه می‌کند، و ارائه‌دهنده تگ‌شده دیگر آیتم خود را اضافه می‌کند (آزمون با ارائه‌دهنده ساختگی).
- [ ] ویرایش هم‌زمان در دو تب ⇒ دومی `CONFLICT`.

**UI و عمومی**
- [ ] فهرست، فرم و جزئیات در ۳۶۰ و ۱۲۸۰ بدون اسکرول افقی؛ فقط CTA اصلی آیکون+متن است و اقدام‌های ردیف آیکونی با `aria-label`؛ فوکوس خطا طبق S02؛ `tags-input` با کیبورد (Enter/Backspace/ویرگول) و صفحه‌خوان کار می‌کند.
- [ ] رویدادهای `customer.created/updated/contact_*` در `domain_events` با `subject_type='customer'` و بدون PII ثبت می‌شوند.
- [ ] `composer check` سبز؛ تست‌های معماری سبز؛ `npm ls vue` خالی؛ بدون درخواست خارجی؛ chunk `tags-input` ≤ ۳KB gz.

## ۱۲. پلن کامیت (پیشنهادی)
1. `feat(support): add social handle normalizer`
2. `feat(customers): add customers and consents migrations with trigram indexes`
3. `feat(customers): add customer model with hidden phone and search text builder`
4. `feat(customers): add create, update and find-or-create actions`
5. `feat(customers): add archive, restore and contact status actions`
6. `feat(customers): add consent ledger action`
7. `feat(customers): add presenter with phone mask and architecture test`
8. `feat(customers): add policy and form requests`
9. `feat(customers): add fuzzy search and chip filters with keyset paging`
10. `feat(customers): add customer list page`
11. `feat(customers): add customer form with tags input`
12. `feat(customers): add customer detail page and timeline contract`
13. `feat(customers): add undo for archive toast`
14. `feat(customers): add demo customers seeder and bulk command`

## ۱۳. DemoSeeder و داده نمونه
`CustomersDemoSeeder` (local): برای «فروشگاه نیلوفر» ۴۰ مشتری متنوع (با/بدون نام، با/بدون آدرس، برچسب‌های «VIP»/«عمده»/«خرید مجدد»، ۳ «پیام نده»، ۶ دارای رضایت، ۲ «شماره مشکوک»، ۲ بایگانی‌شده، ۲ شماره گیرنده متفاوت) و ۸ مشتری برای «کفش کیان». شماره‌ها الگوی `0912001xxxx` (ساختگی). دستور local `joorsa:demo-customers --shop= --count=` برای ساخت انبوه (تا ۲۰٬۰۰۰) جهت آزمون کارایی؛ در غیر local اجرا نمی‌شود.

## ۱۴. سوال‌های باز / فرض‌ها
1. **فرض:** «حذف» = بایگانی با Undo (بدون SoftDeletes، طبق MASTER بخش ۵). **حذف دائمی/ناشناس‌سازی برای درخواست پاک‌سازی داده مشتری در v1 نیست**؛ در صورت نیاز حقوقی به‌صورت بخش کوچک جدا اضافه شود.
2. **فرض:** نام مشتری اختیاری است (استعلام و ورود سوابق ممکن است نام نداشته باشند)؛ قالب پیام‌ها (S26) باید برای «بدون نام» جایگزین داشته باشد.
3. **فرض:** مرتب‌سازی الفبایی فارسی در v1 نیست (فقط جدیدترین)؛ مرتب‌سازی ارزش/آخرین خرید را S22/S28 می‌افزاید.
4. **الزام برای بخش‌های بعدی:** هر کوئری/Action مشتری‌محور (فاکتور جدید، فرصت، دسته، خروجی) از Scope `notArchived` و `contact_status` استفاده کند؛ S11 FK `consents.invoice_id` را اضافه کند؛ جدول‌های وابسته به `customer_id` طبق نیاز `cascadeOnDelete` یا `restrictOnDelete` صریح بگذارند (حذف دائمی در v1 نداریم).
5. **اصلاح اسناد پایه:** Registry (سه مقدار جدید)، S08 (نرمال‌ساز آیدی در `Support\Social`)، ROADMAP ردیف S09.
