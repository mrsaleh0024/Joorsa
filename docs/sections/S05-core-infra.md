# S05 — زیرساخت هسته

| | |
|---|---|
| **شناسه / برنچ** | `S05` · `feat/s05-core-infra` |
| **فاز / حجم** | 1A · M |
| **وابسته به** | S01 |
| **ماژول‌ها** | `Support` (همه چیز اینجا؛ هیچ وابستگی به ماژول دیگر) |
| **مطالعه اجباری** | `00-MASTER.md` (N1–N5، N10، N12، N16؛ بخش‌های ۵، ۶، ۸، ۹، ۱۰، ۱۳)، `02-COPY-GUIDE.md` بخش ۴ (کدهای خطا) و بخش‌های زمان/پول، `S01` (ساختار، تنظیمات، تست معماری) |

## ۱. هدف
زیرساخت مشترکی را می‌سازد که تقریباً هر بخش بعدی به آن تکیه می‌کند: **مستأجری امن** (`ShopContext`، `BelongsToShop`، `HasUid`)، helperهای فارسی/شماره/پول/شمسی، **دفتر رویدادها و ممیزی** (append-only)، **رندر مرکزی خطا** با قرارداد JSON، لاگ بدون PII، rate limiterهای نام‌دار، **تنظیمات رمزگذاری‌شده** و بازرمزگذاری امن عکس. اصل راهنما: نشت داده بین فروشگاه‌ها و لاگ شدن PII باید **ساختاراً** غیرممکن باشد، نه با دقت برنامه‌نویس.

## ۲. خارج از محدوده
- مدل `Shop`، `Membership`، middlewareهای `shop.*` و تنظیم `ShopContext` از نشست (S08). اینجا فقط ظرف و قاعده‌ها.
- مدل `User` و گاردها (S07). ثبت morph aliasهای هر ماژول (هر ماژول در provider خودش).
- ذخیره‌سازی نهایی لوگو/مدرک و مسیر تحویل عمومی (S08 و S14)؛ اینجا فقط `ImageReencoder` و `PrivateImageStore`.
- هیچ UI و هیچ مسیر جدید؛ صفحه‌های خطا را S04 ساخته است و اینجا به آن‌ها وصل می‌شوند.
- ساخت و پر کردن جدول‌های دامنه، تست‌ها (QA-A) و صف‌های Horizon (قبلاً در S01).

## ۳. مدل داده

### ۳.۱ پاک‌سازی migrationهای پیش‌فرض Laravel (شکاف S01)
اسکلت Laravel جدول‌های `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` می‌سازد. جورسا نشست/کش/صف را روی Redis دارد و `users` را S07 می‌سازد؛ بنابراین این بخش migrationهای پیش‌فرض را **حذف** می‌کند و فقط `failed_jobs` را نگه می‌دارد (درایور `database-uuids`). `UserFactory`/`DatabaseSeeder` پیش‌فرض خالی می‌شوند (مدل `User` را S07 جایگزین می‌کند).

### ۳.۲ `domain_events` (دفتر append-only)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `shop_id` | unsignedBigInteger | بله | — | **بدون FK** (بخش ۱۴-۱)؛ ایندکس ترکیبی پایین |
| `type` | string(80) | — | — | شکل `^[a-z_]+\.[a-z_]+\.v\d+$`؛ مقدار یکی از `EventType` |
| `subject_type` | string(40) | بله | — | morph alias (نه نام کلاس) |
| `subject_id` | unsignedBigInteger | بله | — | هر دو subject یا هیچ‌کدام (`CHECK`) |
| `actor_type` | string(20) | — | — | `CHECK` در (`membership`,`customer`,`admin`,`system`) |
| `actor_id` | unsignedBigInteger | بله | — | null برای `admin` و `system` |
| `payload` | jsonb | — | `'{}'` | حداکثر ۸ کیلوبایت (کنترل در Recorder) |
| `occurred_at` | timestampTz(6) | — | — | UTC |
| `recorded_at` | timestampTz(6) | — | `now()` | UTC |

ایندکس‌ها: `(shop_id, type, occurred_at)`، `(shop_id, occurred_at)`، `(subject_type, subject_id, occurred_at)`. **تریگر** `BEFORE UPDATE` که `RAISE EXCEPTION 'append-only'` می‌کند (حذف فقط با job پاکسازی S19). بدون `updated_at`؛ مدل `UPDATED_AT = null` و `updating` را رد می‌کند.

### ۳.۳ `audit_logs` (دفتر append-only)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `shop_id` | unsignedBigInteger | بله | — | بدون FK؛ ایندکس `(shop_id, created_at)` |
| `actor_type` | string(20) | — | — | همان `CHECK` بالا |
| `actor_id` | unsignedBigInteger | بله | — | |
| `actor_label` | string(64) | بله | — | نام ادمین یا job سیستمی (نه PII مشتری) |
| `action` | string(60) | — | — | مقدار `AuditAction`؛ ایندکس `(action, created_at)` |
| `subject_type` / `subject_id` | string(40) / unsignedBigInteger | بله | — | همان قاعده دوتایی |
| `reason` | string(255) | بله | — | برای اقدام‌های `requiresReason()` اجباری |
| `ip_hash` | char(64) | بله | — | `HMAC-SHA256(ip, APP_KEY)` |
| `meta` | jsonb | — | `'{}'` | حداکثر ۴ کیلوبایت، بدون PII |
| `created_at` | timestampTz(6) | — | `now()` | UTC |

