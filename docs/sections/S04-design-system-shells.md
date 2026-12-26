# S04 — سیستم طراحی C: انتخابگرها و قالب‌ها

| | |
|---|---|
| **شناسه / برنچ** | `S04` · `feat/s04-ds-shells` |
| **فاز / حجم** | 1A · L |
| **وابسته به** | S03 |
| **ماژول‌ها** | `Support`، `resources/*` |
| **مطالعه اجباری** | `00-MASTER.md` (N3–N6، N19، بخش‌های ۴، ۹، ۱۰، ۱۱)، **`01-DESIGN-SYSTEM.md` کامل** (به‌ویژه بخش‌های ۴، ۶، ۹، ۱۰)، `02-COPY-GUIDE.md` (بخش‌های ۱ و ۴: خطاها و حالت‌ها)، `S02` و `S03` (کامپوننت‌هایی که اینجا دوباره استفاده می‌شوند) |

## ۱. هدف
آخرین تکه سیستم طراحی را می‌سازد: انتخابگر (select/combobox، استان→شهر-ready)، تقویم شمسی، آپلودر با کوچک‌سازی عکس، و **پوسته چهار قالب صفحه** (`public`، `auth`، `app`، `admin`) با صفحه‌های خطا و آفلاین. بعد از این بخش هر صفحه بعدی فقط محتوا می‌گذارد و هیچ بخشی مجبور نیست چیدمان، ناوبری یا انتخابگر بسازد. همین‌جا بارگذاری تنبل کامپوننت‌ها هم ساخته می‌شود تا بودجه JS صفحه عمومی (MASTER بخش ۱۱) رعایت شود.

## ۲. خارج از محدوده
- endpoint واقعی استان/شهر و دیتاست آن (S06). اینجا فقط **قرارداد منبع گزینه‌ها** و یک endpoint ساختگی فقط‌local برای نمایش.
- ذخیره‌سازی و بازرمزگذاری **سمت سرور** عکس (`ImageReencoder` در S05؛ اولین مصرف‌کننده S08). اینجا فقط آپلودر کلاینت و یک endpoint فقط‌local که عکس را ذخیره نمی‌کند.
- محتوا و ناوبری ادمین (S19)، گاردهای auth و middlewareهای `shop.*` (S07/S08)، service worker و manifest (S20)، رندر مرکزی خطا در `bootstrap/app.php` (S05؛ اینجا فقط viewها).
- تقویم تعطیلات رسمی (دیتاست ندارد) و تقویم‌های غیرشمسی. صفحه «راهنما» (هیچ بخشی آن را نمی‌سازد؛ آیتم ناوبری تا وجود مسیر پنهان می‌ماند).

## ۳. مدل داده و قراردادها
این بخش **جدول دیتابیس ندارد**. قراردادهایی که بخش‌های بعدی به آن‌ها تکیه می‌کنند:

### ۳.۱ قرارداد منبع گزینه‌ها (`ui.select` حالت remote)
`GET {source}?{param}={parentValue}&q={text}` ← `200`:

```json
{ "items": [ { "value": "12", "label": "تهران", "hint": null } ] }
```

- `value` رشته؛ `label` متن نمایشی؛ `hint` اختیاری. حداکثر ۳۰۰ آیتم در هر پاسخ (S06 این را رعایت می‌کند: استان→شهر همیشه زیر این سقف است).
- خطا طبق قرارداد MASTER بخش ۹. پاسخ برای کش مرورگر `Cache-Control: private, max-age=3600` (داده عمومی، بدون PII).

### ۳.۲ پیکربندی ناوبری (`config/navigation.php`)
هر آیتم یک آرایه با این کلیدها؛ `Support\Navigation\NavigationBuilder::for('app'|'admin')` آن‌ها را **فیلتر و مرتب** می‌کند (آیتمی که `Route::has(route)` نیست یا `Gate::allows(can)` رد می‌شود نمایش داده نمی‌شود).

| کلید | نوع | توضیح |
|---|---|---|
| `key` | string | شناسه یکتا |
| `label` | string | کلید `lang/fa/ui.php` (`nav.*`) |
| `icon` | string | نام آیکون Lucide (در فهرست `icons.list.json`) |
| `route` | string | نام مسیر؛ نبود مسیر ⇒ آیتم پنهان |
| `can` | string\|null | یکی از مجوزهای Registry؛ `null` = همه اعضا |
| `slot` | enum | `tab` · `primary` · `more` · `more-footer` |
| `order` | int | ترتیب |
| `active` | string\|null | الگوی `routeIs` (پیش‌فرض: `{route}*`) |
| `method` | `get`\|`post` | `post` ⇒ فرم (مثل خروج) |
| `badge` | class-string\|null | کلاس invokable که عدد برمی‌گرداند (S18 استفاده می‌کند؛ اینجا خالی) |

**آیتم‌های `app`** (نام مسیرها قرارداد برای بخش‌های بعدی‌اند):

| key | label | icon | route | can | slot |
|---|---|---|---|---|---|
| `today` | `nav.today` | `house` | `app.today` | `opportunities.view` | `tab` (۱۰) |
| `invoices` | `nav.invoices` | `receipt-text` | `app.invoices.index` | `invoices.view` | `tab` (۲۰) |
| `new_invoice` | `nav.new_invoice` | `plus` | `app.invoices.create` | `invoices.create` | `primary` |
| `customers` | `nav.customers` | `users` | `app.customers.index` | `customers.view` | `tab` (۳۰) |
| `catalog` | `nav.catalog` | `package` | `app.catalog.index` | `catalog.manage` | `more` |
| `leads` | `nav.leads` | `inbox` | `app.leads.index` | `leads.manage` | `more` |
| `segments` | `nav.segments` | `tag` | `app.segments.index` | `customers.view` | `more` |
| `team` | `nav.team` | `users` | `app.team.index` | `team.manage` | `more` |
| `settings` | `nav.settings` | `settings` | `app.settings.shop` | `shop.settings` | `more` |
| `help` | `nav.help` | `circle-help` | `app.help` | — | `more` |
| `logout` | `nav.logout` | `log-out` | `auth.logout` | — | `more-footer` (`post`) |

