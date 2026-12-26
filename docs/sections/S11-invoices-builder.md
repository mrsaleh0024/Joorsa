# S11 — فاکتور A: مدل و ساخت

| | |
|---|---|
| **شناسه / برنچ** | `S11` · `feat/s11-invoices-builder` |
| **فاز / حجم** | 1A · L |
| **وابسته به** | S09 (مشتری، `FindOrCreateCustomer`)، S10 (کاتالوگ، `ResolveProductsForItems`، `ProductReferenceMover`)؛ از S08 (مجوزها، فروشگاه جاری)، S05 (`Money`، `EventRecorder`، `OptimisticLock`، `InTransaction`)، S02–S04 (کامپوننت‌ها و قالب `app`) استفاده می‌کند |
| **ماژول‌ها** | `Invoices` (اصلی)؛ تغییر کوچک در `Customers` (پارامتر منبع ساخت، دکمه در صفحه مشتری)، `Catalog` (فقط ثبت Mover)، `Support` (`ErrorCode`، حذف دو مسیر نمایشی) |
| **مطالعه اجباری** | `00-MASTER.md` (N3، N6–N8، N11–N12، N15، N17، N20–N21؛ بخش‌های ۵، ۸، ۹، ۱۰، ۱۱، ۱۳)، `01-DESIGN-SYSTEM.md` (بخش‌های ۷ و ۸: بج وضعیت فاکتور و قیف؛ الگوی صفحه فرم)، `02-COPY-GUIDE.md` (واژه‌نامه، بخش ۴: خطاها، حالت‌های خالی، موفقیت‌ها، تأیید مخرب)، `03-PRODUCT-SCOPE.md` بخش ۱۰ (ستون‌های رزروشده فاکتور)، `05-DECISIONS.md` (D-001)، S09 (بخش‌های ۴.۲ و ۴.۴)، S10 (بخش‌های ۴.۲، ۴.۳ و ۱۴) |

## ۱. هدف
فروشنده بتواند در کمتر از یک دقیقه و روی موبایل یک فاکتور بسازد: اقلام اخیر با یک تپ، قلم آزاد، تخفیف و هزینه ارسال، بدون فرم طولانی. این بخش **مدل کامل فاکتور (همه ستون‌های رزروشده)**، ماشین وضعیت، محاسبات پول، سازنده سریع، تکرار سفارش و فهرست/جزئیات فروشنده با قیف را می‌سازد. بعد از آن S12 می‌تواند لینک بسازد و فاکتور را بفرستد.

## ۲. خارج از محدوده
- **تولید کد لینک عمومی، اشتراک‌گذاری، `offer` با انقضا، job انقضا، snapshot روش‌های پرداخت، لغو و فراخوانی `RecordProductSales`** (S12).
- صفحه عمومی مشتری، شمارش بازدید و فرم اطلاعات (S13)؛ مدرک پرداخت و سفارش مجدد توسط مشتری (S14)؛ تأیید/رد پرداخت، ارسال، تحویل (S15).
- فرصت‌ها و اتصال `source_opportunity_id` (S17)، آمار مشتری و رویدادهای تجمیعی (S22/S23)، ساخت فاکتور از متن چت با AI (S30)، ورود انبوه (S21).
- ویرایش فاکتور **بعد از** ارسال، چاپ/PDF، مالیات، چند ارز، کمیت اعشاری (S10 §۱۴)، تصویر قلم، رنگ/سایز (`variant_label` فقط ستون رزرو است).
- ساخت کامپوننت `ui.*` جدید (N21): همه چیز با کامپوننت‌های موجود ساخته می‌شود. تنها JS تازه `invoice-builder` و partialهای ماژول `Invoices` است.

## ۳. مدل داده
همه جدول‌ها `timestampTz(6)` UTC، پول عدد صحیح تومان، enum با `CHECK`، tenant-owned با `BelongsToShop`.

### ۳.۱ `invoices`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` / `uid` | bigIncrements / char(26) | — | — | PK / unique، `HasUid` |
| `shop_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete` |
| `number` | unsignedInteger | — | — | شماره نمایشی فروشگاه؛ **unique `(shop_id, number)`** |
| `customer_id` | unsignedBigInteger | **بله** | — | FK → `customers.id` `restrictOnDelete`؛ ایندکس `(shop_id, customer_id, created_at)`. **خالی = مشتری هنوز ناشناس** (A1) |
| `kind` | string(8) | — | `'invoice'` | `CHECK` (`invoice`,`offer`) |
| `status` | string(16) | — | `'draft'` | `CHECK` (۹ مقدار Registry) |
| `code` | char(12) | بله | — | رزرو S12؛ **unique** سراسری (جستجوی عمومی بدون فروشگاه) |
| `subtotal` | unsignedBigInteger | — | — | جمع `line_total` اقلام |
| `discount_amount` | unsignedBigInteger | — | `0` | `CHECK (discount_amount <= subtotal)` |
| `discount_percent` | unsignedSmallInteger | بله | — | `CHECK (NULL یا 1..99)`؛ فقط وقتی فروشنده درصد وارد کرده |
| `shipping_amount` | unsignedBigInteger | — | `0` | ۰ = رایگان |
| `total` | unsignedBigInteger | — | — | `CHECK (total = subtotal - discount_amount + shipping_amount)` و `CHECK (total BETWEEN 1 AND 999999999999)` |
| `shared_at`, `first_viewed_at`, `last_viewed_at`, `info_completed_at`, `proof_submitted_at`, `paid_confirmed_at` | timestampTz(6) | بله | — | رزرو (S12–S15)؛ `CHECK (status <> 'draft' OR shared_at IS NULL)` |
| `shipped_at`, `delivered_at`, `cancelled_at`, `expired_at` | timestampTz(6) | بله | — | رزرو (S12/S15)؛ حامل و کد رهگیری را S15 می‌آورد |
| `view_count` | unsignedInteger | — | `0` | |
| `expires_at`, `accepted_at` | timestampTz(6) | بله | — | رزرو `offer` (S12) |
| `source_opportunity_id` | unsignedBigInteger | بله | — | **بدون FK** (S17 اضافه می‌کند) |
| `attributed_campaign_id` | unsignedBigInteger | بله | — | رزرو فاز ۲، بدون FK |
| `attribution_type` | string(12) | — | `'none'` | `CHECK` (`none`,`recovered`,`influenced`,`direct_link`,`direct_code`) |
| `repeated_from_invoice_id` | unsignedBigInteger | بله | — | FK خودارجاع `nullOnDelete`؛ فاکتور مبدأ «تکرار سفارش» |
| `creation_key` | char(26) | بله | — | **unique `(shop_id, creation_key)`**؛ ضد ثبت دوباره (بخش ۴.۳) |
| `created_by_membership_id` | unsignedBigInteger | بله | — | FK `nullOnDelete` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | `updated_at` نسخه قفل خوش‌بینانه |

