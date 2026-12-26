# S10 — کاتالوگ خودرشد

| | |
|---|---|
| **شناسه / برنچ** | `S10` · `feat/s10-catalog` |
| **فاز / حجم** | 1A · M |
| **وابسته به** | S08 (مجوز `catalog.manage`، فروشگاه جاری)؛ از S05 (نرمال‌سازی، `Money`، رویداد)، S03/S04 (چیپ، sheet، empty-state، select) استفاده می‌کند |
| **ماژول‌ها** | `Catalog` |
| **مطالعه اجباری** | `00-MASTER.md` (N1، N9–N11؛ بخش‌های ۵، ۸، ۱۰)، `05-DECISIONS.md` بخش ۱ (کاتالوگ خودرشد، ترکیب فاکتور)، `03-PRODUCT-SCOPE.md` بخش‌های ۹ و ۱۰ (ستون‌های رزروشده)، `02-COPY-GUIDE.md` (حالت خالی «محصولات»، «قیمت (تومان)»)، S05 (بخش‌های ۴.۲، ۴.۸)، S09 (الگوی جستجو و فهرست) |

## ۱. هدف
کاتالوگی که **لازم نیست از اول پر شود**: هر آیتم فاکتور به‌طور خودکار محصول می‌شود، قیمت محصول همیشه «آخرین قیمت فروش» است و روی هر فاکتور آزادانه قابل‌تغییر می‌ماند. این بخش مدل محصول، فهرست و ویرایش، **پیشنهاد سریع هنگام ساخت فاکتور**، تاریخچه قیمت، دسته ساده، و **پیشنهاد هفتگی ادغام اقلام تکراری با یک‌تپ** را می‌سازد و Actionهایی عمومی می‌دهد که S11/S12 برای «یادگیری از اقلام فاکتور» صدا می‌زنند.

## ۲. خارج از محدوده
- اقلام و ساخت فاکتور (S11)، snapshot قیمت روی فاکتور (S11/S12)، ساخت کاتالوگ از متن با AI (S30).
- موجودی و «موجود شد» (S25 ستون و رویداد خودش را می‌آورد)، چرخه مصرف (`product_cycles`، S22)، علاقه‌مندی‌ها (S25).
- رنگ/سایز/مدل، قیمت تمام‌شده و سود (فاز ۲: فقط ستون‌های رزروشده)، تصویر محصول، واحدهای وزنی/حجمی (کمیت در v1 صحیح است).
- **حذف محصول** (فقط غیرفعال‌سازی و ادغام)، ورود/خروج انبوه (S21).

## ۳. مدل داده
همه جدول‌ها tenant-owned (`BelongsToShop`)، `timestampTz(6)` UTC، enum با `CHECK`، پول عدد صحیح تومان.

### ۳.۱ `products`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `uid` | char(26) | — | — | unique؛ `HasUid` |
| `shop_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete` |
| `name` | string(120) | — | — | بعد از `Normalizer::clean` |
| `normalized_name` | string(120) | — | — | `normalizeText(name)`؛ **unique `(shop_id, normalized_name)`**؛ GIN `gin_trgm_ops` |
| `price` | unsignedBigInteger | — | `0` | آخرین قیمت فروش (تومان)؛ `CHECK (price <= 999999999999)` |
| `unit` | string(8) | — | `'piece'` | `CHECK` (`piece`,`pack`,`box`,`pair`,`set`) |
| `category` | string(40) | بله | — | |
| `category_key` | string(40) | بله | — | `normalizeText(category)`؛ ایندکس `(shop_id, category_key)` |
| `is_active` | boolean | — | `true` | |
| `source` | string(8) | — | `'manual'` | `CHECK` (`manual`,`invoice`,`import`,`ai`) |
| `use_count` | unsignedInteger | — | `0` | تعداد فاکتورهای ارسال‌شده‌ای که این محصول را داشته‌اند |
| `last_used_at` | timestampTz(6) | بله | — | |
| `search_text` | text | — | `''` | نام + نام‌های مستعار + دسته؛ `Normalizer::searchText`؛ GIN `gin_trgm_ops` |
| `unit_cost` | unsignedBigInteger | بله | — | **رزرو فاز ۲** (قیمت تمام‌شده) |
| `sku` | string(40) | بله | — | **رزرو** |
| `attributes` | jsonb | بله | — | **رزرو** (رنگ/سایز/مدل v2) |
| `created_by_membership_id` | unsignedBigInteger | بله | — | FK `nullOnDelete` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | |

