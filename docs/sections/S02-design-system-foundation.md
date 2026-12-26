# S02 — سیستم طراحی A: پایه و فرم‌ها

| | |
|---|---|
| **شناسه / برنچ** | `S02` · `feat/s02-ds-foundation` |
| **فاز / حجم** | 1A · L |
| **وابسته به** | S01 |
| **ماژول‌ها** | `Support`، فقط `resources/*` |
| **مطالعه اجباری** | `00-MASTER.md` (N1–N10، بخش‌های ۹ و ۱۱)، **`01-DESIGN-SYSTEM.md` کامل**، `02-COPY-GUIDE.md` (بخش‌های ۱ و ۴: فیلدها و خطاها) |

## ۱. هدف
زبان بصری و سازوکار فرم‌ها را یک‌بار و درست می‌سازد تا همه صفحه‌های بعدی فقط با کامپوننت‌ها ساخته شوند: توکن‌ها، فونت، برند، آیکون، دکمه، فیلدها و **سیستم یکپارچه اعتبارسنجی و خطا** (اسکرول به فیلد، جلوگیری از دوبار ارسال).

## ۲. خارج از محدوده
لایه‌ها و بازخورد (S03)، انتخابگر/تاریخ/آپلود و قالب‌های صفحه (S04)، helperهای PHP فارسی (S05).

## ۳. کارها

### ۳.۱ توکن‌ها و Tailwind
- در `resources/css/app.css`: بلوک `:root` **دقیقاً** از `01` بخش ۲ (همه متغیرها). سپس `@theme inline` با نگاشت **نام‌های ثابت زیر** (همه بخش‌ها از همین نام‌ها استفاده می‌کنند):

| ابزار Tailwind | متغیر |
|---|---|
| `primary`, `action`, `action-hover`, `action-pressed`, `action-subtle` | `--brand-primary`, `--brand-action`, `--action-hover`, `--action-pressed`, `--action-subtle` |
| `growth`, `growth-subtle` | `--brand-growth`, `--growth-subtle` |
| `main`, `surface`, `subtle` (پس‌زمینه) | `--bg-main`, `--bg-surface`, `--bg-subtle` |
| `ink`, `ink-2`, `ink-subtle`, `ink-disabled` (متن) | `--text-primary`, `--text-secondary`, `--text-on-subtle`, `--text-disabled` |
| `line`, `field` (کادر) | `--border-default`, `--border-input` |
| `success`, `success-soft`, `success-line` و همین‌طور `warning-*`, `danger-*`, `info-*`, `neutral-*` | `--success-fg/-bg/-border` … |
| شعاع‌ها: `rounded-card`, `rounded-button`, `rounded-field`, `rounded-sheet`, `rounded-pill` | `--radius-*` |
| فونت: `font-sans` | `Vazirmatn, system-ui, "Segoe UI", Tahoma, sans-serif` |

  مثال استفاده: `bg-surface text-ink border-line rounded-card`. هیچ hex مستقیم در view/کامپوننت.
- **شکستگی‌ها:** `sm` 30rem (480)، `md` 48rem (768)، `lg` 64rem (1024)، `xl` 80rem (1280)؛ `2xl` حذف.
- **اندازه متن** (`rem`): `text-caption` 0.75، `text-small` 0.8125، `text-body` 0.9375، `text-control` 1، `text-title-sm` 1، `text-title` 1.125، `text-heading` 1.375، `text-display` 1.75؛ با ارتفاع خط‌های جدول `01` بخش ۳ (بدنه ۱.۸، کنترل‌ها ۱.۵، عنوان‌ها ۱.۴ تا ۱.۶).
- سایه‌ها: `shadow-soft` (`--shadow-sm`) و `shadow-float` (`--shadow-md`) فقط برای sheet/popover.
- بخش `@layer base`: reset کامل (طبق چک‌لیست `01` بخش ۱۱): فونت `inherit` و `appearance: none` برای `button/input/select/textarea`، `-webkit-text-size-adjust: 100%`، `-webkit-tap-highlight-color: transparent`، `touch-action: manipulation` روی کنترل‌ها، `color-scheme: light`، پس‌زمینه `bg-main` و رنگ `ink`، `::selection` اختصاصی، `scrollbar-width: thin` + `scrollbar-color`، `::placeholder` با `ink-2`، **سبک `autofill`** (`:-webkit-autofill` هم‌رنگ فیلد با inset box-shadow)، `:focus-visible` سراسری (حلقه ۲px `--focus-ring` با offset ۲px)، `hr`، `details/summary` (نشانگر اختصاصی)، `img` با `max-width:100%`، `@media (prefers-reduced-motion: reduce)` برای خاموش‌کردن انتقال‌ها.

