# S08 — فروشگاه و تیم

| | |
|---|---|
| **شناسه / برنچ** | `S08` · `feat/s08-shop-team` |
| **فاز / حجم** | 1A · L |
| **وابسته به** | S06 (استان/شهر؛ برای آینده)، S07 (کاربر، `ShopProvisioner`، `CreateUserAccount`) |
| **ماژول‌ها** | `Tenancy` |
| **مطالعه اجباری** | `00-MASTER.md` (N1، N10–N12، N18؛ بخش‌های ۶، ۷، ۱۰، ۱۳)، `03-PRODUCT-SCOPE.md` بخش‌های ۷ و ۱۰، `05-DECISIONS.md` (بخش‌های ۱ تا ۳ و ۹)، S04 بخش ۴.۵ (ناوبری)، S05 (بخش‌های ۴.۱ تا ۴.۳)، S07 (بخش‌های ۴.۱، ۴.۷، ۴.۸) |

## ۱. هدف
مستأجر جورسا را می‌سازد: **فروشگاه** و **عضویت‌ها** با نقش و مجوز، middlewareهایی که فروشگاه جاری را امن تعیین می‌کنند، Policyها، **پروفایل فروشگاه** (لوگو، آیدی شبکه‌ها، نوع فروش، حاشیه سود)، **روش‌های پرداخت** (کارت‌ها + متن آزاد)، تنظیمات **`ContactPolicy`**، **دعوت و مدیریت تیم** و تعویض فروشگاه. بعد از این بخش «فروشگاه جاری» و «مجوز» برای همه بخش‌های بعدی یک زیرساخت آماده‌اند و ثبت‌نام S07 واقعاً فروشگاه می‌سازد.

## ۲. خارج از محدوده
- پنل ادمین برای مسدود/تأیید/آرشیو فروشگاه (S19)؛ اینجا فقط ستون‌ها و رفتار middleware در برابر `blocked/archived`.
- Policyهای مدل‌های سایر ماژول‌ها (هر بخش خودش می‌نویسد)؛ اینجا پایه و helperها.
- انتقال مالکیت، چند مالک، ساخت فروشگاه دوم توسط یک کاربر، ترک فروشگاه توسط عضو.
- ارسال خودکار لینک دعوت (پیامک/ایمیل از پلتفرم غیرهدف است؛ مالک لینک را خودش می‌فرستد).
- رابط مقداردهی «نشان تأیید» (S19)، صفحه عمومی فاکتور و فوتر (S13)، snapshot روش‌های پرداخت روی فاکتور (S12).

## ۳. مدل داده
همه enumها از Registry (`shop.status`, `shop.sales_profile`, `membership.status`, نقش‌ها). همه `CHECK` دارند. زمان‌ها `timestampTz(6)` UTC.

### ۳.۱ `shops` (خودِ مستأجر؛ بدون `shop_id`)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `uid` | char(26) | — | — | unique؛ `HasUid` |
| `name` | string(60) | — | — | بعد از `Normalizer::clean` |
| `status` | string(10) | — | `'active'` | `CHECK` (`active`,`blocked`,`archived`)؛ ایندکس |
| `blocked_reason` | string(255) | بله | — | **برای فروشنده نمایش داده می‌شود** |
| `blocked_at` / `archived_at` | timestampTz(6) | بله | — | |
| `verified_at` | timestampTz(6) | بله | — | نشان تأیید؛ فقط ادمین پر می‌کند (S19) |
| `referral_code` | char(8) | — | — | unique؛ حروف بزرگ و ارقام بدون نویسه‌های مبهم (`0 O 1 I L`) |
| `sales_profile` | string(12) | — | — | `CHECK` (`consumable`,`apparel`,`durable`,`other`) |
| `default_margin_percent` | unsignedSmallInteger | بله | — | `CHECK` ۱ تا ۹۹ |
| `logo_path` / `logo_updated_at` | string(255) / timestampTz(6) | بله | — | فایل در دیسک `private` |
| `instagram_id`, `telegram_id`, `bale_id`, `eitaa_id` | string(32) | بله | — | شکل کانونی بدون `@` و URL |
| `payment_note` | string(500) | بله | — | متن آزاد روش پرداخت |
| `contact_policy` | jsonb | — | از config | کلیدها: `daily_cap`, `min_gap_days`, `hours_start`, `hours_end` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | |

`contact_policy` با cast به DTO **`ContactPolicySettings`** (immutable) خوانده می‌شود؛ پیش‌فرض از `config('joorsa.contact_policy')` (`daily_cap=30`، `min_gap_days=7`، `hours_start=9`، `hours_end=21`). بازه‌ها: `daily_cap` ۱ تا ۲۰۰، `min_gap_days` ۰ تا ۹۰، `hours_start` ۰ تا ۲۳، `hours_end` ۱ تا ۲۴ و `hours_start < hours_end` (بازه شبانه پشتیبانی نمی‌شود). استثنای تراکنشی (۱ بار در ۴۸ ساعت) ثابت است و تنظیم نمی‌شود.

### ۳.۲ `memberships` (tenant-owned)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `uid` | char(26) | — | — | unique؛ `HasUid` |
| `shop_id` | unsignedBigInteger | — | — | FK → `shops.id` `cascadeOnDelete` |
| `user_id` | unsignedBigInteger | — | — | FK → `users.id` `restrictOnDelete` |
| `role` | string(10) | — | — | `CHECK` (`owner`,`manager`,`sales`,`packer`,`viewer`,`custom`) |
| `permissions` | jsonb | — | `'[]'` | آرایه کلید مجوز Registry (برای `owner` خالی؛ Gate همه را می‌دهد) |
| `status` | string(10) | — | `'active'` | `CHECK` (`active`,`suspended`) |
| `joined_at` | timestampTz(6) | — | — | |
| `last_used_at` | timestampTz(6) | بله | — | برای انتخاب فروشگاه پیش‌فرض |
| `created_by_membership_id` | unsignedBigInteger | بله | — | FK خودارجاع `nullOnDelete` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | |

یکتایی `(shop_id, user_id)`؛ ایندکس‌ها `(user_id, status)`, `(shop_id, status)`. **هر فروشگاه دقیقاً یک عضو `owner` دارد** (ایندکس یکتای جزئی `(shop_id) WHERE role='owner'`).