همان تریگر ضد‌UPDATE.

### ۳.۴ `settings` (تنظیمات سراسری پلتفرم)
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `key` | string(100) | — | — | **unique**؛ `^[a-z0-9_.]+$` |
| `value` | text | بله | — | متن ساده یا **رمزنگاری Laravel `Crypt`** وقتی `is_encrypted` |
| `is_encrypted` | boolean | — | `false` | |
| `updated_by` | string(64) | بله | — | برچسب ادمین |
| `created_at` / `updated_at` | timestampTz(6) | — | — | UTC |

تنظیمات هر فروشگاه ستون/jsonb خود `shops` است (S08)، نه این جدول. ستون‌های رزروشده فاز ۲ در این جدول‌ها لازم نیست.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ مستأجری
1. **`ShopContext`** (singleton با `scoped` binding تا بین درخواست‌ها و jobها ریست شود): `id(): ?int`، `require(): int` (بدون context ⇒ `TenantContextMissing`)، `set(int)`، `clear()`، `run(int $shopId, Closure)`، `bypass(string $reason, Closure)`، `isBypassed()`.
2. **`ShopScope`** (روی هر مدل با trait `BelongsToShop`): context دارد ⇒ `WHERE {table}.shop_id = :id`؛ در `bypass` ⇒ بدون قید؛ **غیر از این ⇒ exception** (fail-closed، در همه محیط‌ها، حتی production).
3. **`bypass`** یک خط لاگ ساخت‌یافته `tenant.scope_bypassed` با `reason` و محل فراخوانی می‌نویسد؛ استفاده فقط در Admin و jobهای سیستمی. `Model::withoutShopScope(string $reason)` میان‌بر روی builder است و همان لاگ را می‌نویسد.
4. هنگام `creating`: `shop_id` خالی ⇒ از `ShopContext::require()`؛ مقدار پرشده و **متفاوت از context** (خارج از bypass) ⇒ `CrossTenantWrite`. هنگام `updating`: تغییر `shop_id` ممنوع.
5. **`HasUid`:** ستون `uid` (`char(26)`، unique) با ULID **حروف کوچک** هنگام `creating`؛ `getRouteKeyName() = 'uid'`. اتصال مسیر از `ShopScope` عبور می‌کند، پس uid فروشگاه دیگر ⇒ ۴۰۴. **الزام برای S08:** middleware ساخت `ShopContext` باید در `$middleware->priority` **قبل از** `SubstituteBindings` قرار گیرد.
6. **`ShopScopedJob`** (interface با `shopId(): int`) و job middleware **`WithShopContext`** که job را داخل `ShopContext::run` اجرا می‌کند.
7. قاعده اعتبارسنجی **`UniqueInShop`** (`new UniqueInShop(table, column, ignoreId?)`) که یکتایی را داخل فروشگاه جاری می‌سنجد.
8. `AppServiceProvider::boot`: `Model::shouldBeStrict(! app()->isProduction())`، `Relation::enforceMorphMap([])` (هر ماژول alias خودش را اضافه می‌کند)، و در production بررسی `PHONE_HASH_KEY` (حداقل ۳۲ کاراکتر) وگرنه شکست در boot.

### ۴.۲ رویدادها (`EventRecorder`)
1. `record(EventType $type, ?Model $subject, array $payload = [], ?Actor $actor = null, ?int $shopId = null, ?CarbonInterface $occurredAt = null): DomainEvent`. `shopId` پیش‌فرض از context؛ `Actor` پیش‌فرض `system`.
2. **باید داخل تراکنش باشد** (`DB::transactionLevel() > 0`). خارج از production ⇒ `LogicException`؛ در production خطا لاگ می‌شود (با `error_id`) و رویداد باز هم نوشته می‌شود.
3. **`PayloadGuard`:** payload فقط مقدار اسکالر/آرایه‌ای از شناسه و عدد؛ کلیدهای ممنوع (بی‌توجه به حروف): `phone, mobile, address, postal_code, name, password, token, api_key, card_number, national_id, email`. نقض ⇒ خارج از production exception؛ در production کلید حذف و لاگ می‌شود. بیش از ۸ کیلوبایت ⇒ رد.
4. `EventType` = **دقیقاً ۳۶ رویداد Registry بخش ۱۳ با پسوند `.v1`** (مقدار `shop.created.v1` و …). نام جدید فقط با افزودن به Registry.
5. **توزیع:** `DB::afterCommit` ⇒ برای هر handler ثبت‌شده در `DomainEventBus` یک job مستقل `RunEventHandler(eventId, handlerClass)` روی صف `default` (`tries=3`، `backoff=[10,60,300]`). handlerها **idempotent** و کلاس‌هایی با `handle(DomainEvent)` هستند؛ خطای یکی دیگری را متوقف نمی‌کند. `DomainEventBus::register(array $types, string $handler)` از provider هر ماژول.
6. `subject_type` همیشه morph alias؛ نام کلاس در دیتابیس نمی‌نشیند.