### ۳.۲ فونت
- `scripts/build-fonts.mjs` (اجرا در `npm run build:fonts` و پیش از `build`): از `node_modules/vazirmatn/misc/Farsi-Digits/fonts/webfonts/Vazirmatn-FD-{Regular,Medium,Bold}.woff2` می‌خواند و با `subset-font` (devDependency) طبق `01` بخش ۳ subset می‌کند و در `resources/fonts/vazirmatn-fd-{400,500,700}.woff2` می‌نویسد. گزارش اندازه چاپ شود؛ اگر یک وزن > ۵۰KB شد یا subset شکست خورد، فایل کامل جایگزین و هشدار چاپ شود.
- `@font-face` برای ۳ وزن با `font-display: swap`. کامپوننت `<x-head.fonts />` برای `preload` وزن‌های ۴۰۰ و ۷۰۰ (`as="font" type="font/woff2" crossorigin`).

### ۳.۳ برند
- فایل‌های لوگو کاربر در `resources/brand/` هستند. `scripts/build-brand.mjs` با `sharp` (devDependency) تولید می‌کند و خروجی را در `resources/images/brand/` می‌گذارد (Vite هش می‌دهد؛ در `app.js` با `import.meta.glob` ثبت شود):
  - لوگوی افقی رنگی: WebP در عرض‌های ۲۴۰ و ۳۶۰ (برای `srcset`)، **هر کدام ≤ ۱۵KB**؛ نسخه تیره (`07`) هم‌چنین.
  - نماد (`04`): WebP عرض ۹۶ و ۱۹۲، ≤ ۶KB.
  - `public/favicon.ico` (از `17`)، `favicon-32.png`, `favicon-48.png`، `apple-touch-icon.png` (180)، `icons/icon-192.png`, `icons/icon-512.png` (از `13`/`12`؛ آیکون‌های PWA ماسکابل‌اند).
- کامپوننت `<x-brand.logo variant="horizontal|symbol|dark" :height="…" />` با `width/height` صریح (جلوگیری CLS)، `srcset`, `alt="جورسا"`, `decoding="async"`.
- کامپوننت `<x-head.icons />` برای `<link rel="icon">`, `apple-touch-icon` و (آماده برای S20) `manifest`.

### ۳.۴ آیکون
- `scripts/build-icons.mjs`: فهرست `resources/icons/icons.list.json` را از پکیج `lucide-static` (devDependency) به `resources/icons/*.svg` کپی می‌کند. **اگر نامی در نسخه نصب‌شده نبود، build شکست بخورد و نام‌های ناموجود را چاپ کند** (نزدیک‌ترین را پیشنهاد کن؛ تصمیم با خود ابزار و ذکر در خلاصه).
- فهرست اولیه: همه آیکون‌های جدول `01` بخش ۵ + `pencil-line, hourglass, package-check, timer-off, eye-off, chevron-down, chevron-up, chevron-left, chevron-right, arrow-left, loader-circle, file-text, image, inbox, circle-alert`.
- `<x-icon name="pencil" size="20" class="" flip />`: SVG را inline و با memo ایستا (یک‌بار خواندن فایل در هر درخواست) رندر می‌کند؛ `stroke="currentColor"`, `stroke-width=1.75`, `aria-hidden="true"`, `focusable="false"`؛ پراپ `flip` کلاس `rtl:-scale-x-100` می‌دهد. نام ناموجود: در local استثنا، در production SVG خالی + لاگ.

### ۳.۵ کامپوننت‌های Blade (`resources/views/components/ui/`)
هر کامپوننت attribute‌های اضافی (`$attributes`) را merge می‌کند و `aria-*` را درست تنظیم می‌کند.

