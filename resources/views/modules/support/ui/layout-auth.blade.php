@extends('layouts.auth')

@section('title', 'ورود')
@section('heading', 'ورود به جورسا')
@section('subheading', 'شمارهٔ موبایلتون رو وارد کنید تا کد تأیید بفرستیم.')

@section('auth_body')
    <x-ui.form action="#" :warn-unsaved="false">
        <x-ui.field label="شمارهٔ موبایل" required>
            <x-ui.phone-input name="demo_login_phone" data-rules="required|phone" placeholder="۰۹۱۲ ۳۴۵ ۶۷۸۹" />
        </x-ui.field>

        <x-ui.button type="submit" icon="send" class="w-full">دریافت کد تأیید</x-ui.button>
    </x-ui.form>
@endsection

@section('footer')
    <p class="text-ink-2">حساب ندارید؟ <a href="#" class="font-medium text-action underline underline-offset-4">ثبت‌نام فروشگاه</a></p>
@endsection