### ۴.۳ ممیزی (`AuditLogger`)
`log(AuditAction $action, Actor $actor, ?int $shopId = null, ?Model $subject = null, ?string $reason = null, array $meta = [])`. `ip_hash` از IP درخواست جاری (در jobها null). اقدام‌های `requiresReason()` (بخش ۱۳ Registry: همه `admin.*` به‌جز ورود) بدون `reason` ⇒ exception. `meta` از همان `PayloadGuard` عبور می‌کند. لاگ ممیزی **جدا از لاگ برنامه** و بدون PII است.

### ۴.۴ تنظیمات (`Settings`)
`get(string $key, mixed $default = null)`، `getString/getInt/getBool/getJson`، `set(string $key, mixed $value, bool $encrypted = false, ?string $by = null)`، `forget`، `masked(string $key): ?string` (نمایش ماسک: `••••••••` + ۴ کاراکتر آخر). کش Redis با کلید `settings:{key}` **فقط مقدار خام دیتابیس (متن رمز) را نگه می‌دارد** و رمزگشایی هنگام خواندن انجام می‌شود؛ با `set/forget` کلید کش حذف می‌شود. چرخاندن `APP_KEY` مقدارهای رمزگذاری‌شده را نامعتبر می‌کند و باید در runbook (QA-D) بیاید. مقدار رمزگذاری‌شده هرگز در لاگ یا پاسخ نمی‌آید.

### ۴.۵ خطا و رندر مرکزی
1. **`ErrorCode`** (enum رشته‌ای) با متد `status(): int`؛ مقدار هر کد = کلید در `lang/fa/errors.php`. فهرست و وضعیت HTTP: Registry بخش ۱۳ (بخش «کدهای خطا»).
2. **`BusinessRuleException(ErrorCode $code, ?string $field = null, array $params = [], array $meta = [])`**؛ پیام از `lang` با `$params` ساخته می‌شود.
3. رندر در `bootstrap/app.php` (`withExceptions`):

| شرایط | پاسخ JSON (`expectsJson` یا `X-Requested-With`) | پاسخ HTML |
|---|---|---|
| `ValidationException` | `422` + `fields` | redirect با `$errors` و `withInput` (رفتار Laravel) |
| `BusinessRuleException` با `field` | `status()` + `fields` | redirect با `$errors->add(field, msg)` |
| `BusinessRuleException` بدون `field` | `status()` + `code/message/meta` | redirect با `$errors->add('_form', msg)` (قرارداد `_form`) |
| 401 | `UNAUTHENTICATED` | redirect به ورود (S07) |
| 403 | `PERMISSION_DENIED` | view `errors.403` |
| 404 (از جمله `ModelNotFound`) | `NOT_FOUND` | view `errors.404` |
| 419 | `SESSION_EXPIRED` | view `errors.419` |
| 429 | `RATE_LIMITED` + هدر `Retry-After` | view `errors.429` (`$retryAfter`) |
| 409 (`CONFLICT`) | `CONFLICT` | redirect با `_form` |
| `Throwable` دیگر | `500 SERVER_ERROR` + `error_id` | view `errors.500` (`$errorId`) |
| حالت تعمیر | `503` | view `errors.503` |

4. **`error_id`** = ULID جدید برای هر ۵۰۰؛ همراه جزئیات خطا لاگ می‌شود و فقط خود شناسه به کاربر می‌رسد. پیام استثنا، stack trace، SQL و مسیر فایل **هرگز** به پاسخ نمی‌رسد (در `APP_DEBUG=false`).
5. استثناهای قابل‌انتظار (`ValidationException`، `AuthenticationException`، `AuthorizationException`، `BusinessRuleException`، ۴۰۴، `ThrottleRequestsException`، `TokenMismatchException`) سطح `error` گزارش نمی‌شوند.
6. قرارداد JSON (MASTER بخش ۹ با افزودن `meta`): `{ "error": { "code", "message", "fields", "meta", "error_id" } }`.
7. **قفل خوش‌بینانه** `OptimisticLock::assertFresh(Model $m, ?string $clientVersion)`: نسخه = `updated_at` با قالب `U.u`؛ نابرابر ⇒ `BusinessRuleException(CONFLICT)`. فرم‌ها نسخه را در `_version` می‌فرستند.
8. **`Once::run(string $key, int $ttlSeconds, Closure)`** با `Cache::add`؛ اجرای دوم در TTL ⇒ `false` و بدون اجرا (برای عملیات حساس بدون قید یکتایی).

### ۴.۶ لاگ بدون PII
1. کانال پیش‌فرض: stack با JSON روی stderr/روزانه. پردازنده **`PiiScrubber`** روی همه کانال‌ها: (الف) در متن پیام و مقدارهای رشته‌ای، موبایل ایرانی (`09…`, `+98…`, `0098…`, `98…` با ارقام فارسی/لاتین) ⇒ `09**•••****`؛ ایمیل ⇒ `***@***`؛ رشته ۱۳ تا ۱۹ رقمی پیوسته ⇒ `[card]`؛ (ب) در کلید‌های context مقدار `phone, mobile, address, postal_code, name, password, token, api_key, card_number, national_id, email, authorization, cookie` ⇒ `[redacted]`.
2. دلیل: پیام `QueryException`/`PDOException` مقدارهای bind (مثل شماره در خطای یکتایی) را دارد.
3. پردازنده **`RequestContext`** فیلدهای `request_id` (ULID)، `shop_id` (از `ShopContext`)، `user_id`، `route` را اضافه می‌کند؛ هیچ مقدار PII نیست.
4. `ip` خام لاگ نمی‌شود؛ فقط `ip_hash`.