| کامپوننت | ویژگی‌ها |
|---|---|
| `ui.button` | `variant` (`primary|secondary|ghost|danger`)، `type` (پیش‌فرض `button`؛ ارسال فرم صریحاً `submit`)، `icon`, `icon-end`, `href` (رندر `<a>` با همان ظاهر)، `loading` (Alpine‌پذیر: اسپینر `loader-circle` + `aria-busy` + غیرفعال)، ارتفاع ۴۸، شعاع `rounded-button`، حالت pressed (`scale-[.98]` + رنگ pressed)، disabled |
| `ui.icon-button` | `icon` و **`label` اجباری** (→ `aria-label` و `data-tooltip` برای S03)، `variant` (`ghost|secondary|danger|primary`)، ۴۸×۴۸، بدون متن دیده‌شده. اگر `label` نبود استثنا بده |
| `ui.field` | wrapper: `label` (همیشه دیده شود)، `hint`، `error`، `required` (علامت + `required`)، `id` خودکار، `aria-describedby` به hint و error، پیام خطا با آیکون `circle-alert` و رنگ `danger`. فاصله برچسب↔فیلد < فاصله گروه‌ها |
| `ui.input` | `type` (`text|password|email|search`)، فونت ≥ ۱۶، کادر `border-field`، فوکوس حلقه، حالت خطا (کادر + آیکون + متن)، `dir` مناسب، `inputmode/enterkeyhint/autocomplete` از پراپ‌ها؛ برای شناسه‌ها `autocapitalize=off autocorrect=off spellcheck=false` |
| `ui.password-input` | مثل input + دکمه آیکونی نمایش/پنهان (`eye`/`eye-off`، `aria-pressed`)، `autocomplete=current-password|new-password`، paste آزاد |
| `ui.phone-input` | `type=text inputmode=tel autocomplete=tel dir=ltr`، نرمال‌سازی زنده (بخش ۳.۶)، `name` مقدار نرمال‌شده می‌فرستد |
| `ui.money-input` | `inputmode=numeric`، جداکننده `٬` زنده، پسوند «تومان»، مقدار خام عدد صحیح در `<input type=hidden name>`، حداکثر ۱۲ رقم |
| `ui.textarea` | رشد خودکار تا `max-rows`، `resize:none` با رشد خودکار جایگزین، شمارنده فقط وقتی `maxlength` هست |
| `ui.checkbox` / `ui.radio` / `ui.switch` | `<input>` واقعی با `appearance:none` و رسم اختصاصی (تیک با SVG data-URI)، هدف لمسی ۴۸، برچسب کلیک‌پذیر، حالت خطا؛ سوییچ با `role="switch"` |
| `ui.form` | `<form novalidate>`، `@csrf` و spoofing متد، `x-data="uiForm"`، پراپ `ajax`، `scroll-offset`، اسلات `alert`، خلاصه خطا |
| `ui.alert` | `tone` (`success|warning|danger|info|neutral`)، `title`, `icon` خودکار از tone، متن، اسلات اقدام، `role=status` (danger: `role=alert`)، رنگ از توکن‌های سیستمی |
| `ui.error-summary` | وقتی ≥ ۳ خطا؛ لینک به هر فیلد |