`admin`: آرایه خالی؛ S19 پر می‌کند.

### ۳.۳ آیکون‌های جدید
به `resources/icons/icons.list.json` اضافه شود (قاعده نام‌ناموجود S02 برقرار است): `settings`, `circle-help`, `store`, `menu`, `wifi-off`, `badge-check`, `layout-dashboard`.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ بارگذاری تنبل کامپوننت‌ها
1. `resources/js/components/index.js` از حالت «ثبت همه» به حالت **بارگذاری بر اساس نام** تغییر می‌کند: `import.meta.glob('./*.js')` (تنبل). قاعده نام: فایل `ui-select.js` ⇒ نام Alpine `uiSelect` (kebab→camel).
2. قبل از `Alpine.start()` همه `[x-data]`های صفحه خوانده می‌شود؛ برای هر نامی که فایلش وجود دارد `import()` و ثبت (`Promise.all`)، سپس `Alpine.start()`.
3. برای محتوای درج‌شده بعداً (مثلاً sheet پر‌شده با fetch): `window.joorsa.mount(el)` همان بارگذاری را برای زیردرخت انجام و `Alpine.initTree(el)` را صدا می‌زند.
4. خطای بارگذاری chunk (قطع شبکه): toast نمی‌دهد و کامپوننت را بی‌حرکت نمی‌گذارد؛ فرم/صفحه با رفتار HTML عادی ادامه می‌دهد و `joorsa:network` سیگنال می‌شود.
5. هیچ کامپوننت دیگری تغییر رفتار نمی‌دهد؛ فقط **زمان** ثبتشان تغییر می‌کند.

### ۴.۲ `ui.select`
1. مقدار واقعی در `<input type="hidden" name>`؛ دکمه محرک متن انتخاب‌شده یا placeholder را نشان می‌دهد. `data-rules`، `required` و `aria-invalid` مثل فیلدهای S02 با `ui.field` کار می‌کنند. **فوکوس خطا روی دکمه محرک** (طبق `01`).
2. **حالت‌های نمایش:** گزینه‌ها ≤ ۴ ⇒ استفاده از `ui.segmented`/چیپ (کامپوننت `ui.select` در این حالت `Exception` در local می‌دهد تا کسی اشتباه نکند). ۵ تا ۸ ⇒ بدون جستجو. **> ۸ ⇒ جستجوپذیر** (`searchable` خودکار).
3. **سطح باز شده:** موبایل (`max-width: 767px` یا `pointer: coarse`) ⇒ bottom sheet با `ui.dialog` (S03)؛ دسکتاپ (`≥ md` و `pointer: fine`) ⇒ `popover` زیر محرک با موقعیت‌دهی S03 (`lib/anchor.js`؛ اگر در S03 جدا نیست همین‌جا استخراج شود). **یک** عنصر `listbox` ساخته می‌شود و هنگام باز شدن به سطح فعال منتقل (reparent) می‌شود.
4. **ARIA:** بدون جستجو ⇒ الگوی select-only combobox (محرک `role=combobox`، `aria-expanded`، `aria-controls`، `aria-activedescendant`). با جستجو ⇒ editable combobox (ورودی جستجو `role=combobox`، `aria-autocomplete=list`). `listbox/option` با `aria-selected`.
5. **کیبورد:** ↑ ↓ Home End، Enter انتخاب، Esc بستن، type-ahead (بدون جستجو)، Tab بستن. فوکوس بعد از بستن به محرک برمی‌گردد.
6. **جستجو:** با `normalizeText` (ی/ي، ک/ك، ارقام، نیم‌فاصله). ترتیب نتایج: شروع‌شدن با عبارت، سپس شامل‌شدن. بدون نتیجه ⇒ پیام «چیزی پیدا نشد» (بدون دکمه افزودن). بیش از ۲۰۰ مورد قابل‌نمایش ⇒ فقط ۱۰۰ اول و پیام «نتیجه‌ها زیاده؛ برای دیدن بقیه جستجو کنید».
7. **گزینه انتخاب‌شده** با نشانگر `check` + `aria-selected` (نه فقط رنگ). گزینه `disabled` با `aria-disabled`.
8. **`clearable`** (اختیاری): آیکون `x` با label در دکمه محرک؛ پاک‌کردن مقدار و رویداد `change`.
9. **حالت وابسته (`depends-on`):** `depends-on="#province"` (انتخابگر والد). تا انتخاب والد: محرک `disabled` با متن راهنما «اول :parent رو انتخاب کنید». با تغییر والد: مقدار پاک می‌شود، رویداد `change` ارسال می‌شود، فهرست جدید از `source` (قرارداد ۳.۱ با `param`) بارگذاری می‌شود. پاسخ هر والد در حافظه صفحه کش می‌شود. درخواست قبلی با `AbortController` لغو می‌شود (جلوگیری از رقابت).
10. **مقدار اولیه با والد:** اگر `value` و والد هر دو از سرور آمدند (مثلاً صفحه ویرایش)، فهرست بارگذاری و مقدار انتخاب‌شده نشان داده می‌شود؛ شکست بارگذاری ⇒ مقدار hidden دست‌نخورده می‌ماند (فرم داده را از دست نمی‌دهد).
11. رویداد `joorsa:select-change` با `detail = { name, value, label }` از ظرف.