### ۴.۷ rate limiterهای نام‌دار
در `Support\Providers\RateLimitServiceProvider`؛ اعداد پیش‌فرض در `config/joorsa.php` (`rate_limits.*`). کلیدها **هیچ‌وقت شماره خام** نیستند (hash).

| نام | قاعده | کلید |
|---|---|---|
| `login` | ۵ در دقیقه **و** ۲۰ در دقیقه | `phone_hash+ip` ؛ `ip` |
| `register` | ۳ در ساعت | `ip` |
| `password-reset` | ۵ در ۱۵ دقیقه **و** ۱۰ در ساعت | `phone_hash+ip` ؛ `ip` |
| `invitation-accept` | ۱۰ در ۱۵ دقیقه | `ip` |
| `public-view` | ۱۲۰ در دقیقه **و** ۶۰ در دقیقه | `ip` ؛ `ip+code` |
| `public-submit` | ۱۵ در ۱۰ دقیقه **و** ۶۰ در ساعت | `ip+code` ؛ `ip` |
| `uploads` | کاربر: ۲۰ در دقیقه؛ مهمان: ۶ در ۱۰ دقیقه | `user_id` ؛ `ip+code` |
| `search` | ۶۰ در دقیقه | `user_id` یا `ip` |
| `export` | ۵ در ساعت | `membership_id` |
| `admin-login` | ۵ در ۱۵ دقیقه **و** ۱۰ در ساعت | `ip` |
| `healthz` | ۶۰ در دقیقه | `ip` |
| `csrf-token` | ۳۰ در دقیقه | `ip` |
| `static` | ۱۲۰ در دقیقه (offline، speculation-rules) | `ip` |

پاسخ ۴۲۹ از رندر مرکزی (بخش ۴.۵) با `Retry-After`.

### ۴.۸ helperهای فارسی، شماره، پول و زمان
**`Persian\Normalizer`** (مرجع؛ `lib/persian.js` S02 باید با آن هم‌رفتار باشد):
- `digitsToLatin(string)`: ارقام فارسی (`۰-۹`) و عربی (`٠-٩`) ⇒ لاتین.
- `normalizeText(?string)`: NFC (intl) ← `ي ى`⇒`ی`، `ك`⇒`ک` ← حذف اعراب (`U+064B–0652`) و کشیده (`U+0640`) ← حذف `U+200D U+200E U+200F U+202A–202E U+FEFF` ← **`U+200C` (نیم‌فاصله) ⇒ فاصله** ← ارقام ⇒ لاتین ← جمع‌کردن فاصله‌های پیاپی و trim ← `mb_strtolower`.
- `searchText(?string ...$parts)`: `normalizeText` روی اتصال بخش‌های غیرخالی با یک فاصله.
- `fa_number(int|float|string $v)`: ارقام لاتین ⇒ فارسی؛ `.` بین ارقام ⇒ `٫`؛ `,` بین ارقام ⇒ `٬`.

**`Phone\Phone`:** `normalize(?string): ?string` ⇒ `09xxxxxxxxx` یا `null` (می‌پذیرد `+98…`, `0098…`, `98…`, ۱۰ رقم با `9`, ارقام فارسی/عربی، فاصله/خط‌تیره/نقطه/پرانتز)، `isValid`, `hash(string $normalized): string` (`HMAC-SHA256` با `PHONE_HASH_KEY`، ۶۴ هگز)، `mask(string): string` ⇒ مثل `۰۹۱۲•••۶۷۸۹` (چهار رقم اول، سه نقطه، چهار رقم آخر، ارقام فارسی). قواعد اعتبارسنجی: `ir_mobile` (بعد از نرمال‌سازی `^09\d{9}$`) و `postal_code` (۱۰ رقم). trait **`NormalizesInput`** برای FormRequest: `normalizes(['phone' => 'phone', 'postal_code' => 'digits', 'price' => 'money', 'name' => 'text'])` در `prepareForValidation`.

**`Money\Money`:** `MAX = 999_999_999_999`؛ `format(int)` ⇒ «۱۲۰٬۰۰۰ تومان»؛ `compact(int)` ⇒ زیر یک میلیون همان `format`، از یک میلیون «۸٫۴ میلیون تومان»، از یک میلیارد «۱٫۲ میلیارد تومان» (یک رقم اعشار، `٫۰` حذف، گرد به نزدیک‌ترین و **ارتقای واحد** در مرز: ۹۹۹٬۹۵۰٬۰۰۰ ⇒ «۱ میلیارد تومان»)؛ `parse(string): ?int` (ارقام فارسی/لاتین، جداکننده‌های `٬ , ،` حذف، اعشار/منفی/حروف ⇒ `null`)؛ قاعده `money` (عدد صحیح، `0 ≤ v ≤ MAX`).