### ۳.۶ JavaScript (`resources/js/`)
- **`lib/persian.js`:** `toLatinDigits`, `normalizePhone` (ارقام فارسی/عربی→لاتین؛ حذف فاصله/خط تیره؛ `+98`/`0098`/`98` ابتدایی و ۱۰ رقمی شروع با ۹ → `09…`)، `isIrMobile` (`/^09\d{9}$/`)، `formatMoney` (جداکننده `٬`)، `normalizeText` (ی/ي، ک/ك، نیم‌فاصله، ارقام، trim) برای جستجو.
- **`lib/http.js`:** `http.get/post/put/delete(url, {json, form, signal, timeout=15000})`؛ هدرهای `X-CSRF-TOKEN` (از meta)، `Accept: application/json`، `X-Requested-With`؛ **قرارداد خطا** (MASTER بخش ۹) به `HttpError { kind, status, code, message, fields, errorId, retryAfter }` با `kind ∈ validation|auth|forbidden|not_found|conflict|session|rate_limited|offline|timeout|server|unknown`. قطع شبکه (`TypeError` یا `navigator.onLine=false`) ⇒ `offline`؛ زمان‌سنج ⇒ `timeout`. با `419`: یک‌بار `GET /csrf-token`، تازه‌سازی meta، و تکرار درخواست. رویداد `joorsa:network` (`online`/`offline`) روی `window`.
- **`components/ui-form.js`:** منطق بخش ۴. **`phone-input.js`, `money-input.js`, `password-toggle.js`, `textarea-grow.js`, `switch.js`** (در صورت نیاز).
- مسیر `GET /csrf-token` (ماژول `Support`، `public`، فقط JSON `{token}`، rate limit، `Cache-Control: no-store`).
- فرهنگ‌نامه متن‌های کلاینت: `<x-head.i18n />` یک `<script type="application/json" id="i18n">` با زیرمجموعه `lang/fa/validation.php` (`client.*`) و `lang/fa/errors.php` می‌سازد؛ JS فقط از آن می‌خواند (بدون متن ثابت در JS).

### ۳.۷ سازوکار صفحه راهنما
گروه مسیر `/_ui` فقط وقتی `app()->isLocal()` (در بقیه محیط‌ها ۴۰۴). صفحه ایندکس + صفحه `forms` که همه کامپوننت‌های S02 را با همه حالت‌ها (default، focus، error، disabled، loading) نشان می‌دهد؛ S03 و S04 صفحه‌های خودشان را اضافه می‌کنند.

## ۴. رفتار `ui-form` (دقیق)
1. فرم `novalidate`؛ حباب‌های مرورگر هرگز.
2. قوانین کلاینت از attribute `data-rules` (`required|phone|min:8|max:50|numeric|postal_code|match:#other|integer|gt:0`)؛ پیام‌ها از فرهنگ‌نامه.
3. **زمان اعتبارسنجی:** روی `blur` (فقط بعد از اولین تعامل با فیلد) و `submit`. با `input` خطای همان فیلد، اگر اصلاح شد، پاک می‌شود. اعتبارسنجی هنگام بارگذاری ممنوع.
4. دکمه ارسال قبل از ارسال **غیرفعال نمی‌شود**؛ بعد از ارسال معتبر `loading` و غیرفعال می‌شود. در `pageshow` (بازگشت از bfcache) وضعیت ریست شود.
5. **شکست ارسال** (کلاینت، پاسخ ۴۲۲، یا بارگذاری صفحه با `$errors` سمت سرور): الگوریتم ۷‌مرحله‌ای `01` بخش ۷ — جمع فیلدهای نامعتبر به ترتیب DOM، باز کردن تاشو/تب، اسکرول به اولین فیلد (`scrollIntoView block:center`، نرم مگر reduced-motion) با `scroll-margin` برای هدر و نوار پایین/کیبورد (`visualViewport`)، فوکوس با `preventScroll`، هایلایت ۱.۵ ثانیه‌ای، خلاصه خطا برای ≥ ۳ مورد، `aria-live=polite`. خطای غیرفیلدی ⇒ `ui.alert` بالای فرم و اسکرول به آن.
6. حالت `ajax`: ارسال با `http.js`؛ ۴۲۲ نگاشت به فیلدها؛ سایر خطاها طبق جدول `01` بخش ۷ (۴۱۹ با حفظ ورودی و دکمه «ادامه»، ۴۲۹ با شمارش معکوس، offline/timeout با «تلاش دوباره»، ۵xx با شناسه خطا).
7. هشدار خروج از فرم تغییر‌کرده (`beforeunload` فقط وقتی تغییر هست و `data-warn-unsaved`).

## ۵. حالت‌ها
هر کامپوننت: default، hover (فقط `pointer: fine`)، pressed، `focus-visible`، disabled، error، loading (دکمه). فرم: idle، validating، submitting، error، success. **نمایش در `/_ui/forms`.**

## ۶. متن‌ها
کلیدهای `lang/fa/validation.php` بخش `client` (required, phone, min, max, numeric, postal_code, match, integer, gt) هم‌معنی پیام‌های سرور (`02` بخش ۴) و `ui.php` برای: نمایش/پنهان رمز، «تلاش دوباره»، «ادامه»، «N مورد نیاز به اصلاح دارد»، «تومان»، خطاهای شبکه. `aria-label`ها فارسی.

