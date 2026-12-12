<?php

declare(strict_types=1);

namespace App\Modules\Support\Actions;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Base trait for write actions (S05 4.10): every state change and
 * its event recording run inside one transaction; deadlocks are
 * retried by the transaction manager (three attempts in total).
 *
 * @template T
 */
trait InTransaction
{
    /**
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function inTransaction(Closure $callback): mixed
    {
        return DB::transaction($callback, 3);
    }
}