**`Jalali\Jalali`** (روی `morilog/jalali`): توابع global `jdate(?CarbonInterface, string $format = 'j F Y')`، `jdatetime(...)` (`j F Y، H:i`)، `jrelative(?CarbonInterface, ?CarbonInterface $now = null)`، `fa_number`، `money`، `money_compact`. خروجی همیشه ارقام فارسی؛ ورودی همیشه UTC؛ نمایش با `DISPLAY_TIMEZONE`. ایران از ۱۴۰۱ DST ندارد ولی کد باید به پایگاه tz تکیه کند، نه offset ثابت. `Jalali::fromJalali(y, m, d): CarbonImmutable` (ابتدای آن روز تهران، به UTC).

**`jrelative`:**

| فاصله (گذشته) | خروجی |
|---|---|
| < ۶۰ ثانیه | همین الان |
| < ۶۰ دقیقه | N دقیقه پیش |
| < ۱۲ ساعت | N ساعت پیش |
| امروز (تهران) | امروز HH:MM |
| دیروز (تهران) | دیروز HH:MM |
| ≤ ۷ روز تقویمی | N روز پیش |
| بیشتر | تاریخ کامل «۱۶ آذر ۱۴۰۵» |

آینده: < ۶۰ دقیقه «N دقیقه دیگه»؛ < ۱۲ ساعت «N ساعت دیگه»؛ امروز «امروز HH:MM»؛ فردا «فردا HH:MM»؛ ≤ ۷ روز «N روز دیگه»؛ بیشتر تاریخ کامل.

**`Time\LocalTime`:** `localHour(CarbonInterface): int`، `startOfLocalDay` و `endOfLocalDay` (خروجی UTC) برای ساعات مجاز تماس و بازه‌های «امروز».

### ۴.۹ بازرمزگذاری و ذخیره عکس
**`ImageReencoder::reencode(UploadedFile|string $input, array $options = []): ReencodedImage`** (GD):
1. حجم ورودی ≤ `UPLOAD_MAX_KB` (یا سقف گزینه) وگرنه `UPLOAD_TOO_LARGE`.
2. نوع **واقعی** با `finfo` و `getimagesizefromstring` (نه پسوند/`Content-Type` کلاینت)؛ فقط JPEG/PNG/WebP وگرنه `UPLOAD_TYPE`.
3. **قبل از decode:** `width × height ≤ ۴۰٬۰۰۰٬۰۰۰` پیکسل (ضد decompression bomb) وگرنه `UPLOAD_TOO_LARGE`.
4. decode، تغییر اندازه به حداکثر `max_side` (پیش‌فرض ۱۶۰۰)، زمینه سفید برای شفافیت وقتی خروجی JPEG است، encode به `jpeg|png|webp` (پیش‌فرض JPEG با کیفیت ۸۲). **همه metadata (EXIF و غیره) حذف می‌شود**؛ جهت EXIF اعمال نمی‌شود (آپلودر کلاینت S04 آن را اصلاح می‌کند).
5. خروجی: `{ binary, mime, width, height, bytes }`؛ هر شکست decode ⇒ `UPLOAD_TYPE`.

**`PrivateImageStore`:** دیسک `private` (`config/filesystems.php`، ریشه `storage/app/private`، visibility خصوصی). `put(ReencodedImage, string $directory): StoredImage` با نام تصادفی (ULID + پسوند از mime)، `delete(path)`، `response(path)` با `Cache-Control: private, max-age=600`، `X-Content-Type-Options: nosniff`، `Content-Disposition: inline`. مسیر مجاز را فراخوان (S08/S14) بررسی می‌کند.

### ۴.۱۰ Action پایه
`Actions\Actor` (DTO: `type`, `id`, `label`) با سازنده‌های `membership(int)`, `customer(?int)`, `admin(string $label)`, `system(string $job)`؛ trait **`InTransaction`** (`DB::transaction` با ۳ تلاش برای deadlock). هر Action نوشتنی داخل تراکنش اجرا و رویداد را همان‌جا ثبت می‌کند.

## ۵. مسیرها و دسترسی
این بخش **مسیر جدید ندارد**. تنها خروجی مرتبط: rate limiterهای نام‌دار بخش ۴.۷ و کنترل ۴۰۴/۴۱۹/۴۲۹ برای مسیرهای موجود (`/healthz`، `/csrf-token` از S01/S02 با `throttle:healthz` و `throttle:csrf-token` به‌روز می‌شوند، `/offline` و `/speculation-rules.json` از S04 با `throttle:static`).

## ۶. صفحه‌ها و جریان‌ها
UI ندارد. «صفحه‌ها» همان viewهای خطای S04 هستند که بخش ۴.۵ آن‌ها را وصل می‌کند؛ بررسی دستی با `/_ui/errors/*` (فقط local).

## ۷. حالت‌ها
مهم‌ترین «حالت‌ها» جدول رندر خطا (۴.۵) است. حالت‌های ویژه: بدون `ShopContext` ⇒ `TenantContextMissing` (۵۰۰، لاگ شده، به کاربر فقط `error_id`)؛ Redis قطع ⇒ `Settings` از دیتابیس می‌خواند و کند می‌شود ولی خطا نمی‌دهد؛ `PHONE_HASH_KEY` ناقص در production ⇒ شکست در boot.

## ۸. متن‌ها
`lang/fa/errors.php` (کد ⇒ پیام؛ لحن `02`، «شما»):