## ۷. امنیت و عملکرد
- هیچ منبع خارجی؛ CSP رعایت شود (بدون inline script؛ منطق در کامپوننت‌های Alpine ثبت‌شده).
- بودجه: `app.css` ≤ ۲۰KB gz و `app.js` (Alpine CSP + کامپوننت‌ها) ≤ ۳۰KB gz در این مرحله؛ فونت‌ها طبق `01`. گزارش اندازه در خلاصه تحویل.
- `/csrf-token` بدون کش و با rate limit؛ توکن در URL/لاگ نیاید.

## ۸. معیارهای پذیرش
- [ ] `/_ui/forms` در ۳۶۰، ۳۹۰، ۷۶۸، ۱۲۸۰ بدون اسکرول افقی و بدون هیچ ظاهر پیش‌فرض مرورگر (مطابق چک‌لیست `01` بخش ۱۱) رندر می‌شود.
- [ ] تمام جفت‌رنگ‌های متن/پس‌زمینه از توکن‌ها می‌آیند و کنتراست‌های جدول `01` رعایت شده (`ink-2` روی `subtle` استفاده نشده).
- [ ] ارسال فرم نمونه با ۴ فیلد خراب: به اولین فیلد خراب اسکرول و فوکوس می‌شود، خلاصه خطا نمایش می‌یابد، با اصلاح هر فیلد خطایش پاک می‌شود و فقط بعد از ارسال معتبر دکمه loading می‌شود (دوبار کلیک یک درخواست می‌فرستد).
- [ ] ورودی شماره: «۰۹۱۲ ۳۴۵-۶۷۸۹»، «+98 912 345 6789»، «9123456789» همه به `09123456789` نرمال می‌شوند؛ «۰۹۱۲۳» خطای فارسی دقیق می‌دهد.
- [ ] ورودی مبلغ با تایپ `1200000` نمایش `۱٬۲۰۰٬۰۰۰` و مقدار hidden `1200000` دارد.
- [ ] هر `ui.icon-button` بدون `label` استثنا می‌دهد؛ هیچ دکمه آیکونی بدون `aria-label` وجود ندارد.
- [ ] ۴۱۹/۴۲۹/offline/timeout در `http.js` با سناریوی شبیه‌سازی‌شده در `/_ui/forms` رفتار صحیح و متن فارسی دارند.
- [ ] اندازه لوگو و فونت‌ها در بودجه؛ هیچ درخواست خارجی؛ `npm ls vue` خالی؛ `composer check` سبز.
- [ ] با `prefers-reduced-motion: reduce` هیچ انیمیشن یا اسکرول نرم اجرا نمی‌شود.

## ۹. پلن کامیت (پیشنهادی)
1. `feat(ui): add design tokens and Tailwind theme mapping`
2. `feat(ui): add base layer reset and focus styles`
3. `build(ui): add font subsetting pipeline for Vazirmatn FD`
4. `build(ui): add brand asset optimization pipeline`
5. `build(ui): add Lucide icon pipeline and x-icon component`
6. `feat(ui): add button and icon-button components`
7. `feat(ui): add field wrapper and text inputs`
8. `feat(ui): add phone and money inputs with normalization`
9. `feat(ui): add checkbox, radio and switch`
10. `feat(ui): add alert and error summary`
11. `feat(ui): add http client with unified error contract`
12. `feat(ui): add ui-form with validation timing and scroll-to-error`
13. `feat(support): add csrf-token endpoint`
14. `feat(ui): add local-only style guide for forms`
15. `style(ui): polish states and spacing` (در صورت نیاز)

## ۱۰. سوال‌های باز / فرض‌ها
- فرض: `subset-font` و `sharp` در محیط build نصب می‌شوند. اگر نشد، fallback بخش ۳.۲ و اطلاع در خلاصه.
- فرض: اگر نام آیکونی در Lucide تغییر کرده، معادل نزدیک انتخاب و در خلاصه جدول «نام قدیم ← جدید» گزارش شود.