ایندکس پیشنهاد/فهرست: `(shop_id, is_active, use_count DESC, last_used_at DESC)`.

### ۳.۲ `product_aliases`
`id`, `shop_id` (FK `cascadeOnDelete`)، `product_id` (FK `cascadeOnDelete`)، `name` string(120)، `normalized_name` string(120)، `created_at`. **unique `(shop_id, normalized_name)`**. نام‌های ادغام‌شده اینجا می‌مانند تا یادگیری بعدی همان نام را به محصول اصلی وصل کند.

### ۳.۳ `product_price_changes` (تاریخچه قیمت؛ فقط افزودنی)
`id`, `shop_id`, `product_id` (FK `cascadeOnDelete`)، `old_price` unsignedBigInteger null (null = ثبت اولیه)، `new_price` unsignedBigInteger، `source` string(8) (همان `CHECK` منبع محصول)، `invoice_id` unsignedBigInteger null (**بدون FK**؛ S11 اضافه می‌کند)، `changed_by_membership_id` null (FK `nullOnDelete`)، `changed_at` timestampTz(6). ایندکس `(product_id, changed_at DESC)`.

### ۳.۴ `product_merge_suggestions`
`id`, `shop_id`, `product_id` (محصول نگه‌داشته‌شونده)، `duplicate_id` (محصول ادغام‌شونده) (هر دو FK `cascadeOnDelete`)، `similarity` decimal(3,2)، `dismissed_at` timestampTz(6) null، `created_at`. **unique `(shop_id, product_id, duplicate_id)`**.

### ۳.۵ Registry و پیکربندی
مقدارهای جدید (به Registry اضافه شد): `product.unit` = `piece`, `pack`, `box`, `pair`, `set`؛ `product.source` = `manual`, `invoice`, `import`, `ai`؛ کد خطای `PRODUCT_EXISTS` (422). morph alias: `product`. `config/joorsa.php`: `catalog.page_size=40`، `catalog.suggest_limit=8`، `catalog.similarity_threshold=0.3`، `catalog.duplicate_threshold=0.6`، `catalog.duplicate_max_per_shop=20`. فرض: migration فرض می‌کند `pg_trgm` و locale یونیکد (بررسی خودکار S09) برقرار است.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ فیلدها
- **نام** (اجباری، ۲ تا ۱۲۰ نویسه)؛ **یکتایی بر `normalized_name`** و همچنین بر نام‌های مستعار فروشگاه (ی/ک، نیم‌فاصله و ارقام نرمال می‌شوند).
- **قیمت** (اجباری در فرم دستی، عدد صحیح ۱ تا ۹۹۹٬۹۹۹٬۹۹۹٬۹۹۹ با `money`). **واحد**: فقط ۵ مقدار؛ پیش‌فرض «عدد». **دسته** اختیاری ≤ ۴۰ (`clean`). ورودی قیمت با ارقام فارسی و جداکننده (`٬`) پذیرفته می‌شود.
- ساخت دستی با نام موجود (یا نام مستعار) ⇒ `PRODUCT_EXISTS` روی `name` با `meta.product_uid` («بازش کنم؟»).
- `search_text` با هر تغییر نام/دسته/نام مستعار بازسازی می‌شود.

