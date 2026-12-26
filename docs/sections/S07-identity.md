# S07 — احراز هویت

| | |
|---|---|
| **شناسه / برنچ** | `S07` · `feat/s07-identity` |
| **فاز / حجم** | 1A · L |
| **وابسته به** | S04 (قالب `auth`، فرم‌ها)، S05 (رندر خطا، limiterها، ممیزی، helperها) |
| **ماژول‌ها** | `Identity` (+ `Support\Enums`) |
| **مطالعه اجباری** | `00-MASTER.md` (N2، N10–N12، N16؛ بخش‌های ۶، ۷، ۱۰)، `02-COPY-GUIDE.md` (بخش ۴: ورود و ثبت‌نام، فیلدها، خطاها)، `05-DECISIONS.md` (بخش‌های ۲، ۳)، S02 (`ui.form`، `ui.phone-input`، `ui.password-input`)، S04 (قالب `auth`)، S05 (بخش‌های ۴.۳، ۴.۵، ۴.۷، ۴.۸) |

## ۱. هدف
حساب کاربری فروشنده را می‌سازد: **ثبت‌نام فوراً فعال** (کمتر از دو دقیقه تا ورود)، ورود با شماره و رمز، «مرا به خاطر بسپار»، خروج، **بازیابی رمز بدون پیامک/ایمیل با ۸ کد یک‌بارمصرف**، تغییر رمز و Contract آماده برای تأیید شماره (`PhoneVerifier`) که در v1 غیرفعال است. هر صفحه با لحن برند («خودمونیِ محترمانه») نوشته شده و در برابر حدس شماره، brute-force و نشت اطلاعات سخت‌گیر است.

## ۲. خارج از محدوده
- مدل `Shop`/`Membership`، دعوت عضو و `/join/{token}`، انتخاب فروشگاه جاری و middlewareهای `shop.*` (S08). این بخش فقط Contract و Actionهای عمومی را می‌دهد که S08 صدا می‌زند.
- ورود سوپرادمین (guard `admin`)، دستور `joorsa:admin-hash` و مدیریت کاربران توسط ادمین (S19/S31)؛ اینجا فقط Actionهای عمومی `BlockUser/UnblockUser/IssueTemporaryPassword` برای آن‌ها.
- OTP/پیامک و صفحه ورود کد (آینده)؛ جدول OTP ساخته **نمی‌شود**.
- تغییر شماره موبایل (v1: فقط با پشتیبانی)، ایمیل، ورود اجتماعی، TOTP، قوانین/حریم خصوصی (بخش‌های بعدی).

## ۳. مدل داده

### ۳.۱ `users`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `uid` | char(26) | — | — | unique؛ `HasUid` (برای URLهای ادمین) |
| `name` | string(60) | — | — | نام نمایشی (بعد از `Normalizer::clean`) |
| `phone` | char(11) | — | — | **unique سراسری**؛ شکل نرمال `09xxxxxxxxx`؛ `CHECK (phone ~ '^09[0-9]{9}$')` |
| `phone_verified_at` | timestampTz(6) | بله | `null` | در v1 همیشه null (پر کردن فقط درایور `PhoneVerifier` آینده) |
| `password` | string(255) | — | — | bcrypt؛ `Hash::needsRehash` هنگام ورود |
| `must_change_password` | boolean | — | `false` | |
| `password_changed_at` | timestampTz(6) | بله | — | |
| `status` | string(10) | — | `'active'` | `CHECK` در (`active`,`blocked`) (Registry `user.status`)؛ ایندکس |
| `blocked_reason` | string(255) | بله | — | فقط وقتی `blocked` |
| `blocked_at` | timestampTz(6) | بله | — | |
| `remember_token` | string(100) | بله | — | |
| `last_login_at` | timestampTz(6) | بله | — | |
| `created_at` / `updated_at` | timestampTz(6) | — | — | UTC |

ایمیل ندارد. جدول tenant-owned نیست (کاربر می‌تواند عضو چند فروشگاه باشد؛ S08)، پس بدون `shop_id`. ستون رزروشده فاز ۲ لازم نیست.

### ۳.۲ `recovery_codes`
| ستون | نوع | null | پیش‌فرض | قید / ایندکس |
|---|---|---|---|---|
| `id` | bigIncrements | — | — | PK |
| `user_id` | unsignedBigInteger | — | — | FK → `users.id` `cascadeOnDelete`؛ ایندکس |
| `code_hash` | char(64) | — | — | **unique**؛ HMAC-SHA256 (بخش ۴.۳) |
| `used_at` | timestampTz(6) | بله | — | |
| `created_at` | timestampTz(6) | — | `now()` | |

بدون `updated_at`. کد خام هرگز ذخیره نمی‌شود. جدول `password_reset_tokens`/`sessions`/OTP **وجود ندارد** (S05 بخش ۳.۱).

### ۳.۳ پیکربندی
`config/auth.php`: provider `users` ← `Identity\Models\User`؛ guard `web` (session)؛ `config/joorsa.php`: `auth.password_min=8`، `auth.password_max_bytes=72`، `auth.recovery_codes=8`، `auth.temp_password_length=12`، `auth.honeypot_min_seconds=3`. مدت remember = `REMEMBER_DAYS` (۳۰) روز با `setRememberDuration` روی guard در `IdentityServiceProvider::boot`. فایل فهرست رمزهای رایج: `resources/data/common-passwords.txt` (حدود ۳۰۰ ردیف، هر خط یک رمز با حروف کوچک؛ ساخته‌شده در همین پروژه بدون وابستگی خارجی). `app/Models/User.php` و `UserFactory` پیش‌فرض حذف و `Identity` جایگزین می‌شود.