### ۳.۳ `invitations` (tenant-owned)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `uid` | char(26) | — | — | unique |
| `shop_id` | unsignedBigInteger | — | — | FK `cascadeOnDelete` |
| `invited_name` | string(60) | — | — | |
| `phone` | char(11) | — | — | نرمال؛ ایندکس `(shop_id, phone)` |
| `role` | string(10) | — | — | همان `CHECK` **بدون `owner`** |
| `permissions` | jsonb | — | `'[]'` | |
| `token_hash` | char(64) | — | — | unique؛ SHA-256 توکن |
| `expires_at` | timestampTz(6) | — | — | ایجاد + `invitation_ttl_hours` (۷۲) |
| `accepted_at` / `revoked_at` | timestampTz(6) | بله | — | |
| `accepted_user_id` | unsignedBigInteger | بله | — | FK `nullOnDelete` |
| `created_by_membership_id` | unsignedBigInteger | بله | — | FK `nullOnDelete` |
| `created_at` / `updated_at` | timestampTz(6) | — | — | |

ایندکس یکتای جزئی `(shop_id, phone) WHERE accepted_at IS NULL AND revoked_at IS NULL`. **وضعیت ستون نیست** و محاسبه می‌شود: `pending` / `expired` / `accepted` / `revoked`.

### ۳.۴ `shop_payment_cards` (tenant-owned)
`id`, `uid`, `shop_id` (FK `cascadeOnDelete`)، `card_number` char(16) (رقم‌ها؛ **Luhn معتبر**)، `holder_name` string(60)، `bank_name` string(40) null، `sort_order` unsignedTinyInteger، timestamps. یکتایی `(shop_id, card_number)`. حداکثر ۵ ردیف برای هر فروشگاه (در Action).

### ۳.۵ پیکربندی و Registry
`config/joorsa.php`: `team.invitation_ttl_hours=72`، `payments.max_cards=5`، `payments.note_max=500`، `shop.logo_max_side=512`، `shop.referral_length=8`. morph aliasها: `shop`, `membership`, `invitation`, `shop_payment_card`. مقادیر `Permission` (۲۲ کلید Registry) و `MembershipRole` به‌صورت PHP enum در `Tenancy\Enums`.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ تعیین فروشگاه جاری (middleware)
ترتیب `$middleware->priority` (S05 بخش ۴.۱ مورد ۵): `Authenticate` ← `user.active` ← `password.fresh` ← **`shop.member`** ← **`shop.active`** ← `SubstituteBindings`.

**`shop.member`:**
1. `session('current_shop_id')` را فقط **پیشنهاد** می‌داند: عضویت `active` با `(user_id, shop_id)` را از دیتابیس (یک کوئری join با `shops`) تأیید می‌کند. نامعتبر ⇒ کلید از session پاک و انتخاب دوباره.
2. نبودن کلید یا نامعتبر بودن: فعال‌ترین عضویت `active` با بیشترین `last_used_at` (null آخر، سپس `joined_at`) انتخاب می‌شود؛ `last_used_at` فقط هنگام انتخاب/تعویض به‌روز می‌شود (نه هر درخواست).
3. موفق: `ShopContext::set(shop.id)`، bind `CurrentMembership`، به‌اشتراک‌گذاری `$currentShop` (uid, name, logoUrl, status, verified) و `$currentMembership` (role, label) برای view.
4. عضویتی نیست ⇒ redirect به `app.no_shop` (JSON: ۴۰۳ `PERMISSION_DENIED`). فقط عضویت‌های `suspended` ⇒ همان صفحه با پیام «دسترسی شما متوقف شده».
5. این کوئری‌ها با `ShopContext::bypass('lookup: ...')` اجرا می‌شوند (سطح لاگ `debug`؛ S05).

**`shop.active`:** `active` ⇒ ادامه. `blocked` ⇒ صفحه `shop.blocked` (HTTP ۴۰۳، JSON `SHOP_BLOCKED`) با **علت مسدودی برای فروشنده** و دکمه‌های «تعویض فروشگاه» (اگر عضو فروشگاه دیگری است) و «خروج». `archived` ⇒ همان صفحه با متن مخصوص بدون علت.

**معافیت‌ها:** `app.account.*`، `app.shops.switch`، `app.no_shop` از `shop.active` (و حساب/تعویض از `shop.member`) معاف‌اند. **`app.home` دیگر معاف نیست** (S07 فقط جایگزین موقت بود): handler واقعی به اولین آیتم قابل‌دسترس `NavigationBuilder::for('app')` redirect می‌کند و در نبودن مسیر ساخته‌شده به `app.settings.shop` (اگر `shop.settings` دارد) یا `app.account.show`.

### ۴.۲ نقش‌ها و مجوزها
- **`Gate::before`** فقط برای abilityهایی که **کلید Registry** هستند (`Permission::tryFrom`): عضویت جاری فعال و فروشگاه `active` لازم؛ `owner` ⇒ `true`؛ وگرنه `in_array(ability, permissions)` ⇒ `true`/`false`. برای هر ability دیگر (`update`, `view`، …) `null` برمی‌گرداند تا Policy تصمیم بگیرد (پس `owner` از Policy و کنترل مالکیت دور زده نمی‌شود).
- **پیش‌فرض نقش‌ها** (`RolePresets`؛ هنگام انتساب در `permissions` کپی می‌شود):

| نقش | مجوزها |
|---|---|
| `owner` | همه (Gate) |
| `manager` | همه جز `team.manage` و `shop.settings` (۲۰ کلید) |
| `sales` | `invoices.view`, `invoices.create`, `invoices.send`, `customers.view`, `customers.view_phone`, `customers.edit`, `leads.manage`, `opportunities.view`, `opportunities.handle`, `outreach.use`, `catalog.manage` |
| `packer` | `invoices.view`, `orders.ship`, `customers.view` |
| `viewer` | `invoices.view`, `customers.view`, `opportunities.view`, `insights.view` |
| `custom` | انتخاب مالک (حداقل یک مجوز) |

- **وابستگی مجوزها** (`PermissionDependencies`؛ سرور تکمیل می‌کند و UI خودکار تیک می‌زند): `invoices.create|send|cancel`, `payments.confirm`, `orders.ship` ⇒ `invoices.view`؛ `customers.edit|view_phone|import|export` ⇒ `customers.view`؛ `opportunities.handle` ⇒ `opportunities.view`؛ `outreach.use` ⇒ `customers.view_phone`.
- **ماسک شماره:** بدون `customers.view_phone` فقط نمای ماسک (قاعده MASTER بخش ۶) — پیاده‌سازی نمایش در S09؛ اینجا فقط مجوز.
- **تغییر پیش‌فرض نقش بعدی** با migration داده انجام می‌شود (snapshot).

