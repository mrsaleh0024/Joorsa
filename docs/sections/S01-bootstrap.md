# S01 — راه‌اندازی پروژه و قراردادها

| | |
|---|---|
| **شناسه / برنچ** | `S01` · `feat/s01-bootstrap` |
| **فاز / حجم** | 1A · M |
| **وابسته به** | — |
| **ماژول‌ها** | `Support` (اسکلت)، همه ماژول‌ها (فقط پوشه خالی) |
| **مطالعه اجباری** | `00-MASTER.md` (کل)، `01-DESIGN-SYSTEM.md` (بخش‌های ۲ و ۳ برای نام توکن‌ها)، `02-COPY-GUIDE.md` (بخش ۴، جدول خطاهای فیلد) |

## ۱. هدف
زیربنای پروژه را می‌سازد تا هر بخش بعدی روی قراردادهای ثابت (ساختار ماژول، کیفیت کد، CI، امنیت پایه، زبان فارسی) سوار شود. بعد از این بخش: پروژه بالا می‌آید، CI سبز است، و هیچ بخشی مجبور نیست زیرساخت بسازد.

## ۲. خارج از محدوده
سیستم طراحی و کامپوننت‌ها (S02–S04)، هر جدول دیتابیس به‌جز extension (S05 به بعد)، احراز هویت (S07)، لوگو و فونت (S02)، helperهای فارسی (S05). صفحه واقعی ساخته نمی‌شود.

## ۳. کارهای این بخش

### ۳.۱ پروژه و محیط
- `composer create-project laravel/laravel` با **آخرین نسخه پایدار** و **بدون starter kit** (نه Breeze/Jetstream/Livewire/Inertia). نسخه در `composer.json` و `composer.lock` قفل شود.
- PHP ≥ 8.3 با اکستنشن‌ها: `pdo_pgsql`, `redis` (phpredis), `gd`, `intl`, `mbstring`, `bcmath`, `zip`. در README ثبت شود.
- `declare(strict_types=1);` در همه فایل‌های PHP پوشه `app/Modules` و فایل‌های جدید.
- `.env.example` کامل طبق MASTER بخش ۱۴ (`APP_TIMEZONE=UTC`، `DISPLAY_TIMEZONE=Asia/Tehran`). `APP_LOCALE=fa`, `APP_FALLBACK_LOCALE=fa`, `APP_FAKER_LOCALE=fa_IR`.
- `config/database.php`: اتصال `pgsql` با `'timezone' => 'UTC'`. migration اولیه `enable_pg_trgm_extension` (`CREATE EXTENSION IF NOT EXISTS pg_trgm`)؛ در README ذکر شود به دسترسی superuser یا ایجاد دستی نیاز دارد.
- Redis (phpredis) برای `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`. **Horizon** نصب و پیکربندی (supervisor `default` و `notifications` آماده برای بخش‌های بعد). دسترسی داشبورد Horizon فعلاً **فقط در `APP_ENV=local`** (Gate)؛ اتصال به ادمین در S31.
- `config/joorsa.php` (تنها محل `env()` برنامه): `display_timezone`, `admin.{path,username,password_hash,allowed_ips}`, `remember_days`, `phone_verification.enabled`, `upload.max_kb`, `link.code_length` (۱۲)، `contact_policy` (`daily_cap=30`, `min_gap_days=7`, `hours=[9,21]`). هر کلید با کامنت یک‌خطی.
- `lang/fa` را با `php artisan lang:publish` بساز، فایل‌های `lang/en` را حذف کن. فایل‌ها: `validation.php` (کامل، طبق جدول بخش ۴ `02-COPY-GUIDE`، شامل `attributes` فارسی)، `messages.php`, `ui.php`, `errors.php` (اسکلت خالی با کامنت ساختار).