### ۳.۴ enum مشترک
`SalesProfile` (`consumable`, `apparel`, `durable`, `other` — Registry `shop.sales_profile`) در **`Support\Enums\SalesProfile`** تعریف می‌شود تا ثبت‌نام (S07) و پروفایل فروشگاه (S08) بدون وابستگی رو‌به‌جلو از آن استفاده کنند.

## ۴. قواعد کسب‌وکار (رفتار قابل‌آزمون)

### ۴.۱ ثبت‌نام
1. **فیلدها:** نام (۲–۶۰ نویسه، بعد از `clean`)، شماره موبایل (`ir_mobile`، یکتا)، رمز، نام فروشگاه (۲–۶۰)، نوع فروش (`sales_profile`؛ `ui.segmented` چهارتایی)، حاشیه سود تقریبی (اختیاری، عدد صحیح ۱ تا ۹۹). بدون تکرار رمز و بدون تیک قوانین (بخش ۱۴-۶).
2. **همه چیز در یک تراکنش** (`CreateUserAccount` سپس `ShopProvisioner`): ساخت کاربر با `status=active` و `phone_verified_at=null`، ساخت ۸ کد بازیابی، `PhoneVerifier::start(register)`؛ سپس `ShopProvisioner::provision(NewShopData)`. هر خطا ⇒ rollback کامل؛ کاربر نیمه‌ساخته نمی‌ماند.
3. **`ShopProvisioner` (Contract در `Identity\Contracts`)**: `provision(NewShopData $data): void`؛ `NewShopData` = `userId`, `shopName`, `salesProfile`, `marginPercent`. **S08** پیاده‌سازی واقعی را bind می‌کند (ساخت `Shop` + `Membership(owner)` + رویداد `shop.created`). تا آن زمان `NullShopProvisioner` (بدون عملیات) bind است و **S07 بدون S08 قابل‌استقرار نیست**.
4. بعد از موفقیت: `Auth::login($user, remember: true)`، `session()->regenerate()`، کدهای خام به‌صورت رمزنگاری‌شده در session (`Crypt::encryptString`، کلید `recovery_codes.pending`) و redirect به صفحه نمایش کدها (۴.۳).
5. **شماره تکراری** (شامل شرط رقابتی یکتایی دیتابیس) ⇒ همان خطای `auth.register.phone_taken` روی فیلد شماره با لینک ورود و بازیابی؛ این نشت وجود شماره عمداً پذیرفته شده (برای UX لازم است) و با limiter `register` مهار می‌شود.
6. **honeypot:** فیلد پنهان `company` باید خالی باشد و `_ts` (زمان رمزنگاری‌شده صدور فرم) باید بین ۳ ثانیه و ۲ ساعت پیش باشد؛ نقض ⇒ `422` عمومی بدون توضیح. ثبت‌نام `throttle:register`.
7. نام فروشگاه و نام کاربر با `Normalizer::clean` ذخیره می‌شوند (ی/ک فارسی، trim، فاصله‌های اضافه).

### ۴.۲ ورود
1. ورودی: شماره (نرمال‌شده با `NormalizesInput`)، رمز (**هرگز نرمال/trim نمی‌شود**)، `remember` (**پیش‌فرض روشن**). `throttle:login` (کلید شماره **نرمال‌شده** hash + IP؛ بنابراین `۰۹۱۲…` و `0912…` یک سطل‌اند).
2. جست‌وجوی کاربر با `phone`؛ اگر نبود **یک `Hash::check` تقلبی** اجرا می‌شود تا زمان پاسخ یکسان بماند. هر شکست ⇒ همان پیام عمومی `auth.failed` به‌صورت خطای غیرفیلدی (`_form`)، بدون افشای وجود شماره.
3. رمز درست و `status=blocked` ⇒ پیام `auth.blocked` (علت اگر `blocked_reason` هست در پشتیبانی؛ به کاربر خام نمایش داده **نمی‌شود**).
4. موفق: `session()->regenerate()`، `last_login_at`، `Hash::needsRehash` ⇒ رمز دوباره hash شود، ممیزی `auth.login` (actor `user`)، redirect به `intended` یا `app.home`. **`intended` فقط مسیر نسبی هم‌مبدأ با پیشوند `/app`** (محافظ open redirect؛ غیر از آن نادیده).
5. مدت: remember روشن ⇒ کوکی ۳۰ روزه؛ خاموش ⇒ کوکی نشست؛ بی‌فعالیتی ۱۲۰ دقیقه ⇒ نشست منقضی و با remember بازگشت خودکار.
6. کاربر واردشده که `/login` یا `/register` را باز کند ⇒ redirect به `app.home`.

