<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * ULID route keys (S05 4.1, MASTER section 5.1): sequential ids
 * never appear in URLs. The uid column is char(26), unique, filled
 * with a lowercase ULID on creation; route binding resolves by uid
 * through the shop scope, so another shop's uid simply 404s.
 *
 * @property string $uid
 */
trait HasUid
{
    /**
     * Boot the trait: assign the uid and bind routing to it.
     */
    public static function bootHasUid(): void
    {
        static::creating(function (Model $model): void {
            /** @var self $model */
            if ($model->uid === null || $model->uid === '') {
                $model->uid = strtolower((string) Str::ulid());
            }
        });
    }

    /**
     * Route binding by uid, never by the sequential id.
     */
    public function getRouteKeyName(): string
    {
        return 'uid';
    }
}