### ۴.۳ انتساب و محافظ‌های تفویض
1. نقش `owner` قابل‌انتساب/تغییر/تعلیق/حذف **نیست** (`OWNER_PROTECTED`)؛ فقط یک مالک و بدون انتقال.
2. هر کس `team.manage` دارد (پیش‌فرض فقط مالک): فقط مجوزهایی را می‌تواند بدهد که **خودش دارد**. مجوز **`team.manage` و `shop.settings` را فقط مالک** می‌دهد. روی عضوی که `team.manage` دارد یا مالک است فقط مالک اقدام می‌کند. هیچ‌کس نقش/مجوز **خودش** را تغییر نمی‌دهد یا خودش را تعلیق/حذف نمی‌کند.
3. تغییر نقش/مجوز و تعلیق و حذف فوراً اثر می‌کند (middleware هر درخواست عضویت را از دیتابیس می‌خواند؛ کش مجوز بین درخواست‌ها نیست).

### ۴.۴ فروشگاه و ثبت‌نام (`ShopProvisioner` واقعی)
**`ProvisionShop`** (پیاده‌سازی Contract S07 و جایگزین `NullShopProvisioner`) در تراکنش ثبت‌نام: ساخت `Shop` (`name`←`clean`، `sales_profile`، `default_margin_percent`، `contact_policy` پیش‌فرض، `referral_code` یکتا با حداکثر ۵ بار تلاش)، ساخت `Membership(owner, active, joined_at, last_used_at)`، ثبت رویداد `shop.created` (payload: `sales_profile`)، بازیگر `user`. شکست ⇒ rollback کل ثبت‌نام (S07).

### ۴.۵ پروفایل فروشگاه (`shop.settings`)
- **نام** ۲–۶۰؛ **`sales_profile`**؛ **حاشیه سود** اختیاری (۱ تا ۹۹، عدد صحیح).
- **آیدی شبکه‌ها** (اختیاری) با نرمال‌سازی: `@` و URLهای `instagram.com/…`, `t.me/…`, `ble.ir/…`, `eitaa.com/…` به شکل کانونی تبدیل (حروف کوچک؛ آخرین بخش مسیر؛ بدون query). الگوها: اینستاگرام `^[a-z0-9._]{1,30}$`، تلگرام `^[a-z][a-z0-9_]{4,31}$`، بله و ایتا `^[a-z0-9._]{3,32}$`. لینک نمایشی را `Shop::socialLinks()` می‌سازد (`instagram.com/{id}`, `t.me/{id}`, `ble.ir/{id}`, `eitaa.com/{id}`).
- **لوگو:** آپلودر S04؛ سرور با `ImageReencoder` (S05) به WebP با شفافیت و `max_side=512` بازرمزگذاری و در `private` ذخیره می‌کند (مسیر `shops/{id}/logo-{ulid}.webp`)، فایل قبلی حذف می‌شود، `logo_updated_at` به‌روز. «حذف لوگو» با تأیید.
- **نمایش عمومی لوگو:** `GET /s/{shop:uid}/logo` (عمومی، بدون session، `throttle:static`): فقط برای فروشگاه `active` و دارای لوگو، `Cache-Control: public, max-age=86400`، `ETag` از `logo_updated_at`، `X-Content-Type-Options: nosniff`؛ وگرنه ۴۰۴. `Shop::logoUrl()` همین مسیر را با `?v={timestamp}` می‌دهد.
- **فقط‌خواندنی:** `referral_code` با دکمه کپی؛ وضعیت نشان («ثبت‌شده در جورسا» یا «تأییدشده»)؛ کارت توضیح دریافت نشان: «کد معرف را در بیو یا توضیحات کانال بگذارید و با پشتیبانی تماس بگیرید» (همان `referral_code` کد راستی‌آزمایی است).
- ذخیره ⇒ قفل خوش‌بینانه `OptimisticLock` (S05) و ممیزی `shop.settings_changed` با `meta.fields` (فقط نام فیلدهای عوض‌شده).

### ۴.۶ روش‌های پرداخت (`shop.settings`)
- تا **۵ کارت**: شماره ۱۶ رقمی (ارقام فارسی نرمال)، Luhn معتبر، یکتا در فروشگاه؛ نام صاحب‌کارت ۲–۶۰؛ بانک اختیاری ≤ ۴۰. ششمین ⇒ `PAYMENT_CARD_LIMIT`.
- نمایش شماره با گروه‌های چهارتایی و ارقام فارسی؛ دکمه **کپی** ارقام لاتین بدون فاصله را کپی می‌کند. ترتیب با دکمه‌های بالا/پایین (`sort_order`).
- **متن آزاد** ≤ ۵۰۰ نویسه (`shops.payment_note`)؛ HTML نمی‌پذیرد (فقط متن؛ لینک‌ها در S13 خودکار قابل‌کلیک می‌شوند).
- **API برای S12:** `PaymentMethodsQuery::snapshot(int $shopId): PaymentMethodsSnapshot` (آرایه کارت‌های مرتب + `note`) که فاکتور هنگام اشتراک کپی می‌کند.
- ممیزی `shop.settings_changed` (`meta.fields = ['payment_cards']` یا `['payment_note']`، **بدون شماره کارت**).

### ۴.۷ `ContactPolicy` (`shop.settings`)
چهار مقدار بخش ۳.۱ با اعتبارسنجی بازه و `hours_start < hours_end`؛ دکمه «بازگشت به پیش‌فرض». ذخیره ⇒ ممیزی `shop.contact_policy_changed` با `meta` (مقدارهای قبل/بعد: فقط اعداد). **API برای S17/S27:** `Shop::contactPolicy(): ContactPolicySettings`. اعمال محافظ‌ها در S17/S27 است.