### ۴.۳ کدهای بازیابی
1. **قالب کد:** ۱۲ نویسه Crockford base32 (بدون `I L O U`) در سه گروه چهارتایی `XXXX-XXXX-XXXX` (۶۰ بیت) با `random_int`؛ ۸ کد در هر بار.
2. **ذخیره:** `code_hash = HMAC-SHA256(normalizedCode, derivedKey)` که `derivedKey = HMAC(APP_KEY, 'recovery-codes')`. نرمال‌سازی ورودی: حروف بزرگ، حذف فاصله/خط‌تیره، ارقام فارسی→لاتین، `O→0`، `I/L→1`.
3. **نمایش یک‌بار:** صفحه کدها (`app.account.recovery.new`) کدها را از session با `pull` می‌خواند و رمزگشایی می‌کند؛ رفرش/بازگشت ⇒ کدی نیست و redirect به `app.account.show` (بدون خطا). صفحه `Cache-Control: no-store`.
4. **عملیات روی صفحه:** «کپی همه» (متن ۸ خطی)، «ذخیره تصویر» (رسم روی canvas سمت کلاینت و دانلود PNG؛ هیچ درخواست شبکه‌ای)، «ذخیره‌شون کردم» که اگر هیچ‌کدام از دو عمل قبلی انجام نشده با `joorsa.confirm` از کاربر می‌پرسد.
5. **بازسازی:** `app.account.recovery.store` با **تأیید رمز فعلی**، همه کدهای قبلی (مصرف‌شده یا نه) پاک و ۸ کد تازه ساخته می‌شود (تراکنش)، ممیزی `auth.recovery_codes_regenerated`، redirect به همان صفحه نمایش.
6. **هشدار وضعیت:** `RecoveryCodeStatus::remaining(User)`؛ ≤ ۲ ⇒ هشدار `warning`، ۰ ⇒ هشدار `danger` در صفحه حساب.

### ۴.۴ فراموشی رمز (بدون پیامک/ایمیل)
1. ورودی: شماره، یک کد بازیابی، رمز تازه. `throttle:password-reset`.
2. **ساختار پاسخ ثابت:** هر ناموفقی (شماره ناموجود، کاربر مسدود، کد غلط/مصرف‌شده) ⇒ همان `auth.forgot.failed` و همان کد HTTP و زمان تقریباً برابر (کد همیشه HMAC می‌شود؛ یک کوئری تقلبی اگر کاربر نیست).
3. موفق (تراکنش + `lockForUpdate` روی ردیف کد): رمز جدید (با همان قواعد ۴.۶) ذخیره، `must_change_password=false`، `password_changed_at`، کد **مصرف‌شده** (`used_at`)، `remember_token` عوض می‌شود، همه نشست‌های دیگر با `AuthenticateSession` (تغییر hash رمز) باطل می‌شوند، ممیزی `auth.password_reset_with_code`. **ورود خودکار انجام نمی‌شود**؛ redirect به `/login` با toast موفقیت.
4. بخش «کدها را ندارم»: توضیح کوتاه + (در صورت وجود `Settings::get('support.contact')`) راه تماس با پشتیبانی برای رمز موقت (بخش ۴.۸).

### ۴.۵ تغییر رمز و حساب
- **`/app/account`:** نام (قابل‌ویرایش)، شماره (فقط خواندنی با توضیح)، لینک تغییر رمز، وضعیت کدهای بازیابی، دکمه خروج.
- **تغییر رمز:** رمز فعلی + رمز تازه؛ `throttle:password-reset`؛ رمز تازه با قواعد ۴.۶ و **متفاوت از فعلی**. موفق: ذخیره، `must_change_password=false`، `password_changed_at`، `Auth::logoutOtherDevices($current)`، نشست جاری حفظ و `regenerate`، `remember_token` عوض، ممیزی `auth.password_changed`، toast.
- **ویرایش نام:** `Normalizer::clean`، ۲–۶۰ نویسه؛ toast «ذخیره شد».

### ۴.۶ قواعد رمز
حداقل ۸ نویسه؛ **حداکثر ۷۲ بایت** (محدودیت bcrypt؛ بدون truncate بی‌صدا)؛ بدون قاعده ترکیبی اجباری؛ رد می‌شود اگر: عین فهرست رمزهای رایج باشد (مقایسه با حروف کوچک)، همه نویسه‌ها یکسان، دنباله‌ی ساده ارقام (`12345678`، `87654321`)، الگوی تکراری کوتاه (`abababab`)، **شماره موبایل خود کاربر یا شامل آن** باشد، یا برابر نام کاربر (بعد از `normalizeText`). کلاس قاعده `Identity\Rules\StrongEnoughPassword` (مشترک ثبت‌نام، بازیابی، تغییر). رمز هرگز لاگ نمی‌شود و paste آزاد است.

### ۴.۷ middlewareها
| alias | کار |
|---|---|
| `guest` | کاربر واردشده ⇒ redirect به `app.home` |
| `user.active` | هر درخواست `/app/*`: کاربر `blocked` ⇒ خروج + redirect به `/login` با `auth.blocked` |
| `password.fresh` | `must_change_password` ⇒ redirect به `app.account.password.edit` با اعلان؛ فقط تغییر رمز و خروج آزادند |
| `AuthenticateSession` | باطل‌شدن نشست‌های قدیمی هنگام تغییر hash رمز |