### ۴.۳ `ui.calendar` (انتخاب تاریخ شمسی)
1. مقدار hidden = **تاریخ میلادی** `YYYY-MM-DD`؛ نمایش «۱۶ آذر ۱۴۰۵» با ارقام فارسی. هرگز `input type=date`.
2. **`lib/jalali.js`** (بدون وابستگی): `toJalali(y,m,d)`, `toGregorian(jy,jm,jd)`, `isLeap(jy)`, `monthLength(jy,jm)`, `todayTehran()` (با `Intl.DateTimeFormat('en-CA', {timeZone:'Asia/Tehran'})`). الگوریتم باید برای بازه ۱۳۰۰ تا ۱۴۹۹ دقیق باشد (معیار پذیرش ۱۱).
3. **سطح باز شده:** مثل `ui.select` (موبایل sheet، دسکتاپ popover).
4. **شبکه ماه:** ۷ ستون، هفته از **شنبه**، سرستون‌ها «ش ی د س چ پ ج» (از `lang`)؛ جمعه با **وزن متن/نقطه کنار عدد** مشخص می‌شود (نه فقط رنگ). امروز: کادر + `aria-current=date`؛ انتخاب‌شده: پر با `action` + وزن ۷۰۰.
5. **ناوبری:** دکمه‌های آیکونی «ماه قبل/بعد» (chevron آینه‌شده در RTL)؛ تپ روی عنوان ماه/سال ⇒ حالت انتخاب ماه (۱۲ خانه) و سپس سال (پنجره ±۱۰ سال). 
6. **کیبورد** (`role=grid`، یک روز `tabindex=0`): در RTL فلش چپ = روز **بعد**، راست = روز قبل؛ ↑ ↓ = ∓۷ روز؛ PageUp/PageDown = ماه؛ Home/End = ابتدا/انتهای هفته؛ Enter انتخاب؛ Esc بستن. هر روز `aria-label` کامل («دوشنبه ۱۶ آذر ۱۴۰۵»).
7. **میانبرها:** چیپ‌های `shortcuts="today,tomorrow,plus7"` (انتخاب بلافاصله می‌بندد). `min`/`max` (میلادی): روزهای خارج بازه `aria-disabled` و غیرقابل‌انتخاب؛ شروع روی ماه معتبر.
8. تپ روی روز = انتخاب و بستن (بدون دکمه تأیید). `clearable` اختیاری.
9. متن ماه‌ها و روزها فقط از `lang` (بخش ۸) و از طریق `<x-head.i18n />`.

### ۴.۴ `ui.uploader` (فقط یک عکس)
1. دکمه اختصاصی (`camera` آیکون + متن در حالت CTA؛ در فرم‌های فشرده icon-only با label) که `<input type="file" accept="image/jpeg,image/png,image/webp" hidden>` را باز می‌کند. `capture` پیش‌فرض ندارد (کاربر دوربین یا گالری را خودش انتخاب می‌کند).
2. **مراحل پردازش** (همه سمت کلاینت، با نوار «در حال آماده‌سازی»):
   1. نوع را با **بایت‌های ابتدایی** بررسی کن (JPEG `FFD8FF`، PNG `89504E47`، WebP `RIFF….WEBP`)، نه فقط `file.type` ⇒ خطای `UPLOAD_TYPE`.
   2. سقف خام ورودی ۲۰ مگابایت (ثابت کلاینت) برای جلوگیری از فشار حافظه ⇒ `UPLOAD_TOO_LARGE`.
   3. رمزگشایی با `createImageBitmap(file, { imageOrientation: 'from-image' })` (اصلاح چرخش EXIF)؛ fallback: `Image` + canvas. شکست ⇒ خطای `decode_failed`.
   4. کوچک‌سازی به **حداکثر ۱۶۰۰px** در بعد بزرگ‌تر؛ زمینه شفاف PNG ⇒ سفید؛ خروجی `canvas.toBlob('image/jpeg', 0.82)`.
   5. اگر حجم > `max-kb` (از `UPLOAD_MAX_KB`): تلاش مجدد با کیفیت ۰٫۷ سپس ۰٫۶ و بعد ۱۲۸۰px؛ باز هم بزرگ ⇒ `UPLOAD_TOO_LARGE`.
3. **حالت فرم:** blob نهایی با `DataTransfer` در همان `<input type=file>` قرار می‌گیرد تا ارسال عادی یا `ui-form ajax` آن را بفرستد. پیش‌نمایش با `URL.createObjectURL` (revoke هنگام حذف/تعویض).
4. **پیشرفت ارسال:** در حالت `ui-form ajax` با فایل، ارسال با `http.upload(url, formData, { onProgress, signal })` (XHR، همان هدرهای CSRF و نگاشت خطا به `HttpError`؛ به `lib/http.js` اضافه می‌شود) و `ui-form` رویداد `joorsa:upload-progress` روی فرم می‌فرستد؛ آپلودر نوار «در حال ارسال… ٪۴۰» را نشان می‌دهد.
5. **کارت پیش‌نمایش:** تصویر ۷۲×۷۲ (`object-fit: cover`)، نام کوتاه‌شده، حجم نهایی («۱۸۰ کیلوبایت»)، دکمه‌های آیکونی `refresh-cw` (تعویض) و `x` (حذف) با label.
6. **خطاها:** نوع / حجم / رمزگشایی / شبکه به‌صورت جدا و شفاف زیر آپلودر (inline، با آیکون `circle-alert`) + «تلاش مجدد» (برای شبکه: ارسال دوباره فرم؛ برای رمزگشایی: انتخاب دوباره).
7. فقط **یک** فایل؛ `multiple` پشتیبانی نمی‌شود.
8. `data-*` فقط: `max-kb`, `max-side`, `quality`. مقدارهای پیش‌فرض از `config('joorsa.upload')`.

