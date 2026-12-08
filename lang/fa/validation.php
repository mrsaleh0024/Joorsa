<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of the messages here.
    |
    | Tone: "خودمونیِ محترمانه" — short, specific, blame-free (docs/02-COPY-GUIDE).
    |
    */

    'accepted' => ':attribute رو تأیید کنید.',
    'accepted_if' => 'وقتی :other برابر :value است، :attribute رو تأیید کنید.',
    'active_url' => ':attribute یک آدرس اینترنتی معتبر نیست.',
    'after' => 'تاریخ :attribute باید بعد از :date باشه.',
    'after_or_equal' => 'تاریخ :attribute باید بعد از :date یا با آن یکی باشه.',
    'alpha' => ':attribute فقط باید حرف داشته باشه.',
    'alpha_dash' => ':attribute فقط می‌تونه حرف، عدد، خط تیره و زیرخط داشته باشه.',
    'alpha_num' => ':attribute فقط می‌تونه حرف و عدد داشته باشه.',
    'any_of' => 'مقدار :attribute معتبر نیست.',
    'array' => ':attribute باید یک مجموعه باشه.',
    'array_keys' => ':attribute فقط می‌تونه این موارد رو داشته باشه: :values.',
    'ascii' => ':attribute فقط می‌تونه حروف و نشانه‌های استاندارد داشته باشه.',
    'base64' => ':attribute باید یک رشته Base64 معتبر باشه.',
    'before' => 'تاریخ :attribute باید قبل از :date باشه.',
    'before_or_equal' => 'تاریخ :attribute باید قبل از :date یا با آن یکی باشه.',
    'between' => [
        'array' => ':attribute باید بین :min و :max مورد باشه.',
        'file' => 'حجم :attribute باید بین :min و :max کیلوبایت باشه.',
        'numeric' => ':attribute باید عددی بین :min و :max باشه.',
        'string' => ':attribute باید بین :min و :max کاراکتر باشه.',
    ],
    'boolean' => ':attribute فقط می‌تونه درست یا نادرست باشه.',
    'can' => 'برای این مقدار از :attribute مجوز لازم رو ندارید.',
    'city_in_province' => 'شهر انتخاب‌شده در این استان نیست؛ دوباره انتخاب کنید.',
    'active_province' => 'استان انتخاب‌شده معتبر نیست.',
    'confirmed' => 'تکرار :attribute با مقدار واردشده یکی نیست.',
    'contains' => ':attribute باید این موارد رو شامل بشه: :values.',
    'current_password' => 'رمز فعلی درست نیست.',
    'card_number' => 'شماره کارت معتبر نیست؛ ۱۶ رقم رو دوباره بررسی کنید.',
    'product_name' => 'اسم محصول باید بین ۲ تا ۱۲۰ حرف باشه.',
    'price_positive' => 'قیمت رو به تومان و بیشتر از صفر وارد کنید.',
    'category_length' => 'نام دسته حداکثر ۴۰ حرف باشه.',
    'recipient_same' => 'همون شمارهٔ خود مشتریه؛ لازم نیست دوباره بنویسید.',
    'tags_max' => 'حداکثر ۱۰ برچسب می‌تونید بگذارید.',
    'tag_length' => 'هر برچسب حداکثر ۲۴ حرف باشه.',
    'tag_chars' => 'برچسب نباید ویرگول داشته باشه.',
    'geo_pair' => 'استان و شهر رو با هم انتخاب کنید.',
    'social_id' => 'آیدی معتبر نیست؛ فقط حروف انگلیسی، عدد، نقطه و _ مجازه.',
    'contact_hours' => 'ساعت شروع باید قبل از ساعت پایان باشه.',
    'permissions_required' => 'حداقل یک دسترسی انتخاب کنید.',
    'date' => ':attribute یک تاریخ معتبر نیست.',
    'date_equals' => 'تاریخ :attribute باید با :date یکی باشه.',
    'date_format' => 'قالب :attribute با :format نمی‌خونه.',
    'decimal' => ':attribute باید :decimal رقم اعشار داشته باشه.',
    'declined' => ':attribute رو باید رد کنید.',
    'declined_if' => 'وقتی :other برابر :value است، :attribute رو رد کنید.',
    'different' => ':attribute و :other باید با هم فرق داشته باشن.',
    'digits' => ':attribute باید :digits رقم باشه.',
    'digits_between' => ':attribute باید بین :min و :max رقم باشه.',
    'dimensions' => 'ابعاد تصویر :attribute معتبر نیست.',
    'distinct' => 'مقدار :attribute تکراریه.',
    'doesnt_contain' => ':attribute نباید این موارد رو شامل بشه: :values.',
    'doesnt_end_with' => ':attribute نباید با این موارد تموم بشه: :values.',
    'doesnt_start_with' => ':attribute نباید با این موارد شروع بشه: :values.',
    'email' => ':attribute یک ایمیل معتبر نیست.',
    'encoding' => 'انکودینگ :attribute باید :encoding باشه.',
    'ends_with' => ':attribute باید با یکی از این موارد تموم بشه: :values.',
    'enum' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'exists' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'extensions' => 'فایل :attribute باید یکی از این پسوندها رو داشته باشه: :values.',
    'file' => ':attribute باید یک فایل باشه.',
    'filled' => ':attribute رو خالی نذارید.',
    'gt' => [
        'array' => ':attribute باید بیشتر از :value مورد باشه.',
        'file' => 'حجم :attribute باید بیشتر از :value کیلوبایت باشه.',
        'numeric' => ':attribute باید بیشتر از :value باشه.',
        'string' => ':attribute باید بیشتر از :value کاراکتر باشه.',
    ],
    'gte' => [
        'array' => ':attribute باید :value مورد یا بیشتر باشه.',
        'file' => 'حجم :attribute باید :value کیلوبایت یا بیشتر باشه.',
        'numeric' => ':attribute باید :value یا بیشتر باشه.',
        'string' => ':attribute باید :value کاراکتر یا بیشتر باشه.',
    ],
    'hex_color' => ':attribute باید یک کد رنگ معتبر باشه.',
    'image' => 'فقط عکس (JPG یا PNG) قابل قبوله.',
    'in' => 'یکی از گزینه‌های موجود رو انتخاب کنید.',
    'in_array' => ':attribute باید داخل :other باشه.',
    'in_array_keys' => ':attribute باید حداقل یکی از این موارد رو داشته باشه: :values.',
    'integer' => ':attribute فقط عدد باشه.',
    'ip' => ':attribute یک آدرس IP معتبر نیست.',
    'ipv4' => ':attribute یک آدرس IPv4 معتبر نیست.',
    'ipv6' => ':attribute یک آدرس IPv6 معتبر نیست.',
    'password.common' => 'رمز خیلی ساده است؛ یه ترکیب سخت‌تر انتخاب کنید.',
    'password.too_long' => 'رمز زیادی طولانیه؛ کوتاه‌ترش کنید.',
    'password.contains_phone' => 'رمز نباید شماره موبایلتون باشه.',
    'password.same_as_current' => 'رمز تازه باید با رمز فعلی فرق داشته باشه.',
    'current_password' => 'رمز فعلی درست نیست.',
    'card_number' => 'شماره کارت معتبر نیست؛ ۱۶ رقم رو دوباره بررسی کنید.',
    'product_name' => 'اسم محصول باید بین ۲ تا ۱۲۰ حرف باشه.',
    'price_positive' => 'قیمت رو به تومان و بیشتر از صفر وارد کنید.',
    'category_length' => 'نام دسته حداکثر ۴۰ حرف باشه.',
    'recipient_same' => 'همون شمارهٔ خود مشتریه؛ لازم نیست دوباره بنویسید.',
    'tags_max' => 'حداکثر ۱۰ برچسب می‌تونید بگذارید.',
    'tag_length' => 'هر برچسب حداکثر ۲۴ حرف باشه.',
    'tag_chars' => 'برچسب نباید ویرگول داشته باشه.',
    'geo_pair' => 'استان و شهر رو با هم انتخاب کنید.',
    'social_id' => 'آیدی معتبر نیست؛ فقط حروف انگلیسی، عدد، نقطه و _ مجازه.',
    'contact_hours' => 'ساعت شروع باید قبل از ساعت پایان باشه.',
    'permissions_required' => 'حداقل یک دسترسی انتخاب کنید.',
    'margin_percent' => 'عددی بین ۱ تا ۹۹ وارد کنید.',
    'ir_mobile' => 'شماره موبایل معتبر نیست؛ با ۰۹ شروع می‌شود و ۱۱ رقم است.',
    'json' => ':attribute باید یک JSON معتبر باشه.',
    'list' => ':attribute باید یک فهرست باشه.',
    'lowercase' => ':attribute باید با حروف کوچک باشه.',
    'lt' => [
        'array' => ':attribute باید کمتر از :value مورد باشه.',
        'file' => 'حجم :attribute باید کمتر از :value کیلوبایت باشه.',
        'numeric' => ':attribute باید کمتر از :value باشه.',
        'string' => ':attribute باید کمتر از :value کاراکتر باشه.',
    ],
    'lte' => [
        'array' => ':attribute نباید بیشتر از :value مورد باشه.',
        'file' => 'حجم :attribute نباید بیشتر از :value کیلوبایت باشه.',
        'numeric' => ':attribute نباید بیشتر از :value باشه.',
        'string' => ':attribute نباید بیشتر از :value کاراکتر باشه.',
    ],
    'mac_address' => ':attribute یک آدرس MAC معتبر نیست.',
    'max' => [
        'array' => ':attribute نباید بیشتر از :max مورد باشه.',
        'file' => 'حجم عکس بیشتر از حد مجازه؛ یه عکس کوچک‌تر بفرستید.',
        'numeric' => ':attribute نباید بیشتر از :max باشه.',
        'string' => ':attribute نباید بیشتر از :max کاراکتر باشه.',
    ],
    'max_digits' => ':attribute نباید بیشتر از :max رقم باشه.',
    'mimes' => 'فایل :attribute باید از این نوع‌ها باشه: :values.',
    'mimetypes' => 'فایل :attribute باید از این نوع‌ها باشه: :values.',
    'min' => [
        'array' => ':attribute باید حداقل :min مورد باشه.',
        'file' => 'حجم :attribute باید حداقل :min کیلوبایت باشه.',
        'numeric' => ':attribute باید حداقل :min باشه.',
        'string' => ':attribute باید حداقل :min کاراکتر باشه.',
    ],
    'min_digits' => ':attribute باید حداقل :min رقم باشه.',
    'missing' => ':attribute نباید ارسال بشه.',
    'missing_if' => 'وقتی :other برابر :value است، :attribute نباید ارسال بشه.',
    'missing_unless' => ':attribute نباید ارسال بشه، مگر اینکه :other برابر :value باشه.',
    'missing_with' => 'وقتی :values ارسال شده، :attribute نباید ارسال بشه.',
    'missing_with_all' => 'وقتی :values ارسال شدن، :attribute نباید ارسال بشه.',
    'money' => 'مبلغ باید یک عدد صحیح به تومان باشد.',
    'multiple_of' => ':attribute باید مضربی از :value باشه.',
    'not_in' => 'مقدار انتخاب‌شده برای :attribute معتبر نیست.',
    'not_regex' => 'قالب :attribute معتبر نیست.',
    'numeric' => ':attribute فقط عدد باشه.',
    'password' => [
        'letters' => 'رمز باید حداقل یک حرف داشته باشه.',
        'mixed' => 'رمز باید حرف بزرگ و کوچک داشته باشه.',
        'numbers' => 'رمز باید حداقل یک عدد داشته باشه.',
        'symbols' => 'رمز باید حداقل یک نشانه داشته باشه.',
        'uncompromised' => 'رمز خیلی ساده است؛ یه ترکیب سخت‌تر انتخاب کنید.',
    ],
    'postal_code' => 'کدپستی باید ۱۰ رقم باشد.',
    'present' => ':attribute باید ارسال بشه.',
    'present_if' => 'وقتی :other برابر :value است، :attribute باید ارسال بشه.',
    'present_unless' => ':attribute باید ارسال بشه، مگر اینکه :other برابر :value باشه.',
    'present_with' => 'وقتی :values ارسال شده، :attribute هم باید ارسال بشه.',
    'present_with_all' => 'وقتی :values ارسال شدن، :attribute هم باید ارسال بشه.',
    'prohibited' => 'اجازه ارسال :attribute رو ندارید.',
    'prohibited_if' => 'وقتی :other برابر :value است، اجازه ارسال :attribute رو ندارید.',
    'prohibited_if_accepted' => 'وقتی :other تأیید شده، اجازه ارسال :attribute رو ندارید.',
    'prohibited_if_declined' => 'وقتی :other رد شده، اجازه ارسال :attribute رو ندارید.',
    'prohibited_unless' => 'تا وقتی :other یکی از :values نباشه، اجازه ارسال :attribute رو ندارید.',
    'prohibits' => ':attribute نمی‌تونه همراه با :other ارسال بشه.',
    'regex' => 'قالب :attribute معتبر نیست.',
    'required' => ':attribute رو خالی نذارید.',
    'required_array_keys' => ':attribute باید این موارد رو داشته باشه: :values.',
    'required_if' => 'وقتی :other برابر :value است، :attribute رو خالی نذارید.',
    'required_if_accepted' => 'وقتی :other تأیید شده، :attribute رو خالی نذارید.',
    'required_if_declined' => 'وقتی :other رد شده، :attribute رو خالی نذارید.',
    'required_unless' => 'تا وقتی :other یکی از :values نباشه، :attribute رو خالی نذارید.',
    'required_with' => 'وقتی :values ارسال شده، :attribute رو خالی نذارید.',
    'required_with_all' => 'وقتی :values ارسال شدن، :attribute رو خالی نذارید.',
    'required_without' => 'بدون :values هم، :attribute رو خالی نذارید.',
    'required_without_all' => ':attribute رو خالی نذارید.',
    'same' => ':attribute باید با :other یکی باشه.',
    'size' => [
        'array' => ':attribute باید :size مورد باشه.',
        'file' => 'حجم :attribute باید :size کیلوبایت باشه.',
        'numeric' => ':attribute باید :size باشه.',
        'string' => ':attribute باید :size کاراکتر باشه.',
    ],
    'starts_with' => ':attribute باید با یکی از این موارد شروع بشه: :values.',
    'string' => ':attribute باید متن باشه.',
    'timezone' => ':attribute یک منطقه زمانی معتبر نیست.',
    'ulid' => ':attribute باید یک ULID معتبر باشه.',
    'unique' => ':attribute قبلاً ثبت شده. اگه حساب دارید، وارد بشید.',
    'uploaded' => 'آپلود :attribute انجام نشد؛ دوباره امتحان کنید.',
    'uppercase' => ':attribute باید با حروف بزرگ باشه.',
    'url' => ':attribute یک آدرس اینترنتی معتبر نیست.',
    'uuid' => ':attribute باید یک UUID معتبر باشه.',

    /*
    |--------------------------------------------------------------------------
    | Client-side Validation (S02)
    |--------------------------------------------------------------------------
    |
    | Mirrors of the server messages used by ui-form.js (data-rules).
    | The :attribute placeholder is replaced with the field label; JS
    | reads only this block plus lang/fa/errors.php through the
    | <x-head.i18n> dictionary — never hard-coded strings.
    |
    */

    'client' => [
        'required' => ':attribute رو خالی نذارید.',
        'phone' => 'این شماره کامل نیست؛ شماره موبایل با ۰۹ شروع می‌شه و ۱۱ رقم داره.',
        'min' => ':attribute باید حداقل :min کاراکتر باشه.',
        'max' => ':attribute نباید بیشتر از :max کاراکتر باشه.',
        'numeric' => ':attribute فقط عدد باشه.',
        'integer' => ':attribute باید عدد صحیح باشه.',
        'postal_code' => 'کد پستی باید ۱۰ رقم باشه، بدون فاصله و خط تیره.',
        'match' => 'تکرار :attribute با مقدار واردشده یکی نیست.',
        'gt' => ':attribute باید بیشتر از صفر باشه.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap the attribute placeholder
    | with something more reader friendly such as "شماره موبایل" instead of
    | "phone" (docs/02-COPY-GUIDE section 4).
    |
    */

    'attributes' => [
        'address' => 'آدرس',
        'amount' => 'مبلغ',
        'city' => 'شهر',
        'code' => 'کد',
        'discount' => 'تخفیف',
        'email' => 'ایمیل',
        'name' => 'اسم',
        'password' => 'رمز',
        'phone' => 'شماره موبایل',
        'note' => 'یادداشت',
        'password' => 'رمز',
        'phone' => 'شماره موبایل',
        'postal_code' => 'کد پستی',
        'price' => 'قیمت',
        'product' => 'محصول',
        'province' => 'استان',
        'quantity' => 'تعداد',
        'shop_name' => 'اسم فروشگاه',
        'title' => 'عنوان',
        'recipient_phone' => 'شمارهٔ گیرنده',
        'postal_code' => 'کد پستی',
        'tags' => 'برچسب‌ها',
    ],

];