### ۴.۲ یادگیری از فاکتور (Actionهای عمومی برای S11/S12/S21/S30)
1. **`ResolveProductsForItems(array<ItemSpec> $items, ProductSource $source, Actor $actor): array<ResolvedProduct>`** (`ItemSpec` = `name`, `unitPrice`, `unit?`): برای هر قلم، نام نرمال → تطبیق دقیق با `products.normalized_name`، سپس `product_aliases.normalized_name`. نبود ⇒ **ساخت محصول** با قیمت اولیه همان قلم و `source` داده‌شده + رویداد `product.created`. محصول **غیرفعال** که دوباره استفاده شد ⇒ فعال می‌شود. اقلام هم‌نام در یک فراخوانی یکی حل می‌شوند. نام خالی بعد از نرمال‌سازی ⇒ نادیده (`null`).
2. **قیمت صفر:** قلم با قیمت ۰ (هدیه/نمونه) فقط به محصول **موجود** وصل می‌شود؛ هرگز محصول نمی‌سازد و قیمت را عوض نمی‌کند.
3. **`RecordProductSales(array $lines, ?int $invoiceId, Actor $actor)`** (`lines`: `productId ⇒ آخرین قیمت واحد در آن فاکتور`): **فقط هنگام ارسال/اشتراک فاکتور** (S12) صدا زده می‌شود، نه پیش‌نویس. برای هر محصول: `use_count += 1`، `last_used_at`، و اگر قیمت با `price` فعلی فرق دارد (و `> 0`) ⇒ `price` به‌روز، ردیف `product_price_changes` (`source=invoice`) و رویداد `product.price_changed` (payload: `old_price`, `new_price`, `source`). قیمت هر محصول در هر فاکتور **یک‌بار** (آخرین مقدار) لحاظ می‌شود.
4. قیمت‌های روی فاکتورهای ارسال‌نشده یا برگشت‌خورده تغییری در کاتالوگ نمی‌دهند.
5. هر دو Action در تراکنش فراخوان اجرا می‌شوند (همان تراکنش فاکتور) و idempotent نیستند؛ فراخوان مسئول یک‌بار صدا زدن است.