### ۴.۵ قالب‌ها (layouts)
قالب‌ها در `resources/views/layouts/` با `@extends`/`@section` هستند (نه کامپوننت) تا با ساختار MASTER بخش ۴ یکی باشند؛ همه از `layouts/base.blade.php` (S01) ارث می‌برند.

**`base` (تکمیل):** `<x-head.fonts />`, `<x-head.icons />`, `<x-head.i18n />`، `@yield('robots')` (پیش‌فرض `noindex, nofollow`)، `<link rel="expect" href="#main" blocking="render">`، `@view-transition`، `<x-ui.toast-host />`، `<x-ui.confirm-host />`، `<x-ui.network-banner />`، لینک «پرش به محتوا» (اولین عنصر فوکوس‌پذیر)، `<main id="main" tabindex="-1">`. هیچ اسکریپت inline.

| قالب | بخش‌ها (`@section`) | ساختار |
|---|---|---|
| `layouts.public` | `title`, `shop_header` (اختیاری), `content` | تک‌ستون وسط‌چین ≤ ۴۸۰px؛ هدر هویت فروشگاه (`<x-layout.public-header name logo verified>`)؛ فوتر «ساخته‌شده با جورسا» (`<x-layout.public-footer>`)؛ `Referrer-Policy: no-referrer` (S13) |
| `layouts.auth` | `title`, `heading`, `subheading`, `content`, `footer` | لوگوی افقی، فرم تک‌ستون ≤ ۴۰۰px، بدون ناوبری |
| `layouts.app` | `title`, `back` (آدرس/نبود), `actions` (آیکون‌های سربرگ), `content`, `action_bar` | top bar، tab bar موبایل، sidebar دسکتاپ، sticky action bar |
| `layouts.admin` | `title`, `actions`, `content` | پوسته: top bar + sidebar (موبایل: sheet با دکمه `menu`)، نشان «پنل مدیریت»، `noindex`؛ ناوبری از `NavigationBuilder::for('admin')` (خالی) |

**قواعد `app`:**
1. **Top bar** (۵۶px، `view-transition-name: topbar`): دکمه بازگشت (آیکون `arrow-right` آینه‌شده) فقط اگر `back` تعیین شده؛ `<a href>` است و اگر صفحه قبلی هم‌مبدأ بود با `history.back()` ارتقا می‌یابد. `h1` تک‌خطی با ellipsis. `actions` = حداکثر ۳ آیکون.
2. **Tab bar** (۶۴px + safe-area، `view-transition-name: tabbar`، زیر ۱۰۲۴px): ترتیب `[tab1, tab2, ＋, tab3, بیشتر]` از `NavigationBuilder`. دکمه **＋** تنها عنصر دایره‌ای و برجسته؛ اگر `primary` مجاز نیست، حذف و بقیه چیده می‌شوند. «بیشتر» یک `ui.dialog` (sheet) با فهرست آیتم‌های `more` و `more-footer` است. **فعال بودن:** رنگ `action` + آیکون پرشده/وزن ۷۰۰ + خط نشانگر بالای تب (نه فقط رنگ)؛ `aria-current=page`. هدف لمسی ≥ ۴۸.
3. **Sidebar** (≥ ۱۰۲۴px): ستون ابتدایی (راست در RTL) ۲۴۰px با آیکون+برچسب همه آیتم‌ها؛ دکمه «فاکتور جدید» (آیکون + متن، CTA) بالای محتوا؛ محتوا `max-width: 1120`.
4. **Sticky action bar** (`@section('action_bar')`، حداکثر یک دکمه اصلی تمام‌عرض): موبایل: `position: fixed` بالای tab bar؛ دسکتاپ: `position: sticky; bottom: 0` داخل ستون محتوا. **کیبورد موبایل:** `lib/viewport.js` متغیر `--kb-inset` (از `visualViewport`) و کلاس `kb-open` روی `html` می‌گذارد؛ با `kb-open` tab bar پنهان و action bar با `bottom: var(--kb-inset)` بالای کیبورد می‌ماند. فاصله پایین محتوا: `tabbar-h + safe-area + action-bar-h + ۱۶px`.
5. `ui-form` (S02) برای `scroll-margin` از همین `lib/viewport.js` استفاده می‌کند؛ اگر S02 منطق جدا دارد، در یک کامیت جدا به این helper منتقل شود (بدون تغییر رفتار).

### ۴.۶ صفحه‌های خطا و آفلاین
1. viewها: `resources/views/errors/{403,404,419,429,500,503}.blade.php` + `resources/views/offline.blade.php`؛ همه با قالب مستقل `layouts/error` (لوگو، یک `h1`، متن، اقدام‌ها). **هیچ وابستگی به دیتابیس، Redis یا session** (در 500/503 ممکن است از کار افتاده باشند)؛ هیچ داده کاربر یا `Auth::user()`.
2. محتوا: تصویرسازی (`empty-state` S03)، عنوان، توضیح قابل‌اقدام، دکمه‌ها (بازگشت / صفحه اصلی / ادامه / تلاش دوباره). متغیرهای ورودی: `$errorId`, `$retryAfter`, `$message` (رندر مرکزی در S05).
3. **۴۱۹:** دکمه «ادامه» نشست/CSRF را تازه می‌کند و به صفحه قبلی برمی‌گردد. **۴۲۹:** شمارش معکوس (کامپوننت `countdown` از `data-seconds`) و فعال‌شدن «تلاش دوباره» در پایان. **۵۰۰:** `error_id` با دکمه کپی. **۵۰۳:** بدون جزئیات فنی.
4. `GET /offline` (گروه `public`، بدون session/CSRF، `Cache-Control: public, max-age=86400`): پیام «اینترنت قطع است» + «تلاش دوباره»؛ با رویداد `online` خودکار `location.reload()`. (S20 همین صفحه را precache می‌کند.)
5. **صفحه خطا هرگز** stack trace، مسیر فایل یا نام کلاس نمایش نمی‌دهد (MASTER بخش ۹).