ایندکس‌ها: `(shop_id, created_at DESC, id DESC)`، `(shop_id, status, created_at DESC)`، unique `(shop_id, number)`.

### ۳.۲ `invoice_items`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `shop_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete`؛ ایندکس `(shop_id, product_id)` |
| `invoice_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete`؛ unique `(invoice_id, position)` |
| `position` | unsignedSmallInteger | — | — | ترتیب نمایش از ۱ |
| `product_id` | unsignedBigInteger | بله | — | FK → `products.id` `nullOnDelete`؛ خالی برای قلم قیمت ۰ (S10 §۴.۲) |
| `name` | string(120) | — | — | **snapshot** نام تایپ‌شده (بعد از `Normalizer::clean`) |
| `unit` | string(8) | — | `'piece'` | snapshot واحد؛ `CHECK` (`piece`,`pack`,`box`,`pair`,`set`) |
| `unit_price` | unsignedBigInteger | — | — | snapshot قیمت (۰ مجاز: هدیه)؛ `<= 999999999999` |
| `quantity` | unsignedSmallInteger | — | `1` | `CHECK (quantity BETWEEN 1 AND 999)` |
| `line_total` | unsignedBigInteger | — | — | `CHECK (line_total = unit_price * quantity)` |
| `variant_label` | string(60) | بله | — | رزرو فاز ۲ |
| `unit_cost_snapshot` | unsignedBigInteger | بله | — | رزرو فاز ۲ |
| `created_at` / `updated_at` | timestampTz(6) | — | — | |

### ۳.۳ `invoice_counters`
`shop_id` (PK، FK `cascadeOnDelete`)، `last_number` unsignedInteger. بدون `uid` و بدون اسکوپ سراسری (جدول فنی).

### ۳.۴ FKهای واگذارشده به این بخش
- `consents.invoice_id` → `invoices.id` **`nullOnDelete`** (دفتر رضایت با حذف پیش‌نویس از بین نرود؛ S09 §۱۴.۴).
- `product_price_changes.invoice_id` → `invoices.id` **`nullOnDelete`** (S10 §۱۴.۴).
- هر دو در migration همین بخش با `ALTER TABLE … ADD FOREIGN KEY` اضافه می‌شوند (ستون‌ها از قبل هست).

## ۴. قواعد کسب‌وکار

### ۴.۱ محاسبات (`Services\InvoiceCalculator`، خالص و بدون دیتابیس)
1. `line_total = unit_price × quantity`؛ `subtotal = Σ line_total`.
2. تخفیف **یکی از دو حالت** است: `amount` (مبلغ) یا `percent` (۱ تا ۹۹، عدد صحیح). درصد روی `subtotal` (نه ارسال) و **گرد به پایین**: `discount_amount = intdiv(subtotal × percent, 100)`. هر دو حالت `discount_amount ≤ subtotal` (وگرنه `INVOICE_DISCOUNT_TOO_HIGH` روی فیلد `discount`).
3. `total = subtotal − discount_amount + shipping_amount`. `shipping_amount` ۰ (رایگان) تا `Money::MAX`.
4. محدودیت‌ها: ۱ تا `invoices.max_items` (۵۰) قلم، تعداد ۱ تا ۹۹۹، `subtotal` و `total` ≤ `Money::MAX`، `total ≥ 1` (وگرنه `INVOICE_TOTAL_INVALID`). فاکتور بدون قلم: `INVOICE_EMPTY`.
5. سرور **همیشه** مبالغ را خودش حساب می‌کند؛ کلاینت هیچ جمع و مبلغ نهایی نمی‌فرستد، فقط اقلام، ورودی تخفیف و ارسال. همان فرمول در `invoice-builder.js` فقط برای نمایش زنده است (آزمون برابری، بخش ۱۱).
6. همه محاسبات با `int` (حداکثر ۹۹۹ × ۱۰¹² × ۵۰ در محدوده `int64`)؛ هرگز float.

### ۴.۲ ماشین وضعیت (`Enums\InvoiceStatus` + `Services\InvoiceStateMachine`)
| از ← به | چه کسی / مجوز | شرط | رویداد | بخش |
|---|---|---|---|---|
| (جدید) ← `draft` | `invoices.create` | ≥ ۱ قلم، `total ≥ 1` | `invoice.created` | **S11** |
| `draft` ← (حذف واقعی) | `invoices.create` | فقط `draft` | — | **S11** |
| `draft` ← `sent` | `invoices.send` | `code` ساخته شد، `shared_at` ثبت شد | `invoice.shared` | S12 |
| `sent` ← `awaiting_payment` | مشتری (سیستم) | `info_completed_at` ثبت شد | `invoice.info_completed` | S13 |
| `awaiting_payment` ← `payment_review` | مشتری | مدرک پرداخت ثبت شد | `invoice.proof_submitted` | S14 |
| `payment_review` ← `awaiting_payment` | `payments.confirm` | رد مدرک با دلیل | `invoice.payment_rejected` | S15 |
| `sent` / `awaiting_payment` / `payment_review` ← `paid` | `payments.confirm` | تأیید فروشنده | `invoice.payment_confirmed` | S15 |
| `paid` ← `shipped` | `orders.ship` | | `invoice.shipped` | S15 |
| `shipped` ← `delivered` | `orders.ship` | | `invoice.delivered` | S15 |
| `draft` / `sent` / `awaiting_payment` / `payment_review` / `paid` ← `cancelled` | `invoices.cancel` | بعد از `shipped` ممنوع | `invoice.cancelled` | S12/S15 |
| `sent` / `awaiting_payment` ← `expired` | job سیستم | فقط `offer` با `expires_at` گذشته | `invoice.expired` | S12 |