گروه `app` (S01) در این بخش `auth`, `user.active`, `password.fresh`, `AuthenticateSession` می‌گیرد؛ **ترتیب برای S08:** `shop.member`/`shop.active` بعد از این‌ها و مسیرهای `app.account.*` از آن دو معاف (`withoutMiddleware`)؛ `app.home` فقط در S07 موقتاً معاف است و S08 معافیتش را برمی‌دارد تا کاربرِ فروشگاه مسدود هم بتواند خارج شود و رمز عوض کند.

### ۴.۸ Actionها و Contractهای عمومی (برای S08/S19/S31)
- **`CreateUserAccount(string $name, string $phone, string $password): CreatedAccount`** (کاربر + کدهای خام)؛ ثبت‌نام و `/join/{token}` (S08) هر دو آن را صدا می‌زنند. بدون اعتبارسنجی ورودی (فراخوان کرده است).
- **`BlockUser(User, string $reason, Actor)`**، **`UnblockUser(User, string $reason, Actor)`**: `status`، `blocked_reason/at`، همه نشست‌ها با عوض‌کردن `remember_token` و رمز-session باطل (کاربر مسدود در درخواست بعدی با `user.active` خارج می‌شود)، ممیزی `admin.user_blocked`/`admin.user_unblocked` (دلیل اجباری).
- **`IssueTemporaryPassword(User, Actor $admin, string $reason): string`:** رمز تصادفی ۱۲ نویسه‌ای (حروف/ارقام بدون نویسه‌های مبهم) برمی‌گرداند که **فقط یک بار** به ادمین نشان داده می‌شود؛ `must_change_password=true`، نشست‌ها باطل، ممیزی `admin.temp_password_issued`.
- **`PhoneVerifier` (Contract):** `isEnabled(): bool`، `start(VerificationPurpose, string $phone): VerificationResult` (`required: bool`, `challengeId: ?string`)، `confirm(string $challengeId, string $code): bool`. `VerificationPurpose` = `register`, `password_reset`, `phone_change`. **`NullPhoneVerifier`** پیش‌فرض: `isEnabled=false`، `start` ⇒ `required=false`. ثبت‌نام (و در آینده بازیابی/تغییر شماره) از همین Contract می‌گذرد؛ مسیر `required=true` در v1 پیاده نمی‌شود. اگر `PHONE_VERIFICATION_ENABLED=true` ولی درایور Null bind باشد ⇒ شکست در boot (production).
- **`Identity\Support\RecoveryCodes`:** `generate()`، `normalize()`، `hash()`، `remaining(User)`.

### ۴.۹ حالت‌های حاشیه‌ای
- کوکی `remember` نامعتبر ⇒ ورود لازم؛ بدون خطای ۵۰۰.
- ارسال فرم با CSRF منقضی (۴۱۹): S02 `http.js` توکن را تازه می‌کند؛ فرم معمولی صفحه ۴۱۹ S04 را می‌دهد، و داده‌های `old()` به‌جز رمز حفظ می‌شوند.
- ورود هم‌زمان در دو تب: هر دو معتبر؛ خروج در یکی تب دیگر را در درخواست بعدی به `/login` می‌برد.

## ۵. مسیرها و دسترسی
| متد | مسیر | نام | مجوز / middleware | Rate limit | توضیح |
|---|---|---|---|---|---|
| GET | `/login` | `auth.login` | `guest` | — | فرم ورود |
| POST | `/login` | `auth.login.store` | `guest` | `login` | |
| POST | `/logout` | `auth.logout` | `auth` | — | ممیزی `auth.logout`؛ نشست و remember باطل |
| GET | `/register` | `auth.register` | `guest` | — | |
| POST | `/register` | `auth.register.store` | `guest` | `register` | بخش ۴.۱ |
| GET | `/forgot-password` | `auth.forgot` | `guest` | — | |
| POST | `/forgot-password` | `auth.forgot.store` | `guest` | `password-reset` | بخش ۴.۴ |
| GET | `/app` | `app.home` | گروه `app` (در S07 موقتاً معاف از `shop.*`؛ S08 معافیت را برمی‌دارد) | — | **جایگزین موقت** («حساب شما آماده است»)؛ S08 handler را عوض می‌کند و نام مسیر را نگه می‌دارد |
| GET | `/app/account` | `app.account.show` | `auth`, `user.active` | — | |
| PUT | `/app/account/profile` | `app.account.profile.update` | همان | — | |
| GET | `/app/account/password` | `app.account.password.edit` | همان (معاف از `password.fresh`) | — | |
| PUT | `/app/account/password` | `app.account.password.update` | همان | `password-reset` | |
| GET | `/app/account/recovery-codes` | `app.account.recovery.show` | همان | — | وضعیت + فرم بازسازی |
| POST | `/app/account/recovery-codes` | `app.account.recovery.store` | همان | `password-reset` | نیاز به رمز فعلی |
| GET | `/app/account/recovery-codes/new` | `app.account.recovery.new` | همان | — | نمایش یک‌بار کدها |

همه صفحه‌های `auth.*` و کدها `Cache-Control: no-store`. هیچ Policy یا مجوز Registry لازم نیست: دسترسی فقط «کاربر وارد و فعال».

## ۶. صفحه‌ها و جریان‌ها (موبایل‌اول)
همه صفحه‌های `auth` روی قالب `layouts.auth` (S04) با لوگوی افقی بالا.

