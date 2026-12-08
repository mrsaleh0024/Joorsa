<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Shop & Team Texts
    |--------------------------------------------------------------------------
    | Settings tabs, invitations, join flow, blocked/no-shop pages
    | (S08 section 8). Tone: شما, no exclamation marks.
    |
    */

    'settings.title' => 'تنظیمات فروشگاه',

    'tabs.profile' => 'پروفایل',
    'tabs.payments' => 'پرداخت',
    'tabs.contact' => 'پیگیری',

    'profile.name.label' => 'اسم فروشگاهتون',
    'profile.name.hint' => 'همونی که مشتری‌ها می‌شناسن؛ روی فاکتورها دیده می‌شه',
    'profile.sales_profile.label' => 'بیشتر چی می‌فروشید؟',
    'profile.sales_profile.hint' => 'کمک می‌کنه پیشنهادها به کارتون بخوره',
    'profile.margin.label' => 'حاشیه سود تقریبی (٪)',
    'profile.margin.hint' => 'اختیاری؛ فقط برای تخمین سود فرصت‌ها',
    'profile.logo.label' => 'لوگو',
    'profile.logo.remove' => 'حذف لوگو',
    'profile.logo.remove_title' => 'لوگو حذف بشه؟',
    'profile.logo.remove_body' => 'صفحه فاکتور بدون لوگو نمایش داده می‌شه.',
    'profile.social.title' => 'آیدی شبکه‌ها',
    'profile.social.instagram' => 'اینستاگرام',
    'profile.social.telegram' => 'تلگرام',
    'profile.social.bale' => 'بله',
    'profile.social.eitaa' => 'ایتا',
    'profile.social.hint' => 'اختیاری؛ روی صفحه فاکتور برای مشتری دیده می‌شه. می‌تونید لینک یا @آیدی بگذارید.',
    'profile.referral.label' => 'کد معرف',
    'profile.badge.registered' => 'ثبت‌شده در جورسا',
    'profile.badge.verified' => 'تأییدشده',
    'profile.badge.help' => 'برای دریافت نشان «تأییدشده»، کد معرف رو در بیو یا توضیحات کانال بگذارید و با پشتیبانی تماس بگیرید.',

    'payments.title' => 'روش‌های پرداخت',
    'payments.empty' => 'هنوز کارتی ثبت نشده؛ مشتری‌ها شماره کارت رو همین‌جا می‌بینن.',
    'payments.add' => 'افزودن کارت',
    'payments.card.number' => 'شماره کارت',
    'payments.card.holder' => 'نام صاحب‌کارت',
    'payments.card.bank' => 'بانک (اختیاری)',
    'payments.copy' => 'کپی شماره کارت',
    'payments.copied' => 'شماره کارت کپی شد',
    'payments.note.label' => 'توضیح پرداخت دیگر',
    'payments.note.hint' => 'مثلاً لینک پرداخت اسنپ‌پی یا سایت؛ حداکثر ۵۰۰ نویسه',
    'payments.delete_title' => 'این کارت حذف بشه؟',
    'payments.delete_body' => 'فاکتورهای قبلی تغییر نمی‌کنن.',

    'contact.title' => 'سیاست پیگیری',
    'contact.intro' => 'این محدودیت‌ها از شکایت مشتری‌ها جلوگیری می‌کنن و در همه پیگیری‌ها رعایت می‌شن.',
    'contact.daily_cap.label' => 'سقف پیگیری روزانه',
    'contact.daily_cap.hint' => 'حداکثر چند نفر در روز؛ پیش‌فرض ۳۰',
    'contact.min_gap.label' => 'حداقل فاصله بین دو پیام',
    'contact.min_gap.hint' => 'به هر مشتری؛ پیگیری باز بودن فاکتور مستثناست؛ پیش‌فرض ۷ روز',
    'contact.hours.label' => 'ساعت مجاز پیگیری',
    'contact.hours.hint' => 'خارج از این بازه هشدار می‌گیرید؛ پیش‌فرض ۹ تا ۲۱',
    'contact.reset' => 'بازگشت به پیش‌فرض',

    'team.title' => 'تیم',
    'team.invite' => 'دعوت عضو',
    'team.empty' => 'هنوز عضوی ندارید؛ همکارتون رو دعوت کنید.',
    'team.members' => 'اعضا',
    'team.pending' => 'دعوت‌های باز',
    'team.invite.name' => 'نام همکار',
    'team.invite.phone' => 'شمارهٔ همراه همکار',
    'team.invite.role' => 'نقش',
    'team.invite.submit' => 'ساخت لینک دعوت',
    'team.invite.link_title' => 'لینک دعوت آماده است',
    'team.invite.link_body' => 'این لینک فقط همین یک بار نشون داده می‌شه و ۷۲ ساعت اعتبار داره. خودتون براش بفرستید.',
    'team.invite.copy_link' => 'کپی لینک',
    'team.invite.copy_text' => 'کپی متن آماده',
    'team.invite.share' => 'اشتراک‌گذاری',
    'team.invite.message' => 'سلام :name، شما رو به فروشگاه :shop در جورسا دعوت کردم. با این لینک وارد بشید (تا ۷۲ ساعت معتبره): :link',
    'team.invite.expires' => 'تا :time معتبر',
    'team.invite.resend' => 'دعوت دوباره',
    'team.invite.revoke' => 'لغو دعوت',
    'team.invite.revoke_title' => 'دعوت لغو بشه؟',
    'team.invite.revoke_body' => 'لینک قبلی دیگه کار نمی‌کنه.',
    'team.member.edit' => 'ویرایش دسترسی',
    'team.member.suspend' => 'تعلیق',
    'team.member.reactivate' => 'فعال‌سازی',
    'team.member.remove' => 'حذف از تیم',
    'team.member.suspend_title' => ':name معلق بشه؟',
    'team.member.suspend_body' => 'تا زمانی که فعالش نکنید به فروشگاه دسترسی نداره.',
    'team.member.remove_title' => ':name از تیم حذف بشه؟',
    'team.member.remove_body' => 'دسترسی‌اش فوراً قطع می‌شه. سوابق قبلی می‌مونن.',
    'team.status.active' => 'فعال',
    'team.status.suspended' => 'معلق',

    'roles.owner' => 'مالک',
    'roles.manager' => 'مدیر',
    'roles.sales' => 'فروشنده',
    'roles.packer' => 'انباردار',
    'roles.viewer' => 'ناظر',
    'roles.custom' => 'سفارشی',
    'roles.owner.desc' => 'همه دسترسی‌ها',
    'roles.manager.desc' => 'همه‌چیز جز تیم و تنظیمات',
    'roles.sales.desc' => 'فاکتور، مشتری، استعلام و پیگیری',
    'roles.packer.desc' => 'آماده‌سازی و ارسال سفارش',
    'roles.viewer.desc' => 'فقط دیدن، بدون شماره مشتری',
    'roles.custom.desc' => 'خودتان مجوزها را انتخاب کنید',

    'join.title' => 'به تیم :shop خوش اومدید',
    'join.body' => ':inviter شما را به عنوان «:role» دعوت کرده.',
    'join.password_existing' => 'رمز حساب‌تون رو وارد کنید',
    'join.password_new' => 'یه رمز برای ورود انتخاب کنید',
    'join.name.label' => 'نام شما',
    'join.submit' => 'پذیرفتن و ورود',
    'join.other_account' => 'این دعوت برای شمارهٔ دیگه‌ای فرستاده شده. از حساب فعلی خارج بشید و دوباره امتحان کنید.',

    'blocked.title' => 'این فروشگاه فعلاً در دسترس نیست',
    'blocked.reason' => 'علت: :reason',
    'blocked.archived' => 'این فروشگاه بایگانی شده است.',
    'blocked.help' => 'برای پیگیری با پشتیبانی تماس بگیرید.',
    'blocked.switch' => 'تعویض فروشگاه',
    'blocked.logout' => 'خروج',

    'no_shop.title' => 'به هیچ فروشگاهی دسترسی ندارید',
    'no_shop.body' => 'اگه فکر می‌کنید اشتباهه، با مالک فروشگاه یا پشتیبانی صحبت کنید.',
    'no_shop.suspended' => 'دسترسی شما به این فروشگاه متوقف شده است.',
    'no_shop.logout' => 'خروج',

    'switch.title' => 'تعویض فروشگاه',
    'switch.current' => 'فروشگاه فعلی',
    'switch.submit' => 'تعویض',

    'toast.settings_saved' => 'ذخیره شد',
    'toast.invite_revoked' => 'دعوت لغو شد',
    'toast.member_updated' => 'دسترسی ذخیره شد',
    'toast.member_removed' => 'از تیم حذف شد',

];