### ۴.۳ پیشنهاد هنگام ساخت فاکتور
- `GET /app/catalog/suggest?q=`: برای دارندگان `invoices.create` **یا** `catalog.manage`. فقط محصولات فعال؛ حداکثر ۸ مورد.
- `q` خالی ⇒ **پرتکرارترین‌ها** (`use_count DESC`، `last_used_at DESC`) برای چیپ‌های میان‌بر. `q` ≥ ۱ نویسه: ترتیب: شروع‌شدن `normalized_name` با عبارت، سپس `similarity(search_text, q) ≥ 0.3` یا `ILIKE`، سپس `use_count`، سپس جدیدتر؛ نام‌های مستعار هم جستجو می‌شوند و محصول اصلی برمی‌گردد. ورودی `% _ \` escape.
- خروجی: `{ "items": [ { "uid", "name", "price", "unit", "category" } ] }` (قیمت عدد صحیح؛ قالب‌بندی سمت کلاینت). پاسخ کش مرورگر ندارد (`no-store`)؛ لیست پرتکرار در Redis ۶۰ ثانیه (کلید شامل `shop_id`، با ساخت/ارسال باطل می‌شود).

### ۴.۴ فهرست و فیلتر
- جستجو همان قواعد پیشنهاد ولی بدون سقف ۸ (۴۰ در هر صفحه، pagination با offset و «بیشتر»). چیپ‌های دسته: «همه» · هر دسته (بیشترین ۸ + «دسته‌های بیشتر» sheet) · «بدون دسته» · «غیرفعال». ترتیب پیش‌فرض: `last_used_at DESC NULLS LAST, id DESC`.
- تعداد کل با همان فیلتر؛ هر ردیف: نام، قیمت (`Money::format`)، واحد، دسته، «آخرین استفاده» (`jrelative`).
- **تغییر نام دسته** (`catalog.manage`): از sheet دسته‌ها، `RenameCategory(from, to)` همه محصولات آن دسته را در تراکنش عوض و `category_key` را به‌روز می‌کند؛ مقصد موجود ⇒ ادغام دسته‌ها.

### ۴.۵ ویرایش، فعال/غیرفعال، تاریخچه
- ویرایش نام/قیمت/واحد/دسته؛ **تغییر دستی قیمت** ردیف تاریخچه (`source=manual`) و رویداد `product.price_changed` می‌سازد؛ ویرایش بدون تغییر قیمت نمی‌سازد. قفل خوش‌بینانه `_version`.
- غیرفعال‌شده: از پیشنهادها حذف ولی در فهرست («غیرفعال») و فاکتورهای قبلی باقی است؛ **حذف محصول وجود ندارد**.
- جزئیات: ۲۰ ردیف آخر تاریخچه (قیمت قبل ← بعد، منبع، زمان)، نام‌های مستعار (فقط‌خواندنی).

### ۴.۶ ادغام تکراری‌ها
1. **job هفتگی** `catalog:find-duplicates` (یکشنبه ۰۳:۰۰ به وقت تهران): برای هر فروشگاهِ `active` جفت‌های محصول **فعال** با `similarity(normalized_name) ≥ 0.6` را پیدا می‌کند (استفاده از عملگر `%` و GIN)، جفت‌های هم‌دسته یا بدون‌دسته را ترجیح می‌دهد، حداکثر ۲۰ پیشنهاد جدید، **محصول پراستفاده‌تر = نگه‌داشته‌شونده** (تساوی: قدیمی‌تر). جفتِ ردشده (`dismissed_at`) یا موجود دوباره ساخته نمی‌شود.
2. بنر بالای فهرست «:n محصول شبیه هم پیدا شد» ⇒ sheet پیشنهادها: هر کارت دو نام با قیمت/تعداد استفاده، دکمه‌ها «ادغام» و «جدا هستند».
3. **`MergeProducts(keep, absorb, Actor)`** در تراکنش با قفل ردیف‌ها به‌ترتیب `id`: `use_count` جمع، `last_used_at` بیشینه، تاریخچه قیمت `absorb` به `keep` منتقل، نام `absorb` و نام‌های مستعارش به `product_aliases` محصول `keep`، پیشنهادهای مرتبط پاک، `search_text` بازسازی، حذف `absorb`. قیمت و دسته `keep` تغییر نمی‌کند.
4. **ارجاع‌های سایر ماژول‌ها:** قرارداد **`Catalog\Contracts\ProductReferenceMover`** (`moveReferences(int $shopId, int $fromProductId, int $toProductId): void`) با تگ کانتینر `catalog.reference_movers`؛ هر ماژول دارای `product_id` (S11 `invoice_items`، S16 استعلام‌ها، S25 علاقه‌ها، S17 فرصت‌ها، …) پیاده‌سازی خود را ثبت می‌کند و `MergeProducts` همه را در همان تراکنش صدا می‌زند. بدون Mover ثبت‌شده، ادغام فقط داده خود کاتالوگ را جابه‌جا می‌کند.
5. «جدا هستند» فقط `dismissed_at` را می‌گذارد.

### ۴.۷ رویدادها
`product.created` فقط هنگام ساخت (دستی/فاکتور/import/ai)؛ `product.price_changed` برای هر تغییر قیمت؛ هر دو `subject_type='product'`، payload فقط شناسه/عدد/منبع.

## ۵. مسیرها و دسترسی
| متد | مسیر | نام | مجوز / Policy | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/app/catalog` | `app.catalog.index` | `catalog.manage` | `search` با `q` | فهرست؛ `?page=` قطعه HTML |
| GET | `/app/catalog/suggest` | `app.catalog.suggest` | `invoices.create` **یا** `catalog.manage` | `search` | JSON پیشنهاد (قبل از `{product}`) |
| GET | `/app/catalog/create` | `app.catalog.create` | `catalog.manage` | — | |
| POST | `/app/catalog` | `app.catalog.store` | `catalog.manage` | — | `PRODUCT_EXISTS` |
| GET/PUT | `/app/catalog/{product}` | `app.catalog.edit` / `.update` | `catalog.manage` + Policy | — | جزئیات + تاریخچه |
| POST | `/app/catalog/{product}/activate` · `/deactivate` | `app.catalog.activate` / `.deactivate` | `catalog.manage` | — | |
| POST | `/app/catalog/categories/rename` | `app.catalog.categories.rename` | `catalog.manage` | — | |
| GET | `/app/catalog/duplicates` | `app.catalog.duplicates` | `catalog.manage` | — | قطعه sheet |
| POST | `/app/catalog/duplicates/merge` · `/app/catalog/duplicates/dismiss` | `app.catalog.duplicates.merge` / `.dismiss` | `catalog.manage` | — | بدنه: `keep_uid` و `duplicate_uid` (هر دو باید متعلق به همین فروشگاه باشند؛ `id` متوالی هرگز در درخواست نیست) |