**ورود**
```
[لوگو]
   خوش برگشتید
   با شماره‌تون وارد بشید
   (tagline چرخشی)
شمارهٔ همراهتون  [ ۰۹۱۲… ]   ← autocomplete=username
رمز               [ ••••••  👁 ]
[✓] مرا به خاطر بسپار — تا ۳۰ روز لازم نیست دوباره رمز بزنید
[ ورود ]            رمزم رو فراموش کردم
هنوز حساب ندارید؟  ساخت حساب
```
**ثبت‌نام:** عنوان «فروشگاهتون رو راه بندازید» + «کمتر از دو دقیقه؛ بدون پیامک و بدون کارت بانکی»؛ فیلدها به‌ترتیب: نام شما، شماره، رمز، نام فروشگاه، «چی می‌فروشید؟» (segmented)، حاشیه سود (اختیاری)؛ دکمه «ساخت حساب» تمام‌عرض؛ لینک «حساب دارید؟ وارد بشید».

**کدهای بازیابی**
```
این ۸ کد رو جای امنی نگه دارید
اگه رمزتون یادتون رفت، با هر کدوم یک بار می‌تونید برگردید.
بعد از این صفحه دیگه نشون داده نمی‌شن.
┌───────────────┬───────────────┐
│ 7KQ2-M9XD-4TRA │ …            │  (شبکه ۲×۴، فونت مونواسپیس، dir=ltr)
└───────────────┴───────────────┘
[ کپی همه ]  [ ذخیره تصویر ]
[ ذخیره‌شون کردم ]  (action bar پایین)
```
**فراموشی رمز:** «رمزتون یادتون رفته؟»، شماره، کد بازیابی (`autocomplete=off`, `dir=ltr`, حروف بزرگ خودکار)، رمز تازه؛ «کدهام رو ندارم» به‌صورت جمع‌شونده با راهنمای پشتیبانی.

**حساب من (`/app/account`):** کارت اطلاعات (نام، شماره)، ردیف «رمز» با دکمه «تغییر»، ردیف «کدهای بازیابی» با شمارنده و هشدار، دکمه «خروج» (confirm سبک).

## ۷. حالت‌ها
| صفحه / عملیات | loading | خالی | خطا | موفق | آفلاین |
|---|---|---|---|---|---|
| ورود/ثبت‌نام/بازیابی | دکمه `loading` (S02) | — | خطای فیلد inline؛ غیرفیلدی `ui.alert` بالای فرم | redirect | `NETWORK_OFFLINE` از `ui-form`، داده حفظ |
| ۴۲۹ limiter | — | — | `RATE_LIMITED` با شمارش معکوس روی دکمه | — | — |
| کاربر مسدود | — | — | `auth.blocked` | — | — |
| کدها (مرورگر بازگشت/رفرش) | — | redirect به حساب | — | — | — |
| وضعیت کدها | — | ۰ کد ⇒ هشدار danger | — | ≤۲ ⇒ warning | — |

## ۸. متن‌ها
`lang/fa/auth.php` (کلیدهای مشخص‌شده در `02` عیناً از `02`؛ جدیدها علامت‌دار). لحن «شما»، بدون علامت تعجب و ایموجی.

| کلید | متن |
|---|---|
| `login.title` / `login.subtitle` | خوش برگشتید / با شماره‌تون وارد بشید *(از 02)* |
| `remember` / `remember.hint` | مرا به خاطر بسپار / تا ۳۰ روز لازم نیست دوباره رمز بزنید *(02)* |
| `login.submit` / `forgot.link` | ورود / رمزم رو فراموش کردم *(02)* |
| `login.register_cta` / `login.register_link` | هنوز حساب ندارید؟ / ساخت حساب |
| `tagline.0` | فاکتور بفرستید؛ فرصت‌های فروش رو جورسا بهتون نشون می‌ده. |
| `tagline.1` | هر فاکتور، یه فرصت دوباره برای فروش. |
| `tagline.2` | کمتر یادآوری کنید، بیشتر بفروشید. |
| `register.title` / `register.subtitle` | فروشگاهتون رو راه بندازید / کمتر از دو دقیقه؛ بدون پیامک و بدون کارت بانکی *(02)* |
| `register.submit` / `register.login_link` | ساخت حساب *(02)* / حساب دارید؟ وارد بشید |
| `register.name.label` / `.hint` | نام شما / اسم و فامیل |
| `register.shop_name.label` / `.hint` | نام فروشگاه / همونی که مشتری‌هاتون می‌شناسن؛ مثلاً اسم پیجتون |
| `register.sales_profile.label` / `.hint` | چی می‌فروشید؟ / برای پیشنهاد بهتر فرصت‌ها |
| `register.margin.label` / `.hint` | حاشیه سود تقریبی (٪) / اختیاری؛ فقط برای تخمین سود فرصت‌ها |
| `register.phone_taken` | این شماره قبلاً ثبت شده. وارد بشید یا رمزتون رو بازیابی کنید. |
| `phone.label` / `phone.hint` | شمارهٔ همراهتون / کلید ورودتون به جورسا؛ با ۰۹ شروع می‌شه *(02)* |
| `password.label` / `password.hint` | رمز / یه رمز که فقط خودتون بدونید؛ حداقل ۸ کاراکتر *(02)* |
| `failed` | شماره یا رمز درست نیست. |
| `blocked` | حساب شما مسدود شده است. برای پیگیری با پشتیبانی تماس بگیرید. |
| `codes.title` / `codes.body` / `codes.confirm` | این ۸ کد رو جای امنی نگه دارید / … / ذخیره‌شون کردم *(02)* |
| `codes.copy_all` / `codes.save_image` | کپی همه / ذخیره تصویر |
| `codes.copied` / `codes.image_saved` | کدها کپی شد. / تصویر ذخیره شد. |
| `codes.skip_title` / `codes.skip_body` / `codes.skip_confirm` / `codes.skip_cancel` | بدون ذخیره ادامه بدید؟ / بعد از این صفحه دیگه کدها نشون داده نمی‌شن. اگه رمزتون رو فراموش کنید، فقط پشتیبانی می‌تونه کمک کنه. / ادامه می‌دم / برمی‌گردم |
| `forgot.title` / `forgot.subtitle` | رمزتون یادتون رفته؟ / شمارهٔ همراه و یکی از ۸ کد بازیابی رو وارد کنید. |
| `forgot.code.label` / `.hint` | کد بازیابی / مثل 7KQ2-M9XD-4TRA؛ حروف بزرگ و کوچک فرقی ندارد |
| `forgot.new_password.label` | رمز تازه |
| `forgot.submit` | تغییر رمز |
| `forgot.failed` | شماره یا کد بازیابی درست نیست. |
| `forgot.no_codes` / `forgot.no_codes_body` | کدهام رو ندارم / با پشتیبانی تماس بگیرید تا یه رمز موقت براتون بسازن. |
| `forgot.contact` | راه تماس: :contact |
| `toast.logged_out` / `toast.reset_done` | خارج شدید. / رمز عوض شد. با رمز تازه وارد بشید. |
| `toast.password_changed` / `toast.profile_saved` | رمز عوض شد. / ذخیره شد. |
| `must_change` | برای ادامه، یه رمز تازه انتخاب کنید. |

