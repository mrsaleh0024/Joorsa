@php
    /*
     | Temporary /app home (S07 4.1): registration and login need a
     | destination before shops exist. S08 replaces this handler
     | with the real dashboard and keeps the route name.
     */
@endphp

@extends('layouts.app')

@section('title', config('app.name'))

@section('app_body')
    <div class="mx-auto max-w-xl rounded-card border border-line bg-surface p-6 text-center">
        <x-icon name="circle-check" size="40" class="mx-auto text-success" />
        <h2 class="mt-4 text-title font-bold text-primary">حساب شما آماده است</h2>
        <p class="mt-2 text-body text-ink-2">
            ثبت‌نامتون کامل شد. تا آماده شدن فروشگاه‌ها، از همین حساب می‌تونید ورود و رمز و کدهای بازیابی رو مدیریت کنید.
        </p>
    </div>
@endsection