- `delivered`, `cancelled`, `expired` پایانی‌اند؛ هیچ انتقال دیگری ندارند.
- این بخش **فقط جدول مجاز انتقال‌ها** را می‌سازد: `InvoiceStatus::allowedNext(): array`، `canTransitionTo()` و `InvoiceStateMachine::assertCanTransition(from, to)` که `BusinessRuleException` با کد `INVOICE_TRANSITION_INVALID` می‌اندازد (و `INVOICE_ALREADY_PAID` برای تلاش ویرایش بعد از `paid`). هر بخش بعدی Action انتقال خودش را می‌نویسد و این guard را صدا می‌زند.
- ویرایش مبلغ/اقلام **فقط در `draft`**؛ غیر از آن `INVOICE_NOT_EDITABLE` (یا `INVOICE_ALREADY_PAID` اگر `paid` یا جلوتر).

### ۴.۳ ساخت، ویرایش، حذف (Actionها داخل تراکنش، `InTransaction`)
1. **`CreateInvoice(InvoiceData, Actor): Invoice`:**
   1. اگر `creation_key` همین فروشگاه قبلاً ثبت شده ⇒ همان فاکتور برگردانده می‌شود (idempotent؛ UI بی‌صدا به جزئیات می‌رود).
   2. مشتری: بخش ۴.۴.
   3. `ResolveProductsForItems` برای همه اقلام (S10 §۴.۲) با `ProductSource::Invoice`؛ نتیجه با ترتیب ورودی به `product_id` هر قلم می‌رسد (قلم قیمت ۰ ⇒ `product_id = null`).
   4. `InvoiceCalculator` ⇒ مبالغ؛ `InvoiceNumbers::next($shopId)` ⇒ `number`.
   5. درج `invoices` + `invoice_items`، سپس رویداد `invoice.created` (payload: `invoice_id`, `customer_id|null`, `kind`, `item_count`, `subtotal`, `discount_amount`, `shipping_amount`, `total`, `repeated: bool`).
2. **`UpdateInvoice`:** فقط `draft`؛ `OptimisticLock::assertFresh` روی `_version`؛ اقلام کامل جایگزین می‌شوند (حذف و درج مجدد با `position`)، مبالغ دوباره حساب می‌شوند؛ `ResolveProductsForItems` دوباره. **رویداد ندارد** (پیش‌نویس خصوصی است).
3. **`DeleteDraftInvoice`:** فقط `draft`، حذف واقعی؛ رویداد `invoice.created` قبلی به‌عنوان دفتر باقی می‌ماند (آمار فقط از `invoice.shared` شروع می‌شود، S12/S23).
4. **محصولات از پیش‌نویس:** `ResolveProductsForItems` هنگام ذخیره (حتی پیش‌نویس) محصول می‌سازد؛ حذف پیش‌نویس محصول را حذف نمی‌کند (فروشنده می‌تواند غیرفعالش کند). **قیمت کاتالوگ در این بخش هرگز تغییر نمی‌کند**؛ `RecordProductSales` وظیفه S12 است.
5. **شماره‌گذاری (`Services\InvoiceNumbers`):** در همان تراکنش `INSERT INTO invoice_counters (shop_id, last_number) VALUES (?, first_number) ON CONFLICT (shop_id) DO UPDATE SET last_number = invoice_counters.last_number + 1 RETURNING last_number`. با rollback شماره مصرف نمی‌شود. `first_number` پیش‌فرض ۱۰۰۱.

### ۴.۴ مشتری فاکتور (اختیاری، A1)
1. فاکتور **می‌تواند بدون مشتری ساخته شود**: فروشنده لینک را در چت می‌فرستد و مشتری شماره‌اش را در فرم عمومی می‌نویسد (S13 مشتری را پیدا یا می‌سازد و `customer_id` را پر می‌کند).
2. سه حالت ورودی: (الف) انتخاب مشتری موجود با `customer_uid` (اعتبارسنجی: همان فروشگاه، `notArchived`)، (ب) مشتری تازه با `phone` (+ `name` اختیاری) ⇒ `FindOrCreateCustomer` با `CreationSource::Seller`، (ج) هیچ‌کدام.
3. **تغییر در Customers:** `FindOrCreateCustomer::__invoke` پارامتر اختیاری `CreationSource $source = CreationSource::PublicForm` می‌گیرد (سازگار با عقب)، چون ساخت از سازنده فاکتور `seller` است. رضایت تبلیغاتی در سازنده **پرسیده نمی‌شود** (N17)؛ `consentGranted = false`.
4. ساخت مشتری تازه از سازنده فقط به `invoices.create` نیاز دارد (نه `customers.edit`)؛ رویداد `customer.created` با actor همان عضو ثبت می‌شود. مشتری بایگانی‌شده با همان شماره **بازگردانی** می‌شود و toast «مشتری قبلی‌تون دوباره فعال شد» می‌آید.
5. مشتری با `contact_status = do_not_contact`: ساخت فاکتور مجاز است (تراکنشی)؛ در سازنده و جزئیات هشدار info با متن `CUSTOMER_DO_NOT_CONTACT` دیده می‌شود.

### ۴.۵ اقلام و کاتالوگ
- اقلام اخیر بالای فهرست = `ProductSuggestQuery::top()` (۸ مورد پرتکرار فعال)، **در HTML صفحه تعبیه می‌شود** (بدون درخواست اضافه هنگام بارگذاری)؛ تایپ نام قلم از `GET app.catalog.suggest?q=` استفاده می‌کند (S10، مجوز `invoices.create` کافی است).
- تپ روی چیپ یا پیشنهاد: نام، قیمت و واحد قلم پر می‌شود؛ تعداد ۱؛ قیمت روی همین فاکتور قابل تغییر است. قلم آزاد: نام + قیمت دستی.
- **`Contracts\ProductReferenceMover`:** پیاده‌سازی `InvoiceItemReferenceMover` (`UPDATE invoice_items SET product_id = :to WHERE shop_id = :shop AND product_id = :from`) با تگ `catalog.reference_movers` در provider ماژول ثبت می‌شود (S10 §۴.۴).

### ۴.۶ تکرار سفارش
- `GET /app/invoices/new?from={invoice uid}` سازنده را **پیش‌پر** می‌کند؛ تا ذخیره، چیزی ساخته نمی‌شود. فاکتور مبدأ باید در همان فروشگاه باشد (وگرنه ۴۰۴).
- مشتری مبدأ پیش‌فرض می‌شود (قابل تغییر). برای هر قلم دارای `product_id`، **قیمت فعلی محصول** (اگر `> 0`) جایگزین snapshot قدیمی می‌شود؛ قلم بدون محصول همان snapshot را نگه می‌دارد. تخفیف و ارسال کپی **نمی‌شوند**.
- اگر قیمت‌ها عوض شده باشند، بالای فرم alert info: «قیمت N قلم به‌روز شد.» با فهرست نام‌ها.
- با ذخیره، `repeated_from_invoice_id` پر می‌شود (از فیلد hidden با `uid`؛ اعتبارسنجی مالکیت فروشگاه). S12 برای «کپی فاکتور» **از همین مسیر استفاده می‌کند** و Action کپی جدا نمی‌نویسد.