`ProductPolicy` از `ShopOwnedPolicy` (S08). همه مدل‌ها با `uid` و `ShopScope` (IDOR ⇒ ۴۰۴). نقش‌های بدون `catalog.manage` (`packer`، `viewer`) صفحه‌های کاتالوگ را ۴۰۳ می‌گیرند؛ `sales` همه را دارد.

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)
**فهرست**
```
[ ⌕ نام محصول ........ ]
( همه ) لب  پوست  مو  بدون دسته  غیرفعال          ← چیپ‌های دسته، اسکرول افقی
⚑ ۳ محصول شبیه هم پیدا شد     [ بررسی ]          ← بنر ادغام (فقط وقتی هست)
۴۲ محصول
┌ رژ لب مات قرمز              ۳۵۰٬۰۰۰ تومان ┐
│ عدد · لب · آخرین استفاده: ۲ روز پیش   ⋯ │
└────────────────────────────────────────┘
[ بیشتر ]                      [ ＋ محصول جدید ]
```
**sheet افزودن/ویرایش سریع:** نام، قیمت، واحد (`ui.select` ۵ گزینه)، دسته (`ui.input` + ردیف چیپ‌های پیشنهادی که با تپ پر می‌کنند). **جزئیات:** فرم ویرایش، «تاریخچه قیمت» (فهرست)، «نام‌های دیگر» (مستعار)، دکمه‌های فعال/غیرفعال. **sheet دسته‌ها:** فهرست دسته با تعداد و آیکون تغییر نام. **sheet ادغام:** کارت‌های جفتی با «ادغام» و «جدا هستند».
**پیشنهاد در فاکتور (برای S11):** ورودی نام قلم ⇒ فهرست زیر آن با همین `suggest`؛ چیپ‌های پرتکرار بالای فهرست قلم‌ها؛ تپ ⇒ نام و قیمت پر می‌شود.

## ۷. حالت‌ها
| صفحه | loading | خالی | خطا | موفق | آفلاین |
|---|---|---|---|---|---|
| فهرست | اسکلت ردیف | بدون محصول: empty-state؛ بدون نتیجه: «چیزی پیدا نشد» | `ui.alert` + تلاش دوباره | — | بنر شبکه |
| فرم | دکمه `loading` | — | خطای فیلد؛ `PRODUCT_EXISTS` با «بازش کنم؟» | toast | داده حفظ |
| پیشنهاد | اسکلت سه‌ردیفه | `q` بدون نتیجه: «محصولی با این نام نیست؛ با همین نام ثبت می‌شه.» | بی‌صدا (قلم دستی ادامه می‌یابد) | — | خطا مانع فاکتور نمی‌شود |
| ادغام | دکمه `loading` | بنر پنهان | خطا + دوباره | toast | — |
| تاریخچه | — | «هنوز تغییری در قیمت نبوده.» | — | — | — |

## ۸. متن‌ها
`lang/fa/catalog.php` (لحن «شما»؛ اصطلاح‌ها طبق 02):

