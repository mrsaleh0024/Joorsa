<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Catalog Texts
    |--------------------------------------------------------------------------
    | The self-growing product list, the quick form, the price
    | history and the merge review (S10 section 8). Tone: شما, no
    | exclamation marks; "قیمت (تومان)" per the copy guide.
    |
    */

    'title' => 'محصولات',
    'count' => ':n محصول',

    'search.placeholder' => 'نام محصول',

    'filter.all' => 'همه',
    'filter.none' => 'بدون دسته',
    'filter.inactive' => 'غیرفعال',
    'filter.more' => 'دسته‌های بیشتر',

    'empty.title' => 'هنوز محصولی ندارید',
    'empty.body' => 'لازم نیست از اول لیست بسازید؛ با هر فاکتور خودش پر می‌شه.',
    'empty.cta' => 'افزودن محصول',
    'empty.filtered' => 'محصولی با این فیلتر پیدا نشد.',

    'create.title' => 'محصول جدید',
    'edit.title' => 'ویرایش محصول',
    'save' => 'ذخیره',

    'name.label' => 'نام محصول',
    'name.hint' => 'همون اسمی که روی فاکتور می‌نویسید',
    'price.label' => 'قیمت (تومان)',
    'price.hint' => 'آخرین قیمتی که فروختید؛ روی هر فاکتور می‌تونید عوضش کنید',
    'unit.label' => 'واحد',

    'unit.piece' => 'عدد',
    'unit.pack' => 'بسته',
    'unit.box' => 'جعبه',
    'unit.pair' => 'جفت',
    'unit.set' => 'ست',

    'category.label' => 'دسته',
    'category.hint' => 'اختیاری؛ برای دسته‌بندی مشتری‌ها بر اساس خریدشون به کار می‌آد',
    'category.placeholder' => 'مثلاً «لب»',
    'category.rename' => 'تغییر نام دسته',
    'category.rename_hint' => 'همه محصولات این دسته با هم عوض می‌شن.',

    'active.label' => 'فعال',
    'active.hint' => 'محصول غیرفعال در پیشنهادهای فاکتور نمی‌آد.',
    'active.deactivate' => 'غیرفعال کردن',
    'active.activate' => 'فعال کردن',

    'last_used' => 'آخرین استفاده: :time',
    'never_used' => 'هنوز در فاکتوری نیامده',

    'history.title' => 'تاریخچه قیمت',
    'history.empty' => 'هنوز تغییری در قیمت نبوده.',
    'history.row' => ':old ← :new',
    'history.initial' => 'قیمت اولیه: :new',

    'history.source.manual' => 'ثبت شما',
    'history.source.invoice' => 'از فاکتور',
    'history.source.import' => 'از ورود سوابق',
    'history.source.ai' => 'از متن (هوشمند)',

    'aliases.title' => 'نام‌های دیگر',
    'aliases.hint' => 'فاکتورهای با این نام‌ها هم به همین محصول وصل می‌شن.',

    'suggest.top' => 'پرتکرارها',
    'suggest.none' => 'محصولی با این نام نیست؛ با همین نام ثبت می‌شه.',

    'dup.banner' => ':n محصول شبیه هم پیدا شد',
    'dup.review' => 'بررسی',
    'dup.merge' => 'ادغام',
    'dup.distinct' => 'جدا هستند',
    'dup.title' => 'محصول‌های شبیه هم',
    'dup.body' => ':a و :b یکی هستند؟ با ادغام، تاریخچه و فاکتورها به یکی وصل می‌شن.',
    'dup.merge_title' => ':b با :a ادغام بشه؟',
    'dup.merge_body' => 'ادغام قابل برگشت نیست. نام «:b» هم برای فاکتورهای بعدی به «:a» وصل می‌شه.',
    'dup.merge_confirm' => 'ادغام کن',
    'dup.keeps' => 'این محصول نگه داشته می‌شه',

    'toast.saved' => 'ذخیره شد',
    'toast.merged' => 'محصول‌ها ادغام شدن',
    'toast.dismissed' => 'باشه، جدا می‌مونن',
    'toast.activated' => 'محصول فعال شد',
    'toast.deactivated' => 'محصول غیرفعال شد',

    'exists_open' => 'باز کردن محصول',

];
