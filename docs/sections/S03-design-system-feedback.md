# S03 — سیستم طراحی B: لایه‌ها و بازخورد

| | |
|---|---|
| **شناسه / برنچ** | `S03` · `feat/s03-ds-feedback` |
| **فاز / حجم** | 1A · M |
| **وابسته به** | S02 |
| **ماژول‌ها** | `Support`، فقط `resources/*` |
| **مطالعه اجباری** | `00-MASTER.md` (N3, N6, N8, N9، بخش ۱۱)، `01-DESIGN-SYSTEM.md` (بخش‌های ۵، ۶، ۸، ۹، ۱۰)، `02-COPY-GUIDE.md` (بخش‌های ۱، ۴: حالت‌های خالی، موفقیت‌ها، تأیید مخرب) |

## ۱. هدف
همه چیزهایی که روی صفحه «باز می‌شوند» یا «خبر می‌دهند» را یک‌بار و با عناصر بومی مرورگر (ولی کاملاً با ظاهر اختصاصی) می‌سازد: dialog/sheet/تأیید، منو، tooltip، toast، حالت خالی، اسکلت، بج، چیپ، تب و دکمه کپی.

## ۲. خارج از محدوده
انتخابگر/combobox، تقویم، آپلودر، قالب‌های صفحه و صفحه‌های خطا (S04). `ui.alert` در S02 ساخته شده است.

## ۳. کارها

### ۳.۱ Dialog، Bottom Sheet و تأیید (`<dialog>` بومی)
- **`ui.dialog`** پراپ‌ها: `id`, `title` (→ `aria-labelledby` و `h1` داخل dialog)، `variant` (`auto|sheet|modal`؛ `auto`: موبایل sheet، از `md` به بالا modal وسط‌چین)، `dismissible` (پیش‌فرض true)، اسلات‌های `body` و `footer`.
- **قواعد اجباری** (راهنمای dialog پلتفرم):
  - باز شدن با `showModal()` یا اعلانی `command="show-modal" commandfor="…"` روی `<button>`؛ **بدون** `role="dialog"`، `aria-modal`، focus-trap یا `Esc` دستی، `inert` دستی.
  - **بهبود تدریجی:** اگر مرورگر `command/commandfor` ندارد (`!('commandForElement' in HTMLButtonElement.prototype)`)، یک fallback ≤ ۲۰ خطی در `lib/invokers.js` همان کار را با `click` انجام دهد.
  - `closedby="any"` برای بسته‌شدن با کلیک بیرون؛ در مرورگرهای بدون پشتیبانی fallback کوچک بر اساس **موقعیت اشاره‌گر** (نه `event.target`).
  - CSS اجباری: `dialog:modal { overscroll-behavior: contain }` و `dialog::backdrop { overflow: hidden; overscroll-behavior: contain }`. قفل اسکرول با `overflow` یا `position: fixed` روی `html/body` ممنوع.
  - **`display` را به‌صورت کلی روی `dialog` تنظیم نکن**؛ فقط روی `dialog[open]`.
  - فوکوس اولیه با `autofocus` روی کنترل اصلی؛ در تأیید مخرب روی دکمه **امن** (انصراف). بازگرداندن فوکوس را مرورگر انجام می‌دهد.
- **ظاهر:** sheet موبایل چسبیده پایین، گوشه‌های بالا `rounded-sheet`، دستگیره بصری کوچک (تزئینی، `aria-hidden`)، padding شامل `env(safe-area-inset-bottom)`، حداکثر ارتفاع ۸۵ ویژوال‌ویوپورت با اسکرول داخلی؛ modal دسکتاپ عرض ۴۸۰ (قابل‌تنظیم `size`). `::backdrop` رنگ `--overlay`. انیمیشن باز شدن کوتاه (`--dur-base`، slide-up/fade) با keyframes روی `[open]`؛ `prefers-reduced-motion` ⇒ بدون انیمیشن. دکمه بستن آیکونی (`x`) با `label`.
- **`ui.confirm`** + API جاوااسکریپتی `window.joorsa.confirm({ title, body, confirmLabel, tone: 'danger'|'primary', cancelLabel }) → Promise<boolean>` با **یک dialog سراسری** (`<x-ui.confirm-host />` که در layoutها قرار می‌گیرد؛ S04 در layoutها می‌گذارد). نتیجه از `dialog.returnValue`؛ بعد از خواندن reset (`''` = بدون انتخاب ⇒ `false`). دکمه امن: «انصراف» (فوکوس اولیه)، دکمه خطر اول ردیف تا زیر نشانگر جابه‌جا نشود.
- **اعلانی روی فرم‌ها و دکمه‌ها:** attribute‌های `data-confirm-title`, `data-confirm-body`, `data-confirm-label`, `data-confirm-tone` روی `<form>` یا `<button type=submit>`: submit را قطع، `joorsa.confirm` را باز و در صورت تأیید ادامه می‌دهد (`requestSubmit`).
- **فرم تغییر‌کرده در sheet:** `closedby="none"` + `cancel` handler با پیام «تغییراتتون ذخیره نشده» و گزینه‌های «ماندن/خروج» (متن `02`).