`lang/fa/account.php`:

| کلید | متن |
|---|---|
| `title` | حساب من |
| `info.title` / `name.label` | اطلاعات حساب / نام شما |
| `phone.label` / `phone.note` | شماره موبایل / برای تغییر شماره با پشتیبانی تماس بگیرید. |
| `password.title` / `current.label` / `new.label` / `submit` | تغییر رمز / رمز فعلی / رمز تازه / ذخیره رمز تازه |
| `recovery.title` | کدهای بازیابی |
| `recovery.remaining` | :n کد باقی مانده |
| `recovery.warning` | فقط :n کد بازیابی دارید؛ بهتره کدهای تازه بسازید. |
| `recovery.empty` | کد بازیابی ندارید. اگه رمزتون یادتون بره، فقط پشتیبانی می‌تونه کمک کنه. |
| `recovery.regenerate` / `recovery.confirm_title` / `recovery.confirm_body` / `recovery.confirm_label` | ساخت کدهای تازه / کدهای تازه بسازم؟ / کدهای قبلی دیگه کار نمی‌کنن. / بساز |
| `logout` / `logout.confirm_title` | خروج / از حساب خارج بشید؟ |

`lang/fa/enums.php` (جدید، S08 گسترش می‌دهد): `sales_profile.consumable` «مصرفی (آرایشی، بهداشتی، خوراکی…)»، `.apparel` «پوشاک و اکسسوری»، `.durable` «کالای بادوام (لوازم خانگی، دیجیتال…)»، `.other` «سایر».

`lang/fa/validation.php` (اضافه): `password.common` «رمز خیلی ساده است؛ یه ترکیب سخت‌تر انتخاب کنید.» *(02)*، `password.too_long` «رمز زیادی طولانیه؛ کوتاه‌ترش کنید.»، `password.contains_phone` «رمز نباید شماره موبایلتون باشه.»، `password.same_as_current` «رمز تازه باید با رمز فعلی فرق داشته باشه.»، `current_password` «رمز فعلی درست نیست.»، `margin_percent` «عددی بین ۱ تا ۹۹ وارد کنید.». نام فیلدها (`attributes`) طبق 02: `phone`→«شماره موبایل»، `password`→«رمز».

## ۹. رویدادها و ممیزی
- **رویداد دامنه‌ای:** هیچ؛ `shop.created` را S08 هنگام `provision` می‌نویسد.
- **ممیزی (`AuditAction` موجود):** `auth.login`, `auth.logout`, `auth.password_changed`, `auth.password_reset_with_code`, `auth.recovery_codes_regenerated`؛ توسط Actionهای ادمین: `admin.user_blocked`, `admin.user_unblocked`, `admin.temp_password_issued` (دلیل اجباری). بازیگر کاربر `actor_type=user` (افزوده‌شده به Registry)، `shop_id` null.
- ورود ناموفق ممیزی **نمی‌شود** (شلوغی)؛ فقط لاگ برنامه (بدون PII) و limiter.

