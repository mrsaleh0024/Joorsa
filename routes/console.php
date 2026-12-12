<?php

declare(strict_types=1);

/*
 | Scheduled jobs (S10 4.6.1 and later sections). Every schedule
 | entry lives here, named, with its timezone stated.
 |
*/

use App\Modules\Catalog\Jobs\FindDuplicateProducts;
use Illuminate\Support\Facades\Schedule;

// Sunday (0) 03:00 Tehran time: the weekly duplicate sweep of the
// self-growing catalog (S10 4.6.1) — at most 20 new suggestions per
// active shop, never rebuilding dismissed pairs.
Schedule::job(new FindDuplicateProducts)
    ->weeklyOn(0, '03:00')
    ->timezone('Asia/Tehran')
    ->name('catalog:find-duplicates');