### ۳.۲ فرانت (بدون هیچ UI)
- **Vite** با `laravel-vite-plugin` و `@tailwindcss/vite`. ورودی‌ها: `resources/css/app.css`, `resources/js/app.js`. **هیچ پلاگین Vue** (N1).
- **Tailwind v4** (CSS-first): در `app.css` فقط `@import "tailwindcss";` و یک `@theme` مینیمال؛ توکن‌های کامل در S02.
- **Alpine.js نسخه CSP** با `@alpinejs/csp` (`import Alpine from '@alpinejs/csp'`). `app.js` فقط Alpine را start می‌کند و سازوکار ثبت کامپوننت‌ها را دارد: `resources/js/components/index.js` که همه فایل‌های `components/*.js` را با `import.meta.glob` ثبت می‌کند (هر فایل `export default (Alpine) => Alpine.data(...)`).
- ساختار خالی پوشه‌ها طبق MASTER بخش ۴ (`resources/js/{components,lib}`, `resources/icons`, `resources/fonts`, `resources/brand`, `resources/views/{components/ui,layouts,modules}`).
- فقط یک layout حداقلی `layouts/base.blade.php`: `<html lang="fa" dir="rtl">`, `meta viewport` با `viewport-fit=cover`, `meta csrf-token`, `meta theme-color` (`#14263D`), `@vite`. بدون هیچ منبع خارجی.
- `npm run build` موفق و `npm ls vue` خالی.

### ۳.۳ اسکلت ماژول‌ها
- پوشه ماژول‌ها: `Support, Tenancy, Identity, Geo, Customers, Catalog, Invoices, Leads, Opportunities, Outreach, Insights, Segments, Interests, DataExchange, Ai, Admin` (هر کدام زیرپوشه‌های MASTER بخش ۴ با `.gitkeep`).
- کلاس پایه `App\Modules\Support\ModuleServiceProvider` که برای هر ماژول به‌صورت خودکار فایل‌های اختیاری `routes/app.php`, `routes/public.php`, `routes/auth.php`, `routes/admin.php` را زیر گروه مناسب بارگذاری می‌کند:

| گروه | پیشوند URL | پیشوند نام | middleware در S01 |
|---|---|---|---|
| `public` | `/` | `public.` | `web` |
| `auth` | `/` | `auth.` | `web` |
| `app` | `/app` | `app.` | `web` (**S07/S08 می‌افزاید:** `auth`, `shop.member`, `shop.active`) |
| `admin` | `/{ADMIN_PATH}` | `admin.` | `web` (**S19 می‌افزاید** guard ادمین) |

- یک `ModuleServiceProvider` برای هر ماژول (کوچک، فقط معرفی نام و مسیر) و ثبت در `bootstrap/providers.php`.
- مسیر `/healthz` (ماژول `Support`، گروه `public`، **بدون session و CSRF**): JSON `{"status":"ok"}` با بررسی سریع `select 1` و ping Redis؛ در صورت خطا `503` بدون جزئیات. rate limit ملایم.