### ۴.۸ دعوت عضو (`team.manage`)
1. فرم: نام، شماره (`ir_mobile`)، نقش (به‌جز مالک) و برای `custom` فهرست مجوزها (با وابستگی خودکار). محافظ‌های ۴.۳ اعمال می‌شود.
2. شماره‌ای که همین حالا **عضو** این فروشگاه است (فعال/معلق) ⇒ `TEAM_ALREADY_MEMBER`. دعوت `pending` قبلی برای همان شماره **ابطال** و دعوت تازه ساخته می‌شود.
3. توکن: ۳۲ بایت تصادفی base64url؛ فقط `SHA-256` ذخیره می‌شود. لینک `APP_URL/join/{token}` **فقط یک‌بار** (از session رمزنگاری‌شده مثل کدهای S07) به مالک نشان داده می‌شود همراه «کپی لینک»، «کپی متن آماده» و Web Share؛ رفرش ⇒ نمایش نمی‌دهد.
4. رویداد `member.invited` (payload: `invitation_id`, `role`).
5. فهرست دعوت‌ها: وضعیت محاسباتی؛ اقدام‌ها «دعوت دوباره» (توکن تازه، ابطال قبلی) و «لغو دعوت».

### ۴.۹ پذیرش دعوت (`/join/{token}`، عمومی)
- **GET:** توکن با hash پیدا می‌شود. `revoked/accepted/نامعتبر` ⇒ `LINK_UNAVAILABLE` (۴۰۴ با صفحه)، `expired` ⇒ `INVITATION_EXPIRED`. معتبر ⇒ نام فروشگاه، نام دعوت‌کننده، **نام نقش** و فرم تک‌رمزی. کاربر موجود (همان شماره) ⇒ «رمزتان را وارد کنید»؛ کاربر جدید ⇒ نام (پیش‌پر، قابل‌ویرایش) و «رمز تازه انتخاب کنید».
- **POST** (`throttle:invitation-accept`): در تراکنش، توکن دوباره بررسی می‌شود. کاربر جدید: `CreateUserAccount` (S07) با قواعد رمز S07؛ کاربر موجود: `Hash::check` رمز **همان شماره**؛ شکست ⇒ پیام عمومی `auth.failed` (بدون افشا). سپس ساخت `Membership` (نقش/مجوز دعوت، `active`، `joined_at`)، علامت `accepted_at/accepted_user_id`، رویداد `member.joined` (`via=invitation`)، `Auth::login`، `session()->regenerate()`، `current_shop_id`؛ کاربر جدید ⇒ صفحه کدهای بازیابی (S07)، سپس `app.home`.
- کاربری که با **حساب دیگر** وارد است ⇒ پیام «این دعوت برای شماره دیگری است» با دکمه خروج؛ اگر همان حساب است فقط دکمه «پذیرفتن».
- دعوت منقضی/ابطال‌شده/پذیرفته‌شده ⇒ هیچ تغییری؛ پذیرش هم‌زمان دوباره: فقط یکی موفق (قفل ردیف).

### ۴.۱۰ مدیریت تیم (`team.manage`)
فهرست اعضا (نام، شماره **ماسک‌شده برای همه جز خودِ کاربر**، نقش، وضعیت، آخرین ورود)؛ ویرایش نقش/مجوز (ممیزی `team.member_role_changed` با `meta` نقش قبل/بعد)، **تعلیق** (`team.member_suspended`) و **فعال‌سازی** (`team.member_reactivated`، اقدام جدید Registry)، **حذف از تیم** با تأیید (ردیف `memberships` حذف و رویداد `member.removed`؛ FKهای دیگر جدول‌ها که به `membership_id` اشاره دارند باید `nullOnDelete` باشند — الزام برای S09 به بعد). عضو تعلیق/حذف‌شده در درخواست بعدی دسترسی ندارد.

### ۴.۱۱ تعویض فروشگاه
`POST /app/shops/switch` با `shop_uid`: عضویت `active` کاربر در آن فروشگاه (هر وضعیت فروشگاه؛ برای دیدن صفحه مسدودی) تأیید و `current_shop_id`، `last_used_at` به‌روز و redirect به `app.home`. فهرست انتخاب فقط وقتی کاربر بیش از یک عضویت دارد نمایش داده می‌شود (sheet از منوی «بیشتر» و sidebar).

### ۴.۱۲ Policyها و ابزار پایه
- `ShopOwnedPolicy` (پایه برای Policyهای همه ماژول‌ها): `hasPermission(User, Permission)` و `owns(Model)` (`shop_id` مدل برابر `ShopContext::require()`).
- Policy های این بخش: `ShopPolicy` (`shop.settings`)، `MembershipPolicy` و `InvitationPolicy` (`team.manage` + محافظ‌های ۴.۳)، `PaymentCardPolicy` (`shop.settings`).
- **API عمومی ماژول:** `ShopQueries::publicProfile(int $shopId): PublicShopProfile` (نام، `logoUrl`، `verified`، `referralCode`، `socialLinks`، `status`) برای S13؛ `PaymentMethodsQuery::snapshot()` برای S12؛ `Shop::contactPolicy()` برای S17/S27.