| کلید | متن |
|---|---|
| `title` / `count` | محصولات / :n محصول |
| `search.placeholder` | نام محصول |
| `filter.all` / `.none` / `.inactive` / `.more` | همه / بدون دسته / غیرفعال / دسته‌های بیشتر |
| `empty.title` | هنوز محصولی ندارید |
| `empty.body` | لازم نیست از اول لیست بسازید؛ با هر فاکتور خودش پر می‌شه. *(02)* |
| `empty.cta` | افزودن محصول |
| `empty.filtered` | محصولی با این فیلتر پیدا نشد. |
| `create.title` / `edit.title` / `save` | محصول جدید / ویرایش محصول / ذخیره |
| `name.label` / `.hint` | نام محصول / همون اسمی که روی فاکتور می‌نویسید |
| `price.label` / `.hint` | قیمت (تومان) *(02)* / آخرین قیمتی که فروختید؛ روی هر فاکتور می‌تونید عوضش کنید |
| `unit.label` | واحد |
| `unit.piece` / `.pack` / `.box` / `.pair` / `.set` | عدد / بسته / جعبه / جفت / ست |
| `category.label` / `.hint` / `.placeholder` | دسته / اختیاری؛ برای دسته‌بندی مشتری‌ها بر اساس خریدشون به کار می‌آد / مثلاً «لب» |
| `category.rename` / `.rename_hint` | تغییر نام دسته / همه محصولات این دسته با هم عوض می‌شن. |
| `active.label` / `.hint` | فعال / محصول غیرفعال در پیشنهادهای فاکتور نمی‌آد. |
| `last_used` / `never_used` | آخرین استفاده: :time / هنوز در فاکتوری نیامده |
| `history.title` / `.empty` | تاریخچه قیمت / هنوز تغییری در قیمت نبوده. |
| `history.row` | :old ← :new |
| `history.initial` | قیمت اولیه: :new |
| `history.source.manual` / `.invoice` / `.import` / `.ai` | ثبت شما / از فاکتور / از ورود سوابق / از متن (هوشمند) |
| `aliases.title` / `.hint` | نام‌های دیگر / فاکتورهای با این نام‌ها هم به همین محصول وصل می‌شن. |
| `suggest.top` / `.none` | پرتکرارها / محصولی با این نام نیست؛ با همین نام ثبت می‌شه. |
| `dup.banner` | :n محصول شبیه هم پیدا شد |
| `dup.review` / `.merge` / `.distinct` | بررسی / ادغام / جدا هستند |
| `dup.title` / `.body` | محصول‌های شبیه هم / :a و :b یکی هستند؟ با ادغام، تاریخچه و فاکتورها به یکی وصل می‌شن. |
| `dup.merge_title` / `.merge_body` / `.merge_confirm` | :b با :a ادغام بشه؟ / ادغام قابل برگشت نیست. نام «:b» هم برای فاکتورهای بعدی به «:a» وصل می‌شه. / ادغام کن |
| `toast.saved` / `.merged` / `.dismissed` / `.activated` / `.deactivated` | ذخیره شد / محصول‌ها ادغام شدن / باشه، جدا می‌مونن / محصول فعال شد / محصول غیرفعال شد |
| `exists_open` | باز کردن محصول |

`lang/fa/errors.php`: `PRODUCT_EXISTS` «محصولی با این نام دارید: :name. بازش کنم؟». `lang/fa/validation.php`: `product_name` «اسم محصول باید بین ۲ تا ۱۲۰ حرف باشه.»، `price_positive` «قیمت رو به تومان و بیشتر از صفر وارد کنید.»، `category_length` «نام دسته حداکثر ۴۰ حرف باشه.». `attributes`: `price`→«قیمت»، `unit`→«واحد»، `category`→«دسته».

## ۹. رویدادها و ممیزی
- **رویدادها (Registry):** `product.created.v1` (`source`)، `product.price_changed.v1` (`old_price`, `new_price`, `source`)؛ `subject_type='product'`؛ بازیگر `membership` (یا `system` برای job/AI)؛ بدون PII (نام محصول در payload نیست).
- **ممیزی:** ندارد (عملیات غیرحساس).
- **Registry جدید:** `product.unit`, `product.source`, کد `PRODUCT_EXISTS`.

## ۱۰. امنیت و عملکرد
- **N1/IDOR:** `uid` + `ShopScope` + Policy؛ در ادغام هر دو محصول باید همین فروشگاه باشند (۴۰۴ در غیر این صورت).
- **XSS:** نام/دسته در Blade `{{ }}`؛ پاسخ JSON پیشنهاد با `textContent` رندر می‌شود (S04).
- **همزمانی:** `OptimisticLock`؛ یکتایی نام با قید دیتابیس؛ ادغام با قفل ردیف مرتب (جلوگیری از deadlock)؛ `RecordProductSales` با `UPDATE ... SET use_count = use_count + 1` اتمی.
- **عملکرد:** پیشنهاد **p95 ≤ ۳۰ms** و فهرست ≤ ۸۰ms روی ۵٬۰۰۰ محصول (GIN `search_text`)؛ پرتکرارها از Redis؛ job هفتگی فقط جفت‌های فروشگاه‌های فعال و با سقف ۲۰ پیشنهاد؛ بدون N+1.
- **حریم خصوصی:** داده مشتری در این بخش نیست؛ رویدادها بدون نام.

