@extends('layouts.admin')

@section('title', 'داشبورد')

@section('actions')
    <x-ui.icon-button icon="layout-dashboard" :label="__('ui.layout.admin_badge')" />
@endsection

@section('admin_body')
    <div class="py-6">
        <div class="rounded-card border border-line bg-surface p-6">
            <h2 class="text-title font-bold text-primary">پوستهٔ ادمین</h2>
            <p class="mt-2 text-body text-ink-2">
                ناوبری تا S19 خالی است: sidebar و منوی موبایل با آیتم‌های واقعی پر می‌شوند.
                پوسته noindex است و نشان «پنل مدیریت» دارد.
            </p>
        </div>
    </div>
@endsection