| کد | HTTP | متن |
|---|---|---|
| `VALIDATION_FAILED` | 422 | چند مورد نیاز به اصلاح دارد. *(جدید در این بخش)* |
| `UNAUTHENTICATED` | 401 | برای ادامه وارد شوید. *(جدید)* |
| `PERMISSION_DENIED` | 403 | به این بخش دسترسی ندارید. برای دسترسی با مالک فروشگاه صحبت کنید. |
| `NOT_FOUND` | 404 | این مورد پیدا نشد؛ شاید حذف یا جابه‌جا شده. *(جدید)* |
| `SESSION_EXPIRED` | 419 | نشستتون تموم شده، ولی چیزی از دست نرفته. ادامه بدید تا دوباره ارسال بشه. |
| `RATE_LIMITED` | 429 | تعداد تلاش‌ها زیاد بود. بعد از :seconds ثانیه دوباره امتحان کنید. |
| `CONFLICT` | 409 | این مورد هم‌زمان توسط کس دیگه‌ای تغییر کرد. نسخه جدید رو ببینید و دوباره بزنید. |
| `SERVER_ERROR` | 500 | این مشکل از طرف ماست، نه شما. اگه تکرار شد، شناسه :error_id رو برای پشتیبانی بفرستید. |
| `SERVICE_UNAVAILABLE` | 503 | فعلاً در دسترس نیست؛ چند دقیقه دیگه دوباره امتحان کنید. *(جدید)* |
| `UPLOAD_TOO_LARGE` | 422 | حجم فایل زیاده. عکس کوچک‌تری بفرستید (حداکثر :max مگابایت). |
| `UPLOAD_TYPE` | 422 | این نوع فایل پشتیبانی نمی‌شه؛ عکس JPG یا PNG بفرستید. |
| `INVOICE_ALREADY_PAID` | 409 | این فاکتور قبلاً پرداخت شده؛ دیگه قابل ویرایش نیست. |
| `INVOICE_EXPIRED` | 409 | مهلت این پیشنهاد تموم شده. از فروشنده بخواید لینک تازه بفرسته. |
| `CUSTOMER_PHONE_EXISTS` | 422 | مشتری‌ای با این شماره دارید: :name. بازش کنم؟ |
| `CUSTOMER_DO_NOT_CONTACT` | 422 | این مشتری گفته پیام نمی‌خواد؛ پیگیری براش غیرفعاله. |
| `CONTACT_DAILY_LIMIT` | 422 | سقف پیگیری امروز (:limit نفر) پر شده. فردا ادامه بدید یا سقف رو در تنظیمات عوض کنید. |
| `CONTACT_TOO_SOON` | 422 | :days روز پیش به این مشتری پیام دادید؛ کمی صبر کنید. |
| `SHOP_BLOCKED` | 403 | این فروشگاه فعلاً در دسترس نیست. |
| `LINK_UNAVAILABLE` | 404 | این لینک دیگه فعال نیست. از فروشنده یه لینک تازه بخواید. |

متن کدهای موجود در `02` بخش ۴ **عیناً از همان سند** است و در اختلاف، `02` مرجع است؛ فقط چهار کد علامت‌دار جدیدند. پارامترها (`:max`، `:seconds`، `:name`، `:limit`، `:days`، `:error_id`) از `BusinessRuleException::$params` می‌آیند؛ `UPLOAD_TOO_LARGE` پارامتر `max` را از `UPLOAD_MAX_KB` (به مگابایت) می‌گیرد.

`lang/fa/ui.php`: `toman` «تومان»، `million` «میلیون»، `billion` «میلیارد»، `time.just_now` «همین الان»، `time.minutes_ago` «:n دقیقه پیش»، `time.hours_ago` «:n ساعت پیش»، `time.today_at` «امروز :time»، `time.yesterday_at` «دیروز :time»، `time.days_ago` «:n روز پیش»، `time.minutes_later` «:n دقیقه دیگه»، `time.hours_later` «:n ساعت دیگه»، `time.tomorrow_at` «فردا :time»، `time.days_later` «:n روز دیگه». `lang/fa/validation.php`: `ir_mobile` «شماره موبایل معتبر نیست؛ با ۰۹ شروع می‌شود و ۱۱ رقم است.»، `postal_code` «کدپستی باید ۱۰ رقم باشد.»، `money` «مبلغ باید یک عدد صحیح به تومان باشد.».

## ۹. رویدادها و ممیزی
- رویدادی تولید نمی‌شود؛ **سازوکار** رویداد را فراهم می‌کند (۳۶ رویداد Registry).
- نام‌های جدید این بخش در Registry (اضافه‌شده): enum `actor.type`، فهرست `AuditAction`، فهرست `ErrorCode`.
- `AuditAction` (مقدارها): `auth.login`, `auth.logout`, `auth.password_changed`, `auth.password_reset_with_code`, `auth.recovery_codes_regenerated`, `team.member_role_changed`, `team.member_suspended`, `team.member_removed`, `shop.settings_changed`, `shop.contact_policy_changed`, `customers.exported`, `customers.imported`, `customers.deleted`, `admin.login`, `admin.shop_blocked`, `admin.shop_unblocked`, `admin.shop_edited`, `admin.shop_verified`, `admin.shop_archived`, `admin.shop_purged`, `admin.support_access`, `admin.user_blocked`, `admin.user_unblocked`, `admin.temp_password_issued`, `admin.ai_settings_changed`, `admin.flag_changed`.