## ۱۱. معیارهای پذیرش
**مدل و یکتایی**
- [ ] «رژ لب» و «رژلب» (نیم‌فاصله/فاصله) و «رژ لب » یکتایی را نقض می‌کنند؛ «كرم» (ك عربی) و «کرم» هم‌ارزند؛ ساخت دوم ⇒ `PRODUCT_EXISTS` با `meta.product_uid`؛ نام یک نام مستعار موجود ⇒ همان خطا؛ همان نام در فروشگاه دیگر آزاد است.
- [ ] قیمت `۱۲۰٬۰۰۰`، `120000` و `۱۲۰,۰۰۰` به `120000` نرمال می‌شود؛ ۰، منفی، اعشاری و بیش از سقف ⇒ خطا؛ واحد خارج از ۵ مقدار ⇒ رد؛ دسته ۴۱ حرفی ⇒ رد.
- [ ] ستون‌های `unit_cost`, `sku`, `attributes` وجود دارند و همیشه null می‌مانند.

**یادگیری از فاکتور**
- [ ] `ResolveProductsForItems` برای قلم جدید محصول (`source=invoice`) با قیمت اولیه و رویداد `product.created`؛ برای نام موجود/مستعار همان محصول بدون ساخت جدید؛ اقلام هم‌نام یک‌بار حل می‌شوند؛ قلم قیمت ۰ هرگز محصول نمی‌سازد؛ محصول غیرفعال دوباره فعال می‌شود.
- [ ] `RecordProductSales`: فقط در صدا زدن، نه در پیش‌نویس؛ `use_count` +۱ و `last_used_at`؛ تغییر قیمت ⇒ `price` جدید + یک ردیف تاریخچه (`source=invoice`, `invoice_id`) + رویداد با `old/new`؛ بدون تغییر قیمت ⇒ هیچ ردیف تاریخچه و رویدادی؛ دو قلم همان محصول با قیمت‌های متفاوت در یک فاکتور ⇒ فقط آخرین قیمت لحاظ.
- [ ] تغییر دستی قیمت در فرم ⇒ ردیف (`source=manual`) و رویداد؛ تغییر نام بدون قیمت ⇒ ردیف تاریخچه جدید نمی‌سازد؛ payload رویدادها هیچ نامی ندارد.

**پیشنهاد و فهرست**
- [ ] `suggest?q=` خالی ⇒ ۸ پرتکرارترین فعال؛ «رژ» ⇒ نام‌های شروع‌شونده با «رژ» اول؛ غلط‌نوشت «رزل» و نام مستعار ادغام‌شده محصول درست را می‌دهند؛ غیرفعال‌ها نیستند؛ `%`/`_` بی‌اثر؛ دارنده `invoices.create` بدون `catalog.manage` پاسخ می‌گیرد و `viewer` ۴۰۳.
- [ ] روی ۵٬۰۰۰ محصول (دستور local `joorsa:demo-products --count=5000`): p95 پیشنهاد ≤ ۳۰ms و فهرست ≤ ۸۰ms؛ `EXPLAIN` از GIN/ایندکس ترکیبی استفاده می‌کند.
- [ ] چیپ دسته، «بدون دسته»، «غیرفعال»، جستجو و «بیشتر» (۴۰ ردیف) درست و ترکیب‌پذیر؛ تغییر نام دسته همه محصولات آن را عوض و با نام مقصد موجود دسته‌ها را یکی می‌کند.

**ادغام**
- [ ] job `catalog:find-duplicates` برای «رژ لب مات» و «رژلب مات» پیشنهاد می‌سازد (حاصل `similarity ≥ 0.6`)، محصول پراستفاده‌تر را نگه می‌دارد، بیش از ۲۰ پیشنهاد نمی‌سازد و جفت ردشده یا موجود را تکرار نمی‌کند؛ فروشگاه مسدود/آرشیو را نمی‌بیند.
- [ ] ادغام: `use_count` جمع، `last_used_at` بیشینه، تاریخچه و نام‌ها به `keep` منتقل، `absorb` حذف، `search_text` بازسازی؛ تماس `ResolveProductsForItems` با نام `absorb` از آن پس `keep` را برمی‌گرداند؛ Moverهای ثبت‌شده (ساختگی در آزمون) همه صدا زده می‌شوند و شکست یکی کل ادغام را برمی‌گرداند؛ ادغام محصول فروشگاه دیگر ⇒ ۴۰۴.
- [ ] «جدا هستند» پیشنهاد را مخفی و دوباره‌ساخته‌نشدنی می‌کند.