### ۴.۷ Prefetch و جابه‌جایی
1. **View transition:** `@media (prefers-reduced-motion: no-preference) { @view-transition { navigation: auto } }`؛ cross-fade ۱۲۰–۱۸۰ms برای `root`؛ top bar و tab bar با `view-transition-name` ثابت هستند و **انیمیشن ندارند** (فقط محتوا محو می‌شود). مرورگر ناسازگار ⇒ ناوبری عادی.
2. **Prefetch:** با **Speculation Rules** و هدر `Speculation-Rules: "/speculation-rules.json"` (فایل JSON با `Content-Type: application/speculationrules+json`، CSP-safe؛ بدون `<script>` inline). قواعد: `prefetch` (نه `prerender`) برای لینک‌های هم‌مبدأ `/app/*`، با `eagerness: moderate`؛ استثنا: `data-no-prefetch`، لینک‌های `POST/خروج`، لینک‌های `download`. **`prerender` ممنوع** (شمارش بازدید و اثرهای جانبی).
3. کاربران `Save-Data` و اتصال 2G: بدون prefetch (شرط در کلاینت: اگر نشانگر وجود داشت قاعده حذف نمی‌شود، سرور هدر را نمی‌دهد وقتی `Save-Data: on`).
4. **کش و `no-store`:** صفحه‌های احراز‌شده `Cache-Control: no-store` هستند (MASTER بخش ۱۰) و ممکن است مرورگر prefetch آن‌ها را نگه ندارد. بنابراین **قاعده تصمیم**: در معیار پذیرش ۱۳ اثر prefetch اندازه‌گیری می‌شود؛ اگر اثر قابل‌اندازه نداشت، prefetch HTML حذف و فقط `modulepreload` chunkهای کامپوننت‌ها (روی `pointerdown`/`focusin`) نگه داشته شود. این تصمیم در خلاصه تحویل گزارش شود.
5. `lib/prefetch.js` حداکثر ۴۰ خط، فقط برای `modulepreload` chunkها در صورت حذف prefetch HTML.

### ۴.۸ شبکه
`<x-ui.network-banner />` به `joorsa:network` (S02) و رویدادهای `online/offline` گوش می‌دهد: وقتی قطع است بنر «اینترنت قطع است» (آیکون `wifi-off`، `role=status`) زیر top bar/safe-area؛ هنگام وصل شدن ۲ ثانیه «دوباره وصل شدید» و حذف. toast برای این وضعیت‌ها استفاده نمی‌شود (S03).

