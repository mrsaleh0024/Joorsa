<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy\Exceptions;

use RuntimeException;

/**
 * Thrown when a write would cross shop boundaries: a shop_id
 * different from the current context on create, or any change of
 * shop_id on update (S05 4.1). Internal error: surfaced as a 500
 * with an error_id only.
 */
final class CrossTenantWrite extends RuntimeException
{
    public static function onCreate(int $modelShopId, ?int $contextShopId): self
    {
        return new self(sprintf(
            'Refusing to create a row for shop %d while the context is shop %s.',
            $modelShopId,
            $contextShopId === null ? 'none' : (string) $contextShopId,
        ));
    }

    public static function onShopIdChange(): self
    {
        return new self('shop_id is immutable after creation.');
    }
}