## ۱۰. امنیت و عملکرد
- **N2/N12:** رمز و کد بازیابی هرگز لاگ/نمایش داده نمی‌شوند (`PiiScrubber` کلید `password` را می‌پوشاند)؛ کدها فقط به‌صورت HMAC کلیددار؛ نمایش یک‌بار از session رمزنگاری‌شده.
- **نشت اطلاعات:** پیام ورود/بازیابی یکسان، زمان تقریباً برابر، limiter روی (شماره hash + IP) و IP؛ فقط ثبت‌نام وجود شماره را فاش می‌کند (۴.۱-۵).
- **نشست:** `regenerate` هنگام ورود/ثبت‌نام/تغییر رمز؛ کوکی `Secure/HttpOnly/SameSite=Lax`؛ `AuthenticateSession`؛ `intended` فقط `/app…`؛ `POST /logout` با CSRF.
- **خزش خودکار:** honeypot + حداقل زمان پر کردن در ثبت‌نام؛ `autocomplete` درست (`username`، `current-password`، `new-password`) برای password manager؛ کد بازیابی `autocomplete=off`.
- **bcrypt:** حداکثر ۷۲ بایت اعتبارسنجی می‌شود؛ cost پیش‌فرض Laravel (۱۲)؛ ورود ≤ ۴۰۰ms سمت سرور در حالت عادی.
- **کش:** همه صفحه‌های auth و کدها `no-store`.
- **CSP:** تولید تصویر کدها با canvas و `Blob`/`URL.createObjectURL` سازگار با CSP S01؛ بدون اسکریپت inline.

## ۱۱. معیارهای پذیرش
**ثبت‌نام**
- [ ] با فیلدهای معتبر، در یک تراکنش کاربر `active`، ۸ کد و صدا زدن `ShopProvisioner` انجام می‌شود؛ خطا در هر مرحله (از جمله `ShopProvisioner` پرتاب‌کننده) هیچ ردیف `users`/`recovery_codes` به‌جا نمی‌گذارد.
- [ ] شماره تکراری (حتی با ارقام فارسی یا `+98`) و شرط رقابتی دو ثبت‌نام هم‌زمان ⇒ فقط یکی موفق، دیگری `register.phone_taken`.
- [ ] `phone_verified_at` برابر null است؛ `PhoneVerifier::start(register)` صدا زده می‌شود و `required=false` برمی‌گرداند؛ `PHONE_VERIFICATION_ENABLED=true` با درایور Null در production شکست boot می‌دهد.
- [ ] honeypot پر یا `_ts` جوان‌تر از ۳ ثانیه ⇒ ۴۲۲ عمومی و کاربری ساخته نمی‌شود.
- [ ] کاربر تازه‌ثبت‌شده مستقیم به صفحه کدها می‌رود؛ زمان از باز کردن `/register` تا دیدن کدها در تست دستی با ۶ فیلد ≤ ۲ دقیقه است.

**ورود/خروج**
- [ ] رمز یا شماره غلط، شماره ناموجود: همان پیام `auth.failed` و ساختار پاسخ یکسان؛ اختلاف میانگین زمان پاسخ «شماره موجود با رمز غلط» و «شماره ناموجود» < ۵۰ms (نمونه‌گیری ۲۰ بار).
- [ ] ۶ تلاش در دقیقه برای یک شماره (با هر دو نوشتار ارقام) ⇒ ششمی ۴۲۹ با `Retry-After`؛ ۲۱ تلاش در دقیقه از یک IP با شماره‌های مختلف ⇒ ۴۲۹.
- [ ] `remember` روشن ⇒ کوکی با انقضای ۳۰ روز؛ خاموش ⇒ کوکی نشست؛ پس از ۱۲۰ دقیقه بی‌فعالیتی با remember بازگشت خودکار بدون رمز، بدون remember ورود لازم است.
- [ ] `intended=/app/…` پذیرفته و `intended=https://evil.test` یا `//evil.test` یا `/login` نادیده می‌شود.
- [ ] کاربر `blocked` با رمز درست وارد نمی‌شود و `auth.blocked` می‌بیند؛ بلاک‌شدن هنگام نشست فعال ⇒ در درخواست بعدی خروج.
- [ ] رمز قدیمی bcrypt با cost پایین پس از ورود دوباره hash می‌شود (`needsRehash`)؛ خروج remember token را عوض می‌کند و کوکی قدیمی کار نمی‌کند.

**بازیابی و رمز**
- [ ] کد معتبر ⇒ رمز عوض می‌شود، کد مصرف‌شده می‌شود و بار دوم همان کد رد می‌شود؛ نشست‌های دیگر کاربر باطل می‌شوند؛ ورود خودکار انجام **نمی‌شود**؛ شماره ناموجود، کاربر مسدود و کد غلط همان `forgot.failed` را می‌دهند.
- [ ] ورودی کد با حروف کوچک، بدون خط‌تیره، با ارقام فارسی و با `O`/`I` به‌جای `0`/`1` نرمال و پذیرفته می‌شود.
- [ ] کدهای ذخیره‌شده فقط `HMAC` هستند: هیچ‌جای دیتابیس/لاگ/session (به‌جز flash رمزنگاری‌شده بین دو درخواست) کد خام نیست؛ رفرش صفحه کدها آن‌ها را دوباره نشان **نمی‌دهد**.
- [ ] بازسازی کدها بدون رمز فعلی رد می‌شود؛ با رمز درست ۸ کد تازه ساخته و همه کدهای قبلی (حتی مصرف‌نشده) بی‌اثر می‌شوند؛ هشدار `warning` در ≤ ۲ و `danger` در ۰ کد.
- [ ] قواعد رمز: `12345678`، `aaaaaaaa`، `abababab`، `87654321`، رمزِ برابر شماره خود کاربر یا شاملِ آن، رمز در فهرست رایج، رمز > ۷۲ بایت ⇒ رد؛ «ماهِ‌خوب‌۱۴۰۵» (۸+ نویسه، فارسی) پذیرفته؛ رمز تازه برابر رمز فعلی در تغییر رمز رد می‌شود.
- [ ] `must_change_password=true` ⇒ هر مسیر `/app/*` جز تغییر رمز/خروج به `app.account.password.edit` می‌رود؛ پس از تغییر پرچم false و دسترسی آزاد است.