## ۵. مسیرها و دسترسی
| متد | مسیر | نام | مجوز / middleware | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/s/{shop:uid}/logo` | `public.shop.logo` | عمومی (بدون session) | `static` | لوگوی عمومی |
| GET | `/join/{token}` | `auth.join` | `guest` نیست؛ عمومی | `invitation-accept` | بخش ۴.۹ |
| POST | `/join/{token}` | `auth.join.accept` | عمومی | `invitation-accept` | |
| GET | `/app` | `app.home` | `auth`, `shop.member`, `shop.active` | — | redirect هوشمند |
| GET | `/app/no-shop` | `app.no_shop` | `auth` | — | بدون عضویت فعال |
| POST | `/app/shops/switch` | `app.shops.switch` | `auth`, `shop.member` | — | تعویض فروشگاه |
| GET | `/app/settings/shop` | `app.settings.shop` | `shop.settings` | — | پروفایل |
| PUT | `/app/settings/shop` | `app.settings.shop.update` | `shop.settings` | `uploads` برای لوگو | |
| DELETE | `/app/settings/shop/logo` | `app.settings.shop.logo.destroy` | `shop.settings` | — | |
| GET/PUT | `/app/settings/payments` | `app.settings.payments` / `.update` | `shop.settings` | — | کارت‌ها و متن |
| POST/PUT/DELETE | `/app/settings/payments/cards[/{card}]` | `app.settings.payments.cards.*` | `shop.settings` | — | افزودن/ویرایش/حذف/ترتیب |
| GET/PUT | `/app/settings/contact-policy` | `app.settings.contact_policy` / `.update` | `shop.settings` | — | |
| GET | `/app/team` | `app.team.index` | `team.manage` | — | اعضا + دعوت‌ها |
| GET/POST | `/app/team/invite` | `app.team.invite` / `.store` | `team.manage` | — | ساخت دعوت |
| GET | `/app/team/invite/link` | `app.team.invite.link` | `team.manage` | — | نمایش یک‌بار لینک |
| POST/DELETE | `/app/team/invitations/{invitation}` | `app.team.invitations.resend` / `.destroy` | `team.manage` | — | دعوت دوباره/لغو |
| GET/PUT | `/app/team/{membership}` | `app.team.edit` / `.update` | `team.manage` | — | نقش و مجوز |
| POST | `/app/team/{membership}/suspend` · `/reactivate` | `app.team.suspend` / `.reactivate` | `team.manage` | — | |
| DELETE | `/app/team/{membership}` | `app.team.destroy` | `team.manage` | — | حذف از تیم |

همه مسیرهای `/app/*` به‌جز معافیت‌های ۴.۱ پشت `auth`, `user.active`, `password.fresh`, `shop.member`, `shop.active`. همه مدل‌های route-bound با `uid` و `ShopScope` (IDOR ⇒ ۴۰۴).

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)
**منوی «بیشتر» و sidebar** (به layout `app` S04 اضافه می‌شود): سربرگ با نام فروشگاه، نقش و نشان؛ ردیف «تعویض فروشگاه» فقط اگر بیش از یک عضویت.

**تنظیمات** (`ui.tabs` S03: پروفایل | پرداخت | پیگیری):
```
[ لوگو 72px  ✎ ]  نام فروشگاه [ ........ ]
چی می‌فروشید؟  ( مصرفی | پوشاک | بادوام | سایر )
حاشیه سود تقریبی (٪) [ 25 ]  اختیاری
آیدی‌ها:  اینستاگرام [ ] تلگرام [ ] بله [ ] ایتا [ ]
کد معرف  AB7K2M9X [کپی]   وضعیت: ثبت‌شده در جورسا ⓘ
[ ذخیره ]  (action bar)
```
**پرداخت:** کارت‌ها به‌صورت ردیف (بانک، شماره گروه‌بندی‌شده، صاحب‌کارت، کپی، ↑↓، ویرایش، حذف) + «افزودن کارت» (sheet) + کادر متن آزاد با شمارنده.
**پیگیری:** چهار فیلد با راهنمای کوتاه و «بازگشت به پیش‌فرض».
**تیم:** بخش «اعضا» (کارت هر عضو با نقش و وضعیت، منوی `⋯`)، بخش «دعوت‌های باز» (انقضا با `jrelative`)، دکمه «دعوت عضو». **دعوت:** نام، شماره، نقش (چیپ‌ها)، برای `custom` گروه‌های مجوز با `ui.switch` و توضیح هر مجوز. **لینک دعوت:** کارت با لینک، «کپی لینک»، «کپی متن آماده»، «اشتراک‌گذاری».
**`/join/{token}`:** هدر فروشگاه (لوگو/نام) ← «:inviter شما را به عنوان :role دعوت کرده» ← فرم تک‌فیلدی ← «پذیرفتن و ورود». **مسدودی:** تصویر خالی `alert`، عنوان، علت، دکمه‌ها. **بدون فروشگاه:** پیام و «خروج».

## ۷. حالت‌ها
| صفحه | loading | خالی | خطا | موفق | آفلاین |
|---|---|---|---|---|---|
| تیم | اسکلت کارت | «هنوز عضوی ندارید؛ همکارتان را دعوت کنید.» + CTA | `ui.alert` | toast | بنر شبکه |
| دعوت‌های باز | — | بخش پنهان | — | — | — |
| کارت‌ها | — | «هنوز کارتی ثبت نشده؛ مشتری‌ها شماره کارت را همین‌جا می‌بینند.» + CTA | خطای فیلد/`PAYMENT_CARD_LIMIT` | toast | — |
| لینک دعوت | — | رفرش ⇒ redirect به تیم با اعلان | — | کپی ⇒ toast | — |
| `/join` | دکمه `loading` | — | `LINK_UNAVAILABLE` / `INVITATION_EXPIRED` / `auth.failed` | redirect | — |
| مسدودی | — | — | — | — | — |

## ۸. متن‌ها
`lang/fa/tenancy.php` (لحن «شما»؛ اصطلاح‌ها طبق 02: «عضو تیم»، «فروشگاه»):

| کلید | متن |
|---|---|
| `settings.title` | تنظیمات فروشگاه |
| `tabs.profile` / `tabs.payments` / `tabs.contact` | پروفایل / پرداخت / پیگیری |
| `profile.name.label` / `.hint` | اسم فروشگاهتون / همونی که مشتری‌ها می‌شناسن؛ روی فاکتورها دیده می‌شه *(02)* |
| `profile.sales_profile.label` / `.hint` | بیشتر چی می‌فروشید؟ / کمک می‌کنه پیشنهادها به کارتون بخوره *(02)* |
| `profile.margin.label` / `.hint` | حاشیه سود تقریبی (٪) / اختیاری؛ فقط برای تخمین سود فرصت‌ها |
| `profile.logo.label` / `.remove` | لوگو / حذف لوگو |
| `profile.logo.remove_title` / `.remove_body` | لوگو حذف بشه؟ / صفحه فاکتور بدون لوگو نمایش داده می‌شه. |
| `profile.social.title` / `.hint` | آیدی شبکه‌ها / اختیاری؛ روی صفحه فاکتور برای مشتری دیده می‌شه. می‌تونید لینک یا @آیدی بگذارید. |
| `profile.referral.label` | کد معرف |
| `profile.badge.registered` / `.verified` | ثبت‌شده در جورسا / تأییدشده |
| `profile.badge.help` | برای دریافت نشان «تأییدشده»، کد معرف رو در بیو یا توضیحات کانال بگذارید و با پشتیبانی تماس بگیرید. |
| `payments.title` / `.empty` | روش‌های پرداخت / هنوز کارتی ثبت نشده؛ مشتری‌ها شماره کارت رو همین‌جا می‌بینن. |
| `payments.add` / `.card.number` / `.card.holder` / `.card.bank` | افزودن کارت / شماره کارت / نام صاحب‌کارت / بانک (اختیاری) |
| `payments.copy` / `.copied` | کپی شماره کارت / شماره کارت کپی شد |
| `payments.note.label` / `.hint` | توضیح پرداخت دیگر / مثلاً لینک پرداخت اسنپ‌پی یا سایت؛ حداکثر ۵۰۰ نویسه |
| `payments.delete_title` / `.delete_body` | این کارت حذف بشه؟ / فاکتورهای قبلی تغییر نمی‌کنن. |
| `contact.title` / `.intro` | سیاست پیگیری / این محدودیت‌ها از شکایت مشتری‌ها جلوگیری می‌کنن و در همه پیگیری‌ها رعایت می‌شن. |
| `contact.daily_cap.label` / `.hint` | سقف پیگیری روزانه / حداکثر چند نفر در روز؛ پیش‌فرض ۳۰ |
| `contact.min_gap.label` / `.hint` | حداقل فاصله بین دو پیام / به هر مشتری؛ پیگیری باز بودن فاکتور مستثناست؛ پیش‌فرض ۷ روز |
| `contact.hours.label` / `.hint` | ساعت مجاز پیگیری / خارج از این بازه هشدار می‌گیرید؛ پیش‌فرض ۹ تا ۲۱ |
| `contact.reset` | بازگشت به پیش‌فرض |
| `team.title` / `.invite` | تیم / دعوت عضو |
| `team.empty` | هنوز عضوی ندارید؛ همکارتون رو دعوت کنید. |
| `team.members` / `team.pending` | اعضا / دعوت‌های باز |
| `team.invite.name` / `.phone` / `.role` | نام همکار / شمارهٔ همراه همکار / نقش |
| `team.invite.submit` | ساخت لینک دعوت |
| `team.invite.link_title` | لینک دعوت آماده است |
| `team.invite.link_body` | این لینک فقط همین یک بار نشون داده می‌شه و ۷۲ ساعت اعتبار داره. خودتون براش بفرستید. |
| `team.invite.copy_link` / `.copy_text` / `.share` | کپی لینک / کپی متن آماده / اشتراک‌گذاری |
| `team.invite.message` | سلام :name، شما رو به فروشگاه :shop در جورسا دعوت کردم. با این لینک وارد بشید (تا ۷۲ ساعت معتبره): :link |
| `team.invite.expires` | تا :time معتبر |
| `team.invite.resend` / `.revoke` | دعوت دوباره / لغو دعوت |
| `team.invite.revoke_title` / `.revoke_body` | دعوت لغو بشه؟ / لینک قبلی دیگه کار نمی‌کنه. |
| `team.member.edit` / `.suspend` / `.reactivate` / `.remove` | ویرایش دسترسی / تعلیق / فعال‌سازی / حذف از تیم |
| `team.member.suspend_title` / `.suspend_body` | :name معلق بشه؟ / تا زمانی که فعالش نکنید به فروشگاه دسترسی نداره. |
| `team.member.remove_title` / `.remove_body` | :name از تیم حذف بشه؟ / دسترسی‌اش فوراً قطع می‌شه. سوابق قبلی می‌مونن. |
| `team.status.active` / `.suspended` | فعال / معلق |
| `roles.owner` / `.manager` / `.sales` / `.packer` / `.viewer` / `.custom` | مالک / مدیر / فروشنده / انباردار / ناظر / سفارشی |
| `roles.owner.desc` … `.custom.desc` | همه دسترسی‌ها / همه‌چیز جز تیم و تنظیمات / فاکتور، مشتری، استعلام و پیگیری / آماده‌سازی و ارسال سفارش / فقط دیدن، بدون شماره مشتری / خودتان مجوزها را انتخاب کنید |
| `join.title` | به تیم :shop خوش اومدید |
| `join.body` | :inviter شما را به عنوان «:role» دعوت کرده. |
| `join.password_existing` / `join.password_new` | رمز حساب‌تون رو وارد کنید / یه رمز برای ورود انتخاب کنید |
| `join.submit` | پذیرفتن و ورود |
| `join.other_account` | این دعوت برای شمارهٔ دیگه‌ای فرستاده شده. از حساب فعلی خارج بشید و دوباره امتحان کنید. |
| `blocked.title` | این فروشگاه فعلاً در دسترس نیست |
| `blocked.reason` | علت: :reason |
| `blocked.archived` | این فروشگاه بایگانی شده است. |
| `blocked.help` | برای پیگیری با پشتیبانی تماس بگیرید. |
| `no_shop.title` / `.body` | به هیچ فروشگاهی دسترسی ندارید / اگه فکر می‌کنید اشتباهه، با مالک فروشگاه یا پشتیبانی صحبت کنید. |
| `no_shop.suspended` | دسترسی شما به این فروشگاه متوقف شده است. |
| `switch.title` / `.current` | تعویض فروشگاه / فروشگاه فعلی |
| `toast.settings_saved` / `.invite_revoked` / `.member_updated` / `.member_removed` | ذخیره شد / دعوت لغو شد / دسترسی ذخیره شد / از تیم حذف شد |

`lang/fa/permissions.php`: برچسب و توضیح هر ۲۲ مجوز در ۶ گروه («فروشگاه»، «فاکتورها»، «مشتری‌ها»، «محصولات و استعلام»، «فرصت‌ها و پیگیری»، «تحلیل و هوش»)؛ مثلاً `customers.view_phone` ⇒ «دیدن شماره کامل مشتری» با توضیح «بدون این مجوز فقط بخشی از شماره دیده می‌شود». `lang/fa/errors.php` (کدهای جدید): `TEAM_ALREADY_MEMBER` «این شماره همین حالا عضو فروشگاهتونه.»، `INVITATION_EXPIRED` «مهلت این دعوت تموم شده. از مالک فروشگاه بخواید دوباره دعوتتون کنه.»، `OWNER_PROTECTED` «دسترسی مالک فروشگاه قابل تغییر یا حذف نیست.»، `PAYMENT_CARD_LIMIT` «حداکثر ۵ کارت می‌تونید ثبت کنید.». `lang/fa/validation.php`: `card_number` «شماره کارت معتبر نیست؛ ۱۶ رقم رو دوباره بررسی کنید.»، `social_id` «آیدی معتبر نیست؛ فقط حروف انگلیسی، عدد، نقطه و _ مجازه.»، `contact_hours` «ساعت شروع باید قبل از ساعت پایان باشه.»، `permissions_required` «حداقل یک دسترسی انتخاب کنید.».

## ۹. رویدادها و ممیزی
- **رویدادهای دامنه (Registry، payload بدون PII):** `shop.created.v1` (`sales_profile`)، `member.invited.v1` (`invitation_id`, `role`)، `member.joined.v1` (`membership_id`, `role`, `via`)، `member.removed.v1` (`membership_id`, `role`).
- **ممیزی:** `team.member_role_changed`, `team.member_suspended`, **`team.member_reactivated` (جدید)**, `shop.settings_changed`, `shop.contact_policy_changed`. بازیگر `membership`؛ `shop_id` پر.
- **کدهای خطای جدید Registry:** `TEAM_ALREADY_MEMBER` (422)، `INVITATION_EXPIRED` (409)، `OWNER_PROTECTED` (422)، `PAYMENT_CARD_LIMIT` (422).

## ۱۰. امنیت و عملکرد
- **N1:** فروشگاه جاری هرگز از ورودی کاربر نمی‌آید؛ session فقط پیشنهاد است و هر درخواست دوباره با دیتابیس اعتبارسنجی می‌شود. `uid` + `ShopScope` + Policy برای هر مسیر؛ آزمون IDOR روی همه مسیرهای بخش ۵.
- **تفویض:** جلوگیری از ارتقای دسترسی (۴.۳)؛ مالک غیرقابل‌تغییر؛ اثر فوری تعلیق/حذف.
- **توکن دعوت:** ۲۵۶ بیت تصادفی، فقط hash در دیتابیس، یک‌بارمصرف، ۷۲ ساعت، نمایش یک‌بار مالک؛ لینک `Referrer-Policy: no-referrer` و `noindex`؛ هیچ داده حساس فراتر از نام فروشگاه/نقش در صفحه نیست.
- **حریم خصوصی:** شماره اعضا برای دیگران ماسک؛ شماره کارت در لاگ و ممیزی نمی‌آید (`PiiScrubber`)؛ `meta` ممیزی فقط نام فیلد/عدد.
- **لوگو:** MIME واقعی و بازرمزگذاری (S05)، نام تصادفی، مسیر عمومی فقط برای فروشگاه فعال، `nosniff`.
- **عملکرد:** middleware یک کوئری join با ایندکس `(user_id, status)` (≤ ۳ms)؛ بدون کش مجوز؛ `NavigationBuilder` از `Gate` هر درخواست استفاده می‌کند (حافظه در همان درخواست)؛ لوگو با ETag و کش ۲۴ ساعته؛ فهرست تعویض فروشگاه فقط هنگام باز شدن منو.

## ۱۱. معیارهای پذیرش
**فروشگاه جاری و middleware**
- [ ] ثبت‌نام S07 (با `ProvisionShop`) در یک تراکنش `Shop`، `Membership(owner)` و رویداد `shop.created` می‌سازد؛ شکست هر مرحله ⇒ هیچ ردیفی (کاربر، فروشگاه، عضویت) باقی نمی‌ماند؛ `referral_code` یکتا و ۸ نویسه.
- [ ] تغییر دستی `session('current_shop_id')` به فروشگاهی که عضو آن نیستم ⇒ نادیده و انتخاب فروشگاه معتبر؛ بدون عضویت ⇒ `app.no_shop`؛ عضویت فقط معلق ⇒ پیام «دسترسی متوقف».
- [ ] مسدود کردن فروشگاه (مستقیم در دیتابیس) ⇒ درخواست بعدی صفحه `shop.blocked` با علت و HTTP ۴۰۳ (JSON `SHOP_BLOCKED`)؛ `app.account.*` و خروج هنوز کار می‌کنند؛ `archived` بدون علت.
- [ ] ترتیب `priority`: `ShopContext` قبل از `SubstituteBindings` است؛ مسیر با `uid` فروشگاه دیگر ⇒ ۴۰۴.
- [ ] **تست معماری:** هر مسیر `/app/*` جز فهرست معافیت (`app.account.*`, `app.shops.switch`, `app.no_shop`) middlewareهای `auth`, `shop.member`, `shop.active` دارد؛ هر جدول `shop_id`دار مدل با `BelongsToShop` دارد.
- [ ] `app.home` به اولین آیتم قابل‌دسترس می‌رود و برای نقش `packer` (بدون `opportunities.view`) از «امروز» رد می‌شود.

**مجوزها و تفویض**
- [ ] ماتریس نقش‌ها طبق جدول ۴.۲ (۶ نقش × ۲۲ مجوز) دقیقاً اعمال می‌شود؛ `manager` ۲۰ مجوز؛ بدون `customers.view_phone` گیت `false`؛ `owner` برای هر مجوز Registry `true` ولی `Policy` مدل فروشگاه دیگر همچنان رد می‌کند.
- [ ] وابستگی‌ها: ذخیره `invoices.create` بدون `invoices.view` ⇒ خودکار اضافه می‌شود؛ `outreach.use` ⇒ `customers.view_phone` اضافه می‌شود؛ `custom` بدون هیچ مجوز ⇒ خطا.
- [ ] عضو `custom` دارای `team.manage` نمی‌تواند: `team.manage`/`shop.settings` بدهد، مجوزی که خودش ندارد بدهد، مالک یا عضو دارای `team.manage` را ویرایش/تعلیق/حذف کند، یا نقش خودش را تغییر دهد؛ همه ⇒ ۴۰۳/`OWNER_PROTECTED`.
- [ ] تغییر نقش، تعلیق، فعال‌سازی و حذف در **همان درخواست بعدی** عضو اثر می‌کند.

**دعوت و پذیرش**
- [ ] دعوت یک شماره عضو فعلی ⇒ `TEAM_ALREADY_MEMBER`؛ دعوت دوباره برای شماره‌ای با دعوت باز ⇒ دعوت قبلی `revoked` و لینک قبلی `LINK_UNAVAILABLE`؛ لینک فقط یک‌بار در session نشان داده می‌شود و در دیتابیس فقط `token_hash` است.
- [ ] `/join` برای: کاربر جدید (نام+رمز ⇒ حساب + عضویت + کدهای بازیابی + ورود)، کاربر موجود (رمز درست ⇒ عضویت + ورود؛ رمز غلط ⇒ `auth.failed`)، کاربر واردشده با شماره دیگر ⇒ پیام و دکمه خروج؛ توکن منقضی ⇒ `INVITATION_EXPIRED`؛ پذیرفته/لغوشده ⇒ `LINK_UNAVAILABLE`.
- [ ] ۱۱ تلاش در ۱۵ دقیقه از یک IP ⇒ ۴۲۹؛ دو پذیرش هم‌زمان یک توکن ⇒ فقط یک عضویت؛ رویدادهای `member.invited`, `member.joined`, `member.removed` ثبت می‌شوند و payload شماره/نام ندارد.
- [ ] حذف عضو ⇒ عضویت پاک، دسترسی فوری قطع، رویداد `member.removed`.

**پروفایل، پرداخت، ContactPolicy**
- [ ] آیدی‌ها: `@Shop.Name`، `https://instagram.com/shop.name/?x=1`، `t.me/shopname` به شکل کانونی ذخیره می‌شوند؛ ورودی نامعتبر ⇒ `social_id`.
- [ ] لوگو: آپلود PNG شفاف ⇒ WebP با شفافیت و ≤ ۵۱۲px در `private`؛ `GET /s/{uid}/logo` برای فروشگاه فعال ۲۰۰ با ETag/۳۰۴ و `Cache-Control: public`، برای مسدود/بی‌لوگو ۴۰۴؛ لوگوی قبلی پاک می‌شود؛ حذف لوگو با تأیید.
- [ ] کارت: شماره‌ای با Luhn غلط، تکراری در همان فروشگاه، ششمی ⇒ خطا (`card_number` / `PAYMENT_CARD_LIMIT`)؛ ارقام فارسی نرمال می‌شوند؛ کپی، ارقام لاتین بدون فاصله می‌دهد؛ ترتیب با ↑↓ پایدار است؛ هیچ شماره کارتی در لاگ/ممیزی نیست.
- [ ] `payment_note` > ۵۰۰ نویسه یا حاوی HTML ⇒ رد/escape؛ `PaymentMethodsQuery::snapshot` ترتیب کارت‌ها و متن را درست برمی‌گرداند.
- [ ] `ContactPolicy`: مقادیر خارج از بازه و `hours_start ≥ hours_end` ⇒ رد؛ ذخیره ⇒ `Shop::contactPolicy()` مقدار تازه را می‌دهد و ممیزی `shop.contact_policy_changed` با مقدارهای قبل/بعد (فقط عدد) ثبت می‌شود؛ «بازگشت به پیش‌فرض» ۳۰/۷/۹/۲۱.
- [ ] ذخیره هم‌زمان پروفایل در دو تب ⇒ دومی `CONFLICT` (قفل خوش‌بینانه).

**تعویض و UI**
- [ ] کاربر دو عضویت: «تعویض فروشگاه» نمایش داده می‌شود؛ تعویض `current_shop_id` و `last_used_at` را عوض می‌کند و داده فروشگاه قبلی دیده نمی‌شود؛ کاربر تک‌عضویتی ردیف تعویض ندارد.
- [ ] صفحه‌های تنظیمات، تیم، دعوت، `/join`، مسدودی در ۳۶۰ و ۱۲۸۰ بدون اسکرول افقی؛ همه ورودی‌ها `ui.*`؛ نام نقش‌ها/مجوزها همه از `lang`.
- [ ] `composer check` سبز؛ تست‌های معماری S01/S05 سبز؛ `npm ls vue` خالی؛ بدون درخواست خارجی.

## ۱۲. پلن کامیت (پیشنهادی)
1. `feat(tenancy): add shops migration and model`
2. `feat(tenancy): add memberships, invitations and payment cards migrations`
3. `feat(tenancy): add permission and role enums with presets and dependencies`
4. `feat(tenancy): add gate before for permission keys and shop owned policy base`
5. `feat(tenancy): add current shop middleware and context binding`
6. `feat(tenancy): add shop active middleware with blocked and no-shop pages`
7. `feat(tenancy): add shop provisioner for registration`
8. `feat(tenancy): add shop switcher and home redirector`
9. `feat(tenancy): add shop profile settings with social handle normalization`
10. `feat(tenancy): add logo upload and public logo route`
11. `feat(tenancy): add payment cards and note with snapshot query`
12. `feat(tenancy): add contact policy settings`
13. `feat(tenancy): add invitation creation with one-time link`
14. `feat(tenancy): add join flow for new and existing users`
15. `feat(tenancy): add team list, role edit, suspend, reactivate and remove`
16. `feat(ui): add shop header to app menu and sidebar`
17. `feat(tenancy): add public profile query and contact policy dto`
18. `test(arch): enforce shop middleware on app routes`
19. `feat(tenancy): add local demo shops seeder`

## ۱۳. DemoSeeder و داده نمونه
`TenancyDemoSeeder` (فقط `local`): «فروشگاه نیلوفر» (مالک نیلوفر، مصرفی، حاشیه ۲۵٪، لوگو ندارد، ۲ کارت + متن آزاد)، «کفش کیان» (مالک کیان، پوشاک)، سارا مالک «ساراشاپ» و **عضو `sales` فروشگاه نیلوفر** (برای آزمون تعویض)، یک دعوت باز به شماره `09120000009` (لینک در خروجی کنسول)، یک فروشگاه `blocked` با علت «بررسی مدارک» برای آزمون صفحه مسدودی. DemoSeederهای بخش‌های بعد روی همین فروشگاه‌ها اجرا می‌شوند.

## ۱۴. سوال‌های باز / فرض‌ها
1. **فرض:** یک مالک برای هر فروشگاه، بدون انتقال مالکیت، بدون ساخت فروشگاه دوم توسط کاربر و بدون «ترک فروشگاه» در v1 (چندعضویتی فقط از مسیر دعوت). در صورت نیاز پایلوت، افزودنی‌های کوچک بعدی.
2. **فرض:** نقش `sales` **`payments.confirm` و `invoices.cancel` را ندارد** (حساس‌اند؛ مالک می‌تواند با `custom` بدهد). همچنین `viewer` فقط ۴ مجوز نمایشی دارد.
3. **فرض:** `referral_code` هم کد معرف فوتر و هم کد راستی‌آزمایی نشان تأیید است (S19 همان را بررسی می‌کند).
4. **الزام برای بخش‌های بعد:** FKهای `membership_id` در جدول‌های سایر ماژول‌ها (مثل `outreach_logs`) `nullOnDelete` و nullable باشند؛ S17 برچسب نام عضو را هم snapshot کند.
5. **اصلاح اسناد پایه:** Registry (۴ کد خطا + اقدام ممیزی `team.member_reactivated` + جزئیات نقش‌ها)، سطح لاگ `lookup:` در S05، و حذف معافیت `app.home` در S07.
