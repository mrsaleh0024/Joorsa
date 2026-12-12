@extends('layouts.public')

@section('title', 'فاکتور نمونه — فروشگاه نمونه')

@section('shop_header')
    <x-layout.public-header name="فروشگاه نمونه" verified />
@endsection

@section('public_body')
    <div class="rounded-card border border-line bg-surface p-5">
        <div class="flex items-center justify-between">
            <p class="text-title font-bold text-primary">فاکتور INV-1405-0821</p>
            <x-ui.badge tone="warning" icon="triangle-alert">در انتظار پرداخت</x-ui.badge>
        </div>

        <hr class="my-4">

        <dl class="space-y-3 text-body">
            <div class="flex items-center justify-between">
                <dt class="text-ink-2">مبلغ</dt>
                <dd class="font-bold text-ink">۱٬۲۰۰٬۰۰۰ تومان</dd>
            </div>
            <div class="flex items-center justify-between">
                <dt class="text-ink-2">سررسید</dt>
                <dd class="font-medium text-ink">۱۶ آذر ۱۴۰۵</dd>
            </div>
        </dl>

        <div class="mt-6">
            <x-ui.button class="w-full">پرداخت فاکتور</x-ui.button>
        </div>
    </div>
@endsection