### ۳.۴ کیفیت کد و CI
- **Pint** با `pint.json` (preset `laravel` + `declare_strict_types` + ترتیب import).
- **Larastan** با `phpstan.neon` سطح ۶ روی `app/` (هدف ۸ در QA).
- **Pest** با **تست‌های معماری** در `tests/Arch/ArchTest.php`:
  1. مرز ماژول‌ها: برای هر ماژول A و ماژول B≠A، `Http|Jobs|Listeners|Services|Policies` ماژول B را در A نبیند (مستثنا: `Support` توسط همه قابل‌استفاده است و خودش به هیچ ماژولی وابسته نیست).
  2. توابع `dd`, `dump`, `var_dump`, `ray` ممنوع.
  3. Controllerها از facade `DB` استفاده نکنند.
  4. `Illuminate\Support\Facades\Http` فقط در ماژول `Ai` و `Support` (N2: بدون فراخوانی خارجی).
  5. enumها واقعاً `enum` باشند (`->in('Enums')->toBeEnums()`).
  6. در `app/` هیچ `use` به `Livewire\` و `Inertia\` نباشد.
- اسکریپت‌های composer: `lint` (pint --test)، `analyse`، `test`، `check` (هر سه).
- **GitHub Actions** (`.github/workflows/ci.yml`) روی `pull_request` و `push` به `main`: سرویس‌های `postgres:16` و `redis:7`؛ مراحل: checkout، setup-php 8.3، cache، `composer install`، `.env`، `key:generate`، `npm ci`، `npm run build`، `composer check`، `composer audit`. نسخه Actionها pin شود.
- فایل‌های ریپو: `.editorconfig`, `.gitattributes`, `.gitignore`، `README.md` فنی کوتاه (پیش‌نیازها، راه‌اندازی محلی، دستورها، ساختار)، اختیاری `compose.dev.yml` فقط برای Postgres و Redis محلی.

### ۳.۵ امنیت پایه
- Middleware سراسری `SecurityHeaders` طبق MASTER بخش ۱۰: CSP، `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin` (پارامتر `no-referrer` برای گروه عمومی فاکتور در S13)، `Permissions-Policy` حداقلی، `Strict-Transport-Security` فقط production. **در `local`** CSP برای سرور dev Vite (`script-src`/`connect-src`/`style-src` با `localhost:5173` و `ws:`) آسان‌تر شود و فقط همان‌جا.
- `config/session.php`: `same_site=lax`, `http_only=true`, `secure` در production، `lifetime` از env.
- `trustProxies` از env (`TRUSTED_PROXIES`) در `bootstrap/app.php` برای استقرار پشت nginx/load balancer.
- `config/app.php`: `debug=false` پیش‌فرض در `.env.example`.

## ۴. مسیرها
| متد | مسیر | نام | دسترسی |
|---|---|---|---|
| GET | `/healthz` | `public.healthz` | عمومی، بدون session |
| GET | `/` | `public.home` | عمومی؛ فعلاً صفحه حداقلی با `layouts/base` (در S07 به `/login` ریدایرکت می‌شود) |

## ۵. معیارهای پذیرش
- [ ] روی ماشین تمیز: `composer install && npm ci && cp .env.example .env && php artisan key:generate && php artisan migrate` بدون خطا و `php artisan horizon` بالا می‌آید.
- [ ] `composer check` سبز (Pint، Larastan، Pest شامل تست‌های معماری).
- [ ] `npm run build` موفق؛ `npm ls vue` خالی؛ هیچ درخواست شبکه به دامنه خارجی هنگام باز کردن `/`.
- [ ] `curl -I /` همه هدرهای امنیتی بخش ۳.۵ را دارد؛ CSP بدون `unsafe-inline` برای script.
- [ ] `/healthz` با قطع Redis یا DB پاسخ `503` می‌دهد و هیچ جزئیات فنی نشان نمی‌دهد.
- [ ] تست معماری با افزودن عمدی یک `dd()` یا وابستگی ممنوع بین دو ماژول **شکست می‌خورد** (بررسی دستی و برگرداندن).
- [ ] `lang/en` وجود ندارد؛ `validation.php` پیام‌های فارسی طبق `02` دارد.
- [ ] `.env.example` همه کلیدهای MASTER بخش ۱۴ را دارد؛ `env()` فقط داخل `config/*` استفاده شده.
- [ ] CI روی PR سبز.

## ۶. پلن کامیت (پیشنهادی)
1. `chore(app): scaffold Laravel project without starter kit`
2. `build(db): configure pgsql with UTC session and enable pg_trgm`
3. `build(cache): configure Redis for session, cache and queue with Horizon`
4. `feat(support): add joorsa config file and env example`
5. `feat(i18n): publish Persian lang files and remove English`
6. `build(frontend): add Vite with Tailwind v4 and Alpine CSP build`
7. `feat(support): add module service provider and route groups`
8. `chore(modules): create module directory skeleton`
9. `feat(support): add healthz endpoint`
10. `feat(security): add security headers and CSP middleware`
11. `ci: add Pint, Larastan, Pest and architecture tests`
12. `ci: add GitHub Actions workflow`
13. `docs: add developer README`

## ۷. DemoSeeder
کلاس خالی `Database\Seeders\DemoSeeder` با کامنت توضیح (بخش‌های بعدی اضافه می‌کنند) و دستور `php artisan joorsa:demo` که فقط در `local`/`testing` اجرا می‌شود.

## ۸. سوال‌های باز / فرض‌ها
- فرض: Postgres با `pg_trgm` در دسترس است؛ اگر کاربر دیتابیس مجوز extension ندارد، به کاربر اطلاع بده (نه اینکه دور بزنی).
- فرض: `/` فعلاً صفحه ساده است. اگر شک داشتی، نه سوال بپرس نه صفحه زیبا بساز.