### ۴.۷ مجوزها و ماسک شماره
- `invoices.view`: فهرست و جزئیات (نقش‌های `sales`, `manager`, `packer`, `viewer`, `owner`). `invoices.create`: سازنده، ویرایش و حذف پیش‌نویس، تکرار سفارش.
- شماره مشتری (در فهرست، جزئیات، نتیجه جستجو) فقط با `customers.view_phone` کامل است؛ بدون آن `Phone::mask` (در HTML و JSON).
- `InvoicePolicy`: `view`، `create`، `update`/`delete` (مالکیت فروشگاه + `draft`). ممیزی ندارد (اقدام حساس نیست).

### ۴.۸ فهرست، جستجو و قیف
- فهرست: `simplePaginate(20)`، ترتیب `created_at DESC, id DESC`، فیلتر چیپ وضعیت (`all` + ۹ وضعیت)، جستجو با `q`: ورودی فقط عدد (≤ ۹ رقم) ⇒ مطابقت دقیق `number`؛ در غیر این صورت `CustomerSearchQuery::search` ⇒ `whereIn customer_id` (حداکثر `search_limit`). مشتری ناشناس فقط با شماره فاکتور پیدا می‌شود.
- هر سطر: شماره، نام مشتری (یا «مشتری نامشخص»)، مبلغ نهایی، بج وضعیت، زمان نسبی (`jrelative`).
- **قیف** (partial `invoices::_funnel`، از ستون‌ها خوانده می‌شود): گام‌های «ارسال ← دیده شد ← اطلاعات ← پرداخت» با زمان هر گام (`shared_at`, `first_viewed_at`, `info_completed_at`, `paid_confirmed_at`)؛ گام انجام‌شده ⇒ آیکون `check` + زمان، گام در انتظار ⇒ خاکستری با متن «هنوز نه». «دیده شد» برچسب **«تقریبی»** دارد (`01` بخش ۸). برای `draft` همه گام‌ها در انتظارند.

### ۴.۹ تنظیمات (`config/joorsa.php`، کلید جدید `invoices`)
`max_items` (۵۰)، `max_quantity` (۹۹۹)، `first_number` (۱۰۰۱)، `per_page` (۲۰)، `discount_percent_max` (۹۹). فقط مقدارهای ثابت؛ `env()` استفاده نشود.

## ۵. مسیرها و دسترسی
همه زیر گروه `app` (`auth`، `shop.member`، `shop.active`)، `Cache-Control: no-store`. شناسه مسیر `uid`.