### ۳.۲ Popover: منو و Tooltip
- **`ui.menu`:** `trigger` = `ui.icon-button` (آیکون `ellipsis` یا دلخواه)، لیست با attribute `popover`، آیتم‌ها دکمه/لینک واقعی با آیکون + متن، آیتم خطرناک با tone `danger`، جداکننده. دسترسی: `aria-haspopup`, `aria-expanded`، کیبورد: ↑↓ Home End، `Esc` (بومی)، فوکوس به اولین آیتم هنگام باز شدن. **موقعیت‌دهی** با JS کوچک (≤ ۶۰ خط) روی رویداد `toggle`: زیر trigger، هم‌تراز با لبه `start` (RTL)، **flip** به بالا در نبود جا و جلوگیری از بیرون‌زدگی از ویوپورت. در موبایل اگر آیتم‌ها > ۶ بود به‌صورت sheet باز شود (`variant="auto"`).
- **`ui.tooltip` سراسری:** با `[data-tooltip]` (که `ui.icon-button` از `label` پر می‌کند) کار می‌کند؛ **یک** عنصر popover مشترک (`popover=manual`) که فقط وقتی `matchMedia('(pointer: fine)')` درست است با `hover` (تأخیر ۴۰۰ms) یا `focus-visible` نمایش می‌دهد؛ با `Esc`، blur و خروج اشاره‌گر پنهان می‌شود؛ متن از `data-tooltip`؛ جهت: بالا، با flip. **`title` ممنوع.** در لمسی هرگز نمایش داده نمی‌شود.

### ۳.۳ Toast
- **`<x-ui.toast-host />`** (در layoutها): ظرف `popover=manual` بالای صفحه زیر safe-area، حداکثر ۳ toast هم‌زمان، `aria-live=polite` (`danger`: `role=alert`).
- API: `window.joorsa.toast({ type, message, action?: {label, event}, duration? })`. `type ∈ success|info|warning|danger`؛ مدت: ۴ ثانیه (danger: تا بسته شدن دستی)، توقف تایمر با hover/focus، دکمه بستن آیکونی. **اقدام برگشت (Undo):** دکمه متنی داخل toast که رویداد سفارشی `joorsa:toast-action` را فرا می‌خواند.
- **Flash سمت سرور:** `session('toast')` (و `with('toast', [...])` روی redirect) به‌صورت JSON در host رندر و هنگام بارگذاری نمایش داده شود. helper Blade/PHP: `toast('success', 'ذخیره شد')` در ماژول `Support` (تابع کمکی ساده).
- **خطا هرگز فقط در toast نیست** (قاعده `01`): toast خطا فقط تکمیل‌کننده است؛ همیشه نمایش inline هم وجود دارد.
- یکی‌سازی با `http.js`: `joorsa:network` ⇒ در S04 با banner نشان داده می‌شود؛ toast برای اینها استفاده نشود.

### ۳.۴ حالت خالی، اسکلت، بج، چیپ، تب، کپی
- **`ui.empty-state`:** `illustration` (`invoice|users|box|search|inbox|alert`)، `title`، `body`، اسلات اقدام. تصویرسازی‌ها inline SVG تک‌رنگ مینیمال (`currentColor` + پر `bg-subtle`)، هر کدام ≤ ۱.۵KB در `components/ui/illustrations/*.blade.php`، `aria-hidden`. متن‌ها فقط از `lang`.
- **`ui.skeleton`:** `variant` (`line|circle|row|card`)، عرض/ارتفاع، رنگ `subtle`، **بدون shimmer سنگین**: تغییر ملایم opacity (۰٫۶ ↔ ۱) و با `prefers-reduced-motion` ثابت. `aria-hidden` و ظرف `aria-busy`.
- **`ui.badge`:** `tone` (`success|warning|danger|info|neutral|action|growth`)، `icon` اختیاری (برای tone‌های وضعیتی **اجباری**؛ N8)، متن. رنگ‌ها از توکن‌های سیستمی؛ `growth` فقط برای ارزش مثبت. (نگاشت وضعیت فاکتور/فرصت در بخش‌های مربوط.)
- **`ui.chip` و `ui.chip-group`:** `button`/`a`/`checkbox` معنایی؛ حالت انتخاب `action-subtle` + آیکون `check` (نه فقط رنگ)؛ `chip-group` با `mode` (`single|multi`) و ورودی‌های hidden برای فرم؛ قابلیت `removable` (آیکون `x` با label)؛ اسکرول افقی در موبایل با fade لبه (بدون نوار اسکرول پیش‌فرض)؛ هدف لمسی ۴۸.
- **`ui.tabs` و `ui.segmented`:** `role=tablist/tab/tabpanel`, `aria-selected`, کیبورد (←→ در RTL درست جهت‌دار، Home، End)، نشانگر انتخاب با خط/پس‌زمینه **و** وزن متن (نه فقط رنگ)؛ `segmented` برای ≤ ۴ گزینه؛ تب‌ها اختیاراً `hash`-sync با `#name` ساده.
- **`ui.copy-button`:** `ui.icon-button` با `copy`؛ `navigator.clipboard.writeText` و fallback برای محیط‌های ناامن/قدیمی (textarea پنهان + `select()` + `execCommand('copy')`)؛ بازخورد: آیکون به `check` برای ۱٫۵ ثانیه + toast «کپی شد»؛ شکست ⇒ toast خطای شفاف «کپی نشد؛ متن رو دستی انتخاب کنید».

