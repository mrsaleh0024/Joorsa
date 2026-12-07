# جورسا (Joorsa)

موتور هوشمند افزایش فروش و سود برای فروشنده‌های چت‌محور. مستندات کامل محصول و قواعد توسعه در پوشه `docs/` است؛ قبل از هر کاری `docs/00-MASTER.md` را بخوانید.

## پیش‌نیازها

| ابزار | نسخه | توضیح |
|---|---|---|
| PHP | ≥ 8.3 | با اکستنشن‌های `pdo_pgsql`, `redis` (phpredis), `gd`, `intl`, `mbstring`, `bcmath`, `zip` |
| Composer | ≥ 2.7 | |
| Node.js | ≥ 20 | همراه npm |
| PostgreSQL | ≥ 16 | با اکستنشن `pg_trgm` (نکته پایین) |
| Redis | ≥ 7 | برای نشست، کش و صف (Horizon) |

## راه‌اندازی محلی

### راه سریع (ویندوز)

فایل `dev.cmd` را دوبار کلیک کنید: پیش‌نیازها را چک می‌کند، همه وابستگی‌ها (Composer، npm) را نصب می‌کند، فایل `.env` و کلید را می‌سازد، در صورت نیاز PostgreSQL و Redis را با Docker بالا می‌آورد، مایگریشن و بیلد را اجرا می‌کند و سرورها (سایت، Vite، Horizon) را در پنجره‌های جدا باز می‌کند. جز این، چیز دیگری لازم نیست.

پیش‌نیازها: PHP ≥ 8.3، Composer، Node ≥ 20 و (اختیاری) Docker Desktop.

### دستی

```bash
# ۱) دیتابیس‌ها (اختیاری؛ یا سرویس‌های خودتان را راه بیندازید)
docker compose -f compose.dev.yml up -d

# ۲) نصب و پیکربندی
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate

# ۳) فرانت‌اند و اجرا
npm install
npm run dev      # در ترمینال جدا
php artisan serve
php artisan horizon   # در ترمینال جدا (صف)
```

داشبورد Horizon فقط در محیط `local` در دسترس است (`/horizon`).

> **نکته pg_trgm:** اولین migration دستور `CREATE EXTENSION IF NOT EXISTS pg_trgm` را اجرا می‌کند که به دسترسی بالاتر (superuser یا مجوز نصب extension) نیاز دارد. اگر کاربر دیتابیس شما این دسترسی را ندارد، یک‌بار به‌صورت دستی توسط DBA اجرا شود:
> ```sql
> CREATE EXTENSION IF NOT EXISTS pg_trgm;
> ```

## دستورها

| دستور | کار |
|---|---|
| `composer lint` | بررسی استایل کد با Pint |
| `composer analyse` | تحلیل ایستا با Larastan (سطح ۶) |
| `composer test` | اجرای Pest (تست‌های Feature، Unit و معماری) |
| `composer check` | هر سه مورد بالا با هم |
| `npm run dev` / `npm run build` | سرور توسعه / بیلد Vite |

> برای اجرای `composer test` باید یک‌بار `npm run build` زده باشید (یا سرور `npm run dev` روشن باشد)، چون تست صفحه اصلی به فایل‌های بیلدشده نیاز دارد. تست‌ها به PostgreSQL و Redis در حال اجرا نیاز دارند (`compose.dev.yml`).

## ساختار پروژه

```
app/Modules/<نام ماژول>/   # هر ماژول: Actions، Contracts، DTOs، Enums،
                           # Events، Http، Jobs، Listeners، Models،
                           # Policies، Queries، Services، routes/
docs/                      # مستندات توسعه (MASTER و فایل‌های هر بخش)
lang/fa/                   # تنها زبان برنامه؛ متن‌ها فقط از اینجا می‌آیند
resources/{icons,fonts,brand}/   # آیکون‌ها، فونت‌ها (S02)، فایل‌های برند خام
resources/views/modules/   # صفحه‌های هر ماژول
```

- مسیرهای HTTP فقط داخل ماژول‌ها تعریف می‌شوند (`routes/public.php`, `auth.php`, `app.php`, `admin.php`).
- خواندن `env()` فقط داخل `config/` مجاز است (تست معماری آن را چک می‌کند).
- هیچ Vue/Livewire/Inertia در پروژه نیست؛ فرانت‌اند Blade + Tailwind v4 + Alpine.js (نسخه CSP) است.
- `/healthz` سلامت سرویس را بدون جزئیات فنی برمی‌گرداند.

## CI

روی هر Pull Request و پوش به `main` اجرا می‌شود: نصب کامل، بیلد فرانت، Pint، Larastan، Pest (شامل تست‌های معماری) و `composer audit` — با سرویس‌های postgres:16 و redis:7.