## ۵. مسیرها و دسترسی
| متد | مسیر | نام | مجوز / Policy | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/offline` | `public.offline` | عمومی، بدون session | — | صفحه آفلاین (S20 precache) |
| GET | `/speculation-rules.json` | `public.speculation` | عمومی، بدون session | ملایم | قواعد prefetch؛ بدون داده کاربر |
| GET | `/_ui`, `/_ui/select`, `/_ui/calendar`, `/_ui/uploader`, `/_ui/layouts`, `/_ui/errors` | `ui.*` | **فقط `app()->isLocal()`**؛ غیر از آن ۴۰۴ | — | راهنمای کامپوننت‌ها |
| GET | `/_ui/layouts/{public\|auth\|app\|admin}` | `ui.layouts.*` | فقط local | — | نمونه کامل هر قالب با محتوای طولانی |
| GET | `/_ui/errors/{403\|404\|419\|429\|500\|503}` | `ui.errors.*` | فقط local | — | رندر هر صفحه خطا با داده نمونه |
| GET | `/_ui/fake/provinces`, `/_ui/fake/cities` | `ui.fake.*` | فقط local | — | قرارداد ۳.۱؛ پارامتر `slow=1` و `fail=1` برای شبیه‌سازی |
| POST | `/_ui/fake/upload` | `ui.fake.upload` | فقط local | `uploads` | MIME را با `getimagesize` بررسی و فقط `{size,width,height}` برمی‌گرداند؛ **چیزی ذخیره نمی‌کند** |

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)

**قالب `app` — موبایل (۳۶۰):**
```
┌ [↗]  عنوان صفحه                       [ ⌕ ][ ⋯ ] ┐ 56
│  بنر قطع اینترنت (فقط وقتی لازم)                  │
│  محتوا                                            │
├ [ ثبت فاکتور ← اقدام اصلی تمام‌عرض ]  (action bar) ┤
└  امروز | فاکتورها | ＋ | مشتری‌ها | بیشتر          ┘ 64
```
کیبورد باز: tab bar پنهان؛ action bar چسبیده به بالای کیبورد.

**قالب `app` — دسکتاپ (≥ ۱۰۲۴):**
```
┌ sidebar 240 ┬──────────────────────────────────────┐
│ لوگو        │ عنوان صفحه                [فاکتور جدید]│
│ امروز       │ محتوا (max 1120)                     │
│ فاکتورها    │ ──────────────────────────────────── │
│ …           │ action bar (sticky، پایین ستون محتوا)│
│ خروج        │                                      │
└─────────────┴──────────────────────────────────────┘
```

**قالب `public`:** هدر (لوگو/نام فروشگاه + نشان) ← محتوا ← فوتر «ساخته‌شده با جورسا». **قالب `auth`:** لوگو ← عنوان/زیرعنوان ← فرم ← پیوندهای پایینی. **قالب `admin`:** مثل app دسکتاپ با نشان «پنل مدیریت» و بدون tab bar.

**`ui.select` در موبایل:** محرک (با برچسب و فلش) ← sheet با ورودی جستجو بالا، فهرست قابل‌اسکرول، گزینه انتخاب‌شده با `check`، دکمه بستن آیکونی. **`ui.calendar`:** سربرگ «ماه سال» با دو دکمه ناوبری، شبکه ۷×۶، ردیف چیپ میانبرها پایین.

**`/_ui`:** صفحه‌های `select`, `calendar`, `uploader`, `layouts`, `errors` + بروزرسانی ایندکس. هر صفحه همه حالت‌ها را دارد (بخش ۷) و در `select` یک نمونه استان→شهر واقعی با endpoint ساختگی.

## ۷. حالت‌ها
| جزء | loading | خالی | خطا | موفق | آفلاین / شبکه |
|---|---|---|---|---|---|
| `ui.select` local | — | «چیزی پیدا نشد» | — | مقدار + `check` | — |
| `ui.select` remote/وابسته | ردیف‌های اسکلت | «چیزی پیدا نشد» / والد انتخاب‌نشده: محرک غیرفعال + راهنما | پیام + «تلاش دوباره» (مقدار قبلی دست‌نخورده) | مقدار انتخاب‌شده | خطای شبکه با «تلاش دوباره» + بنر |
| `ui.calendar` | — | — | تاریخ خارج بازه: روز غیرفعال | تاریخ نمایش‌داده‌شده | بدون وابستگی شبکه |
| `ui.uploader` | «در حال آماده‌سازی…» / نوار پیشرفت | بدون عکس: دکمه انتخاب | نوع / حجم / رمزگشایی / شبکه جدا + «تلاش مجدد» | کارت پیش‌نمایش + حجم نهایی | `NETWORK_OFFLINE` + حفظ عکس برای ارسال دوباره |
| قالب‌ها | — | — | بنر شبکه | — | بنر «اینترنت قطع است» |
| صفحه‌های خطا | ایستا (بدون fetch) | — | — | — | `/offline` |

خطاهای فیلد و قانون کسب‌وکار طبق `01` بخش ۷؛ هر خطای آپلود هم inline هم (فقط برای اطلاع تکمیلی) toast دارد.

## ۸. متن‌ها
`lang/fa/ui.php` (کلیدها با متن پیشنهادی؛ لحن `02`، «شما»، بدون علامت تعجب و ایموجی):

| کلید | متن |
|---|---|
| `select.placeholder` | انتخاب کنید |
| `select.search` | جستجو |
| `select.empty` | چیزی پیدا نشد؛ املای دیگه‌ای امتحان کنید. |
| `select.loading` | در حال بارگذاری… |
| `select.error` | لیست بارگذاری نشد. دوباره امتحان کنید. |
| `select.retry` | تلاش دوباره |
| `select.dependent_hint` | اول :parent رو انتخاب کنید |
| `select.clear` | پاک کردن انتخاب |
| `select.too_many` | نتیجه‌ها زیاده؛ برای دیدن بقیه جستجو کنید. |
| `calendar.placeholder` | انتخاب تاریخ |
| `calendar.months` | فروردین، اردیبهشت، خرداد، تیر، مرداد، شهریور، مهر، آبان، آذر، دی، بهمن، اسفند |
| `calendar.weekdays` | شنبه، یکشنبه، دوشنبه، سه‌شنبه، چهارشنبه، پنجشنبه، جمعه |
| `calendar.weekdays_short` | ش، ی، د، س، چ، پ، ج |
| `calendar.today` / `tomorrow` / `plus7` | امروز / فردا / ۷ روز بعد |
| `calendar.prev_month` / `next_month` | ماه قبل / ماه بعد |
| `calendar.choose_month` / `choose_year` | انتخاب ماه / انتخاب سال |
| `calendar.clear` | پاک کردن تاریخ |
| `uploader.choose` | انتخاب عکس |
| `uploader.replace` / `remove` | تعویض عکس / حذف عکس |
| `uploader.processing` | در حال آماده‌سازی عکس… |
| `uploader.uploading` | در حال ارسال… :percent٪ |
| `uploader.decode_failed` | این عکس باز نشد؛ عکس دیگه‌ای انتخاب کنید. |
| `uploader.final_size` | حجم نهایی: :size |
| `layout.skip` | پرش به محتوا |
| `layout.back` / `menu` / `more` | بازگشت / منو / بیشتر |
| `layout.offline` / `online_again` | اینترنت قطع است / دوباره وصل شدید |
| `layout.powered_by` | ساخته‌شده با جورسا |
| `layout.shop_verified` / `shop_registered` | تأییدشده / ثبت‌شده در جورسا |
| `layout.admin_badge` | پنل مدیریت |
| `nav.today` … `nav.logout` | امروز · فاکتورها · فاکتور جدید · مشتری‌ها · محصولات · استعلام‌ها · دسته‌ها · تیم · تنظیمات · راهنما · خروج |

`lang/fa/errors.php` بخش `pages.*` (هر کدام `title`, `body`, `action`):

| صفحه | عنوان | توضیح |
|---|---|---|
| 403 | به این بخش دسترسی ندارید | برای دسترسی با مالک فروشگاه صحبت کنید. |
| 404 | این صفحه پیدا نشد | آدرس رو اشتباه زدید یا صفحه جابه‌جا شده. |
| 419 | نشستتون تموم شده | چیزی از دست نرفته؛ ادامه بدید تا دوباره ارسال بشه. |
| 429 | کمی صبر کنید | بعد از :seconds ثانیه دوباره امتحان کنید. |
| 500 | این مشکل از طرف ماست، نه شما | اگه تکرار شد، شناسه :error_id رو برای پشتیبانی بفرستید. |
| 503 | فعلاً در دسترس نیست | چند دقیقه دیگه دوباره امتحان کنید. |
| offline | اینترنت قطع است | وصل که شدید، خودش ادامه پیدا می‌کنه. |

دکمه‌ها: «بازگشت»، «صفحه اصلی»، «ادامه»، «تلاش دوباره»، «کپی». همه از `lang`؛ هیچ متن ثابت در Blade/JS.

## ۹. رویدادها و ممیزی
هیچ رویداد `domain_events` یا `audit_logs` در این بخش نیست (فقط UI).

## ۱۰. امنیت و عملکرد
- **CSP:** بدون inline script؛ Speculation Rules از فایل خارجی هم‌مبدأ. `URL.createObjectURL` با `img-src blob:` مجاز است. بدون `unsafe-eval` (Alpine CSP).
- **آپلودر:** همه بررسی‌های کلاینت **راحتی** است؛ سرور (S05/S08/S14) مرجع نهایی است و دوباره MIME واقعی و بازرمزگذاری می‌کند. endpoint `/_ui/fake/upload` چیزی روی دیسک نمی‌نویسد.
- **XSS:** متن گزینه‌های remote و نام فایل با `textContent`؛ هیچ `innerHTML` با داده بیرونی.
- **حریم خصوصی:** منبع گزینه‌ها فقط داده عمومی؛ بدون PII.
- **بودجه (گزارش اندازه با `npm run size` که این بخش می‌سازد؛ `scripts/report-size.mjs` اندازه gz خروجی build را چاپ و در نقض بودجه با کد خروج ۱ شکست می‌خورد):**

| مورد | سقف |
|---|---|
| `app.css` | ≤ ۲۰KB gz (اگر نشد: توقف و گزارش، نه نادیده‌گرفتن) |
| هسته JS (Alpine + کتابخانه‌ها + کد eager) | ≤ ۳۰KB gz (S02) + ۸KB (S03) + ≤ ۳KB (این بخش) |
| chunk `ui-select` | ≤ ۶KB gz |
| chunk `ui-calendar` + `jalali` | ≤ ۶KB gz |
| chunk `ui-uploader` | ≤ ۵KB gz |
| سناریوی بدترین صفحه عمومی (هسته + select + uploader) | در گزارش اعلام شود؛ هدف MASTER ≤ ۴۵KB gz — اگر بیشتر شد، S13 موظف به بهینه‌سازی است |

- **عملکرد:** reparent یک `listbox` به‌جای دو نسخه؛ فهرست شهر یک‌بار برای هر استان fetch می‌شود؛ chunkها فقط وقتی `x-data` آن‌ها در صفحه هست بارگذاری می‌شوند؛ INP ≤ ۲۰۰ms هنگام باز شدن sheet.

## ۱۱. معیارهای پذیرش
- [ ] **بارگذاری تنبل:** صفحه‌ای بدون `ui-select` درخواست chunk آن را نمی‌فرستد؛ صفحه‌ای با آن فقط همان chunk را می‌گیرد؛ `joorsa.mount(el)` برای محتوای درج‌شده پس از بارگذاری کار می‌کند؛ قطع شبکه هنگام بارگذاری chunk فرم را بی‌اثر نمی‌کند.
- [ ] **select:** با ۲۰ گزینه جستجوپذیر؛ «ی/ي»، «ک/ك» و ارقام فارسی/لاتین در جستجو معادل‌اند؛ کیبورد کامل (↑↓ Home End Enter Esc type-ahead) بدون ماوس کار می‌کند؛ موبایل sheet و دسکتاپ popover است؛ هیچ `<select>` در DOM نیست.
- [ ] **استان→شهر:** شهر تا انتخاب استان غیرفعال با متن راهنما؛ تغییر استان شهر را پاک می‌کند؛ با `slow=1` اسکلت و با `fail=1` پیام + «تلاش دوباره» نمایش داده می‌شود و مقدار قبلی از بین نمی‌رود؛ دو تغییر سریع استان فقط نتیجه آخر را نشان می‌دهد (لغو درخواست).
- [ ] **ARIA:** `aria-activedescendant` با حرکت کیبورد عوض می‌شود؛ فوکوس خطا روی دکمه محرک می‌نشیند؛ فوکوس بعد از بستن برمی‌گردد.
- [ ] **calendar:** `2026-03-21` ↔ ۱۴۰۵/۰۱/۰۱، `2025-03-20` ↔ ۱۴۰۳/۱۲/۳۰ (سال کبیسه)، `2026-12-07` ↔ ۱۴۰۵/۰۹/۱۶، `2029-03-20` ↔ ۱۴۰۸/۰۱/۰۱ و تبدیل معکوس همه درست است؛ ۱۴۰۳ و ۱۴۰۸ کبیسه، ۱۴۰۴ و ۱۴۰۵ عادی‌اند؛ هفته از شنبه شروع می‌شود (۱۴۰۵/۰۱/۰۱ = شنبه، ستون اول).
- [ ] مقدار hidden تقویم همیشه `YYYY-MM-DD` میلادی است؛ میانبر «امروز» با منطقه `Asia/Tehran` (نه UTC) محاسبه می‌شود؛ `min`/`max` روزهای خارج بازه را غیرقابل‌انتخاب می‌کند؛ فلش چپ در RTL = روز بعد.
- [ ] **uploader:** عکس ۴۰۰۰×۳۰۰۰ به ≤ ۱۶۰۰px و JPEG کوچک می‌شود؛ جهت EXIF درست اعمال شده؛ PNG شفاف زمینه سفید می‌گیرد؛ فایلی با پسوند `.jpg` ولی محتوای غیرعکس رد می‌شود؛ حجم نهایی > سقف با پیام `UPLOAD_TOO_LARGE`؛ نوار پیشرفت در ارسال ajax دیده می‌شود؛ هر ۴ خطا (نوع/حجم/رمزگشایی/شبکه) متن و «تلاش مجدد» جدا دارند.
- [ ] **قالب‌ها:** در ۳۶۰، ۳۹۰، ۷۶۸ و ۱۲۸۰ بدون اسکرول افقی؛ tab bar فقط زیر ۱۰۲۴ و sidebar فقط از ۱۰۲۴؛ با نقش بدون مجوز (در `/_ui` با Gate شبیه‌سازی‌شده) آیتم‌های ناموجود حذف و چیدمان tab bar بهم نمی‌ریزد؛ آیتم فعال هم رنگ هم نشانگر خط دارد.
- [ ] **کیبورد موبایل:** با فوکوس روی فیلد، tab bar پنهان و action bar بالای کیبورد می‌ماند (آزمون روی Chrome Android و Safari iOS)؛ محتوای فیلد فوکوس‌شده زیر action bar نمی‌رود.
- [ ] **صفحه‌های خطا:** هر ۶ کد و `/offline` با قطع DB و Redis هنوز رندر می‌شوند؛ هیچ stack trace؛ ۴۲۹ شمارش معکوس دارد؛ ۵۰۰ شناسه خطا با کپی دارد.
- [ ] **view transition:** با `prefers-reduced-motion: reduce` هیچ انتقالی اجرا نمی‌شود؛ top bar و tab bar هنگام ناوبری تکان نمی‌خورند؛ در مرورگر بدون پشتیبانی ناوبری عادی است.
- [ ] **prefetch:** `/speculation-rules.json` فقط `prefetch` دارد (نه `prerender`)؛ اثر روی زمان ناوبری اندازه‌گیری و تصمیم طبق بخش ۴.۷ مورد ۴ ثبت شده است.
- [ ] N3: هیچ عنصر پیش‌فرض مرورگر (select، date، file) دیده نمی‌شود؛ N6: همه دکمه‌های آیکونی `label` دارند؛ `title` در DOM نیست.
- [ ] `npm run size` طبق بودجه بخش ۱۰ پاس می‌شود یا نقض آن صریحاً گزارش می‌شود؛ `npm ls vue` خالی؛ `composer check` و `npm run build` سبز؛ هیچ درخواست خارجی.
- [ ] `/_ui/select`, `/_ui/calendar`, `/_ui/uploader`, `/_ui/layouts`, `/_ui/errors` در ۳۶۰ و ۱۲۸۰ درست رندر می‌شوند.

## ۱۲. پلن کامیت (پیشنهادی)
1. `build(ui): add on-demand component loader and mount helper`
2. `feat(ui): add viewport helper for on-screen keyboard`
3. `feat(ui): add searchable select with sheet and popover surfaces`
4. `feat(ui): add dependent remote options with abort and retry`
5. `feat(ui): add jalali date library`
6. `feat(ui): add jalali calendar with keyboard grid and shortcuts`
7. `feat(ui): add image uploader with client-side resize and progress`
8. `feat(support): add navigation config and builder`
9. `feat(ui): add base layout extras network banner and skip link`
10. `feat(ui): add app layout with tab bar, sidebar and action bar`
11. `feat(ui): add public, auth and admin layout shells`
12. `feat(ui): add error pages and offline page`
13. `perf(ui): add view transitions and speculation rules`
14. `build(ui): add bundle size report script`
15. `feat(ui): complete local style guide for selectors and layouts`

## ۱۳. DemoSeeder و داده نمونه
هیچ جدول و seeder جدید ندارد. جایگزین: endpoint‌های ساختگی `/_ui/fake/*` با ۵ استان و ۱۲ شهر نمونه (فقط local) برای نمایش و آزمون دستی.

## ۱۴. سوال‌های باز / فرض‌ها
- فرض: تغییر `components/index.js` از ثبت eager به بارگذاری بر اساس نام، رفتار کامپوننت‌های S02/S03 را عوض نمی‌کند؛ فقط زمان ثبت. اگر کامپوننتی به ثبت پیش از `Alpine.start()` وابسته بود، در همان کامیت اصلاح و در خلاصه گزارش شود.
- فرض: prefetch HTML ممکن است به‌خاطر `no-store` بی‌اثر باشد؛ قاعده تصمیم در ۴.۷ مورد ۴ است و بدون اجازه شما `no-store` را عوض نمی‌کنی.
- فرض: تقویم تعطیلات ندارد؛ فقط جمعه علامت‌گذاری می‌شود.
- فرض: صفحه «راهنما» در فاز ۱ ساخته نمی‌شود؛ آیتم ناوبری تا وجود مسیر پنهان است.
- فرض: نام مسیرهای بخش ۳.۲ (`app.today`، `app.invoices.index`، …) قرارداد بخش‌های بعدی است و اگر بخشی نام دیگری لازم داشت، همان بخش `config/navigation.php` را هماهنگ می‌کند.