## ۱۰. امنیت و عملکرد
- **N1:** `ShopScope` fail-closed؛ `bypass` همیشه لاگ و دلیل‌دار؛ `shop_id` پس از ایجاد تغییرناپذیر.
- **حریم خصوصی:** `PiiScrubber`، `PayloadGuard`، ممیزی با `ip_hash`، بدون PII در رویدادها.
- **جلوگیری از خرابی دفتر:** تریگر ضد‌UPDATE روی `domain_events` و `audit_logs`.
- **تصویر:** نوع واقعی + سقف پیکسل قبل از decode، حذف metadata، ذخیره خصوصی، `nosniff`.
- **اسرار:** تنظیمات حساس رمزگذاری‌شده؛ کش فقط متن رمز.
- **عملکرد:** `EventRecorder` یک INSERT ساده؛ هزینه توزیع بعد از commit و در صف؛ `Settings` با Redis؛ هیچ N+1 جدید (`shouldBeStrict` غیر‌production).

## ۱۱. معیارهای پذیرش
**مستأجری و مدل‌ها**
- [ ] کوئری مدل tenant بدون context و بدون `bypass` ⇒ `TenantContextMissing` (در production هم)؛ با `run(5, …)` فقط ردیف‌های `shop_id=5`؛ ایجاد با `shop_id=6` داخل context ۵ ⇒ `CrossTenantWrite`؛ تغییر `shop_id` ⇒ رد.
- [ ] `bypass` یک خط لاگ `tenant.scope_bypassed` با دلیل می‌نویسد؛ مدل با `HasUid` برای uid فروشگاه دیگر ۴۰۴ می‌دهد؛ مقدار `uid` حروف کوچک ۲۶ کاراکتر است.
- [ ] `ShopContext` بین دو job پیاپی در یک worker نشت نمی‌کند.
- [ ] **تست معماری** (`tests/Arch/TenancyTest.php`): هر جدولی با ستون `shop_id` (از `information_schema` پس از migrate) مدلی دارد که `BelongsToShop` را استفاده می‌کند؛ استثنا فقط `domain_events` و `audit_logs`؛ هر مدلی با ستون `uid` از `HasUid` استفاده می‌کند.

**رویداد، ممیزی، تنظیمات**
- [ ] `record()` خارج از تراکنش در `testing/local` ⇒ exception؛ داخل تراکنشِ rollback‌شده ⇒ هیچ job پخش نمی‌شود؛ بعد از commit برای هر handler یک job.
- [ ] payload با کلید `phone` یا بزرگ‌تر از ۸KB ⇒ رد؛ `EventType` دقیقاً ۳۶ مقدار با الگوی `^[a-z_]+\.[a-z_]+\.v\d+$` دارد.
- [ ] `UPDATE` روی `domain_events` و `audit_logs` از طریق SQL مستقیم هم خطا می‌دهد؛ `DELETE` مجاز است.
- [ ] اقدام `admin.shop_blocked` بدون `reason` ⇒ exception؛ `ip_hash` ۶۴ هگز و خام نیست.
- [ ] `Settings::set('ai.api_key', 'sk-…', true)`: ستون دیتابیس و مقدار کش رمزنگاری‌شده‌اند؛ `get` مقدار اصلی را برمی‌گرداند؛ `masked` فقط ۴ کاراکتر آخر را نشان می‌دهد؛ با Redis قطع هنوز خوانده می‌شود.

**خطا و لاگ**
- [ ] هر ردیف جدول ۴.۵ در هر دو حالت JSON و HTML درست است؛ پاسخ ۵۰۰ فقط `error_id` دارد و در لاگ همان شناسه با stack trace هست؛ `APP_DEBUG=false` هیچ نام کلاس/مسیر/SQL نشت نمی‌دهد.
- [ ] ۴۲۹ هدر `Retry-After` دارد؛ `CUSTOMER_PHONE_EXISTS` در JSON `meta.customer_uid` می‌دهد؛ خطای غیرفیلدی HTML با کلید `_form` برمی‌گردد.
- [ ] لاگِ یک `QueryException` ساختگی با شماره `09123456789` هیچ شماره/آدرس/رمز خام ندارد؛ `Authorization`/`Cookie` در context redacted است.
- [ ] `OptimisticLock` با نسخه کهنه ⇒ ۴۰۹ `CONFLICT`؛ `Once::run` بار دوم `false`.