**UI و عمومی**
- [ ] فهرست، sheetها و جزئیات در ۳۶۰ و ۱۲۸۰ بدون اسکرول افقی؛ فقط CTA اصلی آیکون+متن؛ اقدام‌های ردیف آیکونی با `aria-label`؛ هر ورودی `ui.*`.
- [ ] نقش‌ها: `sales` همه چیز؛ `packer`/`viewer` ۴۰۳ برای صفحه‌ها؛ IDOR با uid فروشگاه دیگر ⇒ ۴۰۴ برای همه مسیرهای بخش ۵.
- [ ] `composer check` سبز؛ تست‌های معماری سبز؛ `npm ls vue` خالی؛ بدون درخواست خارجی.

## ۱۲. پلن کامیت (پیشنهادی)
1. `feat(catalog): add products, aliases and price history migrations`
2. `feat(catalog): add product model with name normalization and search text`
3. `feat(catalog): add create and update product actions with price history`
4. `feat(catalog): add resolve products for items action`
5. `feat(catalog): add record product sales action`
6. `feat(catalog): add fuzzy product search and suggest endpoint`
7. `feat(catalog): add catalog list page with category chips`
8. `feat(catalog): add product form sheet and detail page`
9. `feat(catalog): add category rename action`
10. `feat(catalog): add duplicate detection job and suggestions table`
11. `feat(catalog): add merge products action with reference mover contract`
12. `feat(catalog): add duplicate review sheet`
13. `feat(catalog): add demo products seeder and bulk command`

## ۱۳. DemoSeeder و داده نمونه
`CatalogDemoSeeder` (local): «فروشگاه نیلوفر» ۲۵ محصول آرایشی (دسته‌های لب، پوست، مو، ابزار) با قیمت‌های واقع‌گرایانه و چند تاریخچه قیمت (۳ محصول با ۲–۳ تغییر)، ۲ جفت تکراری («رژ لب مات»/«رژلب مات»، «کرم مرطوب‌کننده»/«کرم مرطوب کننده») و ۲ محصول غیرفعال؛ «کفش کیان» ۱۲ محصول (کتانی، کفش رسمی). دستور local `joorsa:demo-products --shop= --count=` تا ۵٬۰۰۰ برای آزمون کارایی؛ در غیر local اجرا نمی‌شود.

## ۱۴. سوال‌های باز / فرض‌ها
1. **فرض مهم:** واحدها فقط شمارشی‌اند (عدد، بسته، جعبه، جفت، ست) و **کمیت در فاکتور (S11) عدد صحیح** است. اگر پایلوت فروشنده‌ای با وزن/حجم داشت، افزودن واحدهای وزنی نیازمند کمیت اعشاری در S11 و گردکردن مبلغ است؛ فعلاً عمداً بیرون است.
2. **فرض:** قیمت کاتالوگ فقط هنگام **ارسال/اشتراک** فاکتور به‌روز می‌شود (نه پیش‌نویس)؛ فراخوانی `RecordProductSales` وظیفه S12 است و `ResolveProductsForItems` وظیفه S11 (هنگام ذخیره فاکتور).
3. **فرض:** حذف محصول در v1 نیست؛ غیرفعال‌سازی و ادغام کافی است (مرجع‌های فاکتور و آمار را شکننده نمی‌کند).
4. **الزام برای بخش‌های بعدی:** هر ماژول دارای `product_id` یک `ProductReferenceMover` ثبت کند (S11، S16، S17، S25)؛ S11 FK `product_price_changes.invoice_id` را اضافه کند؛ S25 ستون/رویداد «موجود/ناموجود» را خودش بیاورد.
5. **اصلاح اسناد پایه:** Registry (دو enum و `PRODUCT_EXISTS`)، ROADMAP ردیف S10، `05-DECISIONS` (بخش ادغام).