| متد | مسیر | نام | مجوز / Policy | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/app/invoices` | `app.invoices.index` | `invoices.view` | `search` (فقط با `q`) | فهرست |
| GET | `/app/invoices/new` | `app.invoices.create` | `invoices.create` | — | سازنده؛ `?customer={uid}` یا `?from={uid}` |
| GET | `/app/invoices/customer-lookup` | `app.invoices.customer-lookup` | `invoices.create` | `search` | JSON قرارداد `ui.select` |
| POST | `/app/invoices` | `app.invoices.store` | `invoices.create` | — | ساخت (idempotent با `creation_key`) |
| GET | `/app/invoices/{invoice:uid}` | `app.invoices.show` | `invoices.view` + Policy | — | جزئیات |
| GET | `/app/invoices/{invoice:uid}/edit` | `app.invoices.edit` | `invoices.create` + Policy (`draft`) | — | ویرایش پیش‌نویس |
| PUT | `/app/invoices/{invoice:uid}` | `app.invoices.update` | همان | — | ذخیره (`_version`) |
| DELETE | `/app/invoices/{invoice:uid}` | `app.invoices.destroy` | همان | — | حذف پیش‌نویس |

- `new` و `customer-lookup` **قبل** از `{invoice:uid}` ثبت می‌شوند.
- **جایگزینی:** مسیرهای نمایشی `app.invoices.index` و `app.invoices.create` در `Support/routes/app.php` (فقط `local`) و متد/ویوی مربوط در `LayoutDemoController` حذف می‌شوند تا نام‌ها تکراری نشوند؛ `config/navigation.php` تغییری نمی‌کند.
- `customer-lookup` پارامتر `q` می‌گیرد و خروجی هم‌شکل قرارداد گزینه‌های S04 است: `{ "items": [ { "value": "<uid>", "label": "<نام یا شماره ماسک>", "hint": "<شماره ماسک/کامل طبق مجوز>" } ] }`؛ کمتر از دو نویسه ⇒ `items: []`؛ منطق از `CustomerSearchQuery` (بدون ساختار تازه)، مشتری بایگانی‌شده نمی‌آید؛ `Cache-Control: no-store`. **`ui.select` برای این کار مناسب نیست** (بخش ۶.۱).
- **صفحه مشتری (S09):** دکمه آیکونی «فاکتور جدید» (`receipt-text`) به `app.invoices.create?customer={uid}` فقط برای دارندگان `invoices.create`. بدون فهرست فاکتورهای مشتری در این بخش.

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)

### ۶.۱ سازنده (`/app/invoices/new` و `/edit`)
تک‌صفحه، تک‌ستون، بدون ویزارد. بخش‌ها از بالا:
```
┌ top bar: [بازگشت]  فاکتور جدید                    ┐
│ ┌ مشتری (اختیاری) ──────────────────────────────┐ │
│ │ [ نام یا شماره مشتری ▾ ]       [+ مشتری تازه] │ │
│ └───────────────────────────────────────────────┘ │
│ اقلام اخیر:  (رژ لب ۱۲۰٬۰۰۰) (ماسک ۸۵٬۰۰۰) (…)   │
│ ┌ رژ لب مات                          ۲۴۰٬۰۰۰ ┐  │
│ │ ۱۲۰٬۰۰۰ تومان     [ − ۲ + ]            [حذف] │  │
│ └──────────────────────────────────────────────┘  │
│ [ + قلم دیگر ]                                    │
│ تخفیف  [مبلغ|درصد] [___]     ارسال [___] (رایگان) │
│ ┌ جمع اقلام ۲۴۰٬۰۰۰ · تخفیف ۲۰٬۰۰۰ · ارسال ۳۰٬۰۰۰ ┐ │
├ sticky: مبلغ نهایی ۲۵۰٬۰۰۰ تومان      [ ثبت فاکتور ]┤
└ tab bar ──────────────────────────────────────────┘
```
- **مشتری:** ورودی جستجو (`ui.input`) + فهرست نتایج زیر آن، کاملاً **داخل کامپوننت `invoice-builder` و partial ماژول** (نه `ui.*`): `ui.select` در حالت remote کل فهرست را یک‌بار می‌گیرد، سمت کلاینت فیلتر می‌کند و `q` نمی‌فرستد، پس برای مشتریانِ زیاد کافی نیست. رفتار: debounce ۲۰۰ms، `AbortController` برای درخواست قبلی، حداقل دو نویسه، الگوی ARIA ‏editable combobox (`role=combobox`، `listbox/option`، `aria-activedescendant`، ↑↓/Enter/Esc)؛ انتخاب ⇒ نام (و شماره طبق مجوز) به‌صورت چیپ با دکمه حذف آیکونی (`x`) و فیلد hidden `customer_uid`. گزینه «مشتری تازه» یک بخش تاشو با `ui.phone-input` (الزامی در این حالت) و `ui.input` نام (اختیاری) باز می‌کند؛ هر دو حالت هم‌زمان ممکن نیست. متن راهنما: «لازم نیست؛ مشتری می‌تونه شمارش رو خودش بنویسه.»
- **اقلام اخیر:** `ui.chip-group` (تپ ⇒ قلم اضافه). **قلم آزاد/جستجو:** ورودی «نام قلم» با پیشنهاد زنده زیرش (حداکثر ۸)، `ui.money-input` قیمت، **stepper تعداد** (partial محلی ماژول، نه `ui.*`) با − و + و ورودی عددی، دکمه حذف آیکونی.
- **تخفیف:** `ui.segmented` (مبلغ | درصد) + ورودی؛ **ارسال:** `ui.money-input` + چیپ «رایگان». هر دو پیش‌فرض بسته (خلاصه یک‌خطی)، با تپ باز می‌شوند.
- **خلاصه و CTA:** جمع زنده در نوار چسبان پایین (بالای tab bar، با `visualViewport` بالا می‌آید)؛ CTA تنها: «ثبت فاکتور» (`primary`، `loading` بعد از ارسال معتبر). فقط قلم‌های دارای نام یا قیمت شمرده می‌شوند؛ ردیف کاملاً خالی نادیده گرفته می‌شود.
- **ویرایش پیش‌نویس:** همان فرم با مقدارهای ذخیره‌شده، عنوان «ویرایش فاکتور ۱۰۲۴»، CTA «ذخیره».
- **خروج با تغییر ذخیره‌نشده:** `data-confirm` استاندارد سیستم (بخش S03) «تغییراتتون ذخیره نشده. خارج بشید؟».
- JS: کامپوننت Alpine ثبت‌شده `invoice-builder` (CSP؛ بدون عبارت درون‌خطی)، بودجه افزایشی ≤ ۸KB gz.

### ۶.۲ فهرست (`/app/invoices`)
- سربرگ: عنوان، آیکون جستجو، دکمه «فاکتور جدید» (فقط دسکتاپ؛ در موبایل دکمه ＋ tab bar)؛ زیرش `ui.chip-group` وضعیت‌ها (اسکرول افقی).
- سطرها خط‌جداکننده‌دار: شماره و مشتری (سمت شروع)، مبلغ (سمت پایان، وزن ۷۰۰)، بج وضعیت، زمان نسبی؛ تپ ⇒ جزئیات. «بیشتر نشان بده» با `simplePaginate`.
- حالت خالی با تصویر `invoice` و CTA «فاکتور جدید»؛ جستجوی بی‌نتیجه ⇒ تصویر `search`.

### ۶.۳ جزئیات (`/app/invoices/{uid}`)
- سربرگ خلاصه: شماره، بج وضعیت، مبلغ نهایی؛ زیرش نام مشتری (لینک به صفحه مشتری با مجوز `customers.view`، وگرنه متن) یا «مشتری نامشخص» + راهنمای «با اولین ورود به لینک، مشتری خودش شماره‌اش رو می‌نویسه.»
- بخش‌ها: **قیف** (۴.۸)، **اقلام** (نام، تعداد × قیمت، جمع)، **خلاصه** (جمع، تخفیف با `--brand-growth`، ارسال/رایگان، مبلغ نهایی)، متادیتا (ساخته‌شده توسط، زمان)؛ اگر `repeated_from_invoice_id` هست «تکرار فاکتور N» (لینک).
- اقدام‌های آیکونی (N6): ویرایش (فقط `draft`)، حذف (فقط `draft`، تأیید با dialog)، تکرار سفارش (`repeat`) در منوی «بیشتر» یا نوار ابزار. **هیچ دکمه ارسال/اشتراکی ساخته نمی‌شود** (S12).
- برای `draft` یک alert info بالای صفحه: «پیش‌نویس است؛ هنوز برای مشتری فرستاده نشده.»

## ۷. حالت‌ها
| صفحه / تعامل | loading | خالی | خطا | موفق | آفلاین |
|---|---|---|---|---|---|
| فهرست | اسکلت سطرها | «هنوز فاکتوری نساختید…» + CTA؛ بی‌نتیجه: «فاکتوری با این مشخصات پیدا نشد.» | `SERVER_ERROR` با `error_id` | — | بنر شبکه (S04) |
| سازنده | اسکلت فقط هنگام بارگذاری `edit` | بدون قلم: ردیف خالی اول با فوکوس | خطای فیلد inline + خلاصه و اسکرول به اولین خطا؛ `INVOICE_EMPTY` روی بخش اقلام؛ `INVOICE_DISCOUNT_TOO_HIGH` روی تخفیف؛ `INVOICE_TOTAL_INVALID` روی خلاصه؛ ۴۰۹ `CONFLICT` | toast «فاکتور ساخته شد» / «ذخیره شد» + رفتن به جزئیات | `NETWORK_OFFLINE`؛ ورودی حفظ می‌شود |
| پیشنهاد قلم/مشتری | اسپینر کوچک در لیست | «نتیجه‌ای نیست؛ همین نام رو اضافه می‌کنم» (قلم) / «مشتری‌ای پیدا نشد» | بی‌صدا: لیست خالی و فیلد قابل‌استفاده می‌ماند | — | همان |
| جزئیات | اسکلت | — | ۴۰۴ برای فاکتور فروشگاه دیگر | — | — |
| حذف پیش‌نویس | دکمه loading | — | `INVOICE_NOT_EDITABLE` | toast «حذف شد» | — |

خطاهای فیلد و قانون کسب‌وکار طبق `01` بخش ۷؛ ۴۱۹ با حفظ ورودی و دکمه «ادامه».

## ۸. متن‌ها
`lang/fa/invoices.php` (لحن `02`؛ ارقام فارسی با helper):

| کلید | متن |
|---|---|
| `index.title` / `create.title` / `edit.title` | فاکتورها / فاکتور جدید / ویرایش فاکتور :number |
| `customer.label` / `.placeholder` / `.help` | مشتری (اختیاری) / نام یا شماره مشتری / لازم نیست؛ مشتری می‌تونه شمارش رو خودش بنویسه. |
| `customer.new` / `.phone` / `.name` | مشتری تازه / شماره موبایل / نام (اختیاری) |
| `customer.unknown` / `.unknown_hint` | مشتری نامشخص / با اولین ورود به لینک، مشتری خودش شماره‌اش رو می‌نویسه. |
| `customer.restored` | مشتری قبلی‌تون دوباره فعال شد. |
| `items.title` / `.recent` / `.add` | اقلام / اقلام اخیر / قلم دیگر |
| `item.name` / `.price` / `.quantity` / `.remove` | نام قلم / قیمت (تومان) / تعداد / حذف قلم |
| `item.empty_suggest` | نتیجه‌ای نیست؛ همین نام رو اضافه می‌کنم. |
| `discount.label` / `.amount` / `.percent` | تخفیف / مبلغ / درصد |
| `shipping.label` / `.free` | هزینه ارسال / رایگان |
| `summary.subtotal` / `.discount` / `.shipping` / `.total` | جمع اقلام / تخفیف / ارسال / مبلغ نهایی |
| `cta.create` / `cta.save` | ثبت فاکتور / ذخیره |
| `toast.created` / `.saved` / `.deleted` | فاکتور ساخته شد / ذخیره شد / حذف شد |
| `delete.title` / `.body` | این فاکتور حذف بشه؟ / حذف قابل برگشت نیست. |
| `repeat.updated` | قیمت :count قلم به‌روز شد: :names. |
| `repeat.aria` / `edit.aria` / `delete.aria` | تکرار سفارش / ویرایش / حذف (aria-label دکمه‌های آیکونی) |
| `draft.notice` | پیش‌نویس است؛ هنوز برای مشتری فرستاده نشده. |
| `funnel.shared` / `.viewed` / `.info` / `.paid` / `.pending` / `.approx` | ارسال / دیده شد / اطلاعات / پرداخت / هنوز نه / تقریبی |
| `list.empty` / `.no_result` | هنوز فاکتوری نساختید. اولین فاکتورتون کمتر از یه دقیقه طول می‌کشه. / فاکتوری با این مشخصات پیدا نشد. |
| `repeated_from` | تکرار فاکتور :number |

کدهای تازه در `lang/fa/errors.php` و `ErrorCode`:

| کد | HTTP | متن |
|---|---|---|
| `INVOICE_EMPTY` | 422 | دست‌کم یک قلم اضافه کنید. |
| `INVOICE_TOO_MANY_ITEMS` | 422 | حداکثر :max قلم توی یه فاکتور جا می‌شه. اقلام رو تو دو فاکتور بنویسید. |
| `INVOICE_DISCOUNT_TOO_HIGH` | 422 | تخفیف از جمع اقلام بیشتره. مبلغ یا درصد کمتری بنویسید. |
| `INVOICE_TOTAL_INVALID` | 422 | مبلغ نهایی باید بیشتر از صفر و کمتر از ۹۹۹ میلیارد تومان باشه. |
| `INVOICE_NOT_EDITABLE` | 409 | این فاکتور برای مشتری فرستاده شده؛ دیگه از اینجا قابل ویرایش نیست. |
| `INVOICE_TRANSITION_INVALID` | 409 | از این وضعیت نمی‌شه به وضعیت بعدی رفت. صفحه رو تازه کنید. |

(`INVOICE_ALREADY_PAID` و `CUSTOMER_DO_NOT_CONTACT` از قبل هستند.) برچسب فیلدها در `validation.attributes` (`items`, `quantity`, `unit_price`, `discount`, `shipping_amount`, `phone`).

## ۹. رویدادها و ممیزی
- **`invoice.created.v1`** در `CreateInvoice` (بخش ۴.۳)، داخل همان تراکنش؛ payload بدون نام/شماره/آدرس (`PayloadGuard`). `subject_type` = morph alias `invoice` (در provider ثبت می‌شود).
- رویدادهای دیگر این بخش از Actionهای وابسته می‌آیند: `customer.created` / `customer.updated` (S09)، `product.created` (S10).
- ویرایش و حذف پیش‌نویس رویداد و ممیزی ندارند. هیچ `audit_logs` تازه‌ای نیست.

## ۱۰. امنیت و عملکرد
- **IDOR/BOLA:** `BelongsToShop` روی `Invoice` و `InvoiceItem`؛ مسیرها با `uid`؛ `customer_uid` و `from` پیش از استفاده در scope فروشگاه جاری حل می‌شوند (فروشگاه دیگر ⇒ ۴۰۴/اعتبارسنجی)، شناسه عددی هرگز از کلاینت نمی‌آید.
- **Mass assignment:** `$fillable` صریح؛ فقط `validated()`؛ ورودی کاربر هرگز `status`, `kind`, `total`, `code` و ستون‌های رزروشده را نمی‌نویسد.
- **ورودی‌ها:** `NormalizesInput` (`price`⇒`money`، `phone`⇒`phone`، `name`⇒`text`)؛ سقف‌های بخش ۴.۱؛ خروجی نام قلم فقط با `{{ }}`.
- **حریم خصوصی:** شماره مشتری طبق `customers.view_phone` (بخش ۴.۷)؛ هیچ PII در لاگ و payload رویداد.
- **Rate limit:** `search` روی `customer-lookup` و `index?q=`؛ ساخت با `creation_key` از دوبار ثبت محافظت می‌شود.
- **کوئری‌ها:** فهرست ≤ ۱۲ کوئری (فاکتورها + `customer` eager + شمارش اقلام با `withCount`)، بدون N+1 (`preventLazyLoading` در تست)؛ جزئیات ≤ ۱۰. ایندکس‌های بخش ۳.۱ برای هر `WHERE/ORDER BY`.
- **عملکرد سازنده:** هیچ درخواست شبکه هنگام بارگذاری (اقلام اخیر تعبیه‌شده)؛ پیشنهادها با debounce ۲۰۰ms و لغو درخواست قبلی؛ هدف `INP ≤ ۲۰۰ms` روی افزودن/تغییر قلم.
- **همزمانی:** `OptimisticLock` روی ویرایش؛ شماره‌گذاری اتمی (بخش ۴.۳.۵)؛ ثبت مضاعف با `creation_key`.
- معماری: `Invoices` از Customers/Catalog فقط Action عمومی، `Queries` و Contract می‌خواند؛ تست معماری S01 سبز بماند.

## ۱۱. معیارهای پذیرش
- [ ] **سرعت:** در ۳۶۰px، ساخت فاکتور با دو چیپ اقلام اخیر + ارسال رایگان بدون هیچ تایپ و در کمتر از ۵ تپ (چیپ، چیپ، ثبت) انجام می‌شود؛ هیچ فیلد اجباری دیگری نیست.
- [ ] فاکتور بدون مشتری ساخته می‌شود؛ در فهرست «مشتری نامشخص» دیده می‌شود. با `customer_uid` یا مشتری تازه (`phone`) هم ساخته می‌شود؛ شماره موجود ⇒ همان مشتری (نام خالی پر می‌شود، نام موجود بازنویسی نمی‌شود)؛ مشتری بایگانی‌شده بازگردانی می‌شود؛ `customer_uid` فروشگاه دیگر رد می‌شود.
- [ ] انتخابگر مشتری: با بیش از ۳۰۰ مشتری در فروشگاه، «سارا» و غلط‌نوشت «ساارا» نتیجه می‌دهند (جستجوی سمت سرور)؛ درخواست قبلی لغو می‌شود؛ کیبورد کامل؛ بدون `customers.view_phone` شماره ماسک است و فقط شماره ۱۱ رقمیِ کامل پیدا می‌شود؛ فروشگاه دیگر هیچ نتیجه‌ای نمی‌دهد.
- [ ] محاسبات: برای مجموعه‌ای از موارد (مبلغ/درصد، ارسال، تخفیف = جمع، درصد با گرد به پایین، ۵۰ قلم، تعداد ۹۹۹، قیمت ۰) `subtotal/discount_amount/total` سرور و `invoice-builder.js` **عدد یکسان** می‌دهند؛ تخفیف بیش از جمع، `total = 0` و `> MAX` با کد درست رد می‌شوند و `CHECK`های دیتابیس هم جداگانه رد می‌کنند.
- [ ] اقلام: نام جدید ⇒ محصول ساخته می‌شود (`source=invoice`)؛ نام موجود یا مستعار ⇒ همان محصول؛ دو قلم هم‌نام یک‌بار حل می‌شوند؛ قلم قیمت ۰ بدون `product_id`؛ **قیمت کاتالوگ تغییر نمی‌کند** و `product_price_changes` چیزی نمی‌گیرد.
- [ ] `invoice.created` فقط یک‌بار و داخل تراکنش با payload درست ثبت می‌شود؛ ثبت مضاعف با همان `creation_key` فاکتور دوم نمی‌سازد و به همان جزئیات می‌رود؛ شماره‌ها پیوسته و یکتا هستند و با rollback مصرف نمی‌شوند؛ دو ثبت هم‌زمان شماره تکراری نمی‌دهند.
- [ ] ماشین وضعیت: جدول بخش ۴.۲ دقیقاً در `InvoiceStatus::allowedNext()` است (آزمون جدولی برای همه ۸۱ جفت)؛ انتقال غیرمجاز ⇒ `INVOICE_TRANSITION_INVALID`؛ حالت‌های پایانی بن‌بست‌اند.
- [ ] ویرایش: فقط `draft`؛ فاکتور غیر پیش‌نویس ⇒ `INVOICE_NOT_EDITABLE`؛ `_version` کهنه ⇒ ۴۰۹ `CONFLICT`؛ اقلام جایگزین می‌شوند و مبالغ دوباره حساب می‌شوند؛ حذف فقط پیش‌نویس (با تأیید) و پاک‌شدن اقلام؛ `consents.invoice_id` و `product_price_changes.invoice_id` خالی می‌شوند، سطر پاک نمی‌شود.
- [ ] تکرار سفارش: `?from=` فرم را پیش‌پر می‌کند بدون ساختن چیزی؛ قیمت قلم‌های دارای محصول به قیمت فعلی می‌رود و alert «قیمت N قلم به‌روز شد» می‌آید؛ تخفیف/ارسال کپی نمی‌شوند؛ فاکتور فروشگاه دیگر ⇒ ۴۰۴؛ با ذخیره `repeated_from_invoice_id` پر می‌شود.
- [ ] `ProductReferenceMover`: ادغام دو محصول (S10) `invoice_items.product_id` را منتقل می‌کند؛ شکست در Mover کل ادغام را برمی‌گرداند.
- [ ] مجوزها: `viewer` فهرست و جزئیات را می‌بیند ولی سازنده ۴۰۳ است؛ `packer` فقط می‌بیند؛ بدون `customers.view_phone` شماره در HTML و JSON ماسک است (از جمله `customer-lookup`)؛ فاکتور فروشگاه دیگر ⇒ ۴۰۴ برای `show/edit/update/destroy`.
- [ ] فهرست: چیپ وضعیت و جستجو (شماره فاکتور، نام مشتری، غلط‌نوشت) درست؛ ≤ ۱۲ کوئری؛ حالت خالی و بی‌نتیجه؛ قیف در جزئیات با همه ستون‌ها (تست با factory: `sent`, `viewed`, `paid`, …)، «دیده شد» با برچسب «تقریبی».
- [ ] نمایش: هیچ وضعیتی فقط با رنگ نیست (بج: رنگ + آیکون + متن)؛ هیچ `{!! !!}`؛ هیچ رنگ برند برای خطا؛ ارقام و مبالغ فارسی؛ زمان‌ها با `jrelative`.
- [ ] موبایل و دسترس‌پذیری: ۳۶۰ و ۱۲۸۰px درست؛ CTA چسبان با کیبورد موبایل بالا می‌آید؛ stepper و چیپ‌ها هدف لمسی ≥ ۴۸؛ کیبورد کامل؛ `prefers-reduced-motion` رعایت می‌شود.
- [ ] مسیرهای نمایشی قبلی حذف شده‌اند و نام‌ها تکراری نیست؛ نوار پایین (＋) و منوی «فاکتورها» به صفحه‌های واقعی می‌روند؛ دکمه «فاکتور جدید» در صفحه مشتری کار می‌کند و مشتری را پیش‌انتخاب می‌کند.
- [ ] N21: هیچ فایل جدید در `resources/views/components/ui/` اضافه نشده؛ `/_ui` تغییر نکرده.
- [ ] `composer check` و `npm run build` سبز؛ `npm ls vue` خالی؛ افزایش JS ≤ ۸KB gz؛ تست معماری سبز.

## ۱۲. پلن کامیت (پیشنهادی)
1. `feat(db): create invoices, invoice items and counters tables`
2. `feat(db): add invoice foreign keys to consents and price changes`
3. `feat(invoices): add invoice and item models with enums`
4. `feat(invoices): add invoice calculator with money rules`
5. `feat(invoices): add invoice status transition table and guard`
6. `feat(invoices): add invoice number allocation`
7. `feat(customers): let find-or-create take the creation source`
8. `feat(invoices): add create, update and delete draft actions`
9. `feat(invoices): register invoice item reference mover for catalog merge`
10. `feat(invoices): add invoice policy, form requests and routes`
11. `feat(invoices): add customer lookup endpoint`
12. `feat(invoices): add quick invoice builder with live totals`
13. `feat(invoices): add repeat-order prefill`
14. `feat(invoices): add invoice list with status chips and search`
15. `feat(invoices): add invoice detail with funnel`
16. `feat(customers): add new-invoice shortcut to customer page`
17. `fix(support): remove placeholder invoice routes and demo view`
18. `feat(i18n): add invoice copy and error codes`
19. `feat(demo): add invoice factory states and demo seeder`
20. `test(invoices): cover calculator, transitions and tenant boundary`

## ۱۳. DemoSeeder و داده نمونه
- **`InvoiceFactory`** با stateهایی که ستون‌ها را **هم‌خوان** می‌نویسند: `draft`, `sent`, `viewed`, `infoCompleted`, `proofSubmitted`, `paid`, `shipped`, `delivered`, `cancelled`, `expired` و `offer`؛ `InvoiceItemFactory` با اقلام از کاتالوگ دمو.
- **`InvoicesDemoSeeder`** (از `DemoSeeder` صدا زده می‌شود): ۳۰ تا ۴۰ فاکتور برای فروشگاه دمو، ۶۰ روز گذشته، روی مشتری‌ها و محصولات دموی S09/S10؛ چند فاکتور بدون مشتری. توزیع کم‌وبیش واقع‌نما برای بخش‌های بعدی: ۳ فاکتور `sent` بیش از ۲۴ ساعت بدون بازدید، ۲ فاکتور دیده‌شده بدون اطلاعات، ۲ فاکتور با اطلاعات و بدون پرداخت، ۱ فاکتور `payment_review` بیش از ۲ ساعت، ۲ `paid`، ۱ `delivered`، ۱ `offer` رو به انقضا، ۱ `cancelled`. (دمو مستقیماً با factory ساخته می‌شود، نه از مسیر Actionهای بخش‌های بعدی.)
- شماره‌ها از `invoice_counters` تخصیص داده می‌شوند.

## ۱۴. سوال‌های باز / فرض‌ها
**قبل از کد فقط یک چیز را بپرس:** اگر `05-DECISIONS.md` در ریپو بخش‌های ۱ تا ۹ داشت (S06 تا S10 به آن‌ها ارجاع می‌دهند)، قبل از هر چیز فرض‌های A1 تا A6 را با آن تطبیق بده. هر تعارض به نفع سند تصمیم‌ها حل می‌شود و در خلاصه تحویل ذکر شود.

فرض‌ها (قابل‌تغییر با تأیید مالک):
1. **A1 — مشتری اختیاری:** `invoices.customer_id` nullable است؛ فروشنده چت‌محور اغلب شماره را ندارد و S13 مشتری را از فرم عمومی پیدا یا می‌سازد (Roadmap: «find-or-create مشتری، شماره lazy»). پیامد: فرصت‌ها و آمار (S17/S23) باید با فاکتورِ بی‌مشتری درست رفتار کنند.
2. **A2 — شماره فاکتور** از ۱۰۰۱ و فقط نمایشی است (در URL نمی‌آید).
3. **A3 — محصول از پیش‌نویس ساخته می‌شود** (S10 §۱۴.۲: Resolve هنگام ذخیره)؛ قیمت کاتالوگ فقط با ارسال (S12) عوض می‌شود.
4. **A4 — تکرار سفارش = پیش‌پر کردن سازنده** (نه ساخت فوری)، با قیمت فعلی محصول؛ S12 «کپی» را روی همین بسازد.
5. **A5 — فاکتور با `total = 0` ممکن نیست** (پرداخت صفر بی‌معناست)؛ قلم هدیه (قیمت ۰) مجاز است. تخفیف ۱۰۰٪ مجاز نیست (سقف ۹۹٪).
6. **A6 — لغو از `paid` مجاز است** (بازگشت پول خارج از جورسا؛ N15) تا قبل از `shipped`؛ S15 می‌تواند آن را تنگ‌تر کند. شروع شماره، سقف‌ها و گرد کردن درصد در `config/joorsa.php`/`InvoiceCalculator` متمرکزند.
7. **انتخابگر مشتری محلی است:** `ui.select` (S04) برای فهرست‌های کوچکِ یک‌باره طراحی شده. اگر بعداً چند صفحه به «انتخاب با جستجوی سرور» نیاز داشتند (مثلاً S16/S24)، تعمیم `ui.select` یا ساخت `ui.search-select` تصمیم جدا و بخشی جدا است؛ S11 آن را پیش‌دستانه نمی‌سازد (N21).
8. **قابل‌توجه برای S13:** آدرس و گیرنده فعلاً روی `customers` می‌نشینند؛ اگر لازم شد هر فاکتور آدرس ارسال جدا داشته باشد (snapshot)، S13 ستون‌هایش را اضافه کند؛ S11 چیزی اضافه نمی‌کند (N17).
9. **قابل‌توجه برای S19:** پاک‌سازی فروشگاه باید `invoices` را قبل از `customers` پاک کند (`customer_id` با `restrictOnDelete`).
