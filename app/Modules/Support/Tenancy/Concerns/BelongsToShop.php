<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy\Concerns;

use App\Modules\Support\Tenancy\Exceptions\CrossTenantWrite;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Support\Tenancy\ShopScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Tenant-owned models (S05 4.1). The global ShopScope keeps every
 * read inside the current shop; creation fills shop_id from the
 * ShopContext (or refuses a mismatching one) and shop_id becomes
 * immutable afterwards.
 *
 * @property int $shop_id
 */
trait BelongsToShop
{
    /**
     * Boot the trait: scope reads, guard writes.
     */
    public static function bootBelongsToShop(): void
    {
        static::addGlobalScope(new ShopScope);

        static::creating(function (Model $model): void {
            /** @var self $model */
            $context = app(ShopContext::class);

            // An explicit bypass (Admin/system job) honors whatever
            // shop_id the caller provided — including none, in which
            // case the NOT NULL constraint still refuses the row.
            if ($context->isBypassed()) {
                return;
            }

            $contextId = $context->require();

            if ($model->shop_id === null) {
                $model->shop_id = $contextId;

                return;
            }

            if ($model->shop_id !== $contextId) {
                throw CrossTenantWrite::onCreate((int) $model->shop_id, $contextId);
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('shop_id')) {
                throw CrossTenantWrite::onShopIdChange();
            }
        });
    }
}