### ۳.۵ صفحه راهنما
به `/_ui` صفحه `feedback` (dialog/sheet/confirm، menu، tooltip، toast با همه tone‌ها و undo، empty-state با همه تصویرها، skeleton، badge، chip، tabs، segmented، copy) اضافه شود.

## ۴. حالت‌ها
هر کامپوننت: default، hover (`pointer: fine`)، pressed، `focus-visible`، disabled، و در صورت ناهمگام: loading/خطا. dialog: بسته/باز/تغییر‌کرده. toast: ورود/توقف/خروج.

## ۵. متن‌ها
`lang/fa/ui.php`: «انصراف»، «تأیید»، «بستن»، «ماندن»، «خروج»، «کپی شد»، «کپی نشد؛ متن رو دستی انتخاب کنید»، «برگرد»، «تغییراتتون ذخیره نشده. خارج بشید؟»، `aria-label`ها (بستن، بیشتر، …). همه از `02`؛ هیچ متن ثابت در Blade/JS.

## ۶. امنیت و عملکرد
- هیچ `innerHTML` با داده کاربر؛ متن toast/confirm با `textContent`.
- CSP: بدون inline script؛ منطق در کامپوننت‌های ثبت‌شده.
- افزایش بودجه JS این بخش ≤ ۸KB gz؛ بدون کتابخانه. اسکلت‌ها و SVGها سبک.
- popover/dialog به لایه top-layer می‌روند، پس به `z-index` نیازی نیست.

## ۷. معیارهای پذیرش
- [ ] dialog در موبایل به‌صورت sheet و در ≥ ۷۶۸ modal است؛ با `Esc` و ژست بازگشت بسته می‌شود؛ اسکرول صفحه زیرش قفل است؛ فوکوس هنگام بستن به دکمه بازکننده برمی‌گردد؛ **هیچ `role="dialog"`/focus-trap دستی** در کد نیست.
- [ ] `joorsa.confirm` در همه حالت‌ها (تأیید، انصراف، `Esc`، کلیک بیرون) `Promise` درست برمی‌گرداند و `returnValue` بی‌نشت reset می‌شود.
- [ ] منو در لبه ویوپورت (بالا/پایین و چپ/راست) بیرون نمی‌زند؛ کیبورد کامل کار می‌کند؛ روی لمسی tooltip هرگز نمی‌آید؛ روی دسکتاپ با hover و focus می‌آید؛ هیچ `title` در DOM نیست.
- [ ] toast: حداکثر ۳ هم‌زمان، danger ماندگار، undo رویداد می‌فرستد، flash سرور بعد از redirect نمایش داده می‌شود، screen-reader اعلام می‌کند.
- [ ] هیچ وضعیتی فقط با رنگ بیان نشده (بج، چیپ، تب).
- [ ] `ui.copy-button` روی HTTPS و در fallback کار می‌کند و بازخورد دارد.
- [ ] با `prefers-reduced-motion` هیچ انیمیشنی اجرا نمی‌شود.
- [ ] همه نمونه‌ها در `/_ui/feedback` در ۳۶۰ و ۱۲۸۰ درست رندر می‌شوند؛ `composer check` و `npm run build` سبز؛ `npm ls vue` خالی.

## ۸. پلن کامیت (پیشنهادی)
1. `feat(ui): add native dialog component with sheet and modal variants`
2. `feat(ui): add confirm host and promise-based confirm API`
3. `feat(ui): add invoker fallback and light-dismiss fallback`
4. `feat(ui): add popover menu with viewport-aware positioning`
5. `feat(ui): add global tooltip for pointer-fine devices`
6. `feat(ui): add toast host with server flash support`
7. `feat(ui): add empty-state with illustrations and skeleton`
8. `feat(ui): add badge, chip group, tabs and segmented control`
9. `feat(ui): add copy button with clipboard fallback`
10. `feat(ui): add feedback page to local style guide`

## ۹. سوال‌های باز / فرض‌ها
- فرض: انیمیشن بسته‌شدن dialog لازم نیست (فقط باز شدن). اگر پیاده‌سازی با `@starting-style` ساده و پایدار بود اضافه شود و در خلاصه ذکر شود.
- فرض: تصویرسازی‌ها خیلی ساده‌اند (خطوط و شکل پایه)؛ طراحی گرافیکی پیچیده لازم نیست.