**Actionهای عمومی و Contract**
- [ ] `IssueTemporaryPassword` رمز ۱۲ نویسه‌ای برمی‌گرداند، `must_change_password=true` می‌کند، نشست‌های کاربر را باطل و `admin.temp_password_issued` را با دلیل می‌نویسد؛ بدون `reason` exception.
- [ ] `BlockUser`/`UnblockUser` بدون دلیل exception؛ با دلیل ممیزی می‌نویسند.
- [ ] `CreateUserAccount` را می‌توان بدون فرم صدا زد (مورد استفاده S08) و همان کدها را برمی‌گرداند.

**عمومی**
- [ ] همه صفحه‌های `auth.*`، کدها و حساب در ۳۶۰ و ۱۲۸۰ بدون اسکرول افقی؛ فوکوس خطا طبق S02؛ `Cache-Control: no-store` روی همه؛ `autocomplete` همان مقدارهای بخش ۱۰.
- [ ] لاگ ثبت‌نام و ورود هیچ شماره/رمز/کدی ندارد؛ ممیزی فقط شناسه‌ها و `ip_hash`.
- [ ] `composer check` سبز؛ تست‌های معماری S01/S05 سبز؛ `npm ls vue` خالی؛ هیچ درخواست خارجی؛ `app/Models/User.php` و `UserFactory` پیش‌فرض حذف شده‌اند.

## ۱۲. پلن کامیت (پیشنهادی)
1. `feat(identity): add users and recovery codes migrations`
2. `feat(identity): add user model, factory and auth provider config`
3. `feat(support): add sales profile enum`
4. `feat(identity): add password strength rule and common password list`
5. `feat(identity): add recovery codes generation and verification`
6. `feat(identity): add phone verifier contract with null driver`
7. `feat(identity): add create user account and user status actions`
8. `feat(identity): add login and logout with throttling`
9. `feat(identity): add registration with shop provisioner contract`
10. `feat(identity): add recovery codes page with copy and image export`
11. `feat(identity): add password recovery with one-time codes`
12. `feat(identity): add account pages and password change`
13. `feat(identity): add active user and fresh password middleware`
14. `feat(identity): add placeholder app home route`
15. `feat(ui): add auth pages copy and rotating taglines`
16. `feat(identity): add local demo users seeder`

## ۱۳. DemoSeeder و داده نمونه
`IdentityDemoSeeder` (**فقط `APP_ENV=local`**): سه کاربر `نیلوفر مرادی` (`09120000001`)، `کیان رضایی` (`09120000002`)، `سارا احمدی` (`09120000003`) با رمز یکسان محلی (در seeder ثابت و بدون عبور از قاعده‌های رمز) و ۸ کد هرکدام که در خروجی کنسول چاپ می‌شود. S08 همین کاربران را به فروشگاه‌های دمو وصل می‌کند.

## ۱۴. سوال‌های باز / فرض‌ها
1. **وابستگی به S08:** ثبت‌نام `ShopProvisioner` را صدا می‌زند و S08 پیاده‌سازی را bind می‌کند؛ S07 تنها (با `NullShopProvisioner`) فقط کاربر می‌سازد و استقرار آن بدون S08 معنی ندارد. `app.home` در S07 جایگزین موقت است.
2. **تماس با پشتیبانی:** مسیر تماس در هیچ سندی نیامده؛ کلید `Settings` به نام `support.contact` (عمومی، متن ساده) در صفحه بازیابی و حساب نشان داده می‌شود و مالک مقدارش را از پنل ادمین (S19/S31) تنظیم می‌کند. اگر خالی بود جمله تماس نمایش داده نمی‌شود.
3. **خطر CGNAT:** limiter `register` (۳/ساعت/IP) در شبکه‌های موبایل با IP مشترک ممکن است کاربر واقعی را مسدود کند؛ مقدار از `config('joorsa.rate_limits.register')` قابل‌تنظیم است و در پایلوت پایش شود.
4. **فرض:** بدون تیک «قوانین و حریم خصوصی» در v1 (متن حقوقی در roadmap نیست)؛ قبل از انتشار عمومی باید متن و لینک آن اضافه شود.
5. **فرض:** تغییر شماره موبایل در v1 فقط با پشتیبانی؛ در صورت نیاز، افزودنی کوچک روی `PhoneVerifier(phone_change)` است.
6. **اصلاح اسناد پایه:** نوع بازیگر `user` به `actor.type` افزوده شد؛ `Normalizer::clean()` به S05 افزوده شد (نام/عنوان نمایشی)؛ دستور `joorsa:admin-hash` در S19 است، نه این بخش.