**helperها** (بردارهای تست؛ QA-A از همین جدول fixture می‌سازد)
- [ ] `Phone::normalize`: `۰۹۱۲۳۴۵۶۷۸۹`، `+98 912 345 6789`، `0098-912-345-6789`، `9123456789`، `0912.345.6789` همه ⇒ `09123456789`؛ `0812345678`، `091234`، `abc` ⇒ `null`. `mask('09123456789')` ⇒ `۰۹۱۲•••۶۷۸۹`. `hash` ۶۴ هگز و برای دو ورودی هم‌معنی یکسان.
- [ ] `normalizeText('  كتاب‌هاي  مَن  ۱۲۳  ')` ⇒ `کتاب های من 123`؛ `fa_number('1,234.5')` ⇒ `۱٬۲۳۴٫۵`.
- [ ] `Money::format(120000)` ⇒ `۱۲۰٬۰۰۰ تومان`؛ `compact(8400000)` ⇒ `۸٫۴ میلیون تومان`؛ `compact(999950000)` ⇒ `۱ میلیارد تومان`؛ `compact(1200000000)` ⇒ `۱٫۲ میلیارد تومان`؛ `parse('۱۲۰٬۰۰۰')` ⇒ `120000`؛ `parse('12.5')`، `parse('-5')` ⇒ `null`.
- [ ] `jdate` برای `2026-12-07 UTC` ⇒ `۱۶ آذر ۱۴۰۵`؛ `jdate` برای `2026-03-21 00:00 Asia/Tehran` ⇒ `۱ فروردین ۱۴۰۵`؛ `jrelative` برای ۲ ساعت قبل «۲ ساعت پیش»، برای دیروز ساعت ۱۴:۳۰ «دیروز ۱۴:۳۰»، برای ۱۰ روز قبل تاریخ کامل.
- [ ] `ImageReencoder`: فایل `.jpg` ولی محتوای متنی ⇒ `UPLOAD_TYPE`؛ تصویر ۱۰٬۰۰۰×۱۰٬۰۰۰ ⇒ `UPLOAD_TOO_LARGE` **بدون decode**؛ JPEG ۴۰۰۰×۳۰۰۰ دارای EXIF ⇒ خروجی ≤ ۱۶۰۰px و بدون هیچ EXIF؛ PNG شفاف ⇒ زمینه سفید در خروجی JPEG؛ `PrivateImageStore::response` هدرهای `private` و `nosniff` دارد.
- [ ] `NormalizesInput` شماره و ارقام ورودی را قبل از اعتبارسنجی نرمال می‌کند؛ `lib/persian.js` برای همه بردارهای بالا با PHP هم‌خروجی است (در غیر این صورت JS در یک کامیت `fix` اصلاح شود).

**عمومی**
- [ ] migrationهای پیش‌فرض Laravel به‌جز `failed_jobs` حذف شده‌اند؛ `php artisan migrate:fresh` بدون خطا؛ `PHONE_HASH_KEY` کوتاه در production ⇒ شکست در boot.
- [ ] `composer check` سبز؛ Larastan سطح ۶؛ `npm ls vue` خالی؛ Support هیچ `use` به ماژول دیگر ندارد (تست معماری S01).

## ۱۲. پلن کامیت (پیشنهادی)
1. `chore(db): remove default laravel migrations except failed_jobs`
2. `feat(support): add persian normalizer and number helpers`
3. `feat(support): add phone normalization, hash and mask`
4. `feat(support): add money formatting and parsing`
5. `feat(support): add jalali date and relative time helpers`
6. `fix(ui): align persian.js with server normalizer`
7. `feat(support): add shop context, scope and uid traits`
8. `feat(support): add shop-scoped job middleware and unique rule`
9. `feat(support): add domain events table, recorder and event bus`
10. `feat(support): add audit log table and logger`
11. `feat(support): add settings store with encrypted values`
12. `feat(support): add error codes, business exceptions and central rendering`
13. `feat(support): add optimistic lock and once guard`
14. `feat(support): add pii scrubber and request context logging`
15. `feat(support): add named rate limiters`
16. `feat(support): add image reencoder and private store`
17. `test(arch): enforce shop scope and uid traits on models`
18. `docs: record ledger-table foreign key exception`

## ۱۳. DemoSeeder و داده نمونه
ندارد (زیرساخت). برای بررسی دستی: دستور local-only `php artisan joorsa:demo-support` که چند مقدار helper و یک رویداد/ممیزی نمونه را روی یک فروشگاه موقت نشان می‌دهد؛ **فقط خروجی کنسول، بدون ماندگاری**.

## ۱۴. سوال‌های باز / فرض‌ها
1. **بدون FK برای دفترها:** `domain_events` و `audit_logs` عمداً FK به `shops` ندارند: دفتر append-only است، ممیزی باید بعد از پاکسازی فروشگاه بماند، و FK با `SET NULL` با تریگر ضد‌UPDATE ناسازگار است. حذف رویدادهای یک فروشگاه فقط با job پاکسازی S19. این **استثنا** در MASTER بخش ۸ ثبت شده است.
2. **دقت `updated_at`:** برای قفل خوش‌بینانه، جدول‌های قابل‌ویرایش `timestampsTz(6)` (میکروثانیه) می‌گیرند؛ MASTER بخش ۵ اصلاح شد.
3. **فرض:** `jrelative` امروز را «امروز HH:MM» نشان می‌دهد؛ `02` فقط «ساعت پیش» و «دیروز» را مثال زده بود. این افزوده با بخش زمان 02 سازگار است.
4. **فرض:** EXIF سمت سرور خوانده نمی‌شود (افزونه `exif` نیاز نیست)؛ اصلاح جهت با آپلودر کلاینت است.
5. **فرض:** `meta` به قرارداد JSON خطا اضافه شد (برای `customer_uid` در `CUSTOMER_PHONE_EXISTS`)؛ `http.js` (S02) باید `HttpError.meta` را هم بخواند (کامیت کوچک `fix`).
6. **فرض:** `ui.form` (S02) خطای `_form` را به‌صورت `ui.alert` بالای فرم نشان می‌دهد؛ اگر نمی‌دهد، در همان کامیت‌های `fix(ui)` اضافه شود.
