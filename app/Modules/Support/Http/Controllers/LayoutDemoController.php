<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Local-only placeholder pages behind the navigation-contract routes
 * (S04). They render the real app shell with sample content so the
 * tab bar / sidebar / action bar can be reviewed at every breakpoint
 * before the owning sections (S07+) exist.
 */
final class LayoutDemoController
{
    public function today(): View
    {
        return view('modules.support.ui.layout-demo', [
            'title' => __('ui.nav.today'),
            'body' => 'محتوای نمونه صفحهٔ «امروز» با طول زیاد برای آزمون اسکرول و action bar چسبان.',
            'actionBar' => true,
        ]);
    }

    public function invoices(): View
    {
        return view('modules.support.ui.layout-demo', [
            'title' => __('ui.nav.invoices'),
            'body' => 'محتوای نمونه صفحهٔ فاکتورها.',
            'actionBar' => false,
        ]);
    }

    public function customers(): View
    {
        return view('modules.support.ui.layout-demo', [
            'title' => __('ui.nav.customers'),
            'body' => 'محتوای نمونه صفحهٔ مشتری‌ها.',
            'actionBar' => false,
        ]);
    }

    public function generic(): View
    {
        return view('modules.support.ui.layout-demo', [
            'title' => config('app.name'),
            'body' => 'محتوای نمونه.',
            'actionBar' => false,
        ]);
    }
}
